<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\ProductVariant;
use LVTN\Expense;
use LVTN\User;

$user = new User($PDO);
$productVariant = new ProductVariant($PDO);
$expense = new Expense($PDO);

$userId = $_SESSION['user_id'];
$staffId = $user->getStaffIdByUserId($_SESSION['user_id']) ?? $_SESSION['user_id'];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $color = $_POST['color'];
    $size = $_POST['size'];
    $quantity = (int)$_POST['quantity'];
    $purchase_price = (float)$_POST['purchase_price'];

    // Xử lý ảnh
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $imageName = $_FILES['image']['name'];
        $imageTmpPath = $_FILES['image']['tmp_name'];
        $imageExt = strtolower(pathinfo($imageName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($imageExt, $allowedExts)) {
            $uniqueImageName = uniqid() . '.' . $imageExt;
            $uploadDir = __DIR__ . '/uploads/product_variants/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            if (move_uploaded_file($imageTmpPath, $uploadDir . $uniqueImageName)) {
                $image = $uniqueImageName;
            }
        }
    }

    // Kiểm tra xem biến thể đã tồn tại chưa
    $existingVariant = $productVariant->getVariantByColorAndSize($product_id, $color, $size);

    if ($existingVariant) {
        // Nếu đã tồn tại → cập nhật tồn kho
        $newStock = $existingVariant->quantity_in_stock + $quantity;
        $productVariant->updateStockAndPrice($existingVariant->variant_id, $newStock);

        $variantId = $existingVariant->variant_id;

        // Nếu có ảnh mới → cập nhật
        if ($image !== null) {
            $productVariant->addVariantImage($product_id, $color, $image);
        }
    } else {
        // Nếu chưa có → thêm biến thể mới
        $variantId = $productVariant->addVariant($product_id, $size, $color, $purchase_price, $quantity);

        if ($image !== null) {
            $productVariant->addVariantImage($product_id, $color, $image);
        }
    }

    // Ghi nhận chi phí nhập hàng
    $expenseId = uniqid('EXP');
    $amount = $purchase_price * $quantity;
    $description = "Nhập biến thể màu $color - size $size - SL $quantity - giá $purchase_price cho sản phẩm ID $product_id";

    $expense->create($expenseId, 'Nhập hàng', $amount, $staffId, $description, $variantId);

    $_SESSION['success'] = "Thêm hoặc cập nhật biến thể thành công!";
    header("Location: product_detail.php?id=" . $product_id);
    exit;
} else {
    $_SESSION['error'] = "Phương thức không hợp lệ.";
    header("Location: product_detail.php?id=" . $product_id);
    exit;
}
