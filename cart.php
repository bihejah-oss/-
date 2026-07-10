<?php
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_GET['action'] ?? '';
$id     = (int)($_GET['id'] ?? 0);

if ($action === 'add' && $id > 0) {
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]++;
    } else {
        $_SESSION['cart'][$id] = 1;
    }
    setFlash('success', 'تمت إضافة المنتج إلى السلة');
    header('Location: ' . BASE_URL . 'cart.php');
    exit;
}

if ($action === 'remove' && $id > 0) {
    unset($_SESSION['cart'][$id]);
    header('Location: ' . BASE_URL . 'cart.php');
    exit;
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['qty'] ?? [] as $pid => $qty) {
        $pid = (int)$pid;
        $qty = (int)$qty;
        if ($qty <= 0) {
            unset($_SESSION['cart'][$pid]);
        } else {
            $_SESSION['cart'][$pid] = $qty;
        }
    }
    header('Location: ' . BASE_URL . 'cart.php');
    exit;
}

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    header('Location: ' . BASE_URL . 'cart.php');
    exit;
}

$cartItems = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    foreach ($products as $p) {
        $qty   = $_SESSION['cart'][$p['id']];
        $subtotal = $qty * $p['price'];
        $total += $subtotal;
        $cartItems[] = [
            'id'       => $p['id'],
            'name'     => $p['name'],
            'price'    => $p['price'],
            'image'    => $p['image'],
            'qty'      => $qty,
            'subtotal' => $subtotal,
        ];
    }
}

$pageTitle = 'سلة التسوق';
require __DIR__ . '/includes/header.php';
?>
<h1 class="page-title">سلة التسوق</h1>
<?php if (empty($cartItems)): ?>
    <p class="empty-state">السلة فارغة. <a href="<?= BASE_URL ?>index.php">تصفح المنتجات</a></p>
<?php else: ?>
    <form method="POST" action="<?= BASE_URL ?>cart.php?action=update">
        <table class="cart-table">
            <thead>
                <tr>
                    <th>الصورة</th>
                    <th>المنتج</th>
                    <th>السعر</th>
                    <th>الكمية</th>
                    <th>الإجمالي</th>
                    <th>إزالة</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cartItems as $item): ?>
                    <tr>
                        <td><img src="<?= sanitize(imageUrl($item['image'] ?? '')) ?>" alt="" class="thumb"></td>
                        <td><a href="<?= BASE_URL ?>product.php?id=<?= (int)$item['id'] ?>"><?= sanitize($item['name']) ?></a></td>
                        <td><?= number_format($item['price'], 2) ?> ر.س</td>
                        <td><input type="number" name="qty[<?= (int)$item['id'] ?>]" value="<?= (int)$item['qty'] ?>" min="1" class="qty-input"></td>
                        <td><?= number_format($item['subtotal'], 2) ?> ر.س</td>
                        <td><a href="<?= BASE_URL ?>cart.php?action=remove&id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-danger">إزالة</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="cart-summary">
            <p class="cart-total">الإجمالي: <strong><?= number_format($total, 2) ?> ر.س</strong></p>
            <button type="submit" class="btn btn-primary">تحديث الكميات</button>
            <a href="<?= BASE_URL ?>cart.php?action=clear" class="btn btn-cancel">إفراغ السلة</a>
        </div>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
