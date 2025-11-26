<?php

namespace LVTN;

use PDO;

class ChatMessage
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Lưu tin nhắn (chỉ lưu khi có user_id)
    public function saveMessage($sender, $type, $message, $image_path = null, $user_id = null)
    {
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        if ($user_id === null) return null;
        $id = uniqid('msg_');
        $createdAt = date('Y-m-d H:i:s');

        $sql = "INSERT INTO chat_messages (
                id, user_id, sender, message, image_path, type, created_at
            ) VALUES (
                :id, :user_id, :sender, :message, :image_path, :type, :created_at
            )";

        $stmt = $this->pdo->prepare($sql);

        $data = [
            ':id'         => $id,
            ':user_id'    => $user_id,
            ':sender'     => $sender,
            ':message'    => $message,
            ':image_path' => $image_path,
            ':type'       => $type,
            ':created_at' => $createdAt
        ];

        $stmt->execute($data);

        // ✅ Trả về toàn bộ thông tin vừa lưu
        return [
            'id' => $id,
            'user_id' => $user_id,
            'sender' => $sender,
            'message' => $message,
            'image_path' => $image_path,
            'type' => $type,
            'created_at' => $createdAt,
            'status' => 'sent'
        ];
    }


    public function getMessages($type, $userId, $beforeTime = null, $limit = 10)
    {
        $sql = "SELECT * FROM chat_messages 
            WHERE type = :type AND user_id = :user_id";

        if ($beforeTime) {
            $sql .= " AND created_at < :before_time";
        }

        $sql .= " ORDER BY created_at DESC LIMIT :limit";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':user_id', $userId);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);

        if ($beforeTime) {
            $stmt->bindValue(':before_time', date('Y-m-d H:i:s', strtotime($beforeTime)));
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC); // dữ liệu trả về đúng dạng
    }

    public function getRecentChatUsers()
    {
        $sql = "
        SELECT 
            cm.user_id,
            u.username,
            u.avatar,
            MAX(cm.created_at) AS last_time,
            (
                SELECT message 
                FROM chat_messages 
                WHERE user_id = cm.user_id 
                ORDER BY created_at DESC 
                LIMIT 1
            ) AS last_message,
            SUM(
                CASE 
                    WHEN cm.sender = 'user' AND cm.status = 'sent' THEN 1 
                    ELSE 0 
                END
            ) AS unread_count
        FROM chat_messages cm
        JOIN user u ON cm.user_id = u.user_id
        GROUP BY cm.user_id
        ORDER BY last_time DESC
    ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getChatWithUser($userId)
    {
        $sql = "SELECT * FROM chat_messages
            WHERE user_id = :user_id AND type = 'shop'
            ORDER BY created_at ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function markMessagesAsSeenByShop($userId)
    {
        $sql = "UPDATE chat_messages 
            SET status = 'seen' 
            WHERE user_id = :user_id 
              AND sender = 'user' 
              AND status = 'sent'";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
    }

    public function markMessagesAsSeenByUser($userId)
    {
        $sql = "UPDATE chat_messages 
            SET status = 'seen' 
            WHERE user_id = :user_id 
              AND sender = 'shop' 
              AND status = 'sent'";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
    }
}
