<?php

namespace LVTN;

use PDO;

class Cart
{
    private ?PDO $db;

    public function __construct(?PDO $pdo)
    {
        $this->db = $pdo;
    }

    // Thêm sản phẩm vào giỏ hàng
    public function addToCart($cart_id, $customer_id, $variant_id, $quantity, $price)
    {
        $sql = "INSERT INTO cart (cart_id, customer_id, variant_id, quantity, price)
                VALUES (:cart_id, :customer_id, :variant_id, :quantity, :price)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'cart_id' => $cart_id,
            'customer_id' => $customer_id,
            'variant_id' => $variant_id,
            'quantity' => $quantity,
            'price' => $price
        ]);
    }

    // Cập nhật số lượng và tổng giá
    public function updateCartItem($cart_id, $quantity, $price)
    {
        $sql = "UPDATE cart 
                SET quantity = :quantity, price = :price 
                WHERE cart_id = :cart_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'quantity' => $quantity,
            'price' => $price,
            'cart_id' => $cart_id
        ]);
    }

    // Xóa sản phẩm khỏi giỏ
    public function removeCartItem($cart_id)
    {
        $sql = "DELETE FROM cart WHERE cart_id = :cart_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['cart_id' => $cart_id]);
    }

    // Lấy tất cả sản phẩm trong giỏ của khách hàng
    public function getCartByCustomer($customer_id)
    {
        $sql = "SELECT * FROM cart WHERE customer_id = :customer_id ORDER BY added_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['customer_id' => $customer_id]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Kiểm tra sản phẩm đã có trong giỏ chưa
    public function findItem($customer_id, $variant_id)
    {
        $sql = "SELECT * FROM cart WHERE customer_id = :customer_id AND variant_id = :variant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'customer_id' => $customer_id,
            'variant_id' => $variant_id
        ]);
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function update($cart_id, $variant_id, $quantity, $price)
    {
        // Cập nhật giỏ hàng
        $sql = "UPDATE cart SET variant_id = :variant_id, quantity = :quantity, price = :price, updated_at = NOW() WHERE cart_id = :cart_id";
        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute([
            ':variant_id' => $variant_id,
            ':quantity' => $quantity,
            ':price' => $price,
            ':cart_id' => $cart_id
        ]);

        // Nếu cập nhật thành công, lấy lại dữ liệu
        if ($success) {
            $sql = "SELECT * FROM cart WHERE cart_id = :cart_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':cart_id' => $cart_id]);
            return $stmt->fetch(PDO::FETCH_OBJ); // Trả về đối tượng chứa dữ liệu mới
        }

        // Nếu thất bại
        return false;
    }
    public function getCartItemById($cartId)
    {
        $stmt = $this->db->prepare("
        SELECT 
            c.*,
            pv.quantity_in_stock,
            pv.color,
            pv.size,
            p.name AS product_name,
            pi.image
        FROM cart c
        JOIN product_variants pv ON c.variant_id = pv.variant_id
        JOIN products p ON pv.product_id = p.product_id
        LEFT JOIN product_images pi 
            ON pi.product_id = p.product_id AND pi.color = pv.color
        WHERE c.cart_id = :cart_id
        LIMIT 1
    ");
        $stmt->execute([':cart_id' => $cartId]);
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function getCartItemsByIds(array $cartIds)
    {
        // Nếu mảng cartIds rỗng, trả về mảng trống
        if (empty($cartIds)) {
            return [];
        }

        // Chuyển danh sách cart_ids thành chuỗi để sử dụng trong câu lệnh SQL
        $placeholders = implode(',', array_fill(0, count($cartIds), '?'));

        // Truy vấn SQL để lấy thông tin giỏ hàng và ảnh sản phẩm đúng màu
        $sql = "
        SELECT 
            c.cart_id, 
            c.variant_id, 
            c.quantity, 
            c.price, 
            p.name AS product_name, 
            pi.image, 
            v.color, 
            v.size, 
            v.sale_price
        FROM cart c
        JOIN product_variants v ON c.variant_id = v.variant_id
        JOIN products p ON v.product_id = p.product_id
        LEFT JOIN product_images pi 
            ON pi.product_id = p.product_id 
            AND pi.color = v.color
        WHERE c.cart_id IN ($placeholders)
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($cartIds);

        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    function getCartItemCount($userId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM cart WHERE customer_id = :customer_id");
        $stmt->execute(['customer_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function getCartQuantityByUserAndVariant($customer_id, $variant_id)
    {
        $stmt = $this->db->prepare("
        SELECT quantity
        FROM cart
        WHERE customer_id = :customer_id AND variant_id = :variant_id
        LIMIT 1
    ");
        $stmt->execute([
            ':customer_id' => $customer_id,
            ':variant_id' => $variant_id
        ]);
        return $stmt->fetchColumn() ?: 0;
    }
}
