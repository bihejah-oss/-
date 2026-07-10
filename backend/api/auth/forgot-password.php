<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$input = getJsonInput();
$email = sanitizeStr($input['email'] ?? '');

if (!validateEmail($email)) {
    jsonResponse(false, null, 'الرجاء إدخال بريد إلكتروني صحيح', 422);
}

$db = getDB();

// البحث عن المستخدم (دائماً نرد بنجاح لأسباب أمنية)
$stmt = $db->prepare('SELECT id, full_name FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$userRow = $stmt->fetch();

if ($userRow) {
    // إبطال الرموز السابقة
    $db->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);

    $token     = generateSecureToken(32);
    $tokenHash = hash('sha256', $token);
    $expiresAt = date('Y-m-d H:i:s', time() + 3600);

    $db->prepare("
        INSERT INTO password_resets (email, token_hash, expires_at)
        VALUES (?, ?, ?)
    ")->execute([$email, $tokenHash, $expiresAt]);

    $proto   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host    = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $resetLink = "$proto://$host/reset-password.html?token=$token";

    $body = "
    <div dir='rtl' style='font-family:Arial;max-width:500px;margin:auto;'>
        <h2 style='color:#1e6b4f;'>قطعتي - استعادة كلمة المرور</h2>
        <p>مرحباً {$userRow['full_name']},</p>
        <p>تلقّينا طلباً لإعادة تعيين كلمة المرور لحسابك.</p>
        <p style='margin:24px 0;'>
            <a href='$resetLink' style='background:#1e6b4f;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;'>
                إعادة تعيين كلمة المرور
            </a>
        </p>
        <p style='color:#666;font-size:13px;'>هذا الرابط صالح لمدة ساعة واحدة فقط. إذا لم تطلب ذلك، تجاهل هذه الرسالة.</p>
    </div>";

    sendMail($email, 'استعادة كلمة المرور - قطعتي', $body);
}

// دائماً نرد بنجاح (حماية من اكتشاف البريد المسجّل)
jsonResponse(true, null, 'إذا كان البريد مسجلاً، ستصلك رسالة بتعليمات الاستعادة');
