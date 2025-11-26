<?php
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Product;

$product = new Product($PDO);

$product_id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
$color = isset($_POST['color']) ? trim($_POST['color']) : '';


// Lấy ảnh sản phẩm theo màu
$image = $product->getProductImagesByColor($product_id, $color);

if ($image) {
    echo json_encode(['image' => $image->image]);
} else {
    echo json_encode(['error' => 'No image found']);
}
