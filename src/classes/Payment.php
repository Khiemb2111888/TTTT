<?php

namespace LVTN;


class Payment
{
    protected $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    // Lưu thông tin thanh toán vào bảng `payments`
    public function createPayment($orderId, $paymentMethod, $paymentStatus)
    {
        // Tạo payment_id duy nhất
        $paymentId = 'PAY' . uniqid();

        // Chuẩn bị câu lệnh SQL để chèn thông tin thanh toán
        $stmt = $this->db->prepare("
            INSERT INTO payment (payment_id, order_id, payment_method, payment_status)
            VALUES (:payment_id, :order_id, :payment_method, :payment_status)
        ");

        // Thực thi câu lệnh SQL với các tham số
        $result = $stmt->execute([
            ':payment_id' => $paymentId,
            ':order_id' => $orderId,
            ':payment_method' => $paymentMethod,
            ':payment_status' => $paymentStatus
        ]);

        // Nếu việc chèn thành công, trả về payment_id
        return $result ? $paymentId : false;
    }

    // Cập nhật trạng thái thanh toán (khi thanh toán thành công)
    public function updatePaymentStatus($orderId, $paymentStatus)
    {
        $stmt = $this->db->prepare("
            UPDATE payment 
            SET payment_status = :payment_status
            WHERE order_id = :order_id
        ");
        return $stmt->execute([
            ':payment_status' => $paymentStatus,
            ':order_id' => $orderId
        ]);
    }

    // Kiểm tra trạng thái thanh toán của một đơn hàng
    public function getPaymentStatus($orderId)
    {
        $stmt = $this->db->prepare("SELECT payment_status FROM payment WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $result = $stmt->fetch();

        return $result ? $result['payment_status'] : null;
    }

    public function deletePaymentByOrderId($orderId)
    {
        $stmt = $this->db->prepare("DELETE FROM payment WHERE order_id = :order_id");
        return $stmt->execute([':order_id' => $orderId]);
    }

    /**
     * Lấy phương thức thanh toán của một đơn hàng.
     *
     * @param int $orderId ID của đơn hàng.
     * @return string Phương thức thanh toán (ví dụ: 'COD', 'Credit Card', ...).
     */
    public function getPaymentMethodByOrderId($orderId): string
    {
        $stmt = $this->db->prepare("SELECT payment_method FROM payment WHERE order_id = :order_id");
        $stmt->execute(['order_id' => $orderId]);

        $paymentMethod = $stmt->fetchColumn();

        // Nếu không tìm thấy phương thức thanh toán, trả về 'Unknown'
        return $paymentMethod ?: 'Unknown';
    }

    public function updatePaymentMethod($orderId, $method)
    {
        $stmt = $this->db->prepare("
        UPDATE payment
        SET payment_method = :method
        WHERE order_id = :order_id
    ");
        return $stmt->execute([
            ':method'   => $method,
            ':order_id' => $orderId
        ]);
    }
}
