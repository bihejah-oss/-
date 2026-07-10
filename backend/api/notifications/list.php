<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$user    = requireLogin();
$db      = getDB();

$unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] == '1';
$page       = max(1, (int) ($_GET['page'] ?? 1));
$perPage    = min(50, max(1, (int) ($_GET['per_page'] ?? 20)));
$offset     = ($page - 1) * $perPage;

// نحدد الإشعارات حسب الدور
$where  = [];
$params = [];

if ($user['role'] === 'merchant') {
    $storeId = getStoreIdByUserId($user['id']);
    if ($storeId) {
        $where[]  = 'n.store_id = ?';
        $params[] = $storeId;
    } else {
        jsonResponse(true, ['notifications' => [], 'unread_count' => 0, 'pagination' => ['page' => 1, 'per_page' => $perPage, 'total' => 0, 'pages' => 0]]);
    }
} else {
    $where[]  = 'n.user_id = ?';
    $params[] = $user['id'];
}

if ($unreadOnly) {
    $where[] = 'n.is_read = 0';
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $db->prepare("SELECT COUNT(*) AS total FROM notifications n $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetch()['total'];

// عدد غير المقروء (بغض النظر عن فلتر unread_only)
$unreadParams = array_slice($params, 0, $unreadOnly ? count($params) - 1 : count($params));
$unreadWhere  = 'WHERE ' . implode(' AND ', array_slice($where, 0, $unreadOnly ? count($where) - 1 : count($where))) . ' AND n.is_read = 0';
$unreadStmt   = $db->prepare("SELECT COUNT(*) AS uc FROM notifications n $unreadWhere");
$unreadStmt->execute($unreadParams);
$unreadCount  = (int) $unreadStmt->fetch()['uc'];

$stmt = $db->prepare("
    SELECT n.id, n.type, n.title, n.message, n.is_read, n.related_id, n.created_at
    FROM notifications n
    $whereSql
    ORDER BY n.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$notifications = $stmt->fetchAll();

foreach ($notifications as &$n) {
    $n['is_read'] = (bool) $n['is_read'];
}
unset($n);

jsonResponse(true, [
    'notifications' => $notifications,
    'unread_count'  => $unreadCount,
    'pagination'    => [
        'page'     => $page,
        'per_page' => $perPage,
        'total'    => $total,
        'pages'    => (int) ceil($total / $perPage),
    ],
]);
