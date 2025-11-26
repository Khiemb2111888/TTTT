<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Discount;
use LVTN\User;

$user = new User($PDO);
$discount = new Discount($PDO);
$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;
// Kiểm tra nếu có ID khuyến mãi trong URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "Không tìm thấy khuyến mãi.";
    header("Location: manage_discounts.php");
    exit();
}

$discountId = $_GET['id'];
$promoData = $discount->getDiscountById($discountId);

if (!$promoData) {
    $_SESSION['error_message'] = "Khuyến mãi không tồn tại.";
    header("Location: manage_discounts.php");
    exit();
}

// Xử lý khi form được submit để cập nhật khuyến mãi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_discount'])) {
    $discount_name = $_POST['discount_name'];
    $order_minimum = $_POST['order_minimum'];
    $discountType = $_POST['discount_type'];
    $discountValue = $_POST['discount_value'];
    $startDate = $_POST['start_date'];
    $endDate = $_POST['end_date'];
    $apply_scope = $_POST['apply_scope'];

    if ($discount->update($discountId, $discount_name, $discountType, $discountValue, $apply_scope, $startDate, $endDate, $order_minimum)) {
        $_SESSION['success_message'] = "Cập nhật khuyến mãi thành công!";
    } else {
        $_SESSION['error_message'] = "Có lỗi xảy ra, vui lòng thử lại.";
    }

    header("Location: manage_discounts.php");
    exit();
}

require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<!-- Nội dung chính -->
<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-primary text-white">
            <h5>Chỉnh Sửa Khuyến Mãi</h5>
        </div>
        <div class="card-body">
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger"><?= $_SESSION['error_message'];
                                                unset($_SESSION['error_message']); ?></div>
            <?php endif; ?>

            <form id="discountForm" method="post">
                <div class="form-group">
                    <label>Tên chương trình</label>
                    <input type="text" name="discount_name" class="form-control" value="<?= htmlspecialchars($promoData->discount_name) ?>" required>
                </div>

                <div class="form-group">
                    <label>Loại giảm giá</label>
                    <select name="discount_type" class="form-select" required>
                        <option value="percentage" <?= ($promoData->discount_type === "percent") ? "selected" : "" ?>>Phần trăm (%)</option>
                        <option value="fixed" <?= ($promoData->discount_type === "fixed") ? "selected" : "" ?>>Số tiền cố định (VND)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Giá trị giảm giá</label>
                    <input type="number" name="discount_value" class="form-control" min="1" value="<?= htmlspecialchars($promoData->discount_value) ?>" required>
                </div>

                <div class="form-group">
                    <label>Ngày bắt đầu</label>
                    <input type="datetime-local" name="start_date" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($promoData->start_date)) ?>" required>
                </div>

                <div class="form-group">
                    <label>Ngày kết thúc</label>
                    <input type="datetime-local" name="end_date" class="form-control" value="<?= date('Y-m-d\TH:i', strtotime($promoData->end_date)) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Đơn hàng tối thiểu áp dụng</label>
                    <input type="number" step="1" name="order_minimum" min='0' class="form-control" value="<?= htmlspecialchars($promoData->order_minimum) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Áp dụng cho:</label>
                    <select name="apply_scope" class="form-select">
                        <option value="all" <?= ($promoData->apply_scope === "all") ? "selected" : "" ?>>Tất cả</option>
                        <option value="product" <?= ($promoData->apply_scope === "product") ? "selected" : "" ?>>Sản phẩm</option>
                        <option value="customer" <?= ($promoData->apply_scope === "customer") ? "selected" : "" ?>>Khách hàng</option>
                    </select>
                </div>
                <button type="submit" name="update_discount" class="btn btn-success"><i class="fas fa-save"></i> Cập Nhật</button>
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