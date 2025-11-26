<?php

namespace LVTN;

use PDO;

class ProductVariant
{
    private ?PDO $db;

    // Các thuộc tính của bảng `product_variants`
    private $variant_id;
    private $product_id;
    private $size;
    private $color;
    private $purchase_price;
    private $sale_price;
    private $quantity_in_stock;
    private $created_at;
    private $updated_at;
    private $deleted_at;

    // Constructor nhận đối tượng PDO
    public function __construct(?PDO $pdo)
    {
        $this->db = $pdo;
    }

    // Lấy tất cả các variants của sản phẩm
    public function getAllVariantsByProductId($product_id)
    {
        $stmt = $this->db->prepare("SELECT pv.*, pi.image FROM product_variants pv
                                     LEFT JOIN product_images pi ON pi.product_id = pv.product_id AND pi.color = pv.color
                                     WHERE pv.product_id = :product_id AND pv.deleted_at IS NULL");
        $stmt->bindParam(':product_id', $product_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Lấy thông tin variant theo variant_id
    public function getVariantById($variant_id)
    {
        $sql = "SELECT pv.*, p.name AS product_name
                FROM product_variants pv
                JOIN products p ON p.product_id = pv.product_id
                WHERE pv.variant_id = :variant_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['variant_id' => $variant_id]);

        $variant = $stmt->fetch(PDO::FETCH_OBJ);

        if ($variant) {
            return $variant;
        } else {
            return null; // Trả về null nếu không tìm thấy biến thể
        }
    }

    public function getVariantsByProductId($product_id)
    {
        $stmt = $this->db->prepare("
        SELECT *
        FROM product_variants
        WHERE product_id = :product_id
          AND deleted_at IS NULL
    ");
        $stmt->execute(['product_id' => $product_id]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    // Thêm variant mới
    public function addVariant($product_id, $size, $color, $purchase_price, $quantity_in_stock): ?string
    {
        // Tính giá bán là giá nhập + 35%
        $sale_price = $purchase_price * 1.35;

        $variant_id = 'VAR' . uniqid(); // Tạo variant_id tự động

        $query = "INSERT INTO product_variants (variant_id, product_id, size, color, purchase_price, sale_price, quantity_in_stock, created_at, updated_at)
                  VALUES (:variant_id, :product_id, :size, :color, :purchase_price, :sale_price, :quantity_in_stock, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':variant_id', $variant_id);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':size', $size);
        $stmt->bindParam(':color', $color);
        $stmt->bindParam(':purchase_price', $purchase_price);
        $stmt->bindParam(':sale_price', $sale_price);
        $stmt->bindParam(':quantity_in_stock', $quantity_in_stock);

        if ($stmt->execute()) {
            return $variant_id;
        }

        return null;
    }

    public function updateVariantPrice($variantId, $salePrice)
    {
        $sql = "UPDATE product_variants SET sale_price = :sale_price WHERE variant_id = :variant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':sale_price', $salePrice, PDO::PARAM_INT);
        $stmt->bindParam(':variant_id', $variantId, PDO::PARAM_STR);

        return $stmt->execute();
    }

    public function updateStockAndPrice(string $variantId, int $newStock): bool
    {
        $stmt = $this->db->prepare("UPDATE product_variants SET quantity_in_stock = :stock WHERE variant_id = :variant_id");
        return $stmt->execute([
            ':stock' => $newStock,
            ':variant_id' => $variantId
        ]);
    }
    // Cập nhật thông tin variant
    public function updateVariant($variant_id, $size, $color, $purchase_price, $quantity_in_stock): bool
    {
        // Tính giá bán là giá nhập + 35%
        $sale_price = $purchase_price * 1.35;

        $query = "UPDATE product_variants SET
                size = :size,
                color = :color,
                purchase_price = :purchase_price,
                sale_price = :sale_price,
                quantity_in_stock = :quantity_in_stock,
                updated_at = CURRENT_TIMESTAMP
              WHERE variant_id = :variant_id AND deleted_at IS NULL";

        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':variant_id', $variant_id);
        $stmt->bindParam(':size', $size);
        $stmt->bindParam(':color', $color);
        $stmt->bindParam(':purchase_price', $purchase_price);
        $stmt->bindParam(':sale_price', $sale_price);
        $stmt->bindParam(':quantity_in_stock', $quantity_in_stock);

        return $stmt->execute();
    }


    // Xóa variant (soft delete, set deleted_at)
    public function deleteVariant($variant_id): bool
    {
        $query = "UPDATE product_variants SET deleted_at = CURRENT_TIMESTAMP WHERE variant_id = :variant_id";
        $stmt = $this->db->prepare($query);

        $stmt->bindParam(':variant_id', $variant_id);

        return $stmt->execute();
    }

    // Lưu hình ảnh vào bảng product_image
    public function addVariantImage($product_id, $color, $image): bool
    {
        // Tạo image_id dạng chuỗi
        $image_id = 'IMG' . uniqid(); // Dùng uniqid() tạo chuỗi ID duy nhất

        // Chuẩn bị câu lệnh SQL để thêm hình ảnh vào bảng product_image
        $query = "INSERT INTO product_images (image_id, product_id, color, image, created_at, updated_at) 
                VALUES (:image_id, :product_id, :color, :image, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";

        // Thực thi câu lệnh SQL
        $stmt = $this->db->prepare($query);

        // Bind tham số vào câu lệnh SQL
        $stmt->bindParam(':image_id', $image_id);  // Bind image_id dạng chuỗi
        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':color', $color);
        $stmt->bindParam(':image', $image);

        // Thực thi và kiểm tra kết quả
        return $stmt->execute();
    }

    // Tìm kiếm variant theo tên sản phẩm (hoặc các thuộc tính khác)
    public function searchVariantsByProductName($name)
    {
        $stmt = $this->db->prepare("SELECT pv.* FROM product_variants pv
                                    JOIN products p ON pv.product_id = p.product_id
                                    WHERE p.name LIKE :name AND pv.deleted_at IS NULL");
        $stmt->bindValue(':name', '%' . $name . '%');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }

    public function getVariantIdByAttributes(string $product_id, string $color, string $size)
    {
        $sql = "
            SELECT variant_id,sale_price
            FROM product_variants
            WHERE product_id = :product_id
              AND color = :color
              AND size = :size
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'product_id' => $product_id,
            'color' => $color,
            'size' => $size
        ]);

        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function getAvailableColorsByProductId($productId)
    {
        $stmt = $this->db->prepare("
        SELECT DISTINCT color
        FROM product_variants pv
        WHERE pv.product_id = :product_id
    ");
        $stmt->execute(['product_id' => $productId]);
        return $stmt->fetchAll(PDO::FETCH_OBJ); // Trả về mảng đối tượng


    }

    public function getAvailableSizesByProductId($productId)
    {
        $stmt = $this->db->prepare("
        SELECT DISTINCT size 
        FROM product_variants pv
        WHERE pv.product_id = :product_id
    ");
        $stmt->execute(['product_id' => $productId]);
        return $stmt->fetchAll(PDO::FETCH_OBJ); // Trả về mảng đối tượng


    }

    public function updateStock($variant_id, $quantity)
    {
        $sql = "UPDATE product_variants SET quantity_in_stock = quantity_in_stock + :quantity WHERE variant_id = :variant_id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':variant_id', $variant_id, PDO::PARAM_STR);
        $stmt->execute();
    }

    public function getVariantByColorAndSize(string $productId, string $color, string $size)
    {
        $stmt = $this->db->prepare("SELECT * FROM product_variants WHERE product_id = :product_id AND color = :color AND size = :size LIMIT 1");
        $stmt->execute([
            ':product_id' => $productId,
            ':color' => $color,
            ':size' => $size
        ]);
        return $stmt->fetch(PDO::FETCH_OBJ);
    }
    public function getProductIdByVariantId($variantId)
    {
        $stmt = $this->db->prepare("SELECT product_id FROM product_variants WHERE variant_id = :variant_id");
        $stmt->execute(['variant_id' => $variantId]);
        return $stmt->fetchColumn();
    }
}
