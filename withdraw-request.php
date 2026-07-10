<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$storeId = getStoreIdForCurrentMerchant();
$db = getDB();

// احسب الرصيد الصافي المتاح للسحب
$stmt = $db->prepare("
  SELECT COALESCE(SUM(total_amount - commission), 0) AS net
  FROM orders WHERE store_id = ? AND status != 'cancelled'
");
$stmt->execute([$storeId]);
$available = (float) $stmt->fetch()['net'];

$alreadyStmt = $db->prepare("
  SELECT COALESCE(SUM(amount), 0) AS withdrawn
  FROM withdrawal_requests WHERE store_id = ? AND status IN ('pending','approved')
");
$alreadyStmt->execute([$storeId]);
$alreadyRequested = (float) $alreadyStmt->fetch()['withdrawn'];

$remaining = $available - $alreadyRequested;

if ($remaining <= 0) {
    jsonResponse(false, null, 'لا يوجد رصيد متاح للسحب حالياً', 422);
}

$insert = $db->prepare('INSERT INTO withdrawal_requests (store_id, amount) VALUES (?, ?)');
$insert->execute([$storeId, $remaining]);

jsonResponse(true, ['amount' => $remaining], 'تم إرسال طلب السحب بنجاح، سيتم مراجعته قريباً', 201);
