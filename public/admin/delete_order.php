<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Order;
use LVTN\OrderItem;

// Kiểm tra nếu có ID đơn hàng và yêu cầu là GET
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $orderId = $_GET['id'];
    // Tạo đối tượng Order và OrderItem
    $order = new Order($PDO);
    $orderItem = new OrderItem($PDO);


    try {
        // Bắt đầu một transaction
        $PDO->beginTransaction();

        // Xóa các sản phẩm thuộc đơn hàng này trước
        $orderItem->softDeleteOrderItemByOrderId($orderId);

        // Sau đó xóa đơn hàng
        if ($order->softDeleteOrderById($orderId)) {
            $_SESSION['success'] = "Đơn hàng đã được xóa thành công.";
        } else {
            throw new Exception("Có lỗi xảy ra khi xóa đơn hàng.");
        }

        // Commit transaction nếu mọi thứ thành công
        $PDO->commit();
    } catch (Exception $e) {
        // Rollback transaction nếu có lỗi
        $PDO->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }
}

// Chuyển hướng về trang quản lý đơn hàng
header("Location: manage_orders.php");
exit();
