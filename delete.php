<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$storeId = getStoreIdForCurrentMerchant();
$input = getJsonInput();
$productId = (int) ($input['product_id'] ?? 0);

if (!$productId) {
    jsonResponse(false, null, 'معرّف المنتج مطلوب', 422);
}

$db = getDB();

$stmt = $db->prepare('SELECT id FROM products WHERE id = ? AND store_id = ?');
$stmt->execute([$productId, $storeId]);
if (!$stmt->fetch()) {
    jsonResponse(false, null, 'المنتج غير موجود', 404);
}

// حذف الصور من القرص أولاً
$imgStmt = $db->prepare('SELECT image_path FROM product_images WHERE product_id = ?');
$imgStmt->execute([$productId]);
foreach ($imgStmt->fetchAll() as $row) {
    $fullPath = __DIR__ . '/../../' . $row['image_path'];
    if (is_file($fullPath)) unlink($fullPath);
}

$del = $db->prepare('DELETE FROM products WHERE id = ?');
$del->execute([$productId]);

jsonResponse(true, null, 'تم حذف المنتج بنجاح');
