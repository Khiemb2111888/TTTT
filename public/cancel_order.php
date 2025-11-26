<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Order;
use LVTN\Payment;
use LVTN\OrderItem;

// Kiểm tra nếu người dùng đã đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$orderId = $_GET['order_id'] ?? null;

if (!$orderId) {
    die("⚠️ Không tìm thấy đơn hàng!");
}

$order = new Order($PDO);
$payment = new Payment($PDO);
$orderItem = new OrderItem($PDO);

// Lấy chi tiết đơn hàng
$orderDetails = $order->getOrderById($orderId);


$items = $order->getOrderItems($orderId);

// Cập nhật sold_quantity cho từng sản phẩm
foreach ($items as $item) {
    $order->updateSoldQuantity($item->product_id, -$item->quantity);
}


// Bắt đầu giao dịch
try {
    // Bắt đầu một giao dịch
    $PDO->beginTransaction();

    // Xóa các sản phẩm trong bảng order_items
    $orderItem->deleteItemsByOrderId($orderId);

    // Xóa thông tin thanh toán liên quan trong bảng payments
    $payment->deletePaymentByOrderId($orderId);

    // Xóa đơn hàng khỏi bảng orders
    $order->deleteOrderById($orderId);

    // Cam kết giao dịch
    $PDO->commit();

    // Chuyển hướng về trang giỏ hàng hoặc thông báo thành công
    header("Location: order_list.php");
    exit;
} catch (Exception $e) {
    // Nếu có lỗi, hoàn tác giao dịch
    $PDO->rollBack();
    die("⚠️ Có lỗi khi hủy đơn hàng: " . $e->getMessage());
}
