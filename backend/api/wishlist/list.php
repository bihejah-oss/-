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
        w.id       AS wishlist_id,
        p.id       AS product_id,
        p.name,
        p.price,
        p.rating,
        p.reviews_count,
        p.is_available,
        s.store_name,
        s.city,
        (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order LIMIT 1) AS main_image
    FROM wishlists w
    JOIN products p ON p.id = w.product_id
    JOIN stores   s ON s.id = p.store_id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

foreach ($items as &$item) {
    $item['price']        = (float) $item['price'];
    $item['rating']       = (float) $item['rating'];
    $item['is_available'] = (bool)  $item['is_available'];
    $item['main_image']   = $item['main_image'] ? BASE_URL . $item['main_image'] : null;
}
unset($item);

jsonResponse(true, ['items' => $items, 'count' => count($items)]);
