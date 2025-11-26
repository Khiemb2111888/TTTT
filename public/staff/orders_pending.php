<?php
include 'controller.php';
include 'navbar.php';
?>

<h2 class="text-center mb-4">Nhận đơn</h2>

<?php if (count($orders) > 0): ?>
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Mã Đơn</th>
                    <th>Khách Hàng</th>
                    <th>Địa Chỉ</th>
                    <th>Điện Thoại</th>
                    <th>Trạng Thái</th>
                    <th>Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $index => $order): ?>
                    <tr>
                        <td><?= $order->order_id ?></td>
                        <td><?= htmlspecialchars($order->username) ?></td>
                        <td><?= htmlspecialchars($order->shipping_address) ?></td>
                        <td><?= htmlspecialchars($order->phone) ?></td>
                        <td><span class="badge bg-warning text-dark"><?= $order->status ?></span></td>
                        <td>
                            <?php if ($index === 0): // Chỉ cho đơn đầu tiên được nhận 
                            ?>
                                <form method="POST" action="">
                                    <input type="hidden" name="order_id" value="<?= $order->order_id ?>">
                                    <button type="submit" name="action" value="receive" class="btn btn-primary btn-sm">Nhận Đơn</button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-secondary btn-sm" disabled>Chờ đơn trước</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info text-center">Không có đơn hàng nào đang chờ xử lý.</div>
<?php endif; ?>
</div>