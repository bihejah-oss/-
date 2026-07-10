<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$db   = getDB();
$stmt = $db->prepare('SELECT id, name, cost FROM shipping_zones WHERE is_active = 1 ORDER BY name ASC');
$stmt->execute();
$zones = $stmt->fetchAll();

foreach ($zones as &$z) {
    $z['cost'] = (float) $z['cost'];
}
unset($z);

jsonResponse(true, ['zones' => $zones]);
