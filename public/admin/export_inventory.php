<?php
require_once __DIR__ . '/../../src/bootstrap.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('defaultFont', 'DejaVu Sans');
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

// Lấy dữ liệu tồn kho từ bảng product_variants và product
$categoryId = $_GET['category_id'] ?? null;

if ($categoryId) {
    // Lọc theo danh mục
    $stmt = $PDO->prepare("
        SELECT 
            v.variant_id, v.product_id, v.color, v.size, v.quantity_in_stock,
            p.name AS product_name
        FROM product_variants v
        JOIN products p ON p.product_id = v.product_id
        WHERE p.category_id = :category_id
    ");
    $stmt->execute(['category_id' => $categoryId]);
} else {
    // Lấy tất cả
    $stmt = $PDO->prepare("
        SELECT 
            v.variant_id, v.product_id, v.color, v.size, v.quantity_in_stock,
            p.name AS product_name
        FROM product_variants v
        JOIN products p ON p.product_id = v.product_id
    ");
    $stmt->execute();
}
$variants = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Hàm lấy ảnh theo product_id và color
function getProductImage($pdo, $product_id, $color)
{
    $stmt = $pdo->prepare("
        SELECT image FROM product_images 
        WHERE product_id = :product_id AND color = :color 
        LIMIT 1
    ");
    $stmt->execute([
        'product_id' => $product_id,
        'color' => $color,
    ]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['image'] : null;
}

// Bắt đầu render HTML
$html = '<h2 style="font-family: DejaVu Sans;">Phiếu Xuất Tồn Kho</h2>';
$html .= '<table border="1" cellspacing="0" cellpadding="5" style="font-family: DejaVu Sans; border-collapse: collapse; width: 100%;">
    <thead>
        <tr style="background-color: #f0f0f0;">
            <th>STT</th>
            <th>Sản phẩm</th>
            <th>Màu</th>
            <th>Size</th>
            <th>Tồn kho</th>
            <th>Hình ảnh</th>
        </tr>
    </thead>
    <tbody>';

$index = 1;
foreach ($variants as $row) {
    $image = getProductImage($PDO, $row['product_id'], $row['color']);

    if ($image) {
        $absolutePath = __DIR__ . '/uploads/product_variants/' . $image;
        if (file_exists($absolutePath)) {
            $imageData = base64_encode(file_get_contents($absolutePath));
            $mimeType = mime_content_type($absolutePath);
            $imageTag = '<img src="data:' . $mimeType . ';base64,' . $imageData . '" width="60" height="60" style="object-fit:cover;" />';
        } else {
            $imageTag = 'Không có ảnh';
        }
    } else {
        $imageTag = 'Không có ảnh';
    }

    $html .= '<tr>
                <td>' . $index++ . '</td>
                <td>' . htmlspecialchars($row['product_name']) . '</td>
                <td>' . htmlspecialchars($row['color']) . '</td>
                <td>' . htmlspecialchars($row['size']) . '</td>
                <td>' . $row['quantity_in_stock'] . '</td>
                <td>' . $imageTag . '</td>
              </tr>';
}

$html .= '</tbody></table>';

// Xuất file PDF
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("phieu_xuat_tonkho.pdf", ["Attachment" => true]);
exit;
