<?php
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\ChatMessage;

header('Content-Type: application/json');
session_start();

$type = $_GET['type'] ?? null;
$userId = $_SESSION['user_id'] ?? null;
$beforeTime = $_GET['before_time'] ?? null;
$limit = 100;

if (!$type || !in_array($type, ['ai', 'shop']) || !$userId) {
    echo json_encode([]);
    exit;
}

$chat = new ChatMessage($PDO);
$messages = $chat->getMessages($type, $userId, $beforeTime, $limit);
echo json_encode($messages);
