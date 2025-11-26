<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\ProductVariant;

// Kiểm tra yêu cầu AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['variant_id']) && isset($_POST['sale_price'])) {
        $variantId = $_POST['variant_id'];
        $salePrice = $_POST['sale_price'];

        $variant = new ProductVariant($PDO);
        $updated = $variant->updateVariantPrice($variantId, $salePrice);

        if ($updated) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    }
}
