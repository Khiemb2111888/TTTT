<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php'; // Kết nối DB và autoload

use LVTN\Payment;
use LVTN\Cart;

// Khai báo thông tin cấu hình VNPay
$vnp_HashSecret = "N0VCH0XXB2JL8IRWXIJT56QGWXIFU5NV"; //Secret key

$cartIdString = $_SESSION['cart_ids'] ?? ''; // nếu không có thì là chuỗi rỗng
$cartIds = array_filter(explode(',', $cartIdString)); // luôn là mảng, loại bỏ phần rỗng

// Lấy toàn bộ tham số trả về từ VNPay
$vnp_SecureHash = $_GET['vnp_SecureHash'];

// Tạo mảng inputData chứa các tham số bắt đầu bằng "vnp_"
$inputData = [];
foreach ($_GET as $key => $value) {
    if (substr($key, 0, 4) === "vnp_") {
        $inputData[$key] = $value;
    }
}

// Bỏ secure hash ra khỏi mảng để hash lại
unset($inputData['vnp_SecureHash']);
ksort($inputData);

// Tạo chuỗi dữ liệu chuẩn để hash
$hashData = '';
$i = 0;
foreach ($inputData as $key => $value) {
    if ($i === 1) {
        $hashData .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashData .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
}

// Tạo secure hash
$secureHash = hash_hmac('sha512', $hashData, $vnp_HashSecret);
// Xóa giỏ hàng nếu có
if (isset($_SESSION['cart_ids'])) {
    $cartModel = new Cart($PDO);
    foreach ($cartIds as $cartId) {
        $cartModel->removeCartItem($cartId);
    }
    unset($_SESSION['cart_ids']);
}
// So sánh chữ ký để xác thực
if ($secureHash === $vnp_SecureHash) {
    $vnp_ResponseCode = $_GET['vnp_ResponseCode'] ?? null;
    $vnp_TxnRef = $_GET['vnp_TxnRef'] ?? null;

    if ($vnp_ResponseCode === '00') {
        // ✅ Thanh toán thành công
        $payment = new Payment($PDO);
        $payment->updatePaymentStatus($vnp_TxnRef, 'Đã Thanh Toán');



        // Chuyển hướng đến trang thành công
        header("Location: /LVTN/public/order_success.php?order_id=" . urlencode($vnp_TxnRef));
        exit;
    } elseif ($vnp_ResponseCode === '24') {
        // Hủy giao dịch do quá thời gian
        header("Location: /LVTN/public/order_list.php?vnpay=fail&msg=" . urlencode("Giao dịch đã bị hủy hoặc quá thời gian."));
        exit;
    } else {
        // Các mã lỗi khác
        header("Location: /LVTN/public/order_list.php?vnpay=fail&msg=" . urlencode("Thanh toán thất bại. Mã lỗi: $vnp_ResponseCode"));
        exit;
    }
} else {
    echo "<h2>⚠️ Dữ liệu không hợp lệ - có thể đã bị chỉnh sửa!</h2>";
    echo "<p>Vui lòng không reload hoặc thay đổi URL trả về.</p>";
}
