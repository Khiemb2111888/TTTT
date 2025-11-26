<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Order;
use LVTN\OrderItem;
use LVTN\User;
// Lấy order_id từ URL
$orderId = $_GET['order_id'] ?? null;

if (!$orderId) {
    echo "Đơn hàng không hợp lệ.";
    exit;
}

// Lấy thông tin đơn hàng từ CSDL
$order = new Order($PDO);
$orderInfo = $order->getOrderById($orderId);

if (!$orderInfo) {
    echo "Không tìm thấy thông tin đơn hàng.";
    exit;
}

// Lấy thông tin chi tiết đơn hàng
$orderItems = (new OrderItem($PDO))->getOrderItemsByOrderId($orderId);

// Lấy thông tin người dùng
$user = new User($PDO);
$userInfo = $user->getUserById($orderInfo->customer_id);

// Tiến hành hiển thị trang xác nhận đơn hàng
?>

<?php require_once __DIR__ . '/../src/partials/header.php'; ?>

<div class="container my-5">
    <h1 class="text-center">Xác nhận đơn hàng thành công</h1>

    <h3>Thông tin đơn hàng</h3>
    <table class="table table-bordered">
        <tr>
            <th>Họ và tên</th>
            <td><?= htmlspecialchars($userInfo->username) ?></td>
        </tr>
        <tr>
            <th>Số điện thoại</th>
            <td><?= htmlspecialchars($userInfo->phone) ?></td>
        </tr>
        <tr>
            <th>Địa chỉ giao hàng</th>
            <td><?= htmlspecialchars($orderInfo->shipping_address) ?></td>
        </tr>
        <tr>
            <th>Trạng thái đơn hàng</th>
            <td><?= htmlspecialchars($orderInfo->status) ?></td>
        </tr>
    </table>

    <h3>Thông tin sản phẩm trong đơn hàng</h3>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Số lượng</th>
                <th>Giá</th>
                <th>Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totalPrice = 0;
            foreach ($orderItems as $item):
                $totalPrice += $item->total_price;
            ?>
                <tr>
                    <td><?= htmlspecialchars($item->product_name) ?></td>
                    <td><?= $item->quantity ?></td>
                    <td><?= number_format($item->price, 0, ',', '.') ?> VND</td>
                    <td><?= number_format($item->total_price, 0, ',', '.') ?> VND</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>Tổng: <?= number_format($orderInfo->total_price, 0, ',', '.') ?> VND</h3>

    <p>Cảm ơn bạn đã mua hàng tại cửa hàng của chúng tôi. Đơn hàng của bạn đã được ghi nhận. Chúng tôi sẽ xử lý và giao hàng trong thời gian sớm nhất.</p>

    <a href="cart_view.php" class="btn btn-primary">Quay lại trang chủ</a>
</div>

<?php require_once __DIR__ . '/../src/partials/footer.php'; ?>