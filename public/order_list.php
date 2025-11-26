<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Order;
use LVTN\OrderItem;
use LVTN\Review;
use LVTN\Product;
use LVTN\Payment;


$customerId = $_SESSION['customer_id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$customerId || !$userId) {
    header("Location: login.php");
    exit;
}

$order = new Order($PDO);
$orderItem = new OrderItem($PDO);
$review = new Review($PDO);
$product = new Product($PDO);
$payment = new Payment($PDO);

$userOrders = $order->getOrdersByUserId($customerId);
$statusList = ['Đã đặt', 'Đã xác nhận', 'Đang vận chuyển', 'Đã giao', 'Đã hủy'];

$statusFilter = $_GET['status'] ?? '';


if (!empty($statusFilter) && in_array($statusFilter, $statusList)) {
    $userOrders = array_filter($userOrders, function ($order) use ($statusFilter) {
        return $order->status === $statusFilter;
    });
}


// print_r($customerId);
// exit;
require_once __DIR__ . '/../src/partials/header.php';

?>

<div class="container d-flex justify-content-end my-3">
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


<div class="container mb-5">
    <?php if (!empty($_GET['vnpay']) && $_GET['vnpay'] === 'fail'): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($_GET['msg']) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (!empty($userOrders)): ?>
        <?php foreach ($userOrders as $orderDetails): ?>
            <?php $items = $orderItem->getOrderItemsByOrderId($orderDetails->order_id);
            $payStatus = $payment->getPaymentStatus($orderDetails->order_id);
            $payMethod = $payment->getPaymentMethodByOrderId($orderDetails->order_id); ?>

            <div class="order-card border rounded shadow-sm p-3 mb-4 bg-white mt-2">
                <div class="d-flex justify-content-between mb-2 text-primary">
                    <div><strong>Đơn hàng #<?= $orderDetails->order_id ?></strong></div>
                    <div><small><?= date('d/m/Y', strtotime($orderDetails->created_at)) ?></small></div>
                </div>

                <hr class="my-2">

                <?php foreach ($items as $item): ?>
                    <?php
                    $isDeleted = $item->deleted_at;
                    $productImage = $product->getProductImagesByColor($item->product_id, $item->color);
                    $hasReviewed = $review->hasReviewedOrder($userId, $orderDetails->order_id, $item->product_id);
                    $itemTotal = $item->price * $item->quantity;
                    ?>

                    <div class="d-flex align-items-center mb-2"
                        style="cursor: pointer;"
                        onclick="window.location.href='product_detail.php?id=<?= $item->product_id ?>'">
                        <img src="/lvtn/public/admin/uploads/product_variants/<?= $productImage->image ?? 'default.jpg' ?>"
                            class="img-thumbnail me-3" style="width: 60px; height: 60px; object-fit: cover;">
                        <div class="flex-grow-1">
                            <div><strong><?= htmlspecialchars($item->product_name) ?></strong></div>
                            <div class="text-muted">
                                <?= $item->color ?>, <?= $item->size ?> - SL: <?= $item->quantity ?>,
                                Giá: <?= number_format($itemTotal, 0, ',', '.') ?> VND
                            </div>
                        </div>
                        <?php if ($isDeleted != null): ?>
                            <span class="badge bg-secondary text-white" style="font-size: 12px;">Ngừng bán</span>
                        <?php else: ?>
                        <?php endif; ?>
                        <?php if ($orderDetails->status == 'Đã giao'): ?>
                            <?php if ($hasReviewed): ?>
                                <span class="btn btn-sm bg-secondary text-white disabled"
                                    style="cursor: default; pointer-events: auto;"
                                    onclick="event.stopPropagation();">
                                    Đã đánh giá
                                </span>
                            <?php else: ?>
                                <a href="review_product.php?order_id=<?= $orderDetails->order_id ?>&product_id=<?= $item->product_id ?>"
                                    class="btn btn-sm btn-outline-primary"
                                    onclick="event.stopPropagation();">
                                    Đánh giá
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>


                <hr class="my-2">

                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold text-danger">Tổng tiền: <?= number_format($orderDetails->total_price, 0, ',', '.') ?> VND</div>
                        <div>Trạng thái: <strong><?= $orderDetails->status ?></strong></div>
                        <div class="">Trạng Thái Thanh Toán: <strong><?= htmlspecialchars($payStatus) ?>
                                (<?= htmlspecialchars($payMethod) ?></strong>
                            )</div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">

                        <?php if (in_array($orderDetails->status, ['Đã đặt', 'Đã xác nhận'])): ?>
                            <?php if ($orderDetails->payment_method == 'COD' || $orderDetails->payment_status == "Chưa Thanh Toán"): ?>

                                <?php if ($orderDetails->payment_method == 'VNPay' && $orderDetails->payment_status == "Chưa Thanh Toán"): ?>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                            💳 Thanh toán
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="payment_gateway.php?order_id=<?= $orderDetails->order_id ?>">
                                                    Thanh toán ngay
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="change_payment_method.php?order_id=<?= $orderDetails->order_id ?>&method=COD"
                                                    onclick="return confirm('Bạn có chắc muốn đổi sang thanh toán khi nhận hàng (COD)?');">
                                                    Đổi sang COD
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                <?php endif; ?>


                                <!-- Hủy đơn -->
                                <a href="cancel_order.php?order_id=<?= $orderDetails->order_id ?>"
                                    class="btn btn-secondary btn-sm"
                                    onclick="return confirm('Bạn có chắc muốn hủy đơn hàng này?');"
                                    style="white-space: nowrap;">
                                    Hủy đơn
                                </a>

                            <?php else: ?>
                                <!-- Đã thanh toán: điều hướng xử lý hoàn tiền -->
                                <a href="refund_and_cancel.php?order_id=<?= $orderDetails->order_id ?>"
                                    class="btn btn-warning btn-sm"
                                    onclick="return confirm('Đơn hàng đã thanh toán. Tiến hành hoàn tiền và hủy đơn?');"
                                    style="white-space: nowrap;">
                                    Hoàn tiền & Hủy đơn
                                </a>
                            <?php endif; ?>
                        <?php elseif ($orderDetails->status == 'Đã giao'): ?>
                            <?php if ($orderDetails->cancel_status == 'Chờ xử lý'): ?>
                                <button class="btn btn-warning btn-sm" disabled>Chờ duyệt hủy</button>
                            <?php elseif ($orderDetails->cancel_status == 'Chấp nhận'): ?>
                                <button class="btn btn-danger btn-sm" disabled>Đã chấp nhận</button>
                            <?php elseif ($orderDetails->cancel_status == 'Từ chối'): ?>
                                <button class="btn btn-secondary btn-sm" disabled>Từ chối yêu cầu</button>
                            <?php else: ?>
                                <button class="btn btn-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#cancelModal"
                                    data-order-id="<?= $orderDetails->order_id ?>"
                                    data-total-price="<?= $orderDetails->total_price ?>">
                                    Yêu cầu trả hàng
                                </button>
                            <?php endif; ?>
                            <a href="delete_order_item.php?order_id=<?= $orderDetails->order_id ?>"
                                class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Bạn có chắc muốn xóa đơn hàng này?');">
                                Xóa đơn
                            </a>
                        <?php elseif ($orderDetails->status == 'Đang vận chuyển'): ?>
                            <button class="btn btn-secondary btn-sm" disabled>🚚 Đang vận chuyển</button>

                        <?php elseif ($orderDetails->status == 'Đã hủy'): ?>
                            <a href="delete_order_item.php?order_id=<?= $orderDetails->order_id ?>"
                                class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Bạn có chắc muốn xóa đơn hàng này?');">
                                Xóa đơn
                            </a>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-info">Bạn chưa có đơn hàng nào.</div>
    <?php endif; ?>


    <!-- Modal Hủy đơn hàng -->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form action="handle_cancel_order.php" method="POST" enctype="multipart/form-data" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelModalLabel">Yêu cầu trả hàng</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="order_id" id="modalOrderId">
                    <input type="hidden" name="total_price" id="modalTotalPrice">
                    <div class="mb-3">
                        <label for="cancel_reason" class="form-label">Lý do trả hàng</label>
                        <textarea name="cancel_reason" id="cancel_reason" class="form-control" rows="3" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="cancel_image" class="form-label">Ảnh minh chứng (tùy chọn)</label>
                        <input type="file" name="cancel_image" id="cancel_image" class="form-control">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-danger">Gửi yêu cầu hủy</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const cancelModal = document.getElementById('cancelModal');
            if (cancelModal) {
                cancelModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const orderId = button.getAttribute('data-order-id');
                    const totalPrice = button.getAttribute('data-total-price');

                    const modalOrderInput = cancelModal.querySelector('#modalOrderId');
                    const modalPriceInput = cancelModal.querySelector('#modalTotalPrice');

                    if (modalOrderInput) {
                        modalOrderInput.value = orderId;
                    }

                    if (modalPriceInput) {
                        modalPriceInput.value = totalPrice;
                    }
                });
            }
        });
    </script>


</div>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const statusSelect = document.getElementById("filter_status");

        // Khi người dùng chọn trạng thái, submit form ngay
        statusSelect.addEventListener("change", function() {
            this.form.submit();
        });
    });
</script>



<?php require_once __DIR__ . '/../src/partials/footer.php'; ?>