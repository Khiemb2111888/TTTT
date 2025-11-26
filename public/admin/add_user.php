<?php
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\User;
use LVTN\Customer;
use LVTN\Staff;
use LVTN\Admin;

// Xử lý khi form được gửi (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role = trim($_POST['role']);
    $dob = trim($_POST['dob']);
    $gender = trim($_POST['gender']);
    $password = $_POST['password'];
    $avatar = 'default-avatar.jpg';
    $rolestaff = trim($_POST['staff_role']);
    // Xử lý tải lên avatar nếu có
    if (!empty($_FILES["avatar"]["name"])) {
        $target_dir = __DIR__ . '/uploads/user/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $avatarTmpPath = $_FILES["avatar"]["tmp_name"];
        $avatarName = uniqid() . "_" . basename($_FILES["avatar"]["name"]);
        $avatarExt = strtolower(pathinfo($avatarName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($avatarExt, $allowedExts) && $_FILES["avatar"]["size"] <= 2 * 1024 * 1024) {
            $targetFilePath = realpath($target_dir) . DIRECTORY_SEPARATOR . $avatarName;
            if (move_uploaded_file($avatarTmpPath, $targetFilePath)) {
                $avatar = $avatarName;
            } else {
                $_SESSION['error'] = "Có lỗi khi tải lên ảnh.";
            }
        } else {
            $_SESSION['error'] = "Định dạng ảnh không hợp lệ hoặc kích thước quá lớn.";
        }
    }

    // Thêm người dùng vào bảng user
    $user = new User($PDO);

    $userId = $user->addUser($username, $password, $email, $phone, $gender, $dob, $avatar, $role, $address);
    if ($userId) {
        if ($role === 'customer') {
            $customer = new Customer($PDO);
            $customer->addCustomer($userId);
        } elseif ($role === 'staff') {
            $staff = new Staff($PDO);
            $staff->addStaff($userId, $rolestaff);
        } elseif ($role === 'admin') {
            $admin = new Admin($PDO);
            $admin->addAdmin($userId);
        }

        $_SESSION['success'] = "Người dùng đã được thêm thành công.";
        header('Location: manage_users.php');
    } else {
        $_SESSION['error'] = "Thêm người dùng thất bại. Vui lòng thử lại.";
    }
}
