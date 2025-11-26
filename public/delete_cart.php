<?php
session_start();

if (isset($_GET['product_id'], $_GET['color_id'], $_GET['size_id'])) {
    $productId = $_GET['product_id'];
    $colorId = $_GET['color_id'];
    $sizeId = $_GET['size_id'];

    if (isset($_SESSION['cart'][$productId][$colorId][$sizeId])) {
        unset($_SESSION['cart'][$productId][$colorId][$sizeId]);

        // Nếu không còn sản phẩm nào trong color_id, xóa nó
        if (empty($_SESSION['cart'][$productId][$colorId])) {
            unset($_SESSION['cart'][$productId][$colorId]);
        }

        // Nếu không còn sản phẩm nào trong product_id, xóa nó
        if (empty($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
        }
    }
}

// Quay lại giỏ hàng
header("Location: cart_view.php");
exit;
