<?php

namespace LVTN;

use PDO;

class Shipping
{
    private ?PDO $db;

    public function __construct(?PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Tạo bản ghi giao hàng mới và trả về thông tin vừa tạo
     */
    public function create(string $orderId, string $staffId, string $shipping_status): ?object
    {
        $shippingId = $this->generateUUID();

        $stmt = $this->db->prepare("
            INSERT INTO shipping (shipping_id, order_id, shipping_status, staff_id)
            VALUES (:shipping_id, :order_id, :shipping_status, :staff_id)
        ");

        $success = $stmt->execute([
            ':shipping_id' => $shippingId,
            ':order_id' => $orderId,
            ':shipping_status' => $shipping_status,
            ':staff_id' => $staffId
        ]);

        if ($success) {
            return $this->getById($shippingId);
        }

        return null;
    }

    /**
     * Cập nhật trạng thái giao hàng
     */
    public function updateStatusByOrderId(string $orderId, string $newStatus, string $staffId): bool
    {
        $stmt = $this->db->prepare("
        UPDATE shipping 
        SET shipping_status = :shipping_status, staff_id = :staff_id
        WHERE order_id = :order_id
    ");

        return $stmt->execute([
            ':shipping_status' => $newStatus,
            ':staff_id' => $staffId,
            ':order_id' => $orderId
        ]);
    }


    /**
     * Lấy thông tin giao hàng theo order_id
     */
    public function getByOrderId(string $orderId): ?object
    {
        $stmt = $this->db->prepare("SELECT * FROM shipping WHERE order_id = :order_id");
        $stmt->execute([':order_id' => $orderId]);
        return $stmt->fetch(PDO::FETCH_OBJ) ?: null;
    }

    /**
     * Lấy thông tin giao hàng theo shipping_id
     */
    public function getById(string $shippingId): ?object
    {
        $stmt = $this->db->prepare("SELECT * FROM shipping WHERE shipping_id = :shipping_id");
        $stmt->execute([':shipping_id' => $shippingId]);
        return $stmt->fetch(PDO::FETCH_OBJ) ?: null;
    }
    public function getOrdersInTransit($staffId)
    {
        // Truy vấn lấy danh sách đơn hàng "Đang vận chuyển" từ bảng order_deliveries và bảng orders
        $stmt = $this->db->prepare("
            SELECT o.order_id, u.username, o.shipping_address, u.phone, o.total_price, sp.shipping_status
            FROM orders o
            JOIN shipping sp ON o.order_id = sp.order_id
            JOIN user u ON o.customer_id = u.user_id  -- Kết nối với bảng user để lấy số điện thoại
            WHERE sp.staff_id = :staff_id AND sp.shipping_status = 'Đang vận chuyển'
        ");

        // Thực thi câu truy vấn với tham số là staff_id
        $stmt->execute(['staff_id' => $staffId]);

        // Trả về kết quả dưới dạng mảng đối tượng
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
    /**
     * Lấy danh sách đơn hàng đang giao của nhân viên
     */
    public function getShippingByStaff(string $staffId): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                s.*, 
                o.order_id, o.total_price, o.shipping_address, o.status AS order_status,
                u.username, u.phone
            FROM shipping s
            INNER JOIN orders o ON s.order_id = o.order_id
            INNER JOIN user u ON o.customer_id = u.user_id
            WHERE s.staff_id = :staff_id 
                AND s.shipping_status = 'Đang vận chuyển'
            ORDER BY s.created_at ASC
        ");

        $stmt->execute([':staff_id' => $staffId]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }


    public function getOrderByStaff(string $staffId): array
    {
        $stmt = $this->db->prepare("
            SELECT s.*, o.*, u.username, u.phone 
            FROM shipping s
            JOIN orders o ON s.order_id = o.order_id
            JOIN user u ON o.customer_id = u.user_id
            WHERE s.staff_id = :staff_id AND s.shipping_status = 'Đã giao'
            ORDER BY s.created_at DESC
        ");
        $stmt->execute([':staff_id' => $staffId]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
    /**
     * Lấy toàn bộ đơn giao hàng
     */
    public function getAll()
    {
        $sql = "
        SELECT s.*, p.payment_status AS payment_status
        FROM shipping s
        LEFT JOIN payment p ON s.order_id = p.order_id
        ORDER BY s.created_at DESC
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Sinh UUID đơn giản cho shipping_id
     */
    private function generateUUID(): string
    {
        return strtoupper(bin2hex(random_bytes(8))); // 16 ký tự hexa
    }

    public function getShipperInfoByOrderId($order_id)
    {
        $query = "
        SELECT s.staff_id, u.username
        FROM shipping sh
        JOIN staff s ON sh.staff_id = s.staff_id
        JOIN user u ON s.user_id = u.user_id
        WHERE sh.order_id = :order_id
    ";
        $stmt = $this->db->prepare($query);
        $stmt->execute(['order_id' => $order_id]);

        return $stmt->fetch(\PDO::FETCH_OBJ);
    }
}
