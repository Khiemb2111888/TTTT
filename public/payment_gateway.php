<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Order;

$orderModel = new Order($PDO);
date_default_timezone_set('Asia/Ho_Chi_Minh');


$vnp_TmnCode = "3OHCGOXI";
$vnp_HashSecret = "N0VCH0XXB2JL8IRWXIJT56QGWXIFU5NV";
$vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
$vnp_Returnurl = "http://localhost/LVTN/public/vnpay_return.php";
$vnp_apiUrl = "http://sandbox.vnpayment.vn/merchant_webapi/merchant.html";
$apiUrl = "https://sandbox.vnpayment.vn/merchant_webapi/api/transaction";

$startTime = date("YmdHis");
$expire = date('YmdHis', strtotime('+15 minutes', strtotime($startTime)));


error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
date_default_timezone_set('Asia/Ho_Chi_Minh');


$orderId = $_GET['order_id'] ?? '';
$order = $orderModel->getOrderById($orderId);

$amount = $order->total_price ?? 10000;

$orderInfo = "Thanh toán đơn hàng $orderId";
$locale = 'vn';
$bankCode = 'VNBANK';
$createDate = date('YmdHis');
$expireDate = date('YmdHis', strtotime('+30 minutes'));
$vnp_Params = [
    "vnp_Version" => "2.1.0",
    "vnp_TmnCode" => $vnp_TmnCode,
    "vnp_Amount" => $amount * 100,
    "vnp_Command" => "pay",
    "vnp_CreateDate" => $createDate,
    "vnp_CurrCode" => "VND",
    "vnp_IpAddr" => $_SERVER['REMOTE_ADDR'],
    "vnp_Locale" => $locale,
    "vnp_OrderInfo" => $orderInfo,
    "vnp_OrderType" => "billpayment",
    "vnp_ReturnUrl" => $vnp_Returnurl,
    "vnp_TxnRef" => $orderId,
    "vnp_ExpireDate" => $expireDate,
    "vnp_BankCode" => $bankCode
];

ksort($vnp_Params);
$query = "";
$i = 0;
$hashdata = "";
foreach ($vnp_Params as $key => $value) {
    if ($i == 1) {
        $hashdata .= '&' . urlencode($key) . "=" . urlencode($value);
    } else {
        $hashdata .= urlencode($key) . "=" . urlencode($value);
        $i = 1;
    }
    $query .= urlencode($key) . "=" . urlencode($value) . '&';
}

$vnp_Url = $vnp_Url . "?" . $query;
if (isset($vnp_HashSecret)) {
    $vnpSecureHash =   hash_hmac('sha512', $hashdata, $vnp_HashSecret); //  
    $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
}
header('Location: ' . $vnp_Url);
die();
