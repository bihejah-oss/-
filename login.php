<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'رمز الأمان غير صالح';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'البريد الإلكتروني غير صالح';
        }
        if ($password === '') {
            $errors[] = 'كلمة المرور مطلوبة';
        }

        if (empty($errors)) {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role']      = $user['role'];

                setFlash('success', 'مرحباً ' . $user['name']);
                header('Location: ' . BASE_URL . 'index.php');
                exit;
            } else {
                $errors[] = 'البريد الإلكتروني أو كلمة المرور غير صحيحة';
            }
        }
    }
}

$pageTitle = 'تسجيل الدخول';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-form">
    <h1>تسجيل الدخول</h1>
    <?php if ($errors): ?>
        <div class="flash flash-error">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?= sanitize($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary">دخول</button>
    </form>
    <p class="auth-link">ليس لديك حساب؟ <a href="<?= BASE_URL ?>register.php">إنشاء حساب جديد</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
