<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user  = requireLogin();
$input = getJsonInput();

$productId = (int) ($input['product_id'] ?? 0);
if (!$productId) {
    jsonResponse(false, null, 'معرّف المنتج مطلوب', 422);
}

$db = getDB();

// التحقق من وجود المنتج
$stmt = $db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    jsonResponse(false, null, 'المنتج غير موجود', 404);
}

// البحث عن الإدخال الحالي
$check = $db->prepare('SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?');
$check->execute([$user['id'], $productId]);
$existing = $check->fetch();

if ($existing) {
    $db->prepare('DELETE FROM wishlists WHERE id = ?')->execute([$existing['id']]);
    jsonResponse(true, ['is_wishlisted' => false], 'تمت الإزالة من المفضلة');
} else {
    $db->prepare('INSERT INTO wishlists (user_id, product_id) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE created_at = created_at')
       ->execute([$user['id'], $productId]);
    jsonResponse(true, ['is_wishlisted' => true], 'تمت الإضافة إلى المفضلة');
}
