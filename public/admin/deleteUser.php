<?php
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\User;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $user = new User($PDO);
    $user_id = ($_POST['id']);

    if ($user->deleteUser($user_id)) {
        $_SESSION['success'] = "Người dùng đã được xóa thành công.";
    } else {
        $_SESSION['error'] = "Xóa người dùng thất bại.";
    }
    redirect('/lvtn/public/admin/manage_users.php');
} else {
    $_SESSION['error'] = "Yêu cầu không hợp lệ.";
    redirect('/lvtn/public/admin/manage_users.php');
}
