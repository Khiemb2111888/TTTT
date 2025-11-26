<?php
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Review;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5; // Số đánh giá mỗi lần tải
$offset = ($page - 1) * $limit;

$productId = $_GET['product_id'];

$review = new Review($PDO);

// Lấy đánh giá theo phân trang
$reviews = $review->getReviewsByProductIdWithPagination($productId, $offset, $limit);

if ($reviews) {
    foreach ($reviews as $review) {
        echo '
            <li class="list-group-item">
                <div class="review-header">
                    <strong>' . htmlspecialchars($review->username) . '</strong>
                    <span class="verified-badge">✔ Verified Purchase</span>
                </div>
                <div class="review-rating">
                    ' . str_repeat('<span class="star-filled">★</span>', $review->rating) . '
                    ' . str_repeat('<span class="star-empty">☆</span>', 5 - $review->rating) . '
                </div>
                <p class="review-text">' . htmlspecialchars($review->comment) . '</p>
                <small class="review-date">' . date("F j, Y", strtotime($review->created_at)) . '</small>
            </li>
        ';
    }
} else {
    echo ''; // Nếu không còn đánh giá nào, trả về rỗng để ẩn nút
}
