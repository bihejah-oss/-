<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$db = getDB();

$search     = sanitizeStr($_GET['q'] ?? '');
$categoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : null;
$mineOnly   = isset($_GET['mine']) && $_GET['mine'] == '1';
$page       = max(1, (int) ($_GET['page'] ?? 1));
$perPage    = min(50, max(1, (int) ($_GET['per_page'] ?? 20)));
$offset     = ($page - 1) * $perPage;

$where  = [];
$params = [];

if ($mineOnly) {
    // منتجات التاجر المسجل دخوله فقط (صفحة إدارة المنتجات)
    $storeId = getStoreIdForCurrentMerchant();
    $where[] = 'p.store_id = ?';
    $params[] = $storeId;
} else {
    // العرض العام: فقط المنتجات المتوفرة
    $where[] = 'p.is_available = 1';
}

if ($search !== '') {
    $where[] = 'p.name LIKE ?';
    $params[] = '%' . $search . '%';
}

if ($categoryId) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $db->prepare("SELECT COUNT(*) AS total FROM products p $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetch()['total'];

$sql = "
  SELECT p.id, p.name, p.price, p.quantity, p.is_available, p.rating, p.reviews_count,
         p.created_at, s.store_name, s.city,
         (SELECT image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order LIMIT 1) AS main_image
  FROM products p
  JOIN stores s ON s.id = p.store_id
  $whereSql
  ORDER BY p.created_at DESC
  LIMIT $perPage OFFSET $offset
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

foreach ($products as &$p) {
    $p['price']        = (float) $p['price'];
    $p['is_available']  = (bool) $p['is_available'];
    $p['main_image']    = $p['main_image'] ? BASE_URL . $p['main_image'] : null;
}

jsonResponse(true, [
    'products' => $products,
    'pagination' => [
        'page'     => $page,
        'per_page' => $perPage,
        'total'    => $total,
        'pages'    => (int) ceil($total / $perPage),
    ],
]);
