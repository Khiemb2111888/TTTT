<?php
session_start();
require_once __DIR__ . '/../../../src/bootstrap.php';

use LVTN\OrderCancellation;
use LVTN\User;
use LVTN\Order;
use LVTN\OrderItem;
use LVTN\ProductVariant;

header('Content-Type: application/json');

$order = new Order($PDO);
$orderItem = new OrderItem($PDO);
$variantModel = new ProductVariant($PDO);

// Kiểm tra dữ liệu
if (!isset($_POST['action'], $_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Thiếu dữ liệu']);
    exit;
}

$action = $_POST['action'];
$order_id = $_POST['id'];

$user = new User($PDO);
$currentUser = $user->getUserById($_SESSION['user_id'] ?? 0);

if (!$currentUser || $currentUser->role === 'customer') {
    echo json_encode(['success' => false, 'message' => 'Không có quyền']);
    exit;
}

$cancellation = new OrderCancellation($PDO);

// Xử lý hủy
if ($action === 'approve') {
    $success = $cancellation->approve($order_id);

    if ($success) {
        // Lấy danh sách sản phẩm trong đơn hàng
        $items = $order->getOrderItems($order_id); // Cần chắc chắn hàm này trả đúng
        $order->updateStatus($order_id, "Đã hủy");
        foreach ($items as $item) {
            // Giảm số lượng đã bán
            $order->updateSoldQuantity($item->product_id, -$item->quantity);

            // Cộng lại vào tồn kho
            $variantModel->updateStock($item->variant_id, $item->quantity);
        }
    }
} elseif ($action === 'reject') {
    $success = $cancellation->reject($order_id);
} else {
    echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);
    exit;
}

if ($success) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Xử lý thất bại']);
}
