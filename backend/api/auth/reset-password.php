<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$input       = getJsonInput();
$token       = sanitizeStr($input['token']        ?? '');
$newPassword = $input['new_password']              ?? '';
$confirmPass = $input['confirm_password']           ?? '';

if ($token === '') {
    jsonResponse(false, null, 'رمز الاستعادة مطلوب', 422);
}
if (mb_strlen($newPassword) < 6) {
    jsonResponse(false, null, 'كلمة المرور يجب أن تكون 6 أحرف على الأقل', 422);
}
if ($newPassword !== $confirmPass) {
    jsonResponse(false, null, 'كلمتا المرور غير متطابقتان', 422);
}

$db        = getDB();
$tokenHash = hash('sha256', $token);

$stmt = $db->prepare("
    SELECT id, email, expires_at, used_at
    FROM password_resets
    WHERE token_hash = ?
    LIMIT 1
");
$stmt->execute([$tokenHash]);
$reset = $stmt->fetch();

if (!$reset) {
    jsonResponse(false, null, 'رمز الاستعادة غير صالح', 422);
}
if ($reset['used_at'] !== null) {
    jsonResponse(false, null, 'تم استخدام هذا الرمز مسبقاً', 422);
}
if (strtotime($reset['expires_at']) < time()) {
    jsonResponse(false, null, 'انتهت صلاحية رمز الاستعادة', 422);
}

$newHash = password_hash($newPassword, PASSWORD_BCRYPT);

// تحديث كلمة المرور
$db->prepare('UPDATE users SET password_hash = ? WHERE email = ?')
   ->execute([$newHash, $reset['email']]);

// وضع علامة الاستخدام وإبطال جميع الرموز السابقة لهذا البريد
$db->prepare('UPDATE password_resets SET used_at = NOW() WHERE token_hash = ?')
   ->execute([$tokenHash]);
$db->prepare('DELETE FROM password_resets WHERE email = ? AND token_hash != ?')
   ->execute([$reset['email'], $tokenHash]);

jsonResponse(true, null, 'تم تحديث كلمة المرور بنجاح. يمكنك الآن تسجيل الدخول');
