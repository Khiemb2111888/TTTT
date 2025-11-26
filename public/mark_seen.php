<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\ChatMessage;

$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    http_response_code(401);
    echo 'Chưa đăng nhập';
    exit;
}

$chat = new ChatMessage($PDO);
$chat->markMessagesAsSeenByUser($userId);
echo 'Đã cập nhật';
