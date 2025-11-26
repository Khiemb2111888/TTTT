<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Order;
use LVTN\OrderItem;
use LVTN\User;
use LVTN\OrderCancellation;

// Khởi tạo các đối tượng
$order = new Order($PDO);
$orderItem = new OrderItem($PDO);
$user = new User($PDO);
$cancellation = new OrderCancellation($PDO);

$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;
// Lấy danh sách đơn hàng
$orders = $order->getAllOrders();
$statusList = ['Đã đặt', 'Đã xác nhận', 'Đang vận chuyển', 'Đã giao', 'Đã hủy'];
$month = $_GET['month'] ?? '';
$year = $_GET['year'] ?? '';
$statusFilter = $_GET['status'] ?? '';

if (!empty($month) || !empty($year)) {
    $orders = array_filter($orders, function ($ord) use ($month, $year) {
        $orderDate = new DateTime($ord->created_at); // Giả sử cột ngày tạo là created_at
        $matchMonth = empty($month) || $orderDate->format('m') == str_pad($month, 2, '0', STR_PAD_LEFT);
        $matchYear = empty($year) || $orderDate->format('Y') == $year;
        return $matchMonth && $matchYear;
    });
}
if (!empty($statusFilter) && in_array($statusFilter, $statusList)) {
    $orders = array_filter($orders, function ($order) use ($statusFilter) {
        return $order->status === $statusFilter;
    });
}


require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<!-- Nội dung chính -->
<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex">
            <h5 class="m-auto" style="width:250px">Quản Lý Đơn Hàng</h5>
            <div class="container d-flex justify-content-end ">
                <form id="filterForm" class="d-flex gap-2 align-items-center" method="GET">
                    <label for="filter_status" class="form-label mb-0">Lọc theo trạng thái:</label>
                    <select name="status" id="filter_status" class="form-select w-auto" onchange="this.form.submit()">
                        <option value="" <?= empty($_GET['status']) ? 'selected' : '' ?>>Tất cả</option>
                        <?php foreach ($statusList as $status): ?>
                            <option value="<?= $status ?>" <?= (isset($_GET['status']) && $_GET['status'] === $status) ? 'selected' : '' ?>>
                                <?= $status ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>

        <div class="card-body">
            <table id="orderTable" class="table table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th class="col-id">Mã Đơn Hàng</th>
                        <th class="col-customer">Khách Hàng</th>
                        <th class="col-phone">Số Điện Thoại</th>
                        <th class="col-products">Địa chỉ giao hàng</th>
                        <th class="col-total">Tổng Tiền</th>
                        <th class="col-total">Trạng thái</th>
                        <th class="col-created">Ngày Tạo</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="8" class="text-center">Không có đơn hàng nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): ?>
                            <tr style="font-size:15px;">
                                <td><a href="order_detail.php?id=<?= $ord->order_id ?>"><?= htmlspecialchars($ord->order_id) ?></a></td>

                                <td><?= htmlspecialchars($ord->customer_name) ?></td>
                                <td><?= htmlspecialchars($ord->customer_phone) ?></td>
                                <td><?= htmlspecialchars($ord->shipping_address) ?></td>

                                <td><?= number_format($ord->total_price, 0, ',', '.') ?> VND</td>
                                <td class="align-middle text-center">
                                    <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap">
                                        <?php if ($ord->status === 'Đã đặt'): ?>
                                            <!-- Nút Chấp nhận -->
                                            <button
                                                class="btn btn-outline-success btn-sm d-flex align-items-center gap-1 approve-order"
                                                data-order-id="<?= $ord->order_id ?>"
                                                data-bs-toggle="tooltip" data-bs-placement="top"
                                                title="Chấp nhận đơn">
                                                <i class="bi bi-check-circle"></i>
                                            </button>

                                            <!-- Nút Từ chối -->
                                            <button
                                                class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1 cancel-order"
                                                data-order-id="<?= $ord->order_id ?>"
                                                data-bs-toggle="tooltip" data-bs-placement="top"
                                                title="Từ chối đơn">
                                                <i class="bi bi-x-circle"></i>
                                            </button>

                                        <?php elseif ($ord->status === 'Đã giao'): ?>
                                            <?php $returnRequest = $cancellation->getByOrderId($ord->order_id); ?>
                                            <?php if ($returnRequest): ?>
                                                <a href="statistics/cancellations_detail.php?order_id=<?= $ord->order_id ?>"
                                                    class="btn btn-outline-warning btn-sm d-flex align-items-center gap-1"
                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                    title="Xem yêu cầu trả hàng">
                                                    <i class="bi bi-box-arrow-in-left"></i> Trả hàng
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-primary px-3 py-1 rounded-pill">
                                                    <?= htmlspecialchars($ord->status) ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge px-3 py-1 rounded-pill 
                <?= $ord->status === 'Đã xác nhận' ? 'bg-success' : ($ord->status === 'Đã hủy' ? 'bg-danger' : 'bg-secondary') ?>">
                                                <?= htmlspecialchars($ord->status) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>





                                <td data-order="<?= htmlspecialchars($ord->created_at) ?>">
                                    <?= htmlspecialchars(date("d-m-Y h:i:s", strtotime($ord->created_at))) ?>
                                </td>


                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>

<script>
    $(document).ready(function() {
        $('#orderTable').DataTable({
            "order": [
                [6, "desc"]
            ] // Cột thứ 7 (chỉ số 6) là "Ngày tạo", sắp giảm dần
        });

    });
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    tooltipTriggerList.forEach(function(tooltipTriggerEl) {
        new bootstrap.Tooltip(tooltipTriggerEl)
    });
</script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Chấp nhận đơn
        document.querySelectorAll(".approve-order").forEach(btn => {
            btn.addEventListener("click", function() {
                const orderId = this.getAttribute("data-order-id");
                if (!confirm("Xác nhận chấp nhận đơn hàng?")) return;

                const row = this.closest("tr"); // Lấy hàng chứa nút này

                fetch("approve_order.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: "order_id=" + encodeURIComponent(orderId)
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {


                            // Cập nhật cột trạng thái
                            const statusCell = row.querySelector("td:nth-child(6)");
                            statusCell.innerHTML = `<span class="badge bg-success px-3 py-1 rounded-pill">Đã xác nhận</span>`;
                        } else {
                            alert(data.message || "Lỗi xử lý!");
                        }
                    })
                    .catch(err => console.error(err));
            });
        });

        // Từ chối đơn
        document.querySelectorAll(".cancel-order").forEach(btn => {
            btn.addEventListener("click", function() {
                const orderId = this.getAttribute("data-order-id");
                if (!confirm("Bạn có chắc muốn hủy đơn này?")) return;

                const row = this.closest("tr");

                fetch("cancel_order.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded"
                        },
                        body: "order_id=" + encodeURIComponent(orderId)
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {

                            const statusCell = row.querySelector("td:nth-child(6)");
                            statusCell.innerHTML = `<span class="badge bg-danger px-3 py-1 rounded-pill">Đã hủy</span>`;
                        } else {
                            alert(data.message || "Lỗi xử lý!");
                        }
                    })
                    .catch(err => console.error(err));
            });
        });
    });
</script>

</body>

</html>