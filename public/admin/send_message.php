<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\ChatMessage;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $chat = new ChatMessage($PDO);

    $sender = 'shop';
    $message = $_POST['message'] ?? '';
    $user_id = $_POST['user_id'];
    $image_path = null;

    // Xử lý ảnh nếu có
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../public/uploads/chat/';
        $fileName = time() . '_' . basename($_FILES['image']['name']);
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
            $image_path = $fileName;
        }
    }

    // ✅ Lưu vào DB
    $messageData = $chat->saveMessage($sender, $sender, $message, $image_path, $user_id);

    // ✅ Trả về JSON cho admin
    header('Content-Type: application/json');
    echo json_encode($messageData);

    // ✅ Gửi WebSocket để client (user) nhận được ngay
    $socketData = [
        'type' => 'new_message',
        'chat_type' => 'shop',
        'sender' => 'shop',
        'message' => $messageData['message'],
        'image_path' => $messageData['image_path'],
        'created_at' => $messageData['created_at'],
        'user_id' => $user_id,
        'id' => $messageData['id']
    ];

    $socket = stream_socket_client("tcp://127.0.0.1:8080", $errno, $errstr, 1);
    if ($socket) {
        fwrite($socket, json_encode($socketData));
        fclose($socket);
    } else {
        error_log("Không kết nối được WebSocket: $errstr ($errno)");
    }
}
