<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Product;

// Kiểm tra nếu ID sản phẩm được truyền qua URL
if (!isset($_GET['id'])) {
    header("Location: /lvtn/public/admin/reception_staff.php?message=ID sản phẩm không hợp lệ");
    exit();
}

$productId = $_GET['id'];
$product = new Product($PDO);

// Xóa sản phẩm
if ($product->deleteProduct($productId)) {
    // Chuyển hướng về trang quản lý sản phẩm với thông báo thành công
    header("Location: /lvtn/public/admin/reception_staff.php?message=Sản phẩm đã được xóa thành công");
} else {
    // Chuyển hướng về trang quản lý sản phẩm với thông báo thất bại
    header("Location: /lvtn/public/admin/reception_staff.php?message=Có lỗi xảy ra khi xóa sản phẩm");
}
exit();
