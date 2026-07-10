<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user = requireLogin();
$db   = getDB();

$stmt = $db->prepare("
    SELECT
        c.id         AS cart_id,
        c.quantity,
        p.id         AS product_id,
        p.name,
        p.price,
        p.quantity   AS stock,
        p.is_available,
        s.store_name,
        s.city,
        (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order LIMIT 1) AS main_image
    FROM cart c
    JOIN products p ON p.id = c.product_id
    JOIN stores  s ON s.id  = p.store_id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

foreach ($items as &$item) {
    $item['price']        = (float) $item['price'];
    $item['is_available'] = (bool)  $item['is_available'];
    $item['line_total']   = round($item['price'] * $item['quantity'], 2);
    $item['main_image']   = $item['main_image'] ? BASE_URL . $item['main_image'] : null;
}
unset($item);

jsonResponse(true, [
    'items'      => $items,
    'subtotal'   => getCartTotal($user['id']),
    'cart_count' => getCartCount($user['id']),
]);
