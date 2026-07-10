<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user    = requireLogin();
$orderId = (int) ($_GET['id'] ?? 0);

if (!$orderId) {
    jsonResponse(false, null, 'معرّف الطلب مطلوب', 422);
}

$db = getDB();

$stmt = $db->prepare("
    SELECT o.*,
           s.store_name, s.phone AS store_phone, s.city AS store_city,
           sz.name AS zone_name
    FROM orders o
    JOIN stores s ON s.id = o.store_id
    LEFT JOIN shipping_zones sz ON sz.id = o.zone_id
    WHERE o.id = ? AND o.customer_id = ?
    LIMIT 1
");
$stmt->execute([$orderId, $user['id']]);
$order = $stmt->fetch();

if (!$order) {
    jsonResponse(false, null, 'الطلب غير موجود', 404);
}

// عناصر الطلب
$itemsStmt = $db->prepare("
    SELECT oi.quantity, oi.unit_price,
           p.id AS product_id, p.name AS product_name,
           (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order LIMIT 1) AS main_image
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

foreach ($items as &$item) {
    $item['unit_price']   = (float) $item['unit_price'];
    $item['line_total']   = round($item['unit_price'] * (int)$item['quantity'], 2);
    $item['main_image']   = $item['main_image'] ? BASE_URL . $item['main_image'] : null;
}
unset($item);

$order['total_amount']    = (float) $order['total_amount'];
$order['shipping_cost']   = (float) $order['shipping_cost'];
$order['discount_amount'] = (float) $order['discount_amount'];
$order['commission']      = (float) $order['commission'];
$order['items']           = $items;

jsonResponse(true, $order);
