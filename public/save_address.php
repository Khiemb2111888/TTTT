<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Customer;

// Kiểm tra nếu có dữ liệu gửi lên từ form modal
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newAddress = $_POST['new_address'];
    $newProvince = $_POST['new_province'];
    $newDistrict = $_POST['new_district'];
    $newWard = $_POST['new_ward'];

    // Lưu thông tin địa chỉ mới vào bảng customer
    $customer = new Customer($PDO);
    $customer->saveShippingAddress($_SESSION['user_id'], $newAddress, $newWard, $newDistrict, $newProvince);

    // Chuyển hướng về trang thanh toán sau khi lưu địa chỉ
    header("Location: checkout.php");
    exit();
}
