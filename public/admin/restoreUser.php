<?php
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\User;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $user = new User($PDO);
    $user->restore($_POST['id']); // Cần có hàm restore trong class User
}
header('Location: manage_users.php');
exit;
