<?php

namespace LVTN;

use PDO;

class Category
{
    protected ?PDO $db;

    public function __construct(?PDO $pdo)
    {
        $this->db = $pdo;
    }

    // Thêm một danh mục mới
    public function create($name, $description)
    {
        // Lấy ID lớn nhất hiện tại
        $stmt = $this->db->query("SELECT MAX(category_id) AS max_id FROM categories");
        $maxId = $stmt->fetchColumn();

        // Nếu chưa có bản ghi, bắt đầu từ CAT001
        if (!$maxId) {
            $newId = 'CAT001';
        } else {
            $number = (int) substr($maxId, 3); // Lấy phần số từ CATxxx
            $newId = 'CAT' . str_pad($number + 1, 3, '0', STR_PAD_LEFT);
        }

        // Thêm danh mục mới
        $stmt = $this->db->prepare("
        INSERT INTO categories (category_id, name, description) 
        VALUES (:id, :name, :description)
    ");
        $stmt->execute([
            'id' => $newId,
            'name' => $name,
            'description' => $description
        ]);

        return $newId;
    }


    // Lấy danh mục theo ID
    public function getById($id)
    {
        $stmt = $this->db->prepare("
            SELECT * FROM categories WHERE id = :id
        ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(\PDO::FETCH_OBJ);
    }
    public function getCategoryNameById($category_id)
    {
        // Truy vấn để lấy tên danh mục từ bảng categories
        $stmt = $this->db->prepare("SELECT name FROM categories WHERE category_id = :category_id");
        $stmt->bindParam(':category_id', $category_id);
        $stmt->execute();

        // Lấy kết quả và trả về tên danh mục
        $category = $stmt->fetch(PDO::FETCH_OBJ);
        return $category ? $category->name : 'Không có danh mục'; // Trả về 'Không có danh mục' nếu không tìm thấy
    }

    // Lấy tất cả danh mục
    public function getAllCategories()
    {
        $stmt = $this->db->prepare("SELECT * FROM categories");
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
    public function getCategories()
    {
        $stmt = $this->db->prepare("SELECT * FROM categories");
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }
    // Cập nhật danh mục
    public function update($id, $name, $description)
    {
        $stmt = $this->db->prepare("
            UPDATE categories 
            SET name = :name, description = :description 
            WHERE id = :id
        ");
        return $stmt->execute([
            'id' => $id,
            'name' => $name,
            'description' => $description
        ]);
    }

    // Xóa danh mục
    public function delete($id)
    {
        $stmt = $this->db->prepare("
            DELETE FROM categories WHERE id = :id
        ");
        return $stmt->execute(['id' => $id]);
    }

    public function getByName($name)
    {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE name = ?");
        $stmt->execute([$name]);
        return $stmt->fetch(PDO::FETCH_OBJ);
    }
}
