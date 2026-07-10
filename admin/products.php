<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$stmt = db()->query('SELECT * FROM products ORDER BY created_at DESC');
$products = $stmt->fetchAll();

$pageTitle = 'لوحة التحكم - المنتجات';
require __DIR__ . '/../includes/header.php';
?>
<div class="admin-header">
    <h1>إدارة المنتجات</h1>
    <a href="<?= BASE_URL ?>admin/product-edit.php" class="btn btn-primary">إضافة منتج جديد</a>
</div>
<?php if (empty($products)): ?>
    <p class="empty-state">لا توجد منتجات.</p>
<?php else: ?>
    <table class="admin-table">
        <thead>
            <tr>
                <th>الصورة</th>
                <th>الاسم</th>
                <th>السعر</th>
                <th>إجراءات</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><img src="<?= sanitize(imageUrl($p['image'] ?? '')) ?>" alt="" class="thumb"></td>
                    <td><?= sanitize($p['name']) ?></td>
                    <td><?= number_format($p['price'], 2) ?> ر.س</td>
                    <td class="actions">
                        <a href="<?= BASE_URL ?>admin/product-edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm">تعديل</a>
                        <a href="<?= BASE_URL ?>admin/product-delete.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من الحذف؟')">حذف</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
