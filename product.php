<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'المنتج غير موجود');
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'المنتج غير موجود');
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$pageTitle = $product['name'];
require __DIR__ . '/includes/header.php';
?>
<div class="product-detail">
    <div class="product-detail-image">
        <img src="<?= sanitize(imageUrl($product['image'] ?? '')) ?>" alt="<?= sanitize($product['name']) ?>">
    </div>
    <div class="product-detail-info">
        <h1><?= sanitize($product['name']) ?></h1>
        <p class="product-price"><?= number_format($product['price'], 2) ?> ر.س</p>
        <p class="product-description"><?= sanitize($product['description'] ?? '') ?></p>
        <a href="<?= BASE_URL ?>cart.php?action=add&id=<?= (int)$product['id'] ?>" class="btn btn-primary">أضف إلى السلة</a>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
