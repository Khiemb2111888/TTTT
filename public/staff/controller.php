<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\User;
use LVTN\Staff;
use LVTN\Order;
use LVTN\Payment;
use LVTN\Shipping;

$user = new User($PDO);
$staff = new Staff($PDO);
$order = new Order($PDO);
$payment = new Payment($PDO);
$orderShipping = new Shipping($PDO);
$user_id = $_SESSION['user_id'];
$staffs = $staff->getById($user_id);
$staffDistrict = $user->getDistrictFromAddress($staffs->address);

$orders = $order->filterOrdersByshipping_address($staffDistrict);
$ordersInTransit = $orderShipping->getShippingByStaff($staffs->staff_id);

$ordersDelivered  = $orderShipping->getOrderByStaff($staffs->staff_id);
$totalCommission = $staffs->commission;
$staffId = $staffs->staff_id;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = $_POST['order_id'];
    $action = $_POST['action'];
    if ($action === 'receive') {
        $order->receiveOrder($orderId);
        $orderShipping->create($orderId, $staffId, 'Đang vận chuyển');
        header("Location: orders_pending.php");
        exit();
    } elseif ($action === 'deliver') {
        $user->updateCommission($orderId);
        $paymentInfo = $payment->getPaymentStatus($orderId);
        if ($paymentInfo && $paymentInfo->status !== 'Đã thanh toán') {
            // Nếu đơn hàng chưa thanh toán, cập nhật thành 'Đã thanh toán'
            $payment->updatePaymentStatus($orderId, 'Đã thanh toán');
        }
        $orderShipping->updateStatusByOrderId($orderId, 'Đã giao', $staffId);
        header("Location: orders_shipping.php");
        exit();
    }
}
