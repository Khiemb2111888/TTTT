<?php
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\Address;

$provinceId = $_GET['province_id'] ?? null;

if ($provinceId) {
    $address = new address($PDO);
    $districts = $address->getWardsByProvinceId($provinceId);

    echo json_encode(['districts' => $districts]);
}
