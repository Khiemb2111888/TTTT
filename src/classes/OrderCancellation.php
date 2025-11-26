<?php

namespace LVTN;

use PDO;

class OrderCancellation
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Thêm yêu cầu hủy đơn hàng
    public function add($order_id, $customer_id, $reason, $total_price, $image_path = null)
    {
        $sql = "INSERT INTO order_cancellations 
            (order_id, customer_id, reason, image_path, total_price, cancel_status, created_at)
        VALUES 
            (:order_id, :customer_id, :reason, :image_path, :total_price, 'Chờ xử lý', NOW())";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':order_id'     => $order_id,
            ':customer_id'  => $customer_id,
            ':reason'       => $reason,
            ':image_path'   => $image_path,
            ':total_price'  => $total_price,
        ]);
    }



    // Lấy yêu cầu hủy theo order_id
    public function getByOrderId($order_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM order_cancellations WHERE order_id = :order_id LIMIT 1");
        $stmt->execute([':order_id' => $order_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function getStatusByOrderId($order_id)
    {
        $stmt = $this->db->prepare("SELECT cancel_status FROM order_cancellations WHERE order_id = :order_id LIMIT 1");
        $stmt->execute([':order_id' => $order_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    // Lấy yêu cầu hủy theo customer_id (dành cho khách hàng)
    public function getByCustomerId($customer_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM order_cancellations WHERE customer_id = :customer_id ORDER BY created_at DESC");
        $stmt->execute([':customer_id' => $customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy toàn bộ yêu cầu hủy đơn (dành cho admin)
    public function getAll()
    {
        $stmt = $this->db->query("SELECT oc.*, o.total_price
                                   FROM order_cancellations oc
                                   JOIN orders o ON oc.order_id = o.order_id
                                   ORDER BY oc.created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Admin duyệt yêu cầu hủy đơn
    public function approve($order_id)
    {
        $stmt = $this->db->prepare("UPDATE order_cancellations SET cancel_status = 'Chấp nhận' WHERE order_id = :order_id");
        return $stmt->execute([':order_id' => $order_id]);
    }

    // Admin từ chối yêu cầu hủy đơn
    public function reject($order_id)
    {
        $stmt = $this->db->prepare("UPDATE order_cancellations SET cancel_status = 'Từ chối' WHERE order_id = :order_id");
        return $stmt->execute([':order_id' => $order_id]);
    }
}
