<?php

namespace LVTN;

use PDO;

class Order
{
    private ?PDO $db;

    // Hàm khởi tạo
    public function __construct(?PDO $PDO)
    {
        $this->db = $PDO;
    }

    // Thêm đơn hàng mới
    public function create($totalPrice, $shipping_address, $status, $customerId)
    {
        $orderId = 'ĐH' . uniqid();
        $stmt = $this->db->prepare('
            INSERT INTO orders (order_id, total_price, shipping_address, status, created_at, customer_id) 
            VALUES (:order_id, :total_price, :shipping_address, :status, NOW(), :customer_id)
        ');

        $stmt->execute([
            ':order_id'      => $orderId,
            ':customer_id'   => $customerId,
            ':shipping_address'       => $shipping_address,
            ':total_price'   => $totalPrice,
            ':status'        => $status
        ]);

        return $orderId;  // Trả về mã đơn hàng đã tạo
    }

    public function filterOrdersByshipping_address(string $districtAndProvince): array
    {
        $stmt = $this->db->prepare("SELECT o.*, u.phone, u.username FROM orders o
            JOIN user u ON o.customer_id = u.user_id
            WHERE o.status = 'Đã xác nhận'
            ORDER BY o.created_at ASC"); // Sắp xếp đơn tạo trước lên đầu

        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_OBJ);

        $filteredOrders = [];
        foreach ($orders as $order) {
            $orderParts = explode(',', $order->shipping_address);
            if (count($orderParts) < 3) continue;

            $orderDistrictAndProvince = trim($orderParts[count($orderParts) - 2]) . ', ' . trim($orderParts[count($orderParts) - 1]);

            if ($orderDistrictAndProvince === $districtAndProvince) {
                $filteredOrders[] = $order;
            }
        }

        return $filteredOrders;
    }



    // Cập nhật trạng thái đơn hàng khi nhân viên giao hàng nhận đơn
    public function receiveOrder($orderId)
    {
        $stmt = $this->db->prepare("UPDATE orders SET status = 'Đang vận chuyển' WHERE order_id = :order_id");
        return $stmt->execute(['order_id' => $orderId]);
    }


    public function getUnassignedOrders()
    {
        // Truy vấn để lấy các đơn hàng có trạng thái "Chưa giao" hoặc trạng thái mà bạn muốn coi là chưa giao
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE status = 'Chờ xử lý'");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);  // Trả về tất cả đơn hàng có trạng thái "Chưa giao"
    }

    // Lấy tất cả đơn hàng
    public function getAllOrders()
    {
        // Truy vấn lấy tất cả đơn hàng cùng với tên khách hàng từ bảng user
        $query = "
        SELECT o.*, u.username AS customer_name, u.phone AS customer_phone
        FROM orders o
        JOIN user u ON o.customer_id = u.user_id
        WHERE o.deleted_at IS NULL
        ORDER BY o.created_at DESC
    ";
        $stmt = $this->db->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }




    // Tính tổng tiền của một đơn hàng
    public function calculateTotalPrice($orderId)
    {
        $stmt = $this->db->prepare("
            SELECT SUM(oi.quantity * oi.price) AS total_price 
            FROM order_items oi
            WHERE oi.order_id = :order_id
        ");
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchColumn();
    }


    // Lấy đơn hàng theo user_id
    public function getOrdersByUserId($customer_id)
    {
        $stmt = $this->db->prepare("
        SELECT orders.*, payment.payment_method, payment.payment_status, order_cancellations.cancel_status
        FROM orders
        LEFT JOIN payment ON orders.order_id = payment.order_id
        LEFT JOIN order_cancellations ON orders.order_id = order_cancellations.order_id
        WHERE orders.is_deleted IS NULL AND orders.customer_id = :customer_id
        ORDER BY orders.created_at DESC
    ");
        $stmt->bindParam(':customer_id', $customer_id, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getOrderById($order_id)
    {
        $sql = "SELECT orders.*, payment.payment_method, payment.payment_status, order_cancellations.cancel_status
            FROM orders
            LEFT JOIN payment ON orders.order_id = payment.order_id
            LEFT JOIN order_cancellations ON orders.order_id = order_cancellations.order_id
            WHERE orders.order_id = :order_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['order_id' => $order_id]);
        return $stmt->fetch(PDO::FETCH_OBJ);
    }


    // Cập nhật số lượng đã bán của sản phẩm
    public function updateSoldQuantity($productId, $quantity)
    {
        $stmt = $this->db->prepare("UPDATE products SET sold_quantity = sold_quantity + :quantity WHERE product_id = :product_id");
        $stmt->execute(['quantity' => $quantity, 'product_id' => $productId]);
    }
    public function getOrderItems($orderId)
    {
        $stmt = $this->db->prepare("
            SELECT 
                oi.variant_id, 
                oi.quantity, 
                oi.price, 
                pv.product_id,
                p.name AS product_name, 
                pv.color, 
                pv.size,
                pv.deleted_at
            FROM order_items oi
            JOIN product_variants pv ON oi.variant_id = pv.variant_id
            JOIN products p ON pv.product_id = p.product_id
            WHERE oi.order_id = :order_id
        ");
        $stmt->execute([':order_id' => $orderId]);

        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function deletePaymentsByOrderId($orderId)
    {
        $stmt = $this->db->prepare("DELETE FROM payments WHERE order_id = :order_id");
        return $stmt->execute(['order_id' => $orderId]);
    }

    public function softDeleteOrderById($orderId)
    {
        $stmt = $this->db->prepare("UPDATE orders SET is_deleted = NOW() WHERE order_id = :order_id");
        return $stmt->execute(['order_id' => $orderId]);
    }

    public function deleteOrderById($orderId)
    {
        $stmt = $this->db->prepare("DELETE FROM orders WHERE order_id = :order_id");
        return $stmt->execute([':order_id' => $orderId]);
    }

    public function updateStatus($orderId, $status)
    {
        $stmt = $this->db->prepare("UPDATE orders SET status = :status WHERE order_id = :order_id");
        $stmt->execute(['status' => $status, 'order_id' => $orderId]);

        return true;
    }

    /**
     * Lấy các đơn hàng với thông tin phương thức thanh toán
     *
     * @param string $district Quận huyện của nhân viên để lọc đơn hàng
     * @return array Danh sách đơn hàng cùng với phương thức thanh toán
     */
    public function getOrdersWithPaymentMethod($district)
    {
        // Lấy các đơn hàng có phương thức thanh toán từ bảng `orders` và `payments`
        $stmt = $this->db->prepare("
            SELECT o.*, p.payment_method
            FROM orders o
            LEFT JOIN payments p ON o.order_id = p.order_id
            WHERE o.status IN ('Chờ xử lý', 'Đang vận chuyển') AND o.shipping_address LIKE :district
        ");
        $stmt->execute(['district' => "%" . $district . "%"]);
        $orders = $stmt->fetchAll(PDO::FETCH_OBJ);

        // Xử lý và thêm thông tin tổng tiền theo phương thức thanh toán
        foreach ($orders as $order) {
            if ($order->payment_method == 'COD') {
                $order->display_total_price = number_format($order->total_price, 0, ',', '.') . " VNĐ";
            } else {
                $order->display_total_price = "0 VNĐ"; // Hiển thị 0 nếu không phải COD
            }
        }

        return $orders;
    }

    public function getTotalOrdersByDate($date)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) FROM orders 
        WHERE DATE(created_at) = :date 
    ");
        $stmt->execute(['date' => $date]);
        return (int)$stmt->fetchColumn();
    }

    public function getTotalOrdersByMonth($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) FROM orders 
        WHERE MONTH(created_at) = :month AND YEAR(created_at) = :year 
    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return (int)$stmt->fetchColumn();
    }

    public function getTotalOrdersByYear($year)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) FROM orders 
        WHERE YEAR(created_at) = :year 
    ");
        $stmt->execute(['year' => $year]);
        return (int)$stmt->fetchColumn();
    }
    public function getTotalRevenueByDate($date)
    {
        $stmt = $this->db->prepare("
        SELECT SUM(total_price) FROM orders 
        WHERE DATE(created_at) = :date AND status = 'Đã giao'
    ");
        $stmt->execute(['date' => $date]);
        return (int)$stmt->fetchColumn();
    }

    public function getTotalRevenueByMonth($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT SUM(total_price) FROM orders 
        WHERE MONTH(created_at) = :month AND YEAR(created_at) = :year AND status = 'Đã giao'
    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return (int)$stmt->fetchColumn();
    }

    public function getTotalRevenueByYear($year)
    {
        $stmt = $this->db->prepare("
        SELECT SUM(total_price) FROM orders 
        WHERE YEAR(created_at) = :year AND status = 'Đã giao'
    ");
        $stmt->execute(['year' => $year]);
        return (int)$stmt->fetchColumn();
    }

    public function getTop5CustomersWithTotalPrice($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT u.username,u.user_id, COUNT(*) AS total_orders, SUM(o.total_price) AS total_spent
        FROM orders o
        JOIN user u ON o.customer_id = u.user_id
        WHERE MONTH(o.created_at) = :month AND YEAR(o.created_at) = :year AND o.status = 'Đã giao'
        GROUP BY u.user_id
        ORDER BY total_spent DESC
        LIMIT 5
    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return $stmt->fetchAll();
    }

    public function getTop5CustomersByYearWithTotalPrice($year)
    {
        $stmt = $this->db->prepare("
        SELECT u.username,u.user_id, COUNT(*) AS total_orders, SUM(o.total_price) AS total_spent
        FROM orders o
        JOIN user u ON o.customer_id = u.user_id
        WHERE YEAR(o.created_at) = :year AND o.status = 'Đã giao'
        GROUP BY u.user_id
        ORDER BY total_spent DESC
        LIMIT 5
    ");
        $stmt->execute(['year' => $year]);
        return $stmt->fetchAll();
    }


    public function getOrdersByDate($date)
    {
        $stmt = $this->db->prepare("
        SELECT o.*, u.username, u.phone 
        FROM orders o 
        JOIN user u ON o.customer_id = u.user_id 
        WHERE DATE(o.created_at) = :date
        ORDER BY o.created_at DESC

    ");
        $stmt->execute(['date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getOrdersByMonth($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT o.*, u.username, u.phone 
        FROM orders o 
        JOIN user u ON o.customer_id = u.user_id 
        WHERE MONTH(o.created_at) = :month AND YEAR(o.created_at) = :year
        ORDER BY o.created_at DESC

    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getOrdersByYear($year)
    {
        $stmt = $this->db->prepare("
        SELECT o.*, u.username, u.phone 
        FROM orders o 
        JOIN user u ON o.customer_id = u.user_id 
        WHERE YEAR(o.created_at) = :year
        ORDER BY o.created_at DESC

    ");
        $stmt->execute(['year' => $year]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Trong class Order
    public function getOrderStatusStatsByMonthYear($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT status, COUNT(*) AS total 
        FROM orders 
        WHERE MONTH(created_at) = :month AND YEAR(created_at) = :year
        GROUP BY status
    ");
        $stmt->execute([
            'month' => $month,
            'year' => $year,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderStatusStatsByYear($year)
    {
        $stmt = $this->db->prepare("
        SELECT status, COUNT(*) AS total 
        FROM orders 
        WHERE YEAR(created_at) = :year
        GROUP BY status
    ");
        $stmt->execute(['year' => $year]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
