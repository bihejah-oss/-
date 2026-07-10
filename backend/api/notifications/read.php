<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user  = requireLogin();
$input = getJsonInput();
$db    = getDB();

$notifId = $input['id'] ?? null; // null أو 'all' أو رقم

if ($notifId === 'all') {
    // تحديد حسب الدور
    if ($user['role'] === 'merchant') {
        $storeId = getStoreIdByUserId($user['id']);
        if ($storeId) {
            $db->prepare('UPDATE notifications SET is_read = 1 WHERE store_id = ?')
               ->execute([$storeId]);
        }
    } else {
        $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')
           ->execute([$user['id']]);
    }
    jsonResponse(true, null, 'تم تحديد جميع الإشعارات كمقروءة');
}

$id = (int) ($notifId ?? 0);
if (!$id) {
    jsonResponse(false, null, 'معرّف الإشعار مطلوب', 422);
}

// التحقق من الملكية
if ($user['role'] === 'merchant') {
    $storeId = getStoreIdByUserId($user['id']);
    $stmt = $db->prepare('SELECT id FROM notifications WHERE id = ? AND store_id = ?');
    $stmt->execute([$id, $storeId]);
} else {
    $stmt = $db->prepare('SELECT id FROM notifications WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $user['id']]);
}

if (!$stmt->fetch()) {
    jsonResponse(false, null, 'الإشعار غير موجود', 404);
}

$db->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?')->execute([$id]);

jsonResponse(true, null, 'تم تحديد الإشعار كمقروء');
