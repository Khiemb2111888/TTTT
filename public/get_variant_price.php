<?php
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\ProductVariant;
use LVTN\Discount;
use LVTN\Cart;

session_start();
$user_id = $_SESSION['user_id'] ?? null;

$variantModel = new ProductVariant($PDO);
$discountModel = new Discount($PDO);
$cartModel = new Cart($PDO);

// Lấy và làm sạch dữ liệu từ POST
$product_id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
$color      = isset($_POST['color']) ? trim($_POST['color']) : '';
$size       = isset($_POST['size']) ? trim($_POST['size']) : '';

// Kiểm tra thiếu dữ liệu
if (empty($product_id) || empty($color) || empty($size)) {
    echo json_encode(['error' => 'Thiếu thông tin sản phẩm.']);
    exit;
}

// Lấy thông tin phiên bản sản phẩm theo màu + size
$variant = $variantModel->getVariantByColorAndSize($product_id, $color, $size);

if (!$variant) {
    echo json_encode(['error' => 'Không tìm thấy phiên bản sản phẩm.']);
    exit;
}

$variant_id = $variant->variant_id;
$price = (float) $variant->sale_price ?? 0;
$discountedPrice = $price;
$stock = $variant->quantity_in_stock ?? 0;

// Lấy số lượng đã có trong giỏ hàng (nếu đăng nhập)
$cart_quantity = 0;
if ($user_id) {
    $cart_quantity = $cartModel->getCartQuantityByUserAndVariant($user_id, $variant_id);
}

// Lấy thông tin giảm giá
$discounts = $discountModel->getDiscountsByProduct($product_id);
$discountInfo = $discounts[0] ?? null;

if ($discountInfo) {
    if ($discountInfo->discount_type === 'percentage') {
        $discountedPrice = $price * (1 - $discountInfo->discount_value / 100);
    } else {
        $discountedPrice = max(0, $price - $discountInfo->discount_value * 1000);
    }
}

$available_stock = $stock - $cart_quantity;
if ($available_stock < 0) $available_stock = 0;

// Trả về kết quả
echo json_encode([
    'price' => round($discountedPrice),
    'original_price' => round($price),
    'quantity_in_stock' => (int) $stock,
    'quantity_in_cart' => (int) $cart_quantity,
    'available_quantity' => (int) $available_stock
]);
