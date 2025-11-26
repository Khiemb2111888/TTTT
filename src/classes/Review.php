<?php

namespace LVTN;

use PDO;

class Review
{
    private ?PDO $db;

    public function __construct(?PDO $PDO)
    {
        $this->db = $PDO;
    }

    public function hasReviewedOrder($userId, $orderId, $productId)
    {
        // Kiểm tra xem người dùng đã đánh giá sản phẩm này trong đơn hàng chưa
        $stmt = $this->db->prepare("
            SELECT 1
            FROM reviews r
            JOIN orders o ON r.order_id = o.order_id
            WHERE r.customer_id = :customer_id
              AND o.order_id = :order_id
              AND r.product_id = :product_id
        ");

        $stmt->execute([
            'customer_id' => $userId,
            'order_id' => $orderId,
            'product_id' => $productId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ? true : false;
    }


    public function addReview($userId, $productId, $orderId, $rating, $review_text)
    {
        $review_id = 'RV' . uniqid();
        // Kiểm tra rating có hợp lệ không
        if ($rating < 1 || $rating > 5) {
            return false; // Hoặc throw new Exception("⚠️ Rating không hợp lệ!");
        }

        // Kiểm tra customer_id và product_id có tồn tại không
        $stmt = $this->db->prepare("SELECT 1 FROM customers WHERE customer_id = :customer_id LIMIT 1");
        $stmt->execute(['customer_id' => $userId]);
        if (!$stmt->fetchColumn()) {
            return false; // Hoặc throw new Exception("⚠️ Người dùng không hợp lệ!");
        }

        $stmt = $this->db->prepare("SELECT 1 FROM products WHERE product_id = :product_id LIMIT 1");
        $stmt->execute(['product_id' => $productId]);
        if (!$stmt->fetchColumn()) {
            return false; // Hoặc throw new Exception("⚠️ Sản phẩm không hợp lệ!");
        }

        // Kiểm tra xem người dùng đã đánh giá sản phẩm này trong đơn hàng này chưa
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM reviews WHERE customer_id = :customer_id AND product_id = :product_id AND order_id = :order_id");
        $stmt->execute([
            'customer_id' => $userId,
            'product_id' => $productId,
            'order_id' => $orderId
        ]);
        if ($stmt->fetchColumn() > 0) {
            return false; // Người dùng đã đánh giá sản phẩm này trong đơn hàng này
        }

        // Chèn dữ liệu vào bảng reviews
        $stmt = $this->db->prepare("
        INSERT INTO reviews (review_id,customer_id, product_id, order_id, rating, review_text, created_at) 
        VALUES (:review_id, :customer_id, :product_id, :order_id, :rating, :review_text, NOW())
    ");

        $result = $stmt->execute([
            'customer_id' => $userId,
            'product_id' => $productId,
            'order_id' => $orderId,
            'rating' => $rating,
            'review_text' => $review_text,
            'review_id' => $review_id
        ]);

        if (!$result) {
            return false; // Lỗi khi chèn dữ liệu
        }

        return true; // Đánh giá thành công
    }






    /**
     * 🔍 Lấy danh sách đánh giá của một sản phẩm
     */
    public function getReviewsByProductId($productId)
    {
        $stmt = $this->db->prepare("
        SELECT r.rating, r.review_text, r.created_at, u.username
        FROM reviews r
        JOIN user u ON r.customer_id = u.user_id
        WHERE r.product_id = :product_id
        ORDER BY r.rating DESC, r.created_at DESC
        LIMIT 3
    ");
        $stmt->execute([':product_id' => $productId]);

        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    public function getReviewsByProductIdWithPagination($productId, $offset, $limit)
    {
        $stmt = $this->db->prepare("
        SELECT r.*, u.username
        FROM reviews r
        JOIN user u ON r.customer_id = u.user_id
        WHERE r.product_id = :product_id
        ORDER BY r.rating DESC, r.created_at DESC
        LIMIT :offset, :limit
    ");
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Lấy đánh giá trung bình của sản phẩm
    public function getAverageRatingByProductId($productId)
    {
        $stmt = $this->db->prepare("
        SELECT AVG(rating) AS average_rating
        FROM reviews
        WHERE product_id = :product_id
    ");
        $stmt->execute([':product_id' => $productId]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['average_rating'] ? round($result['average_rating'], 1) : 0; // Trả về đánh giá trung bình
    }

    public function getReviewCountByProductId($productId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM reviews WHERE product_id = :product_id");
        $stmt->execute(['product_id' => $productId]);
        return $stmt->fetchColumn();
    }

    public function getReviewCountByRating($productId, $rating)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) 
            FROM reviews 
            WHERE product_id = :product_id AND rating = :rating
        ");
        $stmt->execute(['product_id' => $productId, 'rating' => $rating]);
        return $stmt->fetchColumn();
    }
}
