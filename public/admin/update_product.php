<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Product;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = $_POST['product_id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = $_POST['category_id'] ?? null;

    // Kiểm tra dữ liệu đầu vào
    if (!$productId || !$name || !$description || !$categoryId) {
        $_SESSION['error'] = "Vui lòng điền đầy đủ thông tin.";
        header("Location: manage_product.php");
        exit;
    }

    try {
        $product = new Product($PDO);

        $product->updateProduct($productId, $name, $description, $categoryId);

        $_SESSION['success'] = "Cập nhật sản phẩm thành công.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Lỗi khi cập nhật sản phẩm: " . $e->getMessage();
    }
}

// Quay về trang quản lý sản phẩm
header("Location: reception_staff.php");
exit;
