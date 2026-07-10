<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user  = requireLogin();
$input = getJsonInput();

$productId = (int) ($input['product_id'] ?? 0);
$rating    = (int) ($input['rating']     ?? 0);
$comment   = sanitizeStr($input['comment'] ?? '');

if (!$productId) {
    jsonResponse(false, null, 'معرّف المنتج مطلوب', 422);
}
if ($rating < 1 || $rating > 5) {
    jsonResponse(false, null, 'التقييم يجب أن يكون بين 1 و 5', 422);
}

$db = getDB();

// التحقق من وجود المنتج
$stmt = $db->prepare('SELECT id FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
if (!$stmt->fetch()) {
    jsonResponse(false, null, 'المنتج غير موجود', 404);
}

// منع التقييم المكرر (UNIQUE constraint على user_id + product_id)
try {
    $db->prepare("
        INSERT INTO reviews (product_id, user_id, rating, comment)
        VALUES (?, ?, ?, ?)
    ")->execute([$productId, $user['id'], $rating, $comment]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        jsonResponse(false, null, 'لقد قيّمت هذا المنتج مسبقاً', 422);
    }
    jsonResponse(false, null, 'حدث خطأ أثناء حفظ التقييم', 500);
}

recalculateProductRating($productId);

jsonResponse(true, null, 'شكراً! تم حفظ تقييمك بنجاح', 201);
