<?php
require_once __DIR__ . '/../../includes/functions.php';
startApi();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, null, 'الطريقة غير مسموحة', 405);
}

$storeId = getStoreIdForCurrentMerchant();

// النموذج في add-product.html يرسل multipart/form-data (اسم، فئة، كمية، سعر، وصف، صور[])
$name        = sanitizeStr($_POST['name'] ?? '');
$categoryId  = isset($_POST['category_id']) && $_POST['category_id'] !== '' ? (int) $_POST['category_id'] : null;
$quantity    = (int) ($_POST['quantity'] ?? 0);
$price       = (float) ($_POST['price'] ?? 0);
$description = sanitizeStr($_POST['description'] ?? '');

if ($name === '' || mb_strlen($name) < 2) {
    jsonResponse(false, null, 'الرجاء إدخال اسم منتج صحيح', 422);
}
if ($price <= 0) {
    jsonResponse(false, null, 'الرجاء إدخال سعر صحيح', 422);
}
if ($quantity < 0) {
    jsonResponse(false, null, 'الكمية غير صالحة', 422);
}

$db = getDB();
$db->beginTransaction();

try {
    $stmt = $db->prepare("
        INSERT INTO products (store_id, category_id, name, description, price, quantity, is_available)
        VALUES (?, ?, ?, ?, ?, ?, 1)
    ");
    $stmt->execute([$storeId, $categoryId, $name, $description, $price, $quantity]);
    $productId = (int) $db->lastInsertId();

    // رفع حتى 6 صور: الحقول المتوقعة photos[] من add-product.html
    if (!empty($_FILES['photos'])) {
        $files = $_FILES['photos'];
        $count = is_array($files['name']) ? count($files['name']) : 0;
        $count = min($count, 6);

        $imgStmt = $db->prepare(
            'INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)'
        );

        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
            $singleFile = [
                'name'     => $files['name'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
            ];
            $path = saveUploadedImage($singleFile, 'products');
            if ($path) {
                $imgStmt->execute([$productId, $path, $i]);
            }
        }
    }

    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(false, null, 'حدث خطأ أثناء إضافة المنتج', 500);
}

jsonResponse(true, ['id' => $productId], 'تم نشر المنتج بنجاح', 201);
