<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Order;
use LVTN\OrderItem;
use LVTN\User;
use LVTN\Shipping;
use LVTN\Payment;

// Kiểm tra xem có ID đơn hàng không
if (!isset($_GET['id'])) {
    header('Location: manage_orders.php'); // Trở về trang quản lý đơn hàng nếu không có ID
    exit();
}

$order_id = $_GET['id'];

// Khởi tạo các đối tượng
$order = new Order($PDO);
$orderItem = new OrderItem($PDO);
$user = new User($PDO);
$payment = new Payment($PDO);

$payStatus = $payment->getPaymentStatus($order_id);
$payMethod = $payment->getPaymentMethodByOrderId($order_id);
$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;
// Lấy thông tin đơn hàng
$orderDetails = $order->getOrderById($order_id);
if (!$orderDetails) {
    echo "Đơn hàng không tồn tại.";
    exit();
}
$shipper = null;
if ($orderDetails->status === 'Đã giao') {
    $shipping = new Shipping($PDO);
    $shipper = $shipping->getShipperInfoByOrderId($order_id);
}

// Lấy thông tin người dùng từ bảng orders
$userDetails = $user->getUserById($orderDetails->customer_id);

// Lấy các sản phẩm trong đơn hàng
$orderItems = $orderItem->getOrderItemsByOrderId($order_id);

require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<!-- Nội dung chi tiết đơn hàng -->
<div class="main-content ">
    <div class="container-fluid pl-0">
        <div class="card mt-4">
            <div class="card-header bg-primary text-white">
                <h5 class="m-0">Chi Tiết Đơn Hàng #<?= htmlspecialchars($orderDetails->order_id) ?></h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="font-weight-bold">Thông Tin Khách Hàng:</h6>
                        <ul>
                            <li><strong>Tên khách hàng:</strong> <?= htmlspecialchars($userDetails->username) ?></li>
                            <li><strong>Số điện thoại:</strong> <?= htmlspecialchars($userDetails->phone) ?></li>
                            <li><strong>Email:</strong> <?= htmlspecialchars($userDetails->email) ?></li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6 class="font-weight-bold">Thông Tin Đơn Hàng:</h6>
                        <ul>
                            <li><strong>Trạng Thái Đơn Hàng:</strong> <?= htmlspecialchars($orderDetails->status) ?></li>
                            <li>
                                <strong>Trạng Thái Thanh Toán:</strong>
                                <?= htmlspecialchars($payStatus) ?>
                                (<?= htmlspecialchars($payMethod) ?>)
                            </li>
                            <li>
                                <strong>Ngày đặt hàng:</strong>
                                <?= htmlspecialchars(date("d", strtotime($orderDetails->created_at))) ?>/<?= htmlspecialchars(date("m", strtotime($orderDetails->created_at))) ?>/<?= htmlspecialchars(date("Y", strtotime($orderDetails->created_at))) ?>
                                - <?= htmlspecialchars(date("H", strtotime($orderDetails->created_at))) ?> giờ
                                <?= htmlspecialchars(date("i", strtotime($orderDetails->created_at))) ?> phút
                                <?= htmlspecialchars(date("s", strtotime($orderDetails->created_at))) ?> giây
                            </li>


                            <?php if ($orderDetails->status === 'Đã giao' && $shipper): ?>
                                <li><strong>Nhân viên giao hàng:</strong> <?= htmlspecialchars($shipper->username) ?> (<?= htmlspecialchars($shipper->staff_id) ?>)</li>
                                <li><strong>Ngày giao Đơn Hàng:</strong> <?= htmlspecialchars(date("d", strtotime($orderDetails->updated_at))) ?>/<?= htmlspecialchars(date("m", strtotime($orderDetails->updated_at))) ?>/<?= htmlspecialchars(date("Y", strtotime($orderDetails->updated_at))) ?>
                                    - <?= htmlspecialchars(date("H", strtotime($orderDetails->updated_at))) ?> giờ
                                    <?= htmlspecialchars(date("i", strtotime($orderDetails->updated_at))) ?> phút
                                    <?= htmlspecialchars(date("s", strtotime($orderDetails->updated_at))) ?> giây</li>

                            <?php endif; ?>

                        </ul>
                    </div>
                </div>

                <hr>

                <h6 class="font-weight-bold">Sản Phẩm Đặt Hàng:</h6>
                <table class="table table-striped table-bordered">
                    <thead class="thead-dark">
                        <tr>
                            <th>Tên Sản Phẩm</th>
                            <th>Số Lượng</th>
                            <th>Giá</th>
                            <th>Tổng Tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orderItems as $item): ?>
                            <tr>

                                <td>
                                    <div class="d-flex">

                                        <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($item->image ?? 'default.jpg') ?>"
                                            alt="<?= htmlspecialchars($item->product_name ?? 'Sản phẩm không xác định') ?>"
                                            class="img-thumbnail me-3" style="width: 70px; height: 70px; object-fit: cover;">
                                        <div class="product-details m-1">
                                            <h9><?= htmlspecialchars($item->product_name) ?></h9>
                                            <p class="text-muted mb-0" style="text-align:left;"><?= htmlspecialchars($item->color) ?>, <?= htmlspecialchars($item->size) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($item->quantity) ?></td>

                                <td><?= number_format($item->price, 0, ',', '.') ?> VND</td>
                                <td><?= number_format($item->total_price, 0, ',', '.') ?> VND</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="d-flex justify-content-between">
                    <div class="d-flex justify-content-between align-items-center h6">
                        <strong>Tổng Tiền:</strong>
                        <span class="text-danger fw-bold pl-1">
                            <?= number_format($orderDetails->total_price, 0, ',', '.') ?> VND
                        </span>
                    </div>


                    <a href="manage_orders.php" class="btn btn-secondary btn-sm">Quay lại</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
</body>

</html>