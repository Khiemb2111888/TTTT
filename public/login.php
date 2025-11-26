<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\User;
use LVTN\Staff;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailOrUsername = $_POST['email_or_username'];
    $password = $_POST['password'];

    $user = new User($PDO);
    $userRecord = $user->findByEmailOrUsername($emailOrUsername);

    // Kiểm tra nếu tồn tại người dùng
    if ($userRecord) {
        // Kiểm tra tài khoản có bị vô hiệu hóa không
        if ($userRecord->deleted_at !== null) {
            $_SESSION['error'] = "Tài khoản đã bị vô hiệu hóa.";
        } elseif (password_verify($password, $userRecord->password)) {
            // Đăng nhập thành công
            $_SESSION['user_id'] = $userRecord->user_id;
            $_SESSION['username'] = $userRecord->username;

            // Kiểm tra vai trò
            if ($userRecord->role === 'admin') {
                header("Location: /lvtn/public/admin/manage_users.php");
            } elseif ($userRecord->role === 'customer') {
                header("Location: product.php");
            } elseif ($userRecord->role === 'staff') {
                $staff = new Staff($PDO);
                $staffRole = $staff->getStaffRole($userRecord->user_id);

                $_SESSION['staff_role'] = $staffRole;

                if ($staffRole === 'Giao hàng') {
                    header("Location: /lvtn/public/staff/profileStaff.php");
                } elseif ($staffRole === 'Quản lý') {
                    header("Location: /lvtn/public/admin/reception_staff.php");
                }
            }
            exit();
        } else {
            $_SESSION['error'] = "Tên đăng nhập hoặc mật khẩu không đúng.";
        }
    } else {
        $_SESSION['error'] = "Tên đăng nhập hoặc mật khẩu không đúng.";
    }
}
?>


<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css" integrity="sha384-B0vP5xmATw1+K9KRQjQERJvTumQW0nPEzvF6L/Z6nronJ3oUOFUFpCjEUQouq2+l" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" integrity="sha384-9ndkxH4rk56bVzjt97u46hQpaN5rnlP8vI5Jfj6dzVZXkFmbW6dgyRy10nXGtl/k" crossorigin="anonymous">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: Arial, sans-serif;
            color: #333;
        }

        .container {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .row {
            width: 100%;
            max-width: 1000px;
        }

        .logo-section {
            background-color: #000;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
            padding: 40px;
            border-radius: 10px 0 0 10px;
        }

        .logo-section img {
            width: 120px;
            margin-bottom: 20px;
            border-radius: 50%;
        }

        .form-section {
            background-color: #fff;
            padding: 20px;
            border-radius: 0 10px 10px 0;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }

        .form-section h2 {
            font-weight: 600;
            text-align: center;
            color: #000;
            margin-bottom: 30px;
        }

        .form-section input {
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            border: 1px solid #ccc;
            width: 100%;
            background-color: #f9f9f9;
            color: #333;
        }

        .form-section input:focus {
            border-color: #000;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.2);
        }

        .btn-danger {
            background-color: #000;
            border: none;
            padding: 15px;
            border-radius: 5px;
            width: 100%;
            font-size: 16px;
            font-weight: 600;
            color: white;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            background-color: #444;
        }

        .alert {
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .social-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
        }

        .social-buttons a {
            width: 100%;
            padding: 15px;
            border-radius: 5px;
            color: white;
            font-size: 16px;
            font-weight: 600;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .social-buttons .btn-facebook {
            background-color: #3b5998;
        }

        .social-buttons .btn-google {
            background-color: #dd4b39;
        }

        .text-center a {
            color: #000;
            text-decoration: none;
        }

        .text-center a:hover {
            text-decoration: underline;
        }

        /* Responsive Styles */
        @media (max-width: 767px) {
            .logo-section {
                border-radius: 10px 10px 0 0;
                padding: 30px;
                margin-top: 20px;
            }

            .logo-section h2 {
                font-size: 1.2rem;
            }

            .form-section {
                padding: 30px;
            }

            .form-section input {
                font-size: 14px;
            }

            .btn-danger {
                font-size: 16px;
            }
        }
    </style>
</head>

<body>

    <div class="container d-flex justify-content-center align-items-center mt-4">
        <div class="row w-100">
            <!-- Phần logo bên trái -->
            <div class="col-lg-6 logo-section">
                <img src="/lvtn/public/assets/img/logo.png" alt="Logo">
                <h2>Shop Thời Trang Sang Trọng</h2>
            </div>

            <!-- Phần đăng nhập bên phải -->
            <div class="col-lg-6 form-section">
                <h2>Đăng Nhập</h2>

                <!-- Hiển thị thông báo lỗi hoặc thành công -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <!-- Form đăng nhập -->
                <form action="" method="post">
                    <input type="text" name="email_or_username" placeholder="Email hoặc Tên Đăng Nhập" required>
                    <input type="password" name="password" placeholder="Mật khẩu" required>

                    <button type="submit" class="btn btn-danger">ĐĂNG NHẬP</button>
                </form>

                <!-- Các lựa chọn đăng nhập bằng mạng xã hội -->
                <div class="my-3 text-center">
                    <span>HOẶC</span>
                </div>
                <div class="social-buttons">
                    <!-- <a href="facebook-login.php" class="btn btn-facebook">
                        <i class="fab fa-facebook me-2 mr-1"></i> Facebook
                    </a> -->
                    <a href="google-login.php" class="btn btn-google">
                        <i class="fab fa-google me-2 mr-1"></i> Google
                    </a>
                </div>

                <!-- Đường dẫn tới đăng ký -->
                <p class="text-center mt-3">Bạn chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-pzjw8f+ua7Kw1TIq0zVg4+xe3XON93eGF7FVcjjp6c+2E/y5hf1XJ0bZ08BGJ6+J" crossorigin="anonymous"></script>

</body>

</html>