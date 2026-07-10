<?php
require_once __DIR__ . '/includes/functions.php';

$stmt = db()->query('SELECT * FROM products ORDER BY created_at DESC LIMIT 12');
$products = $stmt->fetchAll();

$pageTitle = 'الصفحة الرئيسية';
require __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">المنتجات</h1>
<?php if (empty($products)): ?>
    <p class="empty-state">لا توجد منتجات حتى الآن.</p>
<?php else: ?>
    <div class="products-grid">
        <?php foreach ($products as $p): ?>
            <div class="product-card">
                <a href="<?= BASE_URL ?>product.php?id=<?= (int)$p['id'] ?>">
                    <img src="<?= sanitize(imageUrl($p['image'] ?? '')) ?>" alt="<?= sanitize($p['name']) ?>" class="product-img" loading="lazy">
                </a>
                <div class="product-info">
                    <h3 class="product-name">
                        <a href="<?= BASE_URL ?>product.php?id=<?= (int)$p['id'] ?>"><?= sanitize($p['name']) ?></a>
                    </h3>
                    <p class="product-price"><?= number_format($p['price'], 2) ?> ر.س</p>
                    <a href="<?= BASE_URL ?>cart.php?action=add&id=<?= (int)$p['id'] ?>" class="btn btn-add">أضف إلى السلة</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
