<?php
/**
 * دوال مساعدة عامة تُستخدم في كل نقاط الـ API
 */

require_once __DIR__ . '/../config/database.php';

function startApi(): void {
    // CORS - عدّل origin حسب الحاجة في الإنتاج بدل *
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function jsonResponse(bool $success, $data = null, string $message = '', int $code = 200): void {
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return $_POST ?: [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : ($_POST ?: []);
}

function requireLogin(): array {
    if (empty($_SESSION['user_id'])) {
        jsonResponse(false, null, 'يجب تسجيل الدخول أولاً', 401);
    }
    return [
        'id'   => $_SESSION['user_id'],
        'role' => $_SESSION['role'] ?? 'user',
    ];
}

function requireMerchant(): array {
    $user = requireLogin();
    if ($user['role'] !== 'merchant') {
        jsonResponse(false, null, 'هذه العملية متاحة للتجار فقط', 403);
    }
    return $user;
}

/** يرجع store_id الخاص بالتاجر المسجل دخوله حالياً */
function getStoreIdForCurrentMerchant(): int {
    $user = requireMerchant();
    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM stores WHERE user_id = ? LIMIT 1');
    $stmt->execute([$user['id']]);
    $store = $stmt->fetch();
    if (!$store) {
        jsonResponse(false, null, 'لا يوجد متجر مرتبط بهذا الحساب', 404);
    }
    return (int) $store['id'];
}

function validatePhone(string $phone): bool {
    return (bool) preg_match('/^\+?[0-9]{8,15}$/', $phone);
}

function sanitizeStr(?string $val): string {
    return trim(htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8'));
}

function validateEmail(string $email): bool {
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/** توليد رمز عشوائي آمن */
function generateSecureToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

/** إرسال بريد إلكتروني (يُسجَّل في ملف mail.log إن لم يُضبط SMTP) */
function sendMail(string $to, string $subject, string $body): bool {
    $logFile = __DIR__ . '/mail.log';
    $entry = "[" . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject\n$body\n" . str_repeat('-', 60) . "\n";
    file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);

    if (function_exists('mail')) {
        $headers  = "From: noreply@qit3ti.mr\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "X-Mailer: Qit3ti\r\n";
        @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
    return true;
}

/** إجمالي سلة التسوق للمستخدم */
function getCartTotal(int $userId): float {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(p.price * c.quantity), 0) AS total
        FROM cart c
        JOIN products p ON p.id = c.product_id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$userId]);
    return (float) $stmt->fetch()['total'];
}

/** عدد عناصر سلة التسوق للمستخدم */
function getCartCount(int $userId): int {
    $db = getDB();
    $stmt = $db->prepare("SELECT COALESCE(SUM(quantity), 0) AS cnt FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int) $stmt->fetch()['cnt'];
}

/** يطلب تسجيل الدخول ويمنع التجار من الوصول */
function requireUser(): array {
    $user = requireLogin();
    if ($user['role'] === 'merchant') {
        jsonResponse(false, null, 'هذه العملية للمستخدمين العاديين فقط', 403);
    }
    return $user;
}

/** جلب store_id من user_id مباشرة (بدون اشتراط دور التاجر) */
function getStoreIdByUserId(int $userId): ?int {
    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM stores WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? (int) $row['id'] : null;
}

/** إنشاء إشعار في قاعدة البيانات */
function createNotification(?int $userId, ?int $storeId, string $type, string $title, string $message, ?int $relatedId = null): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, store_id, type, title, message, related_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $storeId, $type, $title, $message, $relatedId]);
    } catch (Exception $e) {
        // الإشعارات لا توقف العملية الأساسية عند الخطأ
    }
}

/** إعادة حساب متوسط تقييم منتج وتحديثه */
function recalculateProductRating(int $productId): void {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT COALESCE(AVG(rating), 0) AS avg_r, COUNT(*) AS cnt
        FROM reviews WHERE product_id = ?
    ");
    $stmt->execute([$productId]);
    $row = $stmt->fetch();
    $db->prepare("UPDATE products SET rating = ?, reviews_count = ? WHERE id = ?")
       ->execute([round((float)$row['avg_r'], 1), (int)$row['cnt'], $productId]);
}

/** تخفيض مخزون منتج داخل transaction */
function reduceProductQuantity(PDO $db, int $productId, int $qty): bool {
    $stmt = $db->prepare("SELECT quantity FROM products WHERE id = ? FOR UPDATE");
    $stmt->execute([$productId]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['quantity'] < $qty) return false;
    $db->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?")
       ->execute([$qty, $productId]);
    return true;
}

/** حفظ صورة مرفوعة (base64 أو multipart) وإرجاع المسار النسبي */
function saveUploadedImage(array $file, string $subfolder): ?string {
    if (empty($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return null;

    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, $allowed, true)) return null;

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
    $filename = uniqid('img_', true) . '.' . $ext;
    $targetDir = UPLOAD_DIR . $subfolder . '/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

    $targetPath = $targetDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) return null;

    return 'uploads/' . $subfolder . '/' . $filename;
}
