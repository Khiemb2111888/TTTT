<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Discount;
use LVTN\User;

$user = new User($PDO);
$discount = new Discount($PDO);
$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;
// Xử lý khi admin nhập mã khuyến mãi và sản phẩm ID
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_discount'])) {
    $discount_id = strtoupper(trim($_POST['discount_id']));
    $productId = $_POST['product_id'];

    // Kiểm tra xem mã khuyến mãi có tồn tại không
    $discountData = $discount->exists($discount_id);
    if (!$discountData) {
        $_SESSION['error_message'] = "Mã khuyến mãi không tồn tại!";
    } else {
        // Gán sản phẩm vào mã khuyến mãi
        if ($discount->assignToProduct($discount_id, $productId)) {
            $_SESSION['success_message'] = "Mã khuyến mãi đã được gán cho sản phẩm thành công!";
        } else {
            $_SESSION['error_message'] = "Lỗi khi gán mã khuyến mãi!";
        }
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
            <h5>Áp Dụng Mã Khuyến Mãi</h5>
        </div>
        <div class="card-body">
            <form method="post">
                <!-- Nhập mã khuyến mãi -->
                <div class="form-group">
                    <label>Nhập Mã Khuyến Mãi</label>
                    <input type="text" name="discount_id" class="form-control" required placeholder="Nhập mã khuyến mãi">
                </div>

                <!-- Nhập ID sản phẩm -->
                <div class="form-group">
                    <label>Nhập ID Sản Phẩm</label>
                    <input type="text" name="product_id" class="form-control" required placeholder="Nhập ID sản phẩm">
                </div>

                <button type="submit" name="apply_discount" class="btn btn-success">Áp Dụng</button>
                <a href="manage_discounts.php" class="btn btn-secondary">Hủy</a>
            </form>
        </div>
    </div>
</div>

</body>

</html>