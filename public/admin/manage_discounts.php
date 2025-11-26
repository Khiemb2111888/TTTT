<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Discount;
use LVTN\User;

$user = new User($PDO);
$discount = new Discount($PDO);


if (method_exists($discount, 'updateVoucherStatus')) {
    $discount->updateVoucherStatus();
}

$discounts = $discount->getAllDiscounts();

$userRole = $user->getUserById($_SESSION['user_id']);
$role = $userRole->role;

require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex align-items-center">
            <h5>Quản lý Khuyến Mãi</h5>
            <div class="ml-auto">
                <a href="add_discount.php" class="btn btn-light"><i class="fas fa-plus"></i> Thêm Khuyến Mãi</a>
                <a href="apply_discount.php" class="btn btn-light"><i class="fas fa-plus"></i> Gắn Khuyến Mãi</a>
            </div>
        </div>
        <div class="card-body">
            <table id="discountTable" class="table table-bordered table-hover">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>Loại KM</th>
                        <th>Giá Trị Giảm</th>
                        <th>Ngày Bắt Đầu</th>
                        <th>Ngày Kết Thúc</th>
                        <th>Đơn Tối Thiểu</th>
                        <th>Áp dụng cho</th>
                        <th>Trạng Thái</th>
                        <th>Hành Động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($discounts)): ?>
                        <tr>
                            <td colspan="10" class="text-center">Không có khuyến mãi nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($discounts as $promo): ?>
                            <tr style="font-size:15px;">
                                <td><?= htmlspecialchars($promo->discount_id) ?></td>
                                <td>
                                    <?php
                                    // Hiển thị dạng khuyến mãi: percentage / fixed
                                    echo htmlspecialchars(
                                        $promo->discount_type === 'percentage' ? 'Phần trăm' : 'Tiền mặt'
                                    );
                                    ?>
                                </td>
                                <td>
                                    <?= $promo->discount_type === 'percentage'
                                        ? htmlspecialchars($promo->discount_value) . '%'
                                        : number_format($promo->discount_value * 1000, 0, ',', '.') ?>
                                </td>

                                <td><?= htmlspecialchars($promo->start_date ?? '-') ?></td>
                                <td><?= htmlspecialchars($promo->end_date ?? '-') ?></td>
                                <td><?= number_format($promo->order_minimum * 1000 ?? 0, 0, ',', '.') ?> VND</td>
                                <td>
                                    <?php
                                    $scope = $promo->apply_scope ?? '-';
                                    echo match ($scope) {
                                        'all' => 'Tất cả',
                                        'product' => 'Sản phẩm',
                                        'customer' => 'Khách hàng',
                                        default => '-',
                                    };
                                    ?>
                                </td>

                                <td>
                                    <span class="badge <?= $promo->is_active ? 'text-success' : 'text-secondary' ?>">
                                        <?= $promo->is_active ? 'Hoạt động' : 'Không hoạt động' ?>
                                    </span>
                                </td>
                                <td>
                                    <!-- <a href="edit_discount.php?id=<?= urlencode($promo->discount_id) ?>" class="btn btn-warning btn-sm" title="Sửa">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete_discount.php?id=<?= urlencode($promo->discount_id) ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Bạn có chắc muốn xóa khuyến mãi này?');"
                                        title="Xóa">
                                        <i class="fas fa-trash"></i>
                                    </a> -->
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- JS thư viện -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
<script>
    $(document).ready(function() {
        $('#discountTable').DataTable({
            "order": [
                [0, "desc"]
            ], // Sắp xếp theo ID giảm dần
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.21/i18n/Vietnamese.json"
            }
        });
    });
</script>