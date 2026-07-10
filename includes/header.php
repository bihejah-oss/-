<?php
require_once __DIR__ . '/includes/functions.php';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) : 'متجر' ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= BASE_URL ?>index.php" class="logo">متجر</a>
        <nav class="main-nav">
            <a href="<?= BASE_URL ?>index.php">المنتجات</a>
            <a href="<?= BASE_URL ?>cart.php">السلة</a>
            <?php if (isLoggedIn()): ?>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="<?= BASE_URL ?>admin/products.php">لوحة التحكم</a>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>logout.php">تسجيل الخروج</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>login.php">تسجيل الدخول</a>
                <a href="<?= BASE_URL ?>register.php">حساب جديد</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php if (!empty($flash)): ?>
<div class="flash-container">
    <?php foreach ($flash as $type => $msg): ?>
        <div class="flash flash-<?= sanitize($type) ?>"><?= sanitize($msg) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<main class="container">
