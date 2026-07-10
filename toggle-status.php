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

// التأكد من أن المنتج يخص متجر التاجر الحالي
$stmt = $db->prepare('SELECT is_available FROM products WHERE id = ? AND store_id = ?');
$stmt->execute([$productId, $storeId]);
$product = $stmt->fetch();

if (!$product) {
    jsonResponse(false, null, 'المنتج غير موجود', 404);
}

$newStatus = $product['is_available'] ? 0 : 1;

$update = $db->prepare('UPDATE products SET is_available = ? WHERE id = ?');
$update->execute([$newStatus, $productId]);

jsonResponse(true, ['is_available' => (bool) $newStatus], 'تم تحديث حالة المنتج');
