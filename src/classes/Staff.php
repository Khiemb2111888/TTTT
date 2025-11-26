<?php

namespace LVTN;

use PDO;
use Ramsey\Uuid\Uuid;

class Staff
{
    private ?PDO $db;

    public function __construct(?PDO $db)
    {
        $this->db = $db;
    }

    public function addStaff($userId, $staffType): ?string
    {
        // Tạo mã nhân viên kiểu NVGH-<uuid>
        $staffId = 'NV' . uniqid();

        // Giá trị mặc định
        $salary = 3000000;
        $commission = 0.00;

        $query = "INSERT INTO staff (staff_id, user_id, salary, commission, staff_type) 
                  VALUES (:staff_id, :user_id, :salary, :commission, :staff_type)";

        $stmt = $this->db->prepare($query);
        $success = $stmt->execute([
            'staff_id' => $staffId,
            'user_id' => $userId,
            'salary' => $salary,
            'commission' => $commission,
            'staff_type' => $staffType
        ]);

        return $success ? $staffId : null;
    }



    public function getByStaffId($staffId)
    {
        $stmt = $this->db->prepare("
            SELECT s.*, u.username, u.email, u.phone, u.address 
            FROM staff s
            JOIN user u ON s.user_id = u.user_id
            WHERE s.staff_id = :staff_id
        ");
        $stmt->execute([':staff_id' => $staffId]);
        return $stmt->fetch(PDO::FETCH_OBJ);
    }


    // Lấy danh sách toàn bộ nhân viên
    public function getAll()
    {
        $stmt = $this->db->query("
            SELECT s.*, u.* 
            FROM staff s
            JOIN user u ON s.user_id = u.user_id
        ");
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }


    // Cập nhật thông tin nhân viên
    public function update($staffId, $salary, $staffType)
    {
        $stmt = $this->db->prepare("
            UPDATE staff 
            SET salary = :salary, staff_type = :staff_type
            WHERE staff_id = :staff_id
        ");
        return $stmt->execute([
            ':salary' => $salary,
            ':staff_type' => $staffType,
            ':staff_id' => $staffId
        ]);
    }

    // Xoá nhân viên
    public function delete($staffId)
    {
        $stmt = $this->db->prepare("DELETE FROM staff WHERE staff_id = :staff_id");
        return $stmt->execute([':staff_id' => $staffId]);
    }

    public function getStaffRole($userId)
    {
        // Truy vấn để lấy staff_type từ bảng staff dựa vào user_id
        $query = "SELECT staff_type FROM staff WHERE user_id = :user_id";
        $stmt = $this->db->prepare($query);

        // Thực thi câu truy vấn và truyền vào user_id
        $stmt->execute(['user_id' => $userId]);

        // Nếu tìm thấy kết quả, trả về staff_type (vai trò)
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result) {
            return $result['staff_type'];
        }

        // Nếu không tìm thấy, trả về null hoặc một thông báo lỗi nếu cần
        return null;
    }

    public function getById($user_id)
    {
        $sql = "
        SELECT s.*, u.username, u.email, u.phone, u.address 
        FROM staff s
        JOIN user u ON s.user_id = u.user_id
        WHERE u.user_id = :user_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $user_id]);

        return $stmt->fetch(PDO::FETCH_OBJ);
    }

    public function resetCommission(string $staffId): bool
    {
        $stmt = $this->db->prepare("UPDATE staff SET commission = 0 WHERE staff_id = :staff_id");
        return $stmt->execute([':staff_id' => $staffId]);
    }
}
