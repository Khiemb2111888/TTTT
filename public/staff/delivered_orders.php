<?php
include 'controller.php';
include 'navbar.php';
?>
<h2 class="text-center mb-4">Đơn Hàng Đã Giao</h2>

<?php if (count($ordersDelivered) > 0): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Mã Đơn Hàng</th>
                    <th>Khách Hàng</th>
                    <th>Địa Chỉ</th>
                    <th>Số Điện Thoại</th>
                    <th>Tổng Tiền</th>
                    <th>Ngày Giao</th>
                    <th>Trạng Thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordersDelivered as $order): $payMethod = $payment->getPaymentMethodByOrderId($order->order_id);; ?>
                    <tr>
                        <td><?= $order->order_id ?></td>
                        <td><?= htmlspecialchars($order->username) ?></td>
                        <td><?= htmlspecialchars($order->shipping_address) ?></td>
                        <td><?= htmlspecialchars($order->phone) ?></td>
                        <td>
                            <?php if ($payMethod === 'VNPay'): ?>
                                0 VNĐ
                            <?php else: ?>
                                <?= number_format($order->total_price, 0, ',', '.') ?> VNĐ
                            <?php endif; ?>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($order->updated_at)) ?></td>
                        <td><span class="badge bg-success"><?= htmlspecialchars($order->status) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">Hiện chưa có đơn hàng nào đã giao.</div>
<?php endif; ?>
</div>