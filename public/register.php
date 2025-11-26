<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\User;
use LVTN\Customer;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirm_password']);
    $phone = trim($_POST['phone']);
    // Tạo đối tượng User và Customer
    $user = new User($PDO);
    $customer = new Customer($PDO);
    if ($password !== $confirmPassword) {
        $_SESSION['error'] = "Mật khẩu và xác nhận mật khẩu không khớp!";
        header("Location: register.php");
        exit();
    }

    // Kiểm tra lỗi
    $errors = $user->validate($_POST);

    if ($user->emailExists($email)) {
        $errors['email'] = "Email này đã được đăng ký. Vui lòng sử dụng email khác.";
    }

    if ($user->userName($username)) {
        $errors['username'] = "Tên này đã được đăng ký. Vui lòng sử dụng tên khác.";
    }

    if (empty($phone)) {
        $errors['phone'] = "Số điện thoại là bắt buộc.";
    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $errors['phone'] = "Số điện thoại không hợp lệ.";
    }

    if (!empty($errors)) {
        $_SESSION['error'] = implode("<br>", $errors);
    } else {

        // Lấy user_id từ phương thức addUser() mà bạn đã tạo
        $userId = $user->addUser($username, $password, $email, $phone);

        // Nếu user tạo thành công và trả về user_id
        if ($userId) {
            // Gọi hàm addCustomer() để lưu thông tin customer vào DB
            if ($customer->addCustomer($userId)) {
                $_SESSION['success'] = "Đăng ký thành công! Bạn có thể đăng nhập.";
                header("Location: login.php");
                exit();
            } else {
                $_SESSION['error'] = "Có lỗi xảy ra khi thêm thông tin khách hàng. Vui lòng thử lại.";
            }
        } else {
            $_SESSION['error'] = "Có lỗi xảy ra khi thêm người dùng. Vui lòng thử lại.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Ký</title>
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
            <div class="col-lg-6 logo-section align-items-center">
                <img src="/lvtn/public/assets/img/logo.png" alt="Logo">
                <h2>Shop Thời Trang Sang Trọng</h2>
            </div>

            <!-- Phần đăng ký bên phải -->
            <div class="col-lg-6 form-section">
                <h2>Đăng Ký</h2>

                <!-- Hiển thị thông báo lỗi hoặc thành công -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <!-- Form đăng ký -->
                <form action="" method="post">
                    <input type="text" name="username" placeholder="Họ Tên" value="<?= isset($username) ? htmlspecialchars($username) : '' ?>" required>
                    <input type="email" name="email" placeholder="Email" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required>
                    <input type="text" name="phone" placeholder="Số điện thoại" value="<?= isset($phone) ? htmlspecialchars($phone) : '' ?>" required>
                    <input type="password" name="password" placeholder="Mật khẩu" required>
                    <input type="password" name="confirm_password" placeholder="Xác nhận mật khẩu" required>

                    <button type="submit" class="btn btn-danger">ĐĂNG KÝ</button>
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

                <!-- Đường dẫn tới đăng nhập -->
                <p class="text-center mt-3">Bạn đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-pzjw8f+ua7Kw1TIq0zVg4+xe3XON93eGF7FVcjjp6c+2E/y5hf1XJ0bZ08BGJ6+J" crossorigin="anonymous"></script>

</body>

</html>