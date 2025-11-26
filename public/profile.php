<?php
session_start();
require_once __DIR__ . '/../src/bootstrap.php';

use LVTN\User;
use LVTN\Customer;

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userObj = new User($PDO);
$user = $userObj->getUserById($userId);

// Kiểm tra nếu user không tồn tại
if (!$user) {
    die("Không tìm thấy thông tin người dùng.");
}

// Lấy thông tin từ bảng customer
$customerObj = new Customer($PDO);
$customerInfo = $customerObj->getCustomerInfoByUserId($userId);
// echo "<pre>";
// print_r($_POST);
// echo "</pre>";
// exit();

// Xử lý cập nhật thông tin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy dữ liệu từ biểu mẫu
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $gender = $_POST['gender'];
    $dob = $_POST['dob']; // Ngày sinh
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = 'customer';
    // Xử lý avatar (nếu có tải lên)
    $avatar = $user->avatar;
    if (!empty($_FILES['avatar']['name'])) {
        $targetDir = "../public/admin/uploads/user/";
        $avatarFileName = basename($_FILES['avatar']['name']);
        $targetFilePath = $targetDir . $avatarFileName;
        $fileType = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));

        $allowTypes = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($fileType, $allowTypes)) {
            move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFilePath);
            $avatar = $avatarFileName;
        } else {
            $error = "Chỉ chấp nhận file ảnh (JPG, JPEG, PNG, GIF).";
        }
    }

    // Kiểm tra và đổi mật khẩu nếu cần thiết
    if (!empty($newPassword) || !empty($confirmPassword)) {
        if (empty($currentPassword)) {
            $error = "Bạn phải nhập mật khẩu cũ để đổi mật khẩu.";
        } elseif (!password_verify($currentPassword, $user->password)) {
            $error = "Mật khẩu cũ không chính xác.";
        } elseif (strlen($newPassword) < 6) {
            $error = "Mật khẩu mới phải có ít nhất 6 ký tự.";
        } elseif ($newPassword !== $confirmPassword) {
            $error = "Mật khẩu xác nhận không khớp.";
        }
    }

    if (!isset($error)) {
        if ($userObj->updateUser($userId, $username, $newPassword, $email, $phone, $gender, $dob, $avatar, $role, $address)) {
            // Reload lại trang và kèm thông báo qua URL nếu cần
            header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
            exit;
        } else {
            $error = "Có lỗi xảy ra khi cập nhật.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ Sơ Cá Nhân</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }

        .profile-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
        }

        .avatar-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            margin: 0 auto;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="profile-container">
            <h3 class="text-center text-primary"><i class="fa-solid fa-user"></i> Hồ Sơ Cá Nhân</h3>
            <hr>

            <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
                <div class="alert alert-success">Cập nhật thông tin thành công!</div>
            <?php endif; ?>


            <?php if (!empty($user->avatar)): ?>
                <img src="/lvtn/public/admin/uploads/user/<?= htmlspecialchars($user->avatar) ?>" class="avatar-preview mb-3" alt="Avatar">
            <?php else: ?>
                <img src="/lvtn/public/admin/uploads/default-avatar.jpg" class="avatar-preview mb-3" alt="Avatar">
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="username" class="form-label">Họ Tên:</label>
                    <input type="text" name="username" id="username" class="form-control" value="<?= htmlspecialchars($user->username) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email:</label>
                    <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($user->email) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Số Điện Thoại:</label>
                    <input type="text" name="phone" id="phone" class="form-control" value="<?= htmlspecialchars($user->phone) ?>" required>
                </div>

                <div class="mb-3">
                    <label for="address" class="form-label">Địa Chỉ:</label>
                    <input type="text" name="address" id="address" class="form-control" value="<?= htmlspecialchars($user->address ?? '') ?>" required>
                </div>


                <div class="mb-3">
                    <label for="gender" class="form-label">Giới Tính:</label>
                    <select name="gender" id="gender" class="form-select">
                        <option value="Nam" <?= ($user->gender == 'Nam' ? 'selected' : '') ?>>Nam</option>
                        <option value="Nữ" <?= ($user->gender == 'Nữ' ? 'selected' : '') ?>>Nữ</option>
                        <option value="Khác" <?= ($user->gender == 'Khác' ? 'selected' : '') ?>>Khác</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="dob" class="form-label">Ngày Sinh:</label>
                    <input type="date" name="dob" id="dob" class="form-control" value="<?= htmlspecialchars($user->dob ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label for="avatar" class="form-label">Ảnh Đại Diện:</label>
                    <input type="file" name="avatar" id="avatar" class="form-control">
                    <?php if (!empty($user->avatar)): ?>
                        <div class="mt-2">
                            <p>Ảnh hiện tại:</p>
                            <?php if (!empty($user->avatar)): ?>
                                <img src="/lvtn/public/admin/uploads/user/<?= htmlspecialchars($user->avatar) ?>" alt="Avatar" width="50" height="50" class="rounded-circle">
                            <?php else: ?>
                                <img src="/lvtn/public/admin/uploads/default-avatar.jpg" alt="Avatar" width="50" height="50">
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <hr>
                <div class="mb-3">
                    <label for="current_password" class="form-label">Mật Khẩu Hiện Tại:</label>
                    <input type="password" name="current_password" id="current_password" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label">Mật Khẩu Mới:</label>
                    <input type="password" name="new_password" id="new_password" class="form-control">
                </div>

                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Xác Nhận Mật Khẩu:</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control">
                </div>
                <hr>

                <div class="text-center">
                    <a href="product.php" class="btn btn-primary"><i class="fa-solid fa-sign-in-alt"></i> Về Trang Chủ</a>
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-save"></i> Lưu Thay Đổi</button>
                    <a href="logout.php" class="btn btn-danger"><i class="fa-solid fa-sign-out-alt"></i> Đăng Xuất</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>