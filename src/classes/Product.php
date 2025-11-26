<?php

namespace LVTN;

use PDO;

class Product
{
    private ?PDO $db;

    // Các thuộc tính của bảng `products`
    private $product_id;
    private $name;
    private $description;
    private $category_id;
    private $created_at;
    private $updated_at;
    private $deleted_at;

    // Constructor nhận đối tượng PDO
    public function __construct(?PDO $pdo)
    {
        $this->db = $pdo;
    }

    // Lấy tất cả sản phẩm
    public function getAllProducts()
    {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE deleted_at IS NULL ORDER BY RAND()");
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
    public function getAllProductsAdmin()
    {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE deleted_at IS NULL ORDER BY created_at DESC");
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
    // Lấy thông tin sản phẩm theo product_id
    public function getProductById($product_id)
    {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE product_id = :product_id AND deleted_at IS NULL");
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    // Thêm sản phẩm mới
    public function addProduct($name, $description, $category_id): string
    {
        // Tạo product_id tự động
        $product_id = 'PROD' . uniqid();

        // Chuẩn bị câu lệnh SQL để thêm sản phẩm
        $query = "INSERT INTO products (product_id, name, description, category_id, created_at, updated_at)
                  VALUES (:product_id, :name, :description, :category_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($query);

        // Bind tham số vào câu lệnh SQL
        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':category_id', $category_id);

        // Thực thi câu lệnh SQL và kiểm tra
        if ($stmt->execute()) {
            // Trả về product_id sau khi thêm sản phẩm
            return $product_id;
        }

        // Nếu không thành công, trả về false hoặc có thể thêm thông báo lỗi nếu cần
        return false;
    }


    // Cập nhật thông tin sản phẩm
    public function updateProduct($product_id, $name, $description, $category_id): bool
    {
        $query = "UPDATE products SET
                    name = :name,
                    description = :description,
                    category_id = :category_id,
                    updated_at = CURRENT_TIMESTAMP
                  WHERE product_id = :product_id AND deleted_at IS NULL";

        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':category_id', $category_id);

        return $stmt->execute();
    }

    // Xóa sản phẩm (soft delete, set deleted_at)
    public function deleteProduct($product_id): bool
    {
        $query = "UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE product_id = :product_id";
        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':product_id', $product_id);

        return $stmt->execute();
    }

    // Tìm sản phẩm theo tên
    public function searchProductsByName($name)
    {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE name LIKE :name AND deleted_at IS NULL");
        $stmt->bindValue(':name', '%' . $name . '%');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Lấy danh mục sản phẩm
    public function getCategories()
    {
        $stmt = $this->db->prepare("SELECT * FROM categories");
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    public function getProductsByCategory($category_id)
    {
        $query = "
            SELECT 
                p.*,
                c.name AS category_name,
                (
                    SELECT MIN(v.sale_price)
                    FROM product_variants v
                    WHERE v.product_id = p.product_id
                ) AS min_price,
                (
                    SELECT i.image
                    FROM product_images i
                    WHERE i.product_id = p.product_id
                    LIMIT 1
                ) AS image
            FROM products p
            JOIN categories c ON p.category_id = c.category_id
            WHERE p.category_id = :category_id AND p.deleted_at IS NULL
        ";

        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':category_id', $category_id, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getFirstImageByProductId(string $product_id): ?string
    {
        $sql = "
            SELECT image
            FROM product_images
            WHERE product_id = :product_id
            ORDER BY created_at ASC
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['product_id' => $product_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['image'] : null;
    }

    public function getMinMaxSalePriceByProductId(string $product_id): ?array
    {
        $sql = "
        SELECT
            MIN(sale_price) AS min_price,
            MAX(sale_price) AS max_price
        FROM product_variants
        WHERE product_id = :product_id
          AND deleted_at IS NULL
    ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['product_id' => $product_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? [
            'min' => (float) $row['min_price'],
            'max' => (float) $row['max_price']
        ] : null;
    }



    public function getStockListByProductId(string $product_id, string $color, string $size): int
    {
        $sql = "
        SELECT quantity_in_stock AS total_stock
        FROM product_variants
        WHERE product_id = :product_id
          AND color = :color
          AND size = :size
          AND deleted_at IS NULL
    ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'product_id' => $product_id,
            'color' => $color,
            'size' => $size
        ]);

        return (int) $stmt->fetchColumn(); // Trả về tổng số lượng tồn kho (int)
    }

    public function getProductImagesByColor(string $product_id, string $color)
    {
        $sql = "
        SELECT image
        FROM product_images
        WHERE product_id = :product_id 
        AND color = :color 
        LIMIT 1
    ";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'product_id' => $product_id,
                'color' => $color
            ]);

            $image = $stmt->fetch(PDO::FETCH_OBJ);
            return $image ?: null; // Trả về null nếu không tìm thấy
        } catch (\PDOException $e) {
            // Log lỗi hoặc xử lý theo cách của bạn
            error_log("DB Error: " . $e->getMessage());
            return null;
        }
    }

    public function getTotalProductsSoldByDate($date)
    {
        $stmt = $this->db->prepare("
        SELECT SUM(oi.quantity) 
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        WHERE DATE(o.created_at) = :date AND o.status = 'Đã giao'
    ");
        $stmt->execute(['date' => $date]);
        return (int)$stmt->fetchColumn();
    }

    public function getTotalProductsSoldByMonth($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT SUM(oi.quantity)
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        WHERE MONTH(o.created_at) = :month AND YEAR(o.created_at) = :year AND o.status = 'Đã giao'
    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return (int)$stmt->fetchColumn();
    }

    public function getTotalProductsSoldByYear($year)
    {
        $stmt = $this->db->prepare("
        SELECT SUM(oi.quantity)
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        WHERE YEAR(o.created_at) = :year AND o.status = 'Đã giao'
    ");
        $stmt->execute(['year' => $year]);
        return (int)$stmt->fetchColumn();
    }

    // Lấy chi tiết sản phẩm đã bán theo ngày
    public function getProductsSoldDetailByDate($date)
    {
        $stmt = $this->db->prepare("
        SELECT p.product_id,p.name AS product_name, pv.color AS variant_name, SUM(oi.quantity) AS quantity, pi.image AS image
        FROM order_items oi
        JOIN product_variants pv ON oi.variant_id = pv.variant_id
        JOIN product_images pi ON pv.product_id = pi.product_id AND pv.color = pi.color
        JOIN products p ON pv.product_id = p.product_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE DATE(o.created_at) = :date AND o.status = 'Đã giao'
        GROUP BY pi.image
        ORDER BY quantity DESC
    ");
        $stmt->execute([':date' => $date]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getProductsSoldDetailByMonthTop($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT 
            p.product_id,
            p.name AS product_name,
            SUM(oi.quantity) AS quantity,
            (
                SELECT pi.image 
                FROM product_images pi 
                WHERE pi.product_id = p.product_id 
                ORDER BY pi.image ASC 
                LIMIT 1
            ) AS image
        FROM order_items oi
        INNER JOIN orders o ON oi.order_id = o.order_id
        INNER JOIN product_variants pv ON oi.variant_id = pv.variant_id
        INNER JOIN products p ON pv.product_id = p.product_id
        WHERE MONTH(o.created_at) = :month
          AND YEAR(o.created_at) = :year
          AND o.status = 'Đã giao'
        GROUP BY p.product_id
        ORDER BY quantity DESC
        LIMIT 15
    ");

        $stmt->execute([
            ':month' => $month,
            ':year' => $year
        ]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }


    public function getProductsSoldDetailByMonthBottom($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT 
            p.product_id,
            p.name AS product_name,
            COALESCE(SUM(oi.quantity), 0) AS quantity,
            p.created_at,
            (
                SELECT pi.image 
                FROM product_images pi 
                WHERE pi.product_id = p.product_id 
                LIMIT 1
            ) AS image
        FROM products p
        LEFT JOIN product_variants pv ON p.product_id = pv.product_id
        LEFT JOIN order_items oi ON pv.variant_id = oi.variant_id
        LEFT JOIN orders o ON oi.order_id = o.order_id 
            AND MONTH(o.created_at) = :month 
            AND YEAR(o.created_at) = :year 
            AND o.status = 'Đã giao'
        GROUP BY p.product_id
        ORDER BY quantity ASC, p.created_at ASC
        LIMIT 5
    ");
        $stmt->execute([
            ':month' => $month,
            ':year' => $year
        ]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }



    public function getProductsSoldDetailByYearTop($year)
    {
        $stmt = $this->db->prepare("
        SELECT 
            p.product_id,
            p.name AS product_name,
            SUM(oi.quantity) AS quantity,
            (
                SELECT pi.image 
                FROM product_images pi 
                WHERE pi.product_id = p.product_id 
                ORDER BY pi.image ASC 
                LIMIT 1
            ) AS image
        FROM order_items oi
        INNER JOIN orders o ON oi.order_id = o.order_id
        INNER JOIN product_variants pv ON oi.variant_id = pv.variant_id
        INNER JOIN products p ON pv.product_id = p.product_id
        WHERE YEAR(o.created_at) = :year
          AND o.status = 'Đã giao'
        GROUP BY p.product_id
        ORDER BY quantity DESC
        LIMIT 15
    ");

        $stmt->execute([':year' => $year]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }


    public function getProductsSoldDetailByYearBottom($year)
    {
        $stmt = $this->db->prepare("
        SELECT 
            p.product_id,
            p.name AS product_name,
            COALESCE(SUM(oi.quantity), 0) AS quantity,
            p.created_at,
            (
                SELECT pi.image 
                FROM product_images pi 
                WHERE pi.product_id = p.product_id 
                LIMIT 1
            ) AS image
        FROM products p
        LEFT JOIN product_variants pv ON p.product_id = pv.product_id
        LEFT JOIN order_items oi ON pv.variant_id = oi.variant_id
        LEFT JOIN orders o ON oi.order_id = o.order_id 
            AND YEAR(o.created_at) = :year 
            AND o.status = 'Đã giao'
        GROUP BY p.product_id
        ORDER BY quantity ASC, p.created_at ASC
        LIMIT 5
    ");
        $stmt->execute([':year' => $year]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
    public function getProductsSoldDetailByMonth($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT p.name AS product_name, pv.color AS variant_name, SUM(oi.quantity) AS quantity, pi.image AS image
        FROM order_items oi
        JOIN product_variants pv ON oi.variant_id = pv.variant_id
        JOIN product_images pi ON pv.product_id = pi.product_id AND pv.color = pi.color
        JOIN products p ON pv.product_id = p.product_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE MONTH(o.created_at) = :month AND YEAR(o.created_at) = :year AND o.status = 'Đã giao'
        GROUP BY pi.image
        ORDER BY quantity DESC
    ");
        $stmt->execute([
            ':month' => $month,
            ':year' => $year
        ]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
    public function getProductsSoldDetailByYear($year)
    {
        $stmt = $this->db->prepare("
        SELECT p.name AS product_name, pv.color AS variant_name, SUM(oi.quantity) AS quantity, pi.image AS image
        FROM order_items oi
        JOIN product_variants pv ON oi.variant_id = pv.variant_id
        JOIN product_images pi ON pv.product_id = pi.product_id AND pv.color = pi.color
        JOIN products p ON pv.product_id = p.product_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE YEAR(o.created_at) = :year AND o.status = 'Đã giao'
        GROUP BY pi.image
        ORDER BY quantity DESC

    ");
        $stmt->execute([':year' => $year]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function increaseStock($variant_id, $quantity)
    {
        $sql = "UPDATE product_variants SET quantity_in_stock = quantity_in_stock + :quantity WHERE variant_id = :variant_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'quantity' => $quantity,
            'variant_id' => $variant_id
        ]);
    }

    public function getTopSellingProductsInLast30Days($limit)
    {
        // Ép kiểu để tránh SQL injection
        $limit = (int) $limit;

        $sql = "
        SELECT 
            p.*, 
            SUM(oi.quantity) AS total_sold
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        JOIN product_variants pv ON oi.variant_id = pv.variant_id
        JOIN products p ON pv.product_id = p.product_id
        WHERE o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY p.product_id
        ORDER BY total_sold DESC
        LIMIT $limit
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(); // KHÔNG truyền $limit ở đây nữa
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getTopSellingProductsAllTime($limit)
    {
        // Ép kiểu để tránh SQL injection
        $limit = (int) $limit;

        $sql = "
        SELECT 
            p.*, 
            SUM(oi.quantity) AS total_sold
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        JOIN product_variants pv ON oi.variant_id = pv.variant_id
        JOIN products p ON pv.product_id = p.product_id
        GROUP BY pv.product_id
        ORDER BY total_sold DESC
        LIMIT $limit
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getNewArrivals($limit)
    {
        $limit = (int) $limit; // Ép kiểu an toàn

        $stmt = $this->db->prepare("
        SELECT * FROM products 
        ORDER BY created_at DESC 
        LIMIT $limit
    ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Top 5 sản phẩm bán chạy
    public function getTop5BestSelling($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT p.name, SUM(oi.quantity) AS total_sold
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        JOIN products p ON .product_id = p.id
        WHERE MONTH(o.created_at) = :month AND YEAR(o.created_at) = :year AND o.status = 'completed'
        GROUP BY p.id
        ORDER BY total_sold DESC
        LIMIT 5
    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return $stmt->fetchAll();
    }

    // Top 5 sản phẩm bán chậm
    public function getTop5SlowSelling($month, $year)
    {
        $stmt = $this->db->prepare("
        SELECT p.name, COALESCE(SUM(od.quantity), 0) AS total_sold
        FROM products p
        LEFT JOIN order_items od ON od.product_id = p.id
        LEFT JOIN orders o ON od.order_id = o.id AND MONTH(o.created_at) = :month AND YEAR(o.created_at) = :year AND o.status = 'completed'
        GROUP BY p.id
        ORDER BY total_sold ASC
        LIMIT 5
    ");
        $stmt->execute(['month' => $month, 'year' => $year]);
        return $stmt->fetchAll();
    }

    // Trong class Product
    public function getLowStockProducts($threshold = 10)
    {
        $stmt = $this->db->prepare("
        SELECT 
            pv.variant_id,
            p.product_id,
            p.name AS product_name,
            pv.color,
            pv.size,
            pv.quantity_in_stock,
            pi.image
        FROM product_variants pv
        JOIN products p ON pv.product_id = p.product_id
        LEFT JOIN product_images pi ON pi.product_id = p.product_id AND pi.color = pv.color
        WHERE pv.quantity_in_stock < :threshold AND pv.deleted_at IS null
    ");
        $stmt->execute([':threshold' => $threshold]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
}
