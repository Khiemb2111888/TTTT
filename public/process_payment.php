<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Order;
use LVTN\OrderItem;
use LVTN\Payment;
use LVTN\Cart;
use LVTN\Customer;
use LVTN\ProductVariant;
use LVTN\Discount;

$userId = $_SESSION['user_id'] ?? null;
$cartIdString = $_POST['cart_ids'] ?? [];
$paymentMethod = $_POST['payment_method'] ?? null;
$cartIds = array_filter(explode(',', $cartIdString)); // luôn là mảng, loại bỏ phần rỗng

if (!$userId || empty($cartIds) || !$paymentMethod) {
    header("Location: checkout.php");
    exit;
}
$discountId = $_POST['discount_id'] ?? null;

$totalPrice = $_POST['total_price'] ?? 0;

$cartModel = new Cart($PDO);
$orderModel = new Order($PDO);
$paymentModel = new Payment($PDO);
$orderItem = new OrderItem($PDO);
$customer = new Customer($PDO);
$productVariant = new ProductVariant($PDO);
$discount = new Discount($PDO);
$cartItems = $cartModel->getCartItemsByIds($cartIds);

$shipping_address = $customer->getAddressByUserId($userId);


$orderId = $orderModel->create($totalPrice, $shipping_address->shipping_address, 'Đã đặt', $userId);
if ($discountId) {
    $discount->markVoucherAsUsed($userId, $discountId);
}

$paymentModel->createPayment($orderId, $paymentMethod, 'Chưa Thanh Toán');

foreach ($cartItems as $item) {
    // Tạo chi tiết đơn hàng
    $orderItem->create($orderId, $item->variant_id, $item->quantity, $item->price);

    // Cập nhật kho
    $productVariant->updateStock($item->variant_id, -$item->quantity);
}

// 4. Xử lý theo phương thức thanh toán
if ($paymentMethod === 'COD') {
    // Xóa các mục giỏ hàng
    foreach ($cartIds as $cartId) {
        $cartModel->removeCartItem($cartId);
    }
    unset($_SESSION['checkout_cart_ids'], $_SESSION['payment_method']);
    header("Location: order_success.php?order_id=$orderId");
    exit;
} elseif ($paymentMethod === 'VNPay') {
    // Chuyển hướng sang trang xử lý VNPAY
    header("Location: payment_gateway.php?order_id=$orderId");
    exit;
}
