<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$storeId = getStoreIdForCurrentMerchant();
$db = getDB();

$stmt = $db->prepare('SELECT COUNT(*) AS c FROM orders WHERE store_id = ?');
$stmt->execute([$storeId]);
$totalOrders = (int) $stmt->fetch()['c'];

$stmt = $db->prepare('SELECT COUNT(*) AS c FROM products WHERE store_id = ?');
$stmt->execute([$storeId]);
$totalProducts = (int) $stmt->fetch()['c'];

$stmt = $db->prepare("
  SELECT COALESCE(SUM(total_amount - shipping_cost - commission), 0) AS net
  FROM orders WHERE store_id = ? AND status != 'cancelled'
");
$stmt->execute([$storeId]);
$totalEarnings = (float) $stmt->fetch()['net'];

// آخر 4 طلبات لعرضها في لوحة التحكم
$stmt = $db->prepare("
  SELECT id, customer_name, status, total_amount, created_at
  FROM orders WHERE store_id = ?
  ORDER BY created_at DESC LIMIT 4
");
$stmt->execute([$storeId]);
$recentOrders = $stmt->fetchAll();
foreach ($recentOrders as &$o) {
    $o['total_amount'] = (float) $o['total_amount'];
}

jsonResponse(true, [
    'total_orders'   => $totalOrders,
    'total_products' => $totalProducts,
    // عدد الزيارات: يتطلب جدول/نظام تتبع منفصل، معروض هنا كقيمة ثابتة مبدئياً
    'total_visits'   => 0,
    'total_earnings' => $totalEarnings,
    'recent_orders'  => $recentOrders,
]);
