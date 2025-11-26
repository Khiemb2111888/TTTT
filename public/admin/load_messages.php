<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\ChatMessage;

function formatMessageTime($time)
{
    $today = date('Y-m-d');
    $msgDay = date('Y-m-d', strtotime($time));
    return ($msgDay === $today) ? date('H:i', strtotime($time)) : date('H:i d/m/Y', strtotime($time));
}

if (!isset($_GET['user_id'])) exit;

$chat = new ChatMessage($PDO);
$chat->markMessagesAsSeenByShop($_GET['user_id']);
$messages = $chat->getChatWithUser($_GET['user_id']);
echo json_encode($messages);
