<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Payment;

$orderId   = $_GET['order_id'] ?? null;
$newMethod = $_GET['method'] ?? null;

if (!$orderId || strtoupper($newMethod) !== 'COD') {
    header("Location: /LVTN/public/order_list.php?vnpay=fail&msg=" . urlencode("Yêu cầu không hợp lệ."));
    exit;
}

$paymentModel = new Payment($PDO);
$updated = $paymentModel->updatePaymentMethod($orderId, 'COD');

if ($updated) {
    header("Location: /LVTN/public/order_list.php?vnpay=success&msg=" . urlencode("Đã đổi phương thức sang COD thành công."));
    exit;
} else {
    header("Location: /LVTN/public/order_list.php?vnpay=fail&msg=" . urlencode("Không thể cập nhật phương thức thanh toán."));
    exit;
}
