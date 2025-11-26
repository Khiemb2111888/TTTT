<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Cart;
use LVTN\ProductVariant;


$cart = new Cart($PDO);
$variant = new ProductVariant($PDO);
$customer_id = $_SESSION['customer_id'] ?? null;
$product_id = $_POST['product_id'] ?? '';
$price = $_POST['price'] ?? 0;
$color = trim($_POST['color'] ?? '');
$size = trim($_POST['size'] ?? '');
$quantity = intval($_POST['quantity'] ?? 1);
// print_r($product_id);
// print_r($color);
// print_r($size);
// exit();
// Tạo ID giỏ hàng
$cart_id = uniqid('CART');

// Kiểm tra đăng nhập
if (!$customer_id) {
    header('Location: login.php');
    exit;
}
if (!$price || !$color || !$size || $quantity <= 0) {
    $_SESSION['error'] = 'Vui lòng điền đầy đủ thông tin sản phẩm trước khi thêm vào giỏ hàng.';
    header('Location: product_detail.php?id=' . $product_id);

    exit;
}
$variants = $variant->getVariantByColorAndSize($product_id, $color, $size);
// print_r($variants->variant_id);
// exit;
if (!$variants) {
    die("Không tìm thấy biến thể sản phẩm.");
}

if ($quantity > $variants->quantity_in_stock) {
    $_SESSION['stock_error'] = "⚠️ Số lượng yêu cầu ({$quantity}) vượt quá số lượng tồn kho ({$variants->quantity_in_stock}). Vui lòng chọn lại!";
    header('Location: product_detail.php?id=' . $product_id);
    exit;
}
// Tính tổng giá

// Kiểm tra sản phẩm đã có trong giỏ chưa
$existing = $cart->findItem($customer_id, $variants->variant_id);

if ($existing) {
    // Nếu có rồi thì cập nhật số lượng và tổng giá
    $newQty = $existing->quantity + $quantity;
    $newTotal = $price * $newQty;
    $cart->updateCartItem($existing->cart_id, $newQty, $newTotal);
} else {
    // Thêm mới
    $cart->addToCart($cart_id, $customer_id, $variants->variant_id, $quantity, $price);
}

header('Location: cart_view.php');
exit;
