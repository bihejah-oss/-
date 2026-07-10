<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$storeId = getStoreIdForCurrentMerchant();
$input   = getJsonInput();

$reviewId = (int) ($input['review_id'] ?? 0);
$reply    = sanitizeStr($input['reply'] ?? '');

if (!$reviewId) {
    jsonResponse(false, null, 'معرّف التقييم مطلوب', 422);
}
if ($reply === '' || mb_strlen($reply) < 3) {
    jsonResponse(false, null, 'الرجاء إدخال رد صحيح (3 أحرف على الأقل)', 422);
}

$db = getDB();

// التحقق من أن التقييم يخص منتجاً في متجر التاجر
$stmt = $db->prepare("
    SELECT r.id
    FROM reviews r
    JOIN products p ON p.id = r.product_id
    WHERE r.id = ? AND p.store_id = ?
    LIMIT 1
");
$stmt->execute([$reviewId, $storeId]);
if (!$stmt->fetch()) {
    jsonResponse(false, null, 'التقييم غير موجود', 404);
}

$user = requireMerchant();

// إدراج أو تحديث الرد (UNIQUE على review_id يمنع تكراره)
$upsert = $db->prepare("
    INSERT INTO review_replies (review_id, merchant_id, reply)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE reply = VALUES(reply), created_at = NOW()
");
$upsert->execute([$reviewId, $user['id'], $reply]);

jsonResponse(true, null, 'تم حفظ ردك على التقييم');
