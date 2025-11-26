<?php

namespace LVTN;

use PDO;

class Address
{
    private ?PDO $db;

    public function __construct(?PDO $pdo)
    {
        $this->db = $pdo;
    }


    // Lấy tất cả các tỉnh
    public function getAllProvinces()
    {
        $sql = "SELECT * FROM provinces";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_OBJ);  // Trả về tất cả các tỉnh
    }

    // Lấy tất cả các xã/phường theo province_id
    public function getWardsByProvinceId($provinceId)
    {
        $sql = "SELECT name FROM wards WHERE province_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$provinceId]);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);  // Trả về tất cả các xã/phường của tỉnh
    }

    // Lấy thông tin tỉnh theo ID
    public function getProvinceById($provinceId)
    {
        $sql = "SELECT * FROM provinces WHERE province_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$provinceId]);
        return $stmt->fetch(\PDO::FETCH_OBJ);  // Trả về thông tin tỉnh
    }

    // Lấy thông tin xã/phường theo ID
    public function getWardById($wardId)
    {
        $sql = "SELECT * FROM wards WHERE ward_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$wardId]);
        return $stmt->fetch(\PDO::FETCH_OBJ);  // Trả về thông tin xã/phường
    }
}
