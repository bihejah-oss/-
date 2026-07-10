<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user = requireLogin();
$input = getJsonInput();

$productId = (int) ($input['product_id'] ?? 0);
$quantity  = max(1, (int) ($input['quantity'] ?? 1));

if (!$productId) {
    jsonResponse(false, null, 'معرّف المنتج مطلوب', 422);
}

$db = getDB();

$stmt = $db->prepare('SELECT id, quantity, is_available, name FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    jsonResponse(false, null, 'المنتج غير موجود', 404);
}
if (!(bool) $product['is_available']) {
    jsonResponse(false, null, 'المنتج غير متوفر حالياً', 422);
}

// التحقق من الكمية المطلوبة مقابل المخزون
$inCart = 0;
$cartCheck = $db->prepare('SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?');
$cartCheck->execute([$user['id'], $productId]);
$cartRow = $cartCheck->fetch();
if ($cartRow) {
    $inCart = (int) $cartRow['quantity'];
}

if (($inCart + $quantity) > (int) $product['quantity']) {
    jsonResponse(false, null, 'الكمية المطلوبة تتجاوز المخزون المتاح', 422);
}

// إضافة أو تحديث الكمية في السلة
$upsert = $db->prepare("
    INSERT INTO cart (user_id, product_id, quantity)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
");
$upsert->execute([$user['id'], $productId, $quantity]);

// زيادة عداد الإضافة للسلة على المنتج
$db->prepare('UPDATE products SET cart_adds_count = cart_adds_count + 1 WHERE id = ?')
   ->execute([$productId]);

jsonResponse(true, [
    'cart_count' => getCartCount($user['id']),
], 'تمت إضافة المنتج إلى السلة');
