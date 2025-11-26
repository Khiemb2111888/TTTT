<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Order;
use LVTN\Review;
use LVTN\Product;

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$orderId = $_GET['order_id'] ?? null;
$product_id = $_GET['product_id'] ?? null;

if (!$orderId) {
    die("⚠️ Không tìm thấy đơn hàng!");
}

$order = new Order($PDO);
$product = new Product($PDO);

// Kiểm tra nếu đơn hàng đã được giao
$orderDetails = $order->getOrderById($orderId);
if ($orderDetails->status !== 'Đã giao') {
    die("⚠️ Chỉ có thể đánh giá đơn hàng đã giao!");
}

// Nếu có product_id thì chỉ hiển thị đánh giá 1 sản phẩm
if ($product_id) {
    $orderItems = array_filter($order->getOrderItems($orderId), function ($item) use ($product_id) {
        return $item->product_id == $product_id;
    });
} else {
    $orderItems = $order->getOrderItems($orderId);
}

// Xử lý khi gửi đánh giá
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = $_POST['product_id'] ?? null;
    $rating = $_POST['rating'] ?? null;
    $review_text = $_POST['comment'] ?? null;

    if (!$productId || !$rating || !$review_text) {
        die("⚠️ Vui lòng nhập đầy đủ thông tin đánh giá!");
    }
    // var_dump($userId, $productId, $orderId, $rating, $review_text);
    // exit;

    if ($rating < 1 || $rating > 5) {
        die("⚠️ Điểm đánh giá không hợp lệ!");
    }

    $review = new Review($PDO);
    $review->addReview($userId, $productId, $orderId, $rating, $review_text);

    echo "✅ Đánh giá đã được gửi thành công!";
    header("Location: order_list.php");
    exit;
}

require_once __DIR__ . '/../src/partials/header.php';
?>

<div class="container my-5">
    <h2>Đánh giá sản phẩm</h2>
    <form action="review_product.php?order_id=<?= $orderId ?><?= $product_id ? '&product_id=' . $product_id : '' ?>" method="POST">
        <style>
            .star-rating {
                display: flex;
                flex-direction: row-reverse;
                justify-content: flex-start;
                gap: 5px;
            }

            .star-rating input {
                display: none;
            }

            .star-rating label {
                font-size: 1.5rem;
                color: #ccc;
                cursor: pointer;
                transition: color 0.2s;
            }

            .star-rating input:checked~label,
            .star-rating label:hover,
            .star-rating label:hover~label {
                color: gold;
            }

            .review-box {
                border-bottom: 1px solid #ccc;
                padding-bottom: 20px;
                margin-bottom: 20px;
            }
        </style>

        <?php foreach ($orderItems as $index => $item): ?>
            <div class="mb-3 d-flex align-items-start review-box">
                <?php
                $image = $product->getProductImagesByColor($item->product_id, $item->color);
                ?>
                <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($image->image ?? 'default.jpg') ?>"
                    alt="<?= htmlspecialchars($item->product_name ?? 'Sản phẩm không xác định') ?>"
                    class="img-thumbnail me-3" style="width: 100px; height: 100px; object-fit: cover;">

                <div class="flex-grow-1">
                    <label><strong><?= htmlspecialchars($item->product_name ?? 'Sản phẩm không xác định') ?></strong>
                        (Màu: <?= htmlspecialchars($item->color ?? 'Không xác định') ?>,
                        Kích thước: <?= htmlspecialchars($item->size ?? 'Không xác định') ?>)
                    </label>

                    <input type="hidden" name="product_id" value="<?= $item->product_id ?>">

                    <div class="mt-2 d-flex align-items-center" style="width: max-content;">
                        <label class="form-label me-2">Đánh giá:</label>
                        <div class="star-rating">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?= $i ?>_<?= $index ?>" name="rating" value="<?= $i ?>" required>
                                <label for="star<?= $i ?>_<?= $index ?>">&#9733;</label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="mt-2">
                        <label class="form-label">Bình luận:</label>
                        <textarea name="comment" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="btn btn-success">Gửi đánh giá</button>
    </form>
</div>

<?php require_once __DIR__ . '/../src/partials/footer.php'; ?>