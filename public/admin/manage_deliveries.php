<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php'; // Tải kết nối CSDL

use LVTN\Shipping; // Sử dụng lớp Ordershipping
use LVTN\User;
use LVTN\Staff;
// Khởi tạo đối tượng Ordershipping
$orderShipping = new Shipping($PDO);
$user = new User($PDO);
$users = $user->getUserById($_SESSION['user_id']);
$staff = new Staff($PDO);
$role = $users->role;
$userId = $users->user_id;


$shippings = $orderShipping->getAll(); // Trả về mảng các mảng

$statusList = ['Đang vận chuyển', 'Đã giao'];
$statusFilter = $_GET['shipping_status'] ?? '';

if (!empty($statusFilter) && in_array($statusFilter, $statusList)) {
    $shippings = array_filter($shippings, function ($order) use ($statusFilter) {
        return isset($order['shipping_status']) && $order['shipping_status'] === $statusFilter;
    });
}

require_once __DIR__ . '/../../src/partials/sidebar_admin.php'; // Tải sidebar admin
?>

<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex">
            <h5 class="m-auto" style="width:350px">Quản Lý Đơn Giao Hàng</h5>
            <div class="container d-flex justify-content-end ">
                <form id="filterForm" class="d-flex gap-2 align-items-center" method="GET">
                    <label for="filter_status" class="form-label mb-0">Lọc theo trạng thái:</label>
                    <select name="shipping_status" id="filter_status" class="form-select w-auto" onchange="this.form.submit()">
                        <option value="" <?= empty($_GET['shipping_status']) ? 'selected' : '' ?>>Tất cả</option>
                        <?php foreach ($statusList as $status): ?>
                            <option value="<?= $status ?>" <?= (isset($_GET['shipping_status']) && $_GET['shipping_status'] === $status) ? 'selected' : '' ?>>
                                <?= $status ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>
        <div class="cart-body p-4">
            <table id="orderTable" class="table table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>Mã Đơn Hàng</th>
                        <th>Nhân Viên Giao Hàng</th>
                        <th>Trạng Thái</th>
                        <th>Trạng Thái Thanh Toán</th>
                        <th>Thời Gian nhận </th>
                        <th>Thời Gian Giao</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($shippings as $shipping):
                        $username =  $shipping['staff_id'] ? $shipping['staff_id'] : 'Không có thông tin';

                    ?>

                        <tr style="font-size:15px;">
                            <td><a href="order_detail.php?id=<?= $shipping['order_id'] ?>"><?= htmlspecialchars($shipping['order_id']) ?></a></td>
                            <td><?= htmlspecialchars($username) ?></td>
                            <td>
                                <span class="badge p-2
                        <?php
                        // Hiển thị trạng thái giao hàng với màu sắc tương ứng
                        if ($shipping['shipping_status'] == 'Đang vận chuyển') {
                            echo 'badge-warning'; // Chờ

                        } else {
                            echo 'badge-success'; // Trạng thái không xác định
                        }
                        ?>
                ">
                                    <?= htmlspecialchars($shipping['shipping_status']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge 
        <?= $shipping['payment_status'] === 'Đã Thanh Toán' ? 'badge-success' : 'badge-secondary' ?>">
                                    <?= htmlspecialchars($shipping['payment_status'] ?? 'Chưa rõ') ?>
                                </span>
                            </td>

                            <td data-order="<?= strtotime($shipping['created_at']) ?>">
                                <?= htmlspecialchars($shipping['created_at']) ?>
                            </td>

                            <td><?= htmlspecialchars($shipping['updated_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>

<script>
    $(document).ready(function() {
        $('#orderTable').DataTable({
            "order": [
                [4, "desc"]
            ], // 👉 sắp xếp theo cột thời gian nhận (created_at)
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.21/i18n/Vietnamese.json"
            },
            "paging": true,
            "searching": true,
            "ordering": true,
            "lengthMenu": [10, 25, 50, 100],
        });
    });
</script>


</body>

</html>