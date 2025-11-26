<?php
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\ProductVariant;

$productVariant = new ProductVariant($PDO);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $color = trim($_POST['color']);

    $existingVariants = $productVariant->getAllVariantsByProductId($product_id);
    $exists = false;

    foreach ($existingVariants as $variant) {
        if (strtolower($variant->color) === strtolower($color)) {
            $exists = true;
            break;
        }
    }

    echo json_encode(['exists' => $exists]);
}
