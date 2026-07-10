<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    jsonResponse(false, null, 'معرّف المنتج مطلوب', 422);
}

$db = getDB();

$stmt = $db->prepare("
  SELECT p.*, s.store_name, s.city, s.phone AS store_phone, c.name AS category_name
  FROM products p
  JOIN stores s ON s.id = p.store_id
  LEFT JOIN categories c ON c.id = p.category_id
  WHERE p.id = ?
  LIMIT 1
");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    jsonResponse(false, null, 'المنتج غير موجود', 404);
}

$imgStmt = $db->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order');
$imgStmt->execute([$id]);
$images = array_map(fn($row) => BASE_URL . $row['image_path'], $imgStmt->fetchAll());

$product['price']        = (float) $product['price'];
$product['is_available'] = (bool) $product['is_available'];
$product['images']       = $images;

jsonResponse(true, $product);
