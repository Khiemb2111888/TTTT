<?php

namespace LVTN;

class Customer
{
    protected $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function addCustomer($customerId): bool
    {
        $query = "INSERT INTO customers (customer_id) VALUES (:customer_id)";
        $stmt = $this->db->prepare($query);
        return $stmt->execute(['customer_id' => $customerId]);
    }
    // Lấy thông tin địa chỉ giao hàng của khách hàng
    public function getAddressByUserId($customerId)
    {
        $stmt = $this->db->prepare("SELECT shipping_address FROM customers WHERE customer_id = :customer_id");
        $stmt->execute(['customer_id' => $customerId]);
        $result = $stmt->fetch(\PDO::FETCH_OBJ);

        // Nếu không tìm thấy địa chỉ, trả về false
        if (!$result) {
            return null;
        }

        return $result; // Trả về địa chỉ nếu có
    }


    // Lưu thông tin địa chỉ giao hàng vào bảng customer
    public function saveShippingAddress($customerId, $address, $ward, $province)
    {
        // Kiểm tra nếu khách hàng đã có địa chỉ
        $existingAddress = $this->getAddressByUserId($customerId);
        if ($existingAddress) {
            // Nếu có, cập nhật địa chỉ
            $stmt = $this->db->prepare("UPDATE customers SET shipping_address = :shipping_address WHERE customer_id = :customer_id");
            $stmt->execute([
                'shipping_address' => $address . ', ' . $ward . ', ' . $province,
                'customer_id' => $customerId
            ]);
        } else {
            // Nếu chưa có, thêm mới
            $stmt = $this->db->prepare("INSERT INTO customers (customer_id, shipping_address) VALUES (:customer_id, :shipping_address)");
            $stmt->execute([
                'customer_id' => $customerId,
                'shipping_address' => $address . ', ' . $ward . ', ' . $province
            ]);
        }
    }



    public function getCustomerInfoByUserId($customerId)
    {
        $stmt = $this->db->prepare("SELECT * FROM customers WHERE customer_id = :customer_id");
        $stmt->execute(['customer_id' => $customerId]);
        return $stmt->fetch(\PDO::FETCH_OBJ);  // Đảm bảo trả về cả gender và các trường khác
    }

    public function getNewCustomersByDate($date)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM customers WHERE DATE(created_at) = :date");
        $stmt->execute(['date' => $date]);
        return (int)$stmt->fetchColumn();
    }

    public function getNewCustomersByMonth($month, $year)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM customers WHERE MONTH(created_at) = :month AND YEAR(created_at) = :year");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return (int)$stmt->fetchColumn();
    }

    public function getNewCustomersByYear($year)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM customers WHERE YEAR(created_at) = :year");
        $stmt->execute(['year' => $year]);
        return (int)$stmt->fetchColumn();
    }
}
