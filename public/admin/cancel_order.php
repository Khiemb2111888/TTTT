<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Order;
use LVTN\OrderItem;
use LVTN\ProductVariant;

header('Content-Type: application/json'); // Trả kết quả JSON

$orderModel   = new Order($PDO);
$orderItem    = new OrderItem($PDO);
$variantModel = new ProductVariant($PDO);

$orderId = $_POST['order_id'] ?? null;

if (!$orderId) {
    echo json_encode(['success' => false, 'message' => 'Thiếu mã đơn hàng.']);
    exit;
}

try {
    // 1. Lấy các sản phẩm trong đơn hàng
    $items = $orderItem->getOrderItemsByOrderId($orderId);

    // 2. Cộng lại kho
    foreach ($items as $item) {
        $variantModel->updateStock($item->variant_id, $item->quantity);
    }

    // 3. Đánh dấu đơn là "Đã hủy"
    $orderModel->updateStatus($orderId, 'Đã hủy');

    echo json_encode(['success' => true, 'message' => 'Hủy đơn hàng thành công.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Có lỗi xảy ra: ' . $e->getMessage()]);
}
