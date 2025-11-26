<?php
// webhook.php — Dành cho Dialogflow webhook

// CORS cho testing (bạn có thể bỏ nếu không gọi từ JS)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");

// Trả về nếu là preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Nhận dữ liệu từ Dialogflow
$request = json_decode(file_get_contents('php://input'), true);
$parameters = $request['queryResult']['parameters'] ?? [];

// Lấy thông tin height
$height = null;
if (isset($parameters['height_custom'])) {
    if (is_array($parameters['height_custom']) && isset($parameters['height_custom']['amount'])) {
        // Trường hợp Dialogflow trả về dạng object với unit
        $amount = floatval($parameters['height_custom']['amount']);
        $unit = strtolower($parameters['height_custom']['unit'] ?? 'cm');
        if ($unit === 'm') {
            $height = intval($amount * 100); // 1.7 m => 170 cm
        } else {
            $height = intval($amount);
        }
    } else {
        // Trường hợp là số nguyên
        $height = intval($parameters['height_custom']);
    }
}

// Lấy cân nặng
$weight = isset($parameters['weight_custom']) ? intval($parameters['weight_custom']) : null;

// Lấy loại sản phẩm
$productType = isset($parameters['product_type']) ? strtolower(trim($parameters['product_type'])) : null;
if ($productType === '') $productType = null;

// Kiểm tra thiếu dữ liệu
$missing = [];
if (!$height) $missing[] = "chiều cao";
if (!$weight) $missing[] = "cân nặng";
if (!$productType) $missing[] = "loại sản phẩm (áo, quần, váy, đầm)";

if (!empty($missing)) {
    $responseText = "Vui lòng cung cấp thêm " . implode(", ", $missing) . " để mình tư vấn size cho bạn nhé!";
} else {
    // Dự đoán size đơn giản
    $size = 'M';
    if ($weight < 45 || $height < 155) {
        $size = 'S';
    } elseif ($weight > 60 || $height > 170) {
        $size = 'L';
    }

    $responseText = "Với chiều cao $height cm, cân nặng $weight kg, bạn nên mặc $productType size $size.";
}

// Trả kết quả về cho Dialogflow
echo json_encode([
    "fulfillmentText" => $responseText
]);
