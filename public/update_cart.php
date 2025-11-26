<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Cart;
use LVTN\ProductVariant;
use LVTN\Product;
use LVTN\Discount;

$variant = new ProductVariant($PDO);
$product = new Product($PDO);
$cart = new Cart($PDO);
$discount = new Discount($PDO);
// echo "<pre>";
// print_r($_POST);
// echo "</pre>";
// exit;
// Nhận dữ liệu POST
$productId = $_POST['product_id'] ?? null;
$cartId = $_POST['cart_id'] ?? null;
$color = $_POST['color'] ?? null;
$size = $_POST['size'] ?? null;
$quantity = $_POST['quantity'] ?? 1;
$variants = $variant->getVariantIdByAttributes($productId, $color, $size);
$variantId = $variants->variant_id;
$base_price = $variants->sale_price;


$discountList = $discount->getDiscountsByProduct($productId);
$discountSP = $discountList[0] ?? null;


$discounted_price = $base_price;

if ($discountSP) {
    if ($discountSP->discount_type === 'percentage') {
        $discounted_price = $base_price * (1 - ($discountSP->discount_value / 100));
    } elseif ($discountSP->discount_type === 'fixed') {
        $discounted_price = $base_price - $discountSP->discount_value * 1000;
    }

    if ($discounted_price < 0) {
        $discounted_price = 0;
    }
}



$variantDetail = $variant->getVariantById($variantId);
$total_price = $discounted_price;
$image = $product->getProductImagesByColor($productId, $color);
if ($quantity > $variantDetail->quantity_in_stock) {
    // Lấy quantity hiện tại từ cart trước khi trả về lỗi
    $currentItem = $cart->getCartItemById($cartId); // Giả sử bạn có hàm này
    $updatedItem = $cart->update($cartId, $variantId, $variantDetail->quantity_in_stock, $variantDetail->sale_price * $variantDetail->quantity_in_stock);

    echo json_encode([
        'success' => false,
        'message' => 'Số lượng yêu cầu vượt quá tồn kho. Vui lòng chọn lại.',
        'data' => [
            'quantity' => $variantDetail->quantity_in_stock,
            'unit_price' => $variantDetail->sale_price,
            'total_price' => $variantDetail->sale_price * $variantDetail->quantity_in_stock,
        ]
    ]);

    exit;
}


$updatedItem = $cart->update($cartId, $variantId, $quantity, $total_price);

// Lấy lại thông tin chi tiết variant (gồm tên SP, ảnh, màu, size...)

// Tính lại tổng giá tiền theo số lượng
$total_cart_item_price = $discounted_price * $quantity;

if ($updatedItem && $variantDetail) {
    echo json_encode([
        'success' => true,
        'message' => 'Cập nhật thành công',
        'data' => [
            'product_name' => $variantDetail->product_name,
            'image' => $image->image,
            'color' => $variantDetail->color,
            'size' => $variantDetail->size,
            'unit_price' => $discounted_price,
            'total_price' => $total_cart_item_price,
            'quantity' => $quantity,
            'quantity_in_stock' => $variantDetail->quantity_in_stock
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Không thể cập nhật']);
}
