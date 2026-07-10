<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$storeId = getStoreIdForCurrentMerchant();
$db = getDB();

// إجمالي المبيعات / الشحن / العمولات (الطلبات غير الملغاة فقط)
$stmt = $db->prepare("
  SELECT
    COALESCE(SUM(total_amount), 0)   AS sales,
    COALESCE(SUM(shipping_cost), 0)  AS shipping,
    COALESCE(SUM(commission), 0)     AS commission
  FROM orders
  WHERE store_id = ? AND status != 'cancelled'
");
$stmt->execute([$storeId]);
$row = $stmt->fetch();

$sales      = (float) $row['sales'];
$shipping   = (float) $row['shipping'];
$commission = (float) $row['commission'];
$net        = $sales - $commission; // الشحن يُضاف كتكلفة تُخصم من التاجر أو يُحتسب حسب سياسة المنصة

// آخر 6 أشهر من الأرباح لعرضها في الرسم البياني
$stmt = $db->prepare("
  SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
         COALESCE(SUM(total_amount - commission), 0) AS net_month
  FROM orders
  WHERE store_id = ? AND status != 'cancelled'
    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY ym
  ORDER BY ym ASC
");
$stmt->execute([$storeId]);
$monthly = $stmt->fetchAll();

$monthNames = [
    '01' => 'يناير', '02' => 'فبراير', '03' => 'مارس', '04' => 'أبريل',
    '05' => 'مايو',  '06' => 'يونيو',  '07' => 'يوليو', '08' => 'أغسطس',
    '09' => 'سبتمبر','10' => 'أكتوبر', '11' => 'نوفمبر','12' => 'ديسمبر',
];

$chart = array_map(function ($r) use ($monthNames) {
    $month = substr($r['ym'], 5, 2);
    return [
        'month' => $monthNames[$month] ?? $month,
        'value' => (float) $r['net_month'],
    ];
}, $monthly);

jsonResponse(true, [
    'total_earnings' => $net,
    'sales'          => $sales,
    'shipping_cost'  => $shipping,
    'commission'     => $commission,
    'monthly_chart'  => $chart,
]);
