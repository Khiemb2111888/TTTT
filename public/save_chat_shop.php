<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\ChatMessage;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $chat = new ChatMessage($PDO);

    $sender = 'user';
    $user_id = $_SESSION['user_id'] ?? null;  // hoặc lấy từ form nếu chưa login
    $message = $_POST['message'] ?? '';
    $image_path = null;

    if (!$user_id) {
        http_response_code(400);
        echo json_encode(['error' => 'User not logged in']);
        exit;
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../public/uploads/chat/';
        $fileName = time() . '_' . basename($_FILES['image']['name']);
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $image_path = $fileName;
        }
    }

    $result = $chat->saveMessage($sender, 'shop', $message, $image_path, $user_id);
    header('Content-Type: application/json');
    echo json_encode($result);
}
