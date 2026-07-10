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
