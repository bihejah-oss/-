<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user  = requireLogin();
$input = getJsonInput();

// ====== بيانات العنوان ======
$fullName    = sanitizeStr($input['full_name']    ?? '');
$phone       = sanitizeStr($input['phone']        ?? '');
$city        = sanitizeStr($input['city']         ?? '');
$addressLine = sanitizeStr($input['address_line'] ?? '');
$zoneId      = isset($input['zone_id']) ? (int) $input['zone_id'] : null;
$couponCode  = sanitizeStr($input['coupon_code']  ?? '');
$notes       = sanitizeStr($input['notes']        ?? '');

if ($fullName === '' || mb_strlen($fullName) < 2) {
    jsonResponse(false, null, 'الرجاء إدخال الاسم الكامل', 422);
}
if ($phone === '') {
    jsonResponse(false, null, 'رقم الهاتف مطلوب', 422);
}
if ($city === '') {
    jsonResponse(false, null, 'المدينة مطلوبة', 422);
}
if (!$zoneId) {
    jsonResponse(false, null, 'يرجى اختيار منطقة الشحن', 422);
}

$db = getDB();

// ====== التحقق من السلة ======
$cartStmt = $db->prepare("
    SELECT c.id AS cart_id, c.product_id, c.quantity,
           p.price, p.name, p.store_id, p.quantity AS stock, p.is_available
    FROM cart c
    JOIN products p ON p.id = c.product_id
    WHERE c.user_id = ?
");
$cartStmt->execute([$user['id']]);
$cartItems = $cartStmt->fetchAll();

if (empty($cartItems)) {
    jsonResponse(false, null, 'سلة التسوق فارغة', 422);
}

// التحقق من توفر جميع المنتجات والمخزون
foreach ($cartItems as $item) {
    if (!(bool) $item['is_available']) {
        jsonResponse(false, null, 'المنتج "' . $item['name'] . '" غير متوفر حالياً', 422);
    }
    if ((int)$item['quantity'] > (int)$item['stock']) {
        jsonResponse(false, null, 'الكمية المطلوبة من "' . $item['name'] . '" تتجاوز المخزون', 422);
    }
}

// ====== التحقق من منطقة الشحن ======
$zoneStmt = $db->prepare('SELECT id, name, cost FROM shipping_zones WHERE id = ? AND is_active = 1');
$zoneStmt->execute([$zoneId]);
$zone = $zoneStmt->fetch();
if (!$zone) {
    jsonResponse(false, null, 'منطقة الشحن غير صالحة', 422);
}
$shippingCost = (float) $zone['cost'];

// ====== الكوبون (اختياري) ======
$couponId      = null;
$discountAmount = 0;
if ($couponCode !== '') {
    $couponStmt = $db->prepare("
        SELECT id, discount_type, amount, min_order, expires_at, usage_limit, used_count
        FROM coupons
        WHERE code = ? AND is_active = 1
    ");
    $couponStmt->execute([$couponCode]);
    $coupon = $couponStmt->fetch();

    if (!$coupon) {
        jsonResponse(false, null, 'كود الخصم غير صالح أو منتهي الصلاحية', 422);
    }
    if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
        jsonResponse(false, null, 'انتهت صلاحية كود الخصم', 422);
    }
    if ((int)$coupon['usage_limit'] > 0 && (int)$coupon['used_count'] >= (int)$coupon['usage_limit']) {
        jsonResponse(false, null, 'تم استنفاد الحد الأقصى لاستخدام هذا الكوبون', 422);
    }

    $subtotal = getCartTotal($user['id']);
    if ($subtotal < (float) $coupon['min_order']) {
        jsonResponse(false, null, 'الحد الأدنى للطلب لاستخدام هذا الكوبون هو ' . $coupon['min_order'] . ' MRU', 422);
    }

    $couponId = (int) $coupon['id'];
    if ($coupon['discount_type'] === 'percentage') {
        $discountAmount = round($subtotal * ((float)$coupon['amount'] / 100), 2);
    } else {
        $discountAmount = (float) $coupon['amount'];
    }
}

// ====== حساب الإجمالي ======
$subtotal    = getCartTotal($user['id']);
$total       = max(0, $subtotal + $shippingCost - $discountAmount);
$commission  = round($subtotal * 0.05, 2); // عمولة المنصة 5%

// ====== تجميع الطلبات حسب المتجر ======
$byStore = [];
foreach ($cartItems as $item) {
    $sid = (int) $item['store_id'];
    $byStore[$sid][] = $item;
}

$db->beginTransaction();
try {
    $orderIds = [];

    foreach ($byStore as $storeId => $items) {
        // إجمالي هذا المتجر
        $storeSub = array_sum(array_map(fn($i) => (float)$i['price'] * (int)$i['quantity'], $items));
        $proportion = $subtotal > 0 ? $storeSub / $subtotal : 1;
        $storeDiscount  = round($discountAmount  * $proportion, 2);
        $storeTotal     = max(0, $storeSub + $shippingCost / count($byStore) - $storeDiscount);
        $storeCommission = round($storeSub * 0.05, 2);

        $orderStmt = $db->prepare("
            INSERT INTO orders
                (store_id, customer_id, customer_name, customer_phone,
                 zone_id, coupon_id, discount_amount,
                 shipping_cost, commission, total_amount,
                 address_line, city, notes, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new')
        ");
        $orderStmt->execute([
            $storeId,
            $user['id'],
            $fullName,
            $phone,
            $zoneId,
            $couponId,
            $storeDiscount,
            round($shippingCost / count($byStore), 2),
            $storeCommission,
            $storeTotal,
            $addressLine,
            $city,
            $notes,
        ]);
        $orderId = (int) $db->lastInsertId();
        $orderIds[] = $orderId;

        // عناصر الطلب وتخفيض المخزون
        $itemStmt = $db->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
        );
        foreach ($items as $item) {
            $itemStmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            if (!reduceProductQuantity($db, (int)$item['product_id'], (int)$item['quantity'])) {
                throw new Exception('فشل تخفيض مخزون المنتج #' . $item['product_id']);
            }
        }

        // إشعار للتاجر
        createNotification(null, $storeId, 'new_order',
            'طلب جديد #' . $orderId,
            'لديك طلب جديد من ' . $fullName . ' بقيمة ' . round($storeTotal, 2) . ' MRU',
            $orderId
        );
    }

    // تحديث عداد الكوبون
    if ($couponId) {
        $db->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?')
           ->execute([$couponId]);
    }

    // مسح السلة
    $db->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$user['id']]);

    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(false, null, 'حدث خطأ أثناء إتمام الطلب: ' . $e->getMessage(), 500);
}

jsonResponse(true, [
    'order_ids' => $orderIds,
    'first_order_id' => $orderIds[0] ?? null,
    'total' => $total,
], 'تم تأكيد طلبك بنجاح', 201);
