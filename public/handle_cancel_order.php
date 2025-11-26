<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\OrderCancellation;

$order = new OrderCancellation($PDO);
$customerId = $_SESSION['customer_id'] ?? null;

$order_id = $_POST['order_id'] ?? null;
$reason = $_POST['cancel_reason'] ?? '';
$total_price = $_POST['total_price'] ?? '';
$image_path = null;
// print_r($_POST);
// exit;
if (!$order_id || !$reason) {
    $_SESSION['error'] = 'Vui lòng nhập lý do hủy đơn.';
    header("Location: order_list.php");
    exit;
}

// Xử lý ảnh upload
if (!empty($_FILES['cancel_image']['name'])) {
    $target_dir = __DIR__ . "/uploads/cancellations/";
    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    // Lấy phần mở rộng của ảnh (.jpg, .png, ...)
    $ext = pathinfo($_FILES['cancel_image']['name'], PATHINFO_EXTENSION);

    // Tạo tên file ngẫu nhiên
    $filename =  uniqid() . '.' . $ext;
    $target_file = $target_dir . $filename;

    if (move_uploaded_file($_FILES['cancel_image']['tmp_name'], $target_file)) {
        $image_path =  $filename;
    }
}

$order->add($order_id, $customerId, $reason, $total_price, $image_path);

$_SESSION['success'] = 'Yêu cầu hủy đơn đã được gửi. Vui lòng chờ quản trị viên duyệt.';
header("Location: order_list.php");
exit;
