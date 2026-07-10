<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user  = requireLogin();
$input = getJsonInput();

$cartItemId = (int) ($input['cart_id'] ?? 0);
if (!$cartItemId) {
    jsonResponse(false, null, 'معرّف عنصر السلة مطلوب', 422);
}

$db = getDB();

$stmt = $db->prepare('SELECT id FROM cart WHERE id = ? AND user_id = ?');
$stmt->execute([$cartItemId, $user['id']]);
if (!$stmt->fetch()) {
    jsonResponse(false, null, 'العنصر غير موجود', 404);
}

$db->prepare('DELETE FROM cart WHERE id = ?')->execute([$cartItemId]);

jsonResponse(true, [
    'cart_count' => getCartCount($user['id']),
], 'تمت إزالة المنتج من السلة');
