<?php
session_start();
require_once __DIR__ . '/../../../src/bootstrap.php';

use LVTN\OrderCancellation;
use LVTN\User;

// Xác thực vai trò
$user = new User($PDO);
$currentUser = $user->getUserById($_SESSION['user_id']);
$role = $currentUser->role;

$cancellation = new OrderCancellation($PDO);
// Lấy order_id từ URL
$orderId = $_GET['order_id'] ?? null;
if (!$orderId) {
    die('Thiếu mã đơn hàng.');
}

$returnRequest = $cancellation->getByOrderId($orderId);
$customer = $user->getUserById($returnRequest['customer_id']);

require_once __DIR__ . '/../../../src/partials/sidebar_admin.php';
?>

<div class="main-content">
    <div class=" py-4">
        <div class="card shadow border-0">
            <div class="card-header bg-danger text-white d-flex align-items-center justify-content-between">
                <h5 class="mb-0"><i class="bi bi-box-arrow-in-left me-2"></i>Chi Tiết Yêu Cầu Trả Hàng</h5>
            </div>
            <div class="card-body px-4 py-3">
                <?php if (!$returnRequest): ?>
                    <div class="alert alert-warning">Không tìm thấy yêu cầu trả hàng cho đơn này.</div>
                <?php else: ?>
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3">
                            <strong class="text-muted">Mã Đơn:</strong><br>
                            <a href="/lvtn/public/admin/order_detail.php?id=<?= $returnRequest['order_id'] ?>" class="text-primary fw-semibold">
                                <?= htmlspecialchars($returnRequest['order_id']) ?>
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-muted">Khách Hàng:</strong><br>
                            <?= htmlspecialchars($customer->username) ?>(<?= htmlspecialchars($returnRequest['customer_id'])  ?> )
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-muted">Tổng tiền:</strong><br>
                            <span class="text-danger fw-bold"><?= number_format($returnRequest['total_price'], 0, ',', '.') ?> đ</span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong class="text-muted">Ngày yêu cầu trả hàng:</strong><br>
                            <?= date('d/m/Y H:i', strtotime($returnRequest['created_at'])) ?>
                        </div>
                        <div class="col-md-12 mb-3">
                            <strong class="text-muted">Lý Do:</strong>
                            <div class="border rounded bg-light p-2">
                                <?= nl2br(htmlspecialchars($returnRequest['reason'])) ?>
                            </div>
                        </div>
                        <div class="col-md-12 mb-4">
                            <strong class="text-muted">Ảnh minh chứng:</strong><br>
                            <?php if ($returnRequest['image_path']): ?>
                                <img src="/lvtn/public/uploads/cancellations/<?= htmlspecialchars($returnRequest['image_path']) ?>" class="img-fluid rounded shadow-sm border" style="max-width: 250px;">
                            <?php else: ?>
                                <span class="text-muted">Không có ảnh</span>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-12">
                            <strong class="text-muted">Trạng Thái:</strong><br>
                            <?php if ($returnRequest['cancel_status'] === 'Chờ xử lý' && $role !== 'customer'): ?>
                                <div class="d-flex gap-3 mt-2">
                                    <button class="btn btn-success handle-cancel-btn" data-id="<?= $returnRequest['order_id'] ?>" data-action="approve">
                                        ✅ Duyệt
                                    </button>
                                    <button class="btn btn-danger handle-cancel-btn" data-id="<?= $returnRequest['order_id'] ?>" data-action="reject">
                                        ❌ Từ chối
                                    </button>
                                </div>
                            <?php else: ?>
                                <span class="badge px-3 py-2 bg-<?= $returnRequest['cancel_status'] === 'Đã duyệt' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($returnRequest['cancel_status']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>


<!-- Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>


<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<script>
    $(document).ready(function() {
        $('#cancellationTable').DataTable({
            "language": {
                "search": "Tìm kiếm:",
                "lengthMenu": "Hiển thị _MENU_ dòng",
                "info": "Hiển thị _START_ đến _END_ của _TOTAL_ dòng",
                "paginate": {
                    "first": "Đầu",
                    "last": "Cuối",
                    "next": "Sau",
                    "previous": "Trước"
                },
                "emptyTable": "Không có dữ liệu",
                "infoEmpty": "Không có dữ liệu để hiển thị"
            }
        });
    });

    $('.handle-cancel-btn').click(function() {
        const btn = $(this);
        const orderId = btn.data('id');
        const action = btn.data('action');

        if (!confirm(`Bạn có chắc muốn ${action === 'approve' ? 'duyệt' : 'từ chối'} đơn hàng này không?`)) {
            return;
        }

        btn.prop('disabled', true);

        $.post('handle_cancellation.php', {
            id: orderId,
            action: action
        }, function(response) {
            if (response.success) {
                alert('Xử lý thành công!');
                // Reload lại trang hoặc cập nhật trạng thái hiển thị
                location.reload();
            } else {
                alert('Lỗi: ' + response.message);
                btn.prop('disabled', false);
            }
        }, 'json').fail(function() {
            alert('Lỗi kết nối!');
            btn.prop('disabled', false);
        });
    });
</script>