<?php
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Expense;
use LVTN\Staff;

$expense = new Expense($PDO);
$staff = new Staff($PDO);

$staff_id = $_GET['staff_id'] ?? '';
$month = $_GET['month'] ?? '';

if (!$staff_id || !$month) {
    echo json_encode(['error' => 'Thiếu dữ liệu']);
    exit;
}

$paid = $expense->hasPayrollForMonth($staff_id, $month);

if ($paid) {
    echo json_encode(['paid' => true]);
} else {
    $staffData = $staff->getByStaffId($staff_id);
    echo json_encode([
        'paid' => false,
        'base_salary' => $staffData->salary ?? 0,
        'bonus' => $staffData->commission ?? 0
    ]);
}
