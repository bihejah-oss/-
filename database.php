<?php
/**
 * ملف الاتصال بقاعدة البيانات (PDO)
 * عدّل القيم أدناه حسب بيئة الاستضافة الخاصة بك
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'qit3ti_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// مسار رفع الصور والرابط العام لها
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// اكتشاف تلقائي لرابط مجلد backend (يعمل محليًا وعلى الاستضافة بدون تعديل يدوي)
$__protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$__host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$__path     = dirname($_SERVER['SCRIPT_NAME'] ?? '/backend/config');
for ($i = 0; $i < 5 && basename($__path) !== 'backend' && $__path !== '/' && $__path !== '.'; $i++) {
    $__path = dirname($__path);
}
define('BASE_URL', $__protocol . $__host . rtrim($__path, '/') . '/');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'فشل الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    return $pdo;
}
