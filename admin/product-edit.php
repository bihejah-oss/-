<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$product = null;

if ($id > 0) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'رمز الأمان غير صالح';
    } else {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price       = (float)($_POST['price'] ?? 0);

        if ($name === '') {
            $errors[] = 'اسم المنتج مطلوب';
        }
        if ($price <= 0) {
            $errors[] = 'السعر يجب أن يكون أكبر من صفر';
        }

        $imagePath = $product['image'] ?? '';

        // معالجة رفع الصورة
        if (!empty($_FILES['image']['name'])) {
            try {
                $newImage = uploadProductImage($_FILES['image']);
                // حذف الصورة القديمة إذا كانت موجودة
                if ($imagePath && file_exists(__DIR__ . '/../' . $imagePath)) {
                    unlink(__DIR__ . '/../' . $imagePath);
                }
                $imagePath = $newImage;
            } catch (RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (empty($errors)) {
            if ($product) {
                $stmt = db()->prepare('UPDATE products SET name = ?, description = ?, price = ?, image = ? WHERE id = ?');
                $stmt->execute([$name, $description, $price, $imagePath, $id]);
                setFlash('success', 'تم تحديث المنتج بنجاح');
            } else {
                $stmt = db()->prepare('INSERT INTO products (name, description, price, image, created_at) VALUES (?, ?, ?, ?, NOW())');
                $stmt->execute([$name, $description, $price, $imagePath]);
                setFlash('success', 'تم إضافة المنتج بنجاح');
            }
            header('Location: ' . BASE_URL . 'admin/products.php');
            exit;
        }
    }
}

$pageTitle = $product ? 'تعديل منتج' : 'إضافة منتج';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-form">
    <h1><?= $product ? 'تعديل المنتج' : 'إضافة منتج جديد' ?></h1>
    <?php if ($errors): ?>
        <div class="flash flash-error">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?= sanitize($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="POST" action="" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="form-group">
            <label for="name">اسم المنتج</label>
            <input type="text" id="name" name="name" value="<?= sanitize($product['name'] ?? $_POST['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="price">السعر (ر.س)</label>
            <input type="number" step="0.01" id="price" name="price" value="<?= sanitize($product['price'] ?? $_POST['price'] ?? '') ?>" required>
        </div>
        <div class="form-group">
            <label for="description">الوصف</label>
            <textarea id="description" name="description" rows="4"><?= sanitize($product['description'] ?? $_POST['description'] ?? '') ?></textarea>
        </div>
        <div class="form-group">
            <label for="image">صورة المنتج</label>
            <?php if (!empty($product['image'])): ?>
                <img src="<?= sanitize(imageUrl($product['image'])) ?>" alt="" class="thumb" style="margin-bottom:10px;">
            <?php endif; ?>
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <p class="hint">JPG, PNG, WebP, GIF - بحد أقصى 5 ميجابايت</p>
        </div>
        <button type="submit" class="btn btn-primary"><?= $product ? 'حفظ التعديلات' : 'إضافة المنتج' ?></button>
        <a href="<?= BASE_URL ?>admin/products.php" class="btn btn-cancel">إلغاء</a>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
