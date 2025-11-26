<?php
// Cài đặt SDK Google Cloud Dialogflow
require __DIR__ . '/../vendor/autoload.php';

use Google\Cloud\Dialogflow\V2\SessionsClient;
use Google\Cloud\Dialogflow\V2\TextInput;
use Google\Cloud\Dialogflow\V2\QueryInput;

exit;
session_start();

// Thay thế 'your-project-id' bằng Project ID của bạn
$projectId = 'your-project-id'; // Project ID của Google Cloud
$sessionId = session_id(); // Sử dụng session của người dùng để tạo một phiên làm việc duy nhất với Dialogflow

// Tạo đối tượng SessionClient
$sessionClient = new SessionsClient();
$session = $sessionClient->sessionName($projectId, $sessionId);

// Nhận tin nhắn của người dùng từ POST request
$userMessage = isset($_POST['message']) ? $_POST['message'] : '';

// Tạo TextInput để gửi đến Dialogflow
$textInput = new TextInput();
$textInput->setText($userMessage);
$textInput->setLanguageCode('en'); // Ngôn ngữ của người dùng (tiếng Anh)

$queryInput = new QueryInput();
$queryInput->setText($textInput);

// Gửi yêu cầu đến Dialogflow và nhận phản hồi
$response = $sessionClient->detectIntent($session, $queryInput);

// Lấy kết quả từ Dialogflow
$queryResult = $response->getQueryResult();
$botResponse = $queryResult->getFulfillmentText(); // Lấy phản hồi của chatbot

// Trả về câu trả lời của chatbot
echo $botResponse;
