<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Discount;

// Kiểm tra người dùng đã đăng nhập
if (!isset($_SESSION['user_id'])) {
    echo "Vui lòng đăng nhập để nhận voucher.";
    exit();
}

$userId = $_SESSION['user_id']; // Lấy user_id từ session

$discount = new Discount($PDO);

// Cập nhật trạng thái của các voucher hết hạn
$discount->updateVoucherStatus();

// Lấy danh sách các voucher mà người dùng đã nhận và còn hiệu lực
$receivedVouchers = $discount->getActiveDiscountsByCustomer($userId);

// Lấy danh sách các voucher chưa nhận (còn hiệu lực)
$availableVouchers = $discount->getAvailableDiscountsForCustomer($userId);


// Xử lý khi người dùng bấm nút "Nhận Voucher"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kiểm tra mã khuyến mãi được chọn
    if (isset($_POST['discount_id'])) {
        $promoId = $_POST['discount_id'];
        $discount->claimDiscount($userId, $promoId);
        echo "Chúc mừng! Bạn đã nhận được voucher.";
        header("Location: vouchers.php");
        exit();
    }
}


require_once __DIR__ . '/../src/partials/header.php';
?>


<body class="">
    <div class="container my-5">
        <style>
            .voucher-card {
                border-radius: 12px;
                padding: 16px 20px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 16px;
                position: relative;
                transition: 0.3s;
            }

            .voucher-card.received {
                border: 2px dashed #ffc107;
                background-color: #fffbea;
            }

            .voucher-card.received.expired {
                background-color: #f8d7da;
                border-color: #dc3545;
                opacity: 0.7;
            }

            .voucher-card.available {
                border: 2px solid #28a745;
                background-color: #eaffea;
            }

            .voucher-info {
                flex-grow: 1;
                padding-left: 20px;
            }

            .voucher-discount {
                font-size: 22px;
                font-weight: bold;
                color: #d63384;
                text-align: center;
                min-width: 110px;
            }

            .voucher-info h5 {
                margin: 0 0 6px;
                font-size: 17px;
                font-weight: 600;
                color: #333;
            }

            .voucher-dates {
                font-size: 13px;
                color: #555;
                line-height: 1.5;
            }

            .voucher-status {
                position: absolute;
                bottom: 12px;
                right: 16px;
                font-weight: bold;
                font-size: 13px;
            }

            .voucher-btn {
                flex-shrink: 0;
            }
        </style>

        <!-- Danh sách voucher đã nhận -->
        <?php if (!empty($receivedVouchers)): ?>
            <h4 class="mb-3">Khuyến mãi của bạn</h4>
            <div>
                <?php foreach ($receivedVouchers as $voucher): ?>
                    <?php $isExpired = strtotime($voucher->end_date) < time(); ?>
                    <div class="voucher-card received <?= $isExpired ? 'expired' : '' ?>">
                        <div class="voucher-discount">
                            <?php
                            echo $voucher->discount_type === 'percentage'
                                ? $voucher->discount_value . '%'
                                : number_format($voucher->discount_value * 1000, 0, ',', '.') . 'đ';
                            ?>

                        </div>
                        <div class="voucher-info">
                            <h5><?= htmlspecialchars($voucher->discount_name) ?></h5>
                            <div class="voucher-dates">
                                <strong>Nhận:</strong> <?= date('d/m/Y H:i:s', strtotime($voucher->received_at)) ?><br>
                                <strong>Áp dụng cho đơn hàng trên</strong> <?= htmlspecialchars($voucher->order_minimum) . "K" ?><br>
                                <strong>HSD:</strong> <?= date('d/m/Y H:i:s', strtotime($voucher->end_date)) ?>
                            </div>
                        </div>
                        <div class="voucher-status text-<?= $isExpired ? 'danger' : 'success' ?>">
                            <?= $isExpired ? 'Hết hạn' : 'Còn hiệu lực' ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="alert alert-warning">Bạn chưa nhận bất kỳ voucher nào hoặc tất cả đã hết hạn.</p>
        <?php endif; ?>

        <!-- Danh sách voucher chưa nhận -->
        <h4 class="mt-5 mb-3">Khuyến mãi đang có sẵn</h4>
        <?php if (!empty($availableVouchers)): ?>
            <div>
                <?php foreach ($availableVouchers as $discount): ?>
                    <div class="voucher-card available">
                        <div class="voucher-discount">
                            <?php
                            echo $discount->discount_type === 'percentage'
                                ? $discount->discount_value . '%'
                                : number_format($discount->discount_value * 1000, 0, ',', '.') . 'đ';
                            ?>

                        </div>
                        <div class="voucher-info">
                            <h5><?= htmlspecialchars($discount->discount_name) ?></h5>
                            <div class="voucher-dates">
                                <strong>Hiệu lực:</strong>
                                <?php
                                if ($discount->start_date && $discount->end_date) {
                                    echo "Từ " . date('d/m/Y H:i:s', strtotime($discount->start_date)) .
                                        " đến " . date('d/m/Y H:i:s', strtotime($discount->end_date));
                                } else {
                                    echo "Có hiệu lực ngay lập tức.";
                                }
                                ?>
                            </div>
                        </div>
                        <div class="voucher-btn">
                            <form action="" method="post">
                                <input type="hidden" name="discount_id" value="<?= $discount->discount_id ?>">
                                <button type="submit" class="btn btn-success btn-sm">Nhận</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="alert alert-info">Không có khuyến mãi nào để nhận.</p>
        <?php endif; ?>

    </div>

    <?php
    require_once __DIR__ . '/../src/partials/footer.php'; ?>
</body>

</html>