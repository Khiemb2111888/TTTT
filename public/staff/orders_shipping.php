<?php
include 'controller.php';
include 'navbar.php';

?>

<h2 class="text-center mb-4">Đơn Hàng Đang Vận Chuyển</h2>

<?php if (count($ordersInTransit) > 0): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Mã Đơn</th>
                    <th>Khách Hàng</th>
                    <th>Địa Chỉ</th>
                    <th>Điện Thoại</th>
                    <th>Thu hộ Shop</th>
                    <th>Trạng Thái</th>
                    <th>Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ordersInTransit as $order): ?>
                    <?php if ($order->shipping_status === 'Đang vận chuyển'):
                        $payStatus = $payment->getPaymentStatus($order->order_id);
                    ?>
                        <tr>
                            <td><?= $order->order_id ?></td>
                            <td><?= htmlspecialchars($order->username) ?></td>
                            <td><?= htmlspecialchars($order->shipping_address) ?></td>
                            <td><?= htmlspecialchars($order->phone) ?></td>
                            <td>
                                <?php if ($payStatus === 'Đã Thanh Toán'): ?>
                                    0 VNĐ
                                <?php else: ?>
                                    <?= number_format($order->total_price, 0, ',', '.') ?> VNĐ
                                <?php endif; ?>
                            </td>

                            <td><span class="badge bg-info text-dark"><?= $order->shipping_status ?></span></td>
                            <td>
                                <form method="POST" action="">
                                    <input type="hidden" name="order_id" value="<?= $order->order_id ?>">
                                    <button type="submit" name="action" value="deliver" class="btn btn-success btn-sm">Giao Thành Công</button>
                                </form>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">Không có đơn hàng nào đang vận chuyển.</div>
<?php endif; ?>
</div>