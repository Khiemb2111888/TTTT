<?php
session_start();
require_once __DIR__ . '/../../../src/bootstrap.php';

use LVTN\Order;
use LVTN\User;

$user = new User($PDO);
$role = $user->getUserById($_SESSION['user_id'])->role;
$order = new Order($PDO);

$date = $_POST['date'] ?? $_GET['date'] ?? null;
$month = $_POST['month'] ?? $_GET['month'] ?? null;
$year = $_POST['year'] ?? $_GET['year'] ?? null;

if ($date) {
    $orders = $order->getOrdersByDate($date);
} elseif ($month && $year) {
    $orders = $order->getOrdersByMonth($month, $year);
} elseif ($year) {
    $orders = $order->getOrdersByYear($year);
} else {
    $orders = [];
}

require_once __DIR__ . '/../../../src/partials/sidebar_admin.php';
?>

<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-success text-white">
            <h5>Danh sách đơn hàng</h5>
        </div>
        <div class="card-body">
            <form method="POST" class="form-inline mb-4 align-items-end">
                <label class="mr-2">Ngày:</label>
                <input type="date" name="date" value="<?= htmlspecialchars($date ?? '') ?>" class="form-control mr-3">

                <label class="mr-2">Tháng:</label>
                <input type="number" name="month" min="1" max="12" value="<?= htmlspecialchars($month ?? '') ?>" class="form-control mr-3">

                <label class="mr-2">Năm:</label>
                <input type="number" name="year" value="<?= htmlspecialchars($year ?? '') ?>" class="form-control mr-3">

                <button type="submit" class="btn btn-primary mr-2">Lọc</button>

                <?php
                $backMonth = null;
                $backYear = null;

                if (!empty($date)) {
                    $timestamp = strtotime($date);
                    $backMonth = date('n', $timestamp);
                    $backYear = date('Y', $timestamp);
                } elseif (!empty($month) && !empty($year)) {
                    $backYear = $year;
                } elseif (!empty($year)) {
                    $backYear = $year;
                }
                ?>

                <?php if (!empty($backYear)): ?>
                    <a href="../statistics.php?<?= $backMonth ? "month=$backMonth&" : "" ?>year=<?= $backYear ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Quay lại
                    </a>
                <?php endif; ?>
            </form>

            <?php if (count($orders) > 0): ?>
                <table class="table table-bordered table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Mã Đơn</th>
                            <th>Khách Hàng</th>
                            <th>Số Điện Thoại</th>
                            <th>Địa Chỉ</th>
                            <th>Ngày Đặt</th>
                            <th>Trạng Thái</th>
                            <th>Tổng Tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $index => $ord): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><a href="order_detail.php?id=<?= $ord->order_id ?>"><?= htmlspecialchars($ord->order_id) ?></a></td>

                                <td><?= htmlspecialchars($ord->username) ?></td>
                                <td><?= htmlspecialchars($ord->phone) ?></td>
                                <td><?= htmlspecialchars($ord->shipping_address) ?></td>
                                <td><?= date('d/m/Y', strtotime($ord->created_at)) ?></td>
                                <td>
                                    <?php
                                    switch ($ord->status) {
                                        case 'Đã đặt':
                                            $badgeClass = 'bg-secondary';
                                            break;
                                        case 'Đã xác nhận':
                                            $badgeClass = 'bg-primary';
                                            break;
                                        case 'Đang vận chuyển':
                                            $badgeClass = 'bg-warning text-dark';
                                            break;
                                        case 'Đã giao':
                                            $badgeClass = 'bg-success';
                                            break;
                                        case 'Đã hủy':
                                            $badgeClass = 'bg-danger';
                                            break;
                                        default:
                                            $badgeClass = 'bg-info text-dark';
                                    }
                                    ?>
                                    <span class="badge <?= $badgeClass ?> p-2"><?= htmlspecialchars($ord->status) ?></span>
                                </td>

                                <td><?= number_format($ord->total_price, 0, ',', '.') ?> VNĐ</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-warning">Không có đơn hàng nào cho thời gian đã chọn.</div>
            <?php endif; ?>
        </div>
    </div>
</div>