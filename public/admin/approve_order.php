<?php
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Order;

header('Content-Type: application/json'); // Trả JSON

$order = new Order($PDO);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $orderId = $_POST['order_id'];

    // Cập nhật trạng thái sang "Đã xác nhận"
    $updated = $order->updateStatus($orderId, 'Đã xác nhận');

    if ($updated) {
        // Lấy danh sách sản phẩm trong đơn hàng
        $items = $order->getOrderItems($orderId); // Giả sử có hàm này

        // Cập nhật sold_quantity cho từng sản phẩm
        foreach ($items as $item) {
            $order->updateSoldQuantity($item->product_id, $item->quantity);
        }

        echo json_encode(['success' => true, 'message' => 'Duyệt đơn hàng thành công.']);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Không thể duyệt đơn hàng.']);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Yêu cầu không hợp lệ.']);
