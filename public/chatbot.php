<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\ChatMessage;

$chat = new ChatMessage($PDO);

$sender = 'user';

$user_id = $_SESSION['user_id'] ?? null;  // hoặc lấy từ form nếu chưa login

$message = $_POST['message'] ?? '';
$createdAt = date('c');
$chat->saveMessage($sender, 'ai', $message, null, $user_id);

$responseText = "Xin lỗi, tôi chưa hiểu rõ yêu cầu của bạn.";

function textToNumber($text)
{
    $map = [
        'một' => 1,
        'hai' => 2,
        'ba' => 3,
        'bốn' => 4,
        'năm' => 5,
        'sáu' => 6,
        'bảy' => 7,
        'tám' => 8,
        'chín' => 9,
        'mười' => 10,
        'mươi' => 10,
        'trăm' => 100,
        'nghìn' => 1000,
        'linh' => 0
    ];

    $text = strtolower(trim($text));
    $text = str_replace(['rưỡi'], ' 5 ', $text); // rưỡi → 5
    $words = preg_split('/[\s-]+/', $text);

    $total = 0;
    $current = 0;

    foreach ($words as $word) {
        if (isset($map[$word])) {
            $num = $map[$word];
            if ($num === 100 || $num === 10 || $num === 1000) {
                $current = $current ?: 1;
                $current *= $num;
            } else {
                $current += $num;
            }
        }
    }

    return $total + $current;
}


function extractHeight($text)
{
    // Bắt thêm trường hợp như 'm7' hoặc 'm65'
    if (preg_match('/m(\d{1,2})/', $text, $matches)) {
        $cmPart = (int)$matches[1];
        if ($cmPart < 10) {
            // m7 => 1m7 = 170 cm
            return 100 + $cmPart * 10;
        } else {
            // m65 => 1m65 = 165 cm
            return 100 + $cmPart;
        }
    }


    // 1. 1m65, 1m 50, 1 m 50
    if (preg_match('/(\d{1,2})\s*m\s*[\s]?(\d{1,2})?/', $text, $matches)) {
        $m = (int)$matches[1];
        $cm = isset($matches[2]) ? (int)$matches[2] : 0;
        return $m * 100 + $cm;
    }

    // 2. 150cm
    if (preg_match('/(\d{3})\s*cm/', $text, $matches)) {
        return (int)$matches[1];
    }

    // 3. mét rưỡi, một mét rưỡi, một mét sáu năm
    if (preg_match('/(một|hai|ba|bốn|năm|sáu|bảy|tám|chín|mười)(\s+)?mét(\s+)?(rưỡi|[a-z\s]+)?/u', $text, $matches)) {
        return textToNumber($matches[0]) * 100; // giả định đơn vị là mét
    }

    // 4. Dạng số thuần
    if (preg_match_all('/\d+/', $text, $matches)) {
        foreach ($matches[0] as $num) {
            if ((int)$num >= 140 && (int)$num <= 200) {
                return (int)$num;
            }
        }
    }

    return null;
}

function extractWeight($text)
{
    // 1. Dạng kg: 40kg, 40 kg, 40 kí, 40 kilogam
    if (preg_match('/(\d+)\s?(kg|ký|kí|kí lô|kí lô gam|kilogam)/u', $text, $matches)) {
        return (int)$matches[1];
    }

    // 2. Dạng viết chữ: bốn mươi ký
    if (preg_match('/(một|hai|ba|bốn|năm|sáu|bảy|tám|chín|mười|mươi|linh|trăm|nghìn|rưỡi)+\s*(ký|kg|kilogam)/u', $text, $matches)) {
        return textToNumber($matches[0]);
    }

    // 3. Số đơn thuần
    if (preg_match_all('/\d+/', $text, $matches)) {
        foreach ($matches[0] as $num) {
            if ((int)$num >= 30 && (int)$num <= 150) {
                return (int)$num;
            }
        }
    }

    return null;
}


// Hàm trích xuất loại sản phẩm (áo thun, áo khoác, đầm, quần, ...)
function extractProduct($text)
{
    $products = [
        'áo thun',
        'áo sơ mi',
        'áo polo',
        'áo hoodie',
        'áo khoác',
        'áo vest',
        'áo len',
        'áo cardigan',
        'áo blazer',
        'áo gió',
        'áo nỉ',
        'áo tanktop',
        'áo 2 dây',
        'áo ba lỗ',
        'áo croptop',
        'áo dài tay',
        'áo không tay',

        'quần jean',
        'quần tây',
        'quần kaki',
        'quần jogger',
        'quần short',
        'quần legging',
        'quần culottes',
        'quần lửng',
        'quần thể thao',

        'váy',
        'váy xòe',
        'váy ôm',
        'váy chữ A',
        'váy maxi',
        'váy công sở',
        'váy tennis',
        'váy suông',
        'váy đuôi cá',
        'váy body',

        'đầm',
        'đầm suông',
        'đầm ôm',
        'đầm dạ hội',
        'đầm maxi',
        'đầm dự tiệc',
        'đầm công sở',
        'đầm xếp ly',
        'đầm trễ vai',

        'bộ đồ',
        'bộ thể thao',
        'đồ ngủ',
        'đồ bộ',
        'đồ mặc nhà',
        'đồ lót',
    ];

    foreach ($products as $product) {
        if (stripos($text, $product) !== false) {
            return $product;
        }
    }
    return 'sản phẩm này';
}

// Hàm tư vấn size dựa vào cân nặng
function tuVanSize($height, $weight, $product)
{
    if (!$height || !$weight) return "Bạn vui lòng cung cấp đủ chiều cao và cân nặng.";

    // Chuẩn hóa tên sản phẩm về chữ thường
    $product = strtolower($product);

    // Tư vấn size số cho các loại quần
    if (strpos($product, 'quần') !== false) {
        if ($weight < 50) $size = 28;
        elseif ($weight <= 55) $size = 29;
        elseif ($weight <= 60) $size = 30;
        elseif ($weight <= 65) $size = 31;
        elseif ($weight <= 70) $size = 32;
        elseif ($weight <= 75) $size = 33;
        elseif ($weight <= 80) $size = 34;
        else $size = 36;

        return "Với chiều cao {$height}cm và cân nặng {$weight}kg, bạn nên chọn **size quần {$size}** cho {$product}.";
    }

    // Ngược lại, tư vấn size chữ cho áo, váy, đầm, hoodie, v.v.
    if ($weight < 50) $size = 'S';
    elseif ($weight <= 65) $size = 'M';
    elseif ($weight <= 75) $size = 'L';
    else $size = 'XL';

    return "Với chiều cao {$height}cm và cân nặng {$weight}kg, bạn nên chọn **size {$size}** cho {$product}.";
}


// Thực hiện trích xuất
$height = extractHeight($message);
$weight = extractWeight($message);
$product = extractProduct($message);

// Trả lời
$responseText = tuVanSize($height, $weight, $product);

$chat->saveMessage('ai', 'ai', $responseText, null, $user_id);

echo json_encode([
    'reply' => $responseText,
    'message' => $message,
    'user_id' => $user_id,
    'created_at' => $createdAt,
]);
