<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Discount;
use LVTN\User;

$user = new User($PDO);
$discount = new Discount($PDO);

$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $discount_name = $_POST['discount_name'];
    $discount_type = $_POST['discount_type'];
    $discount_value = $_POST['discount_value'];
    $apply_scope = $_POST['apply_scope'];
    $start_date = $_POST['start_date'] ?: null;
    $end_date = $_POST['end_date'] ?: null;
    $order_minimum = $_POST['order_minimum'] ?: 0;

    try {
        $discount->create($discount_name, $discount_type, $discount_value, $start_date, $end_date, $order_minimum, $apply_scope);

        // ✅ Redirect sau khi tạo thành công
        header("Location: manage_discounts.php");
        exit();
    } catch (Exception $e) {
        $error = "Lỗi: " . $e->getMessage();
    }
}

require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<!-- Nội dung chính -->
<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <h5>Thêm Chương Trình Khuyến Mãi</h5>
        </div>
        <div class="card-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>
            <form id="discountForm" method="post">
                <div class="form-group">
                    <label class="form-label">Tên khuyến mãi</label>
                    <input type="text" name="discount_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Loại khuyến mãi</label>
                    <select name="discount_type" class="form-select" required>
                        <option value="percentage">Phần trăm (%)</option>
                        <option value="fixed">Cố định (VNĐ)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Giá trị khuyến mãi</label>
                    <input type="number" step="1" min='0' name="discount_value" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Ngày bắt đầu</label>
                    <input type="datetime-local" name="start_date" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Ngày kết thúc</label>
                    <input type="datetime-local" name="end_date" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label">Đơn hàng tối thiểu áp dụng</label>
                    <input type="number" step="1" name="order_minimum" min='0' class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Áp dụng cho:</label>
                    <select name="apply_scope" class="form-select">
                        <option value="all">Tất cả</option>
                        <option value="product">Theo sản phẩm</option>
                        <option value="customer">Theo khách hàng</option>
                    </select>
                </div>
                <button type="submit" name="add_discount" class="btn btn-success"><i class="fas fa-save"></i> Lưu Khuyến Mãi</button>
                <a href="manage_discounts.php" class="btn btn-secondary">Hủy</a>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>

<script>
    // Kiểm tra ngày kết thúc phải lớn hơn ngày bắt đầu
    $('#discountForm').submit(function(event) {
        var startDate = new Date($('input[name="start_date"]').val());
        var endDate = new Date($('input[name="end_date"]').val());

        if (endDate <= startDate) {
            alert("Ngày kết thúc phải lớn hơn ngày bắt đầu.");
            event.preventDefault(); // Ngừng gửi form nếu điều kiện không đúng
        }
    });
</script>

</body>

</html>