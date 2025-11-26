<?php
require_once __DIR__ . '/../../src/bootstrap.php';

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Tiêu đề cột
$sheet->setCellValue('A1', 'ID');
$sheet->setCellValue('B1', 'Username');
$sheet->setCellValue('C1', 'Email');
$sheet->setCellValue('D1', 'Phone');
$sheet->setCellValue('E1', 'Role');
$sheet->setCellValue('F1', 'Address');
$sheet->setCellValue('G1', 'Gender');
$sheet->setCellValue('H1', 'DOB');

// Lấy dữ liệu từ database
$users = $PDO->query("SELECT user_id, username, email, phone, role, address, gender, dob FROM user");

$row = 2;
while ($data = $users->fetch(PDO::FETCH_ASSOC)) {
    $sheet->setCellValue('A' . $row, $data['user_id']);
    $sheet->setCellValue('B' . $row, $data['username']);
    $sheet->setCellValue('C' . $row, $data['email']);
    $sheet->setCellValue('D' . $row, $data['phone']);
    $sheet->setCellValue('E' . $row, $data['role']);
    $sheet->setCellValue('F' . $row, $data['address']);
    $sheet->setCellValue('G' . $row, $data['gender']);
    $sheet->setCellValue('H' . $row, $data['dob']);
    $row++;
}

// Xuất file
$writer = new Xlsx($spreadsheet);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="users.xlsx"');

$writer->save("php://output");
exit;
