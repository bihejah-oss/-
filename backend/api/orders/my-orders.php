<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user    = requireLogin();
$db      = getDB();

$status  = $_GET['status'] ?? '';
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = min(50, max(1, (int) ($_GET['per_page'] ?? 20)));
$offset  = ($page - 1) * $perPage;

$allowed = ['new', 'shipping', 'done', 'cancelled'];
$where   = ['o.customer_id = ?'];
$params  = [$user['id']];

if ($status !== '' && in_array($status, $allowed, true)) {
    $where[] = 'o.status = ?';
    $params[] = $status;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) AS total FROM orders o $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetch()['total'];

$stmt = $db->prepare("
    SELECT o.id, o.status, o.total_amount, o.shipping_cost, o.discount_amount,
           o.customer_name, o.city, o.created_at,
           s.store_name,
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
    FROM orders o
    JOIN stores s ON s.id = o.store_id
    $whereSql
    ORDER BY o.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

foreach ($orders as &$o) {
    $o['total_amount']    = (float) $o['total_amount'];
    $o['shipping_cost']   = (float) $o['shipping_cost'];
    $o['discount_amount'] = (float) $o['discount_amount'];
}
unset($o);

jsonResponse(true, [
    'orders'     => $orders,
    'pagination' => [
        'page'     => $page,
        'per_page' => $perPage,
        'total'    => $total,
        'pages'    => (int) ceil($total / $perPage),
    ],
]);
