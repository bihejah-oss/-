<?php
require_once __DIR__ . '/../config/database.php';

// تنظيف المدخلات
function sanitize($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

// رفع صورة المنتج - يحفظ المسار النسبي في قاعدة البيانات
function uploadProductImage($file) {
    if (!isset($file['tmp_name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('فشل رفع الملف. كود الخطأ: ' . $file['error']);
    }

    // التحقق من الحجم (5MB كحد أقصى)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('حجم الصورة يتجاوز 5 ميجابايت');
    }

    // التحقق من النوع
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes, true)) {
        throw new RuntimeException('نوع الملف غير مسموح. المسموح: JPG, PNG, WebP, GIF');
    }

    // إنشاء المجلد إذا لم يكن موجوداً
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // توليد اسم فريد للملف
    $extension = match ($mimeType) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
        default      => 'jpg',
    };
    $filename = uniqid('prod_', true) . '.' . $extension;
    $targetPath = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new RuntimeException('فشل حفظ الصورة على الخادم. تأكد من صلاحيات مجلد uploads/products/');
    }

    // إرجاع المسار النسبي فقط (هذا ما يُحفظ في قاعدة البيانات)
    return 'uploads/products/' . $filename;
}

// الحصول على رابط الصورة الكامل للعرض
function imageUrl($relativePath) {
    if (empty($relativePath)) {
        return BASE_URL . 'assets/img/no-image.png';
    }
    // إذا كان المسار كاملاً بالفعل أرجعه كما هو
    if (filter_var($relativePath, FILTER_VALIDATE_URL)) {
        return $relativePath;
    }
    return BASE_URL . ltrim($relativePath, '/');
}

// رسائل الفلاش
function setFlash($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function getFlash() {
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

// CSRF
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf($token) {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
