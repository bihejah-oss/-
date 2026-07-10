<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'معرّف المنتج غير صالح');
    header('Location: ' . BASE_URL . 'admin/products.php');
    exit;
}

$stmt = db()->prepare('SELECT image FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if ($product && !empty($product['image'])) {
    $fullPath = __DIR__ . '/../' . $product['image'];
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }
}

$stmt = db()->prepare('DELETE FROM products WHERE id = ?');
$stmt->execute([$id]);

setFlash('success', 'تم حذف المنتج بنجاح');
header('Location: ' . BASE_URL . 'admin/products.php');
exit;
