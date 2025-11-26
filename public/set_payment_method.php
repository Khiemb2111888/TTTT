<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    $_SESSION['payment_method'] = $_POST['payment_method'];
    echo 'Đã lưu phương thức thanh toán: ' . htmlspecialchars($_POST['payment_method']);
} else {
    echo 'Không hợp lệ';
}
