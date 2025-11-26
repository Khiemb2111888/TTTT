<?php
require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Cấu hình DomPDF
$options = new Options();
$options->set('defaultFont', 'DejaVu Sans'); // Dùng font hỗ trợ tiếng Việt
$options->set('isHtml5ParserEnabled', true); // Hỗ trợ HTML5 tốt hơn
$options->set('isRemoteEnabled', true); // Cho phép dùng ảnh từ URL

$dompdf = new Dompdf($options);

$html = '<h2 style="font-family: DejaVu Sans;">Danh sách Người Dùng</h2>';
$html .= '<table border="1" cellspacing="0" cellpadding="5" style="font-family: DejaVu Sans;">
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Address</th>
                <th>Gender</th>
                <th>DOB</th>
            </tr>';

// Lấy dữ liệu từ database
$users = $PDO->query("SELECT user_id, username, email, phone, role, address, gender, dob FROM user");

while ($row = $users->fetch(PDO::FETCH_ASSOC)) {
    $html .= '<tr>
                <td>' . $row['user_id'] . '</td>
                <td>' . $row['username'] . '</td>
                <td>' . $row['email'] . '</td>
                <td>' . $row['phone'] . '</td>
                <td>' . $row['role'] . '</td>
                <td>' . $row['address'] . '</td>
                <td>' . $row['gender'] . '</td>
                <td>' . $row['dob'] . '</td>
              </tr>';
}

$html .= '</table>';

// Xuất PDF
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("users.pdf", ["Attachment" => true]);

exit;
