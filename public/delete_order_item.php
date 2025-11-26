<?php
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Order;

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$order = new Order($PDO);
$orderId = $_GET['order_id'] ?? null;

// Kiểm tra nếu `order_id` hợp lệ
if ($orderId) {
    if ($order->softDeleteOrderById($orderId)) {
        $_SESSION['success'] = "Đơn hàng đã được xóa.";
    } else {
        $_SESSION['error'] = "Có lỗi xảy ra khi xóa đơn hàng.";
    }
} else {
    $_SESSION['error'] = "ID đơn hàng không hợp lệ.";
}

header("Location: order_list.php");
exit();
