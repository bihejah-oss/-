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
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if ($name === '') {
            $errors[] = 'الاسم مطلوب';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'البريد الإلكتروني غير صالح';
        }
        if (strlen($password) < 6) {
            $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
        }
        if ($password !== $confirm) {
            $errors[] = 'كلمتا المرور غير متطابقتين';
        }

        // التحقق من عدم تكرار البريد
        if (empty($errors)) {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'هذا البريد الإلكتروني مسجل بالفعل';
            }
        }

        if (empty($errors)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = db()->prepare('INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, "customer", NOW())');
            $stmt->execute([$name, $email, $hashed]);

            // إعادة التوجيه إلى صفحة تسجيل الدخول بعد نجاح التسجيل
            setFlash('success', 'تم إنشاء حسابك بنجاح! يمكنك الآن تسجيل الدخول');
            header('Location: ' . BASE_URL . 'login.php');
            exit;
        }
    }
}

$pageTitle = 'حساب جديد';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-form">
    <h1>إنشاء حساب جديد</h1>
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
            <label for="name">الاسم</label>
            <input type="text" id="name" name="name" value="<?= sanitize($_POST['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="password">كلمة المرور</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="confirm_password">تأكيد كلمة المرور</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        <button type="submit" class="btn btn-primary">إنشاء الحساب</button>
    </form>
    <p class="auth-link">لديك حساب بالفعل؟ <a href="<?= BASE_URL ?>login.php">تسجيل الدخول</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
