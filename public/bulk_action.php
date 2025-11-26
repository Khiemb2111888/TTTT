<?php
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Cart;

$cart = new Cart($PDO);

$action = $_POST['action'] ?? '';
$ids = explode(',', $_POST['cart_ids'] ?? '');
$_SESSION['cart_ids'] = $ids;
if (empty($ids)) {
    die('Không có sản phẩm nào được chọn.');
}

if ($action === 'delete') {
    foreach ($ids as $id) {
        $cart->removeCartItem($id); // Hàm delete theo cart_id
    }
    header('Location: cart_view.php');
    exit;
}

if ($action === 'checkout') {
    // Chuyển danh sách cart_id sang trang thanh toán
    $idsParam = implode(',', array_map('urlencode', $ids));
    header('Location: checkout.php?cart_ids=' . $idsParam);
    exit;
}
