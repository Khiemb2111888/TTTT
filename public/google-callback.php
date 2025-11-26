<?php
session_start();
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/../src/bootstrap.php'; // Giả sử bạn đã có kết nối PDO trong bootstrap.php

use LVTN\User;
use LVTN\Customer;
use LVTN\Staff;
// Khởi tạo Google Client
$client = new Google_Client();

$client->setRedirectUri('http://localhost/lvtn/public/google-callback.php');
$client->addScope("email");
$client->addScope("profile");

// Kiểm tra nếu có mã xác thực từ Google
if (isset($_GET['code'])) {
    // Đổi mã xác thực lấy access token
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    if (!isset($token['access_token'])) {
        echo "Lỗi xác thực!";
        exit();
    }

    // Thiết lập access token cho client
    $client->setAccessToken($token['access_token']);

    // Lấy thông tin người dùng từ Google
    $google_service = new Google_Service_Oauth2($client);
    $google_user_info = $google_service->userinfo->get();

    // Lấy thông tin người dùng
    $email = $google_user_info['email'];
    $username = $google_user_info['name'];

    // Kiểm tra nếu email đã tồn tại trong cơ sở dữ liệu
    $user = new User($PDO);
    $existingUser = $user->getUserIdByEmail($email);

    if ($existingUser) {
        // Nếu người dùng đã tồn tại, đăng nhập
        $_SESSION['user_id'] = $existingUser['user_id'];
        $_SESSION['username'] = $existingUser['username'];

        // Kiểm tra vai trò và chuyển hướng người dùng
        if ($existingUser['role'] === 'admin') {
            header("Location: /lvtn/public/admin/manage_users.php");
        } elseif ($existingUser['role'] === 'customer') {
            header("Location: product.php");
        } elseif ($existingUser['role'] === 'staff') {
            $staff = new Staff($PDO);
            $staffRole = $staff->getStaffRole($existingUser['user_id']);

            // Lưu vai trò của nhân viên vào session
            $_SESSION['staff_role'] = $staffRole;


            // Chuyển hướng theo vai trò của nhân viên
            if ($staffRole === 'Giao hàng') {
                header("Location: /lvtn/public/staff/profileStaff.php"); // Trang nhân viên giao hàng
            } elseif ($staffRole === 'Quản lý') {
                header("Location: /lvtn/public/admin/reception_staff.php"); // Trang nhân viên tiếp tân
            }
        }
        exit();
    } else {
        $userId = $user->addUser($username, '', $email, '');
        if ($userId) {
            $user = $user->getUserById($userId);
            // Thêm thông tin khách hàng vào bảng customer
            $customer = new Customer($PDO);
            $customer->addCustomer($userId);

            // Lưu thông tin vào session và chuyển hướng
            $_SESSION['user_id'] = $userId;
            $_SESSION['username'] = $user->username;
            $_SESSION['success'] = "Đăng ký và đăng nhập thành công!";
            header('Location: /lvtn/public/product.php'); // Chuyển hướng sau khi đăng nhập thành công
            exit();
        } else {
            $_SESSION['error'] = "Có lỗi xảy ra khi đăng ký!";
            header('Location: /lvtn/public/login.php');
            exit();
        }
    }
} else {
    echo "Không nhận được mã xác thực!";
    exit();
}
