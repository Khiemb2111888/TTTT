<?php

namespace LVTN;

class OrderItem
{
    private $db;

    public $id;
    public $order_id;
    public $variant_id;
    public $quantity;
    public $price;
    public $total_price;

    public function __construct($pdo)
    {
        $this->db = $pdo;
    }

    // ✅ Thêm sản phẩm vào đơn hàng (Hỗ trợ `variant_id`)
    public function create($order_id, $variant_id, $quantity, $price)
    {
        $order_item_id = 'CTĐH' . uniqid(); // Tự tạo ID duy nhất cho order_item
        $total_price = $price * $quantity; // ✅ Tính tổng giá

        $stmt = $this->db->prepare("
            INSERT INTO order_items (order_item_id, order_id, variant_id, quantity, price, total_price) 
            VALUES (:order_item_id, :order_id, :variant_id, :quantity, :price, :total_price)
        ");

        $stmt->execute([
            ':order_item_id' => $order_item_id,
            ':order_id' => $order_id,
            ':variant_id' => $variant_id,
            ':quantity' => $quantity,
            ':price' => $price,
            ':total_price' => $total_price
        ]);

        return $order_item_id;
    }



    // ✅ Lấy danh sách sản phẩm theo đơn hàng
    public function getOrderItemsByOrderId($orderId)
    {
        $stmt = $this->db->prepare("
            SELECT oi.variant_id, oi.quantity, oi.price, oi.total_price, 
                   p.name AS product_name, pv.color, pv.size,p.product_id,p.deleted_at, pi.image
            FROM order_items oi
            JOIN product_variants pv ON oi.variant_id = pv.variant_id
            JOIN products p ON pv.product_id = p.product_id
            LEFT JOIN product_images pi 
            ON p.product_id = pi.product_id AND pv.color = pi.color
            WHERE oi.order_id = :order_id
        ");
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    // ✅ Tính tổng giá trị đơn hàng
    public function calculateTotalPrice($orderId)
    {
        $stmt = $this->db->prepare("
            SELECT SUM(oi.total_price) AS total_price 
            FROM order_items oi
            WHERE oi.order_id = :order_id
        ");
        $stmt->execute(['order_id' => $orderId]);

        return $stmt->fetchColumn();
    }

    public function deleteItemsByOrderId($orderId)
    {
        // Lấy thông tin các sản phẩm trong đơn hàng
        $stmt = $this->db->prepare("
        SELECT oi.variant_id, oi.quantity, pv.product_id
        FROM order_items oi
        JOIN product_variants pv ON oi.variant_id = pv.variant_id
        WHERE oi.order_id = :order_id
    ");
        $stmt->execute(['order_id' => $orderId]);

        $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Kiểm tra nếu có sản phẩm trong đơn hàng
        if (count($items) == 0) {
            return false;
        }

        foreach ($items as $item) {
            // 1. Cập nhật lại kho
            $stmt = $this->db->prepare("
            SELECT quantity_in_stock FROM product_variants WHERE variant_id = :variant_id
        ");
            $stmt->execute(['variant_id' => $item['variant_id']]);
            $variant = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$variant) {
                continue;
            }

            $newStock = $variant['quantity_in_stock'] + $item['quantity'];

            $updateVariant = $this->db->prepare("
            UPDATE product_variants SET quantity_in_stock = :new_stock WHERE variant_id = :variant_id
        ");
            $updateVariant->execute([
                'new_stock' => $newStock,
                'variant_id' => $item['variant_id']
            ]);
        }

        // 3. Xóa các sản phẩm khỏi order_items
        $deleteStmt = $this->db->prepare("DELETE FROM order_items WHERE order_id = :order_id");
        return $deleteStmt->execute(['order_id' => $orderId]);
    }

    public function softDeleteOrderItemByOrderId($orderId)
    {
        $stmt = $this->db->prepare("UPDATE order_items SET deleted_at = NOW() WHERE order_id = :order_id");
        return $stmt->execute(['order_id' => $orderId]);
    }

    public function getTotalSoldQuantity($productId)
    {
        // Truy vấn số lượng sản phẩm đã bán dựa trên product_id
        $stmt = $this->db->prepare("
            SELECT SUM(oi.quantity) AS total_sold 
            FROM order_items oi
            JOIN product_variants pv ON oi.variant_id = pv.id
            JOIN orders o ON oi.order_id = o.id
            WHERE pv.product_id = :product_id AND o.status = 'Đã giao'
        ");
        $stmt->execute(['product_id' => $productId]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $result ? $result['total_sold'] : 0;
    }


    public function updateSoldQuantity($productId, $quantity)
    {
        // Cập nhật số lượng sản phẩm đã bán trong bảng `products` hoặc bảng `product_variant`
        $stmt = $this->db->prepare("
        UPDATE products 
        SET sold_quantity = sold_quantity + :quantity 
        WHERE id = :product_id
    ");
        return $stmt->execute([
            ':quantity' => $quantity,
            ':product_id' => $productId
        ]);
    }
}
