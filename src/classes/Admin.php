<?php

namespace LVTN;

use PDO;

class Admin
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Thêm Admin mới
    public function addAdmin(int $userId): bool
    {
        $permission = 'full_access';
        $query = "INSERT INTO admin (user_id, permission) VALUES (:user_id, :permission)";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            'user_id' => $userId,
            'permission' => $permission
        ]);
    }

    // Cập nhật quyền hạn của Admin
    public function updatePermission(int $userId, string $permission): bool
    {
        $query = "UPDATE admin SET permission = :permission WHERE user_id = :user_id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            'user_id' => $userId,
            'permission' => $permission
        ]);
    }

    // Xóa Admin
    public function deleteAdmin(int $userId): bool
    {
        $query = "DELETE FROM admin WHERE user_id = :user_id";
        $stmt = $this->db->prepare($query);
        return $stmt->execute(['user_id' => $userId]);
    }

    // Lấy thông tin Admin theo user_id
    public function getAdminByUserId(int $userId): ?object
    {
        $query = "SELECT * FROM admin WHERE user_id = :user_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch(PDO::FETCH_OBJ) ?: null;
    }
}
