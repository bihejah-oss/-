<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$storeId = getStoreIdForCurrentMerchant();
$input = getJsonInput();

$orderId   = (int) ($input['order_id'] ?? 0);
$newStatus = $input['status'] ?? '';

$allowed = ['new', 'shipping', 'done', 'cancelled'];
if (!$orderId || !in_array($newStatus, $allowed, true)) {
    jsonResponse(false, null, 'بيانات غير صالحة', 422);
}

$db = getDB();

$stmt = $db->prepare('SELECT status FROM orders WHERE id = ? AND store_id = ?');
$stmt->execute([$orderId, $storeId]);
$order = $stmt->fetch();

if (!$order) {
    jsonResponse(false, null, 'الطلب غير موجود', 404);
}

// تسلسل منطقي مسموح للحالات (يمكن تعديله حسب سياسة المتجر)
$flow = [
    'new'      => ['shipping', 'cancelled'],
    'shipping' => ['done', 'cancelled'],
    'done'     => [],
    'cancelled'=> [],
];

if (!in_array($newStatus, $flow[$order['status']] ?? [], true)) {
    jsonResponse(false, null, 'لا يمكن الانتقال من "' . $order['status'] . '" إلى "' . $newStatus . '"', 422);
}

$update = $db->prepare('UPDATE orders SET status = ? WHERE id = ?');
$update->execute([$newStatus, $orderId]);

jsonResponse(true, ['status' => $newStatus], 'تم تحديث حالة الطلب');
