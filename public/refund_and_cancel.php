<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Order;
use LVTN\Product;

$orders = new Order($PDO);
$product = new Product($PDO);

if (!isset($_GET['order_id'])) {
    die("Thiếu thông tin đơn hàng.");
}

$order_id = $_GET['order_id'];
$order = $orders->getOrderById($order_id);

if (!$order) {
    die("Đơn hàng không tồn tại.");
}

// Kiểm tra quyền người dùng
$current_user_id = $_SESSION['user_id'] ?? null;
if ($order->customer_id != $current_user_id) {
    die("Bạn không có quyền thao tác đơn hàng này.");
}

// Kiểm tra trạng thái đơn hàng
if ($order->payment_status !== 'Đã Thanh Toán') {
    die("Chỉ có thể hoàn tiền và hủy đơn với đơn hàng đã thanh toán.");
}

$refundSuccess = true; // Giả lập kết quả hoàn tiền

if ($refundSuccess) {
    // ✅ Lấy danh sách sản phẩm trong đơn
    $order_items = $orders->getOrderItems($order_id); // Bạn cần có hàm này trong class Order

    // ✅ Cộng lại số lượng vào kho
    foreach ($order_items as $item) {
        // Giả sử mỗi $item có: product_variant_id, quantity
        $order->updateSoldQuantity($item->product_id, -$item->quantity);
        $product->increaseStock($item->variant_id, $item->quantity);
    }

    // ✅ Cập nhật trạng thái đơn hàng
    $updated = $orders->updateStatus($order_id, 'Đã hủy');
    $_SESSION['success'] = "Đã hoàn tiền và hủy đơn hàng thành công.";
} else {
    $_SESSION['error'] = "Hoàn tiền thất bại. Vui lòng thử lại.";
}

header("Location: order_list.php");
exit();
