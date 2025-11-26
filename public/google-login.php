<?php
require_once __DIR__ . '/vendor/autoload.php';

// Khởi tạo Google Client
$client = new Google_Client();

$client->setRedirectUri('http://localhost/lvtn/public/google-callback.php');
$client->addScope("email");
$client->addScope("profile");

// Thêm prompt=select_account vào để luôn yêu cầu người dùng chọn tài khoản
$client->setPrompt('select_account');

// Tạo URL đăng nhập
$loginUrl = $client->createAuthUrl();

// Chuyển hướng người dùng đến Google OAuth2
header("Location: " . $loginUrl);
exit();
