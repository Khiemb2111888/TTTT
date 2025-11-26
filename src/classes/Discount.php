<?php

namespace LVTN;

use PDO;

class Discount
{
    private $db;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }


    public function create($discount_name, $discount_type, $discount_value, $start_date, $end_date, $order_minimum, $apply_scope)
    {
        $discount_id = 'KM' . uniqid(); // Sinh mã tự động

        $sql = "INSERT INTO discounts (
                discount_id, discount_name, discount_type, discount_value,
                start_date, end_date, order_minimum, apply_scope
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $discount_id,
            $discount_name,
            $discount_type,
            $discount_value,
            $start_date,
            $end_date,
            $order_minimum,
            $apply_scope
        ]);

        return $discount_id;
    }



    public function update(
        string $discount_id,
        string $discount_name,
        string $discount_type,
        float $discount_value,
        string $apply_scope,
        ?string $start_date,
        ?string $end_date,
        float $order_minimum
    ): bool {
        $sql = "
        UPDATE discounts
        SET 
            discount_name   = :discount_name,
            discount_type   = :discount_type,
            discount_value  = :discount_value,
            apply_scope     = :apply_scope,
            start_date      = :start_date,
            end_date        = :end_date,
            order_minimum   = :order_minimum,
            updated_at      = NOW()
        WHERE discount_id = :discount_id
    ";

        $stmt = $this->db->prepare($sql);

        $stmt->bindParam(':discount_name', $discount_name);
        $stmt->bindParam(':discount_type', $discount_type);
        $stmt->bindParam(':discount_value', $discount_value);
        $stmt->bindParam(':apply_scope', $apply_scope);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->bindParam(':order_minimum', $order_minimum);
        $stmt->bindParam(':discount_id', $discount_id);

        return $stmt->execute();
    }



    public function deleteDiscount(string $discount_id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM discounts WHERE discount_id = :discount_id");
        return $stmt->execute(['discount_id' => $discount_id]);
    }

    public function getAllDiscounts(): array
    {
        $stmt = $this->db->query("SELECT * FROM discounts ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getDiscountById(string $discount_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM discounts WHERE discount_id = :discount_id");
        $stmt->execute(['discount_id' => $discount_id]);
        return $stmt->fetch(PDO::FETCH_OBJ);
    }


    public function updateVoucherStatus(): int
    {
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        $today = date('Y-m-d H:i:s');
        $sql = "
        UPDATE discounts
        SET is_active = CASE
            WHEN start_date > :today THEN 0
            WHEN start_date <= :today AND (end_date IS NULL OR end_date >= :today) THEN 1
            WHEN end_date < :today THEN 0
            ELSE is_active
        END
        WHERE start_date IS NOT NULL
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':today', $today);
        $stmt->execute();

        return $stmt->rowCount(); // Trả về số dòng được cập nhật
    }

    public function assignToProduct(string $discount_id, string $product_id): bool
    {
        $sql = "INSERT IGNORE INTO discount_products (discount_id, product_id) VALUES (:discount_id, :product_id)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':discount_id', $discount_id);
        $stmt->bindParam(':product_id', $product_id);
        return $stmt->execute();
    }

    public function exists(string $discount_id): bool
    {
        $sql = "SELECT COUNT(*) FROM discounts WHERE discount_id = :discount_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':discount_id', $discount_id);
        $stmt->execute();

        return $stmt->fetchColumn() > 0;
    }

    public function getDiscountsByProduct(string $product_id): array
    {
        $sql = "
        SELECT d.*
        FROM discounts d
        INNER JOIN discount_products dp ON d.discount_id = dp.discount_id
        WHERE dp.product_id = :product_id
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getActiveDiscountsByCustomer(string $customer_id): array
    {
        $sql = "
        SELECT d.*,dc.received_at
        FROM discounts d
        INNER JOIN discount_customers dc ON d.discount_id = dc.discount_id
        WHERE dc.customer_id = :customer_id
            AND d.is_active = 1
            AND (d.start_date IS NULL OR d.start_date <= NOW())
            AND (d.end_date IS NULL OR d.end_date >= NOW())
            AND dc.is_used = 0
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_OBJ); // Trả về mảng đối tượng khuyến mãi còn hiệu lực
    }

    public function getAvailableDiscountsForCustomer(string $customer_id): array
    {
        $sql = "
        SELECT d.*
        FROM discounts d
        WHERE d.is_active = 1
            AND (d.start_date IS NULL OR d.start_date <= NOW())
            AND (d.end_date IS NULL OR d.end_date >= NOW())
            AND d.apply_scope IN ('customer', 'all')
            AND d.discount_id NOT IN (
                SELECT discount_id
                FROM discount_customers
                WHERE customer_id = :customer_id
            )
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_OBJ); // Trả về các mã chưa nhận
    }


    public function claimDiscount(string $customer_id, string $discount_id): bool
    {
        $sql = "INSERT IGNORE INTO discount_customers (customer_id, discount_id) VALUES (:customer_id, :discount_id)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':customer_id', $customer_id);
        $stmt->bindParam(':discount_id', $discount_id);
        return $stmt->execute();
    }

    public function markVoucherAsUsed($customerId, $discountId)
    {
        $sql = "UPDATE discount_customers 
            SET is_used = 1, used_at = NOW()
            WHERE customer_id = :customer_id AND discount_id = :discount_id AND is_used = 0";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':customer_id' => $customerId,
            ':discount_id' => $discountId
        ]);
    }

    public function getActivePromotionsForAllOrCustomer()
    {
        $now = date('Y-m-d H:i:s');

        $stmt = $this->db->prepare("
        SELECT * FROM discounts 
        WHERE (apply_scope = 'all' OR apply_scope = 'customer')
          AND ( start_date <= :now)
          AND ( end_date >= :now)
        limit 4
    ");

        $stmt->execute(['now' => $now]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
}
