<?php
require __DIR__ . '/../public/vendor/autoload.php';

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;

class ChatServer implements MessageComponentInterface
{
    protected $clients;
    protected $userClients = [];   // [user_id => ConnectionInterface]
    protected $shopClients = [];   // [shop_id => ConnectionInterface]

    public function __construct()
    {
        $this->clients = new \SplObjectStorage;
    }

    public function onOpen(ConnectionInterface $conn)
    {
        $this->clients->attach($conn);
        echo "✅ New connection: {$conn->resourceId}\n";
    }

    public function onMessage(ConnectionInterface $from, $msg)
    {
        $data = json_decode($msg, true);

        if (!is_array($data)) {
            echo "❌ Invalid JSON: $msg\n";
            return;
        }

        // Xử lý đăng ký user hoặc shop
        if ($data['type'] === 'identify') {
            $role = $data['role'] ?? 'user';
            $id = $data['user_id'] ?? null;

            if (!$id) {
                echo "❌ Missing user_id\n";
                return;
            }

            $from->user_id = $id;
            $from->role = $role;

            if ($role === 'shop') {
                $this->shopClients[$id] = $from;
                echo "🔧 Shop $id connected\n";
            } else {
                $this->userClients[$id] = $from;
                echo "👤 User $id connected\n";
            }

            return;
        }

        // Forward tin nhắn từ PHP backend
        if ($data['type'] === 'new_message' && isset($data['user_id'])) {
            $targetUserId = $data['user_id'];

            // Gửi cho user
            if (isset($this->userClients[$targetUserId])) {
                $this->userClients[$targetUserId]->send(json_encode($data));
                echo "📤 Sent to user $targetUserId\n";
            }

            // Gửi cho shop nếu cần
            if (isset($this->shopClients[$targetUserId])) {
                $this->shopClients[$targetUserId]->send(json_encode($data));
                echo "📤 Sent to shop $targetUserId\n";
            }

            return;
        }

        echo "⚠️ Unknown message type\n";
    }

    public function onClose(ConnectionInterface $conn)
    {
        $this->clients->detach($conn);

        if (isset($conn->user_id, $conn->role)) {
            if ($conn->role === 'shop') {
                unset($this->shopClients[$conn->user_id]);
                echo "🔧 Shop {$conn->user_id} disconnected\n";
            } else {
                unset($this->userClients[$conn->user_id]);
                echo "👤 User {$conn->user_id} disconnected\n";
            }
        }
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        echo "❌ Error: {$e->getMessage()}\n";
        $conn->close();
    }
}

// Khởi động server
$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new ChatServer()
        )
    ),
    8080
);

echo "🚀 WebSocket server running on ws://localhost:8080\n";
$server->run();
