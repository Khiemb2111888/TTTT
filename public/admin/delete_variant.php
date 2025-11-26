<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\ProductVariant;


$variantId = $_GET['id'];
$variant = new ProductVariant($PDO);

// Lấy thông tin biến thể hiện tại để biết product_id trước khi xóa
$current = $variant->getVariantById($variantId);


$product_id = $current->product_id; // Lưu lại product_id để redirect

if ($variant->deleteVariant($variantId)) {
    $variant->updateStock($variantId, -$current->quantity_in_stock);
    $_SESSION['success'] = "Xoá biến thể thành công.";
} else {
    $_SESSION['error'] = "Xoá biến thể thất bại hoặc không tồn tại.";
}

header("Location: product_detail.php?id=" . $product_id);
exit();
