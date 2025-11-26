<?php
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\User;

// Kiểm tra ID từ URL
if (!isset($_GET['id'])) {
    $_SESSION['error'] = "Yêu cầu không hợp lệ.";
    header('Location: manage_users.php');
}

$userId = $_GET['id'];

// Khởi tạo đối tượng User
$user = new User($PDO);
$userToEdit = $user->getUserById($userId);

if (!$userToEdit) {
    $_SESSION['error'] = "Người dùng không tồn tại hoặc đã bị xóa.";
    header('Location: manage_users.php');
}

// Xử lý khi form được gửi (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Lấy dữ liệu từ biểu mẫu
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role = trim($_POST['role']);
    $dob = trim($_POST['dob']);
    $gender = trim($_POST['gender']);
    $password = !empty($_POST['password']) ? $_POST['password'] : null;
    $avatar = $userToEdit->avatar; // Giữ nguyên avatar nếu không thay đổi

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
    // print_r($userId, $username, $password, $email, $phone, $gender, $dob, $avatar, $role, $address);
    // exit;
    // Gọi phương thức `update()` để cập nhật
    if ($user->updateUser($userId, $username, $password, $email, $phone, $gender, $dob, $avatar, $role, $address)) {
        $_SESSION['success'] = "Thông tin người dùng đã được cập nhật.";
        header('Location: manage_users.php');
    } else {
        $_SESSION['error'] = "Cập nhật thông tin thất bại. Vui lòng thử lại.";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chỉnh Sửa Người Dùng</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>

<body class="container py-5">
    <h2 class="mb-4">Chỉnh Sửa Người Dùng</h2>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success']) ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <form action="" method="post" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="username" class="form-label">Tên người dùng:</label>
            <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($userToEdit->username) ?>" required>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email:</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($userToEdit->email) ?>" required>
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">Số điện thoại:</label>
            <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($userToEdit->phone) ?>" required>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Mật khẩu (để trống nếu không thay đổi):</label>
            <input type="password" class="form-control" id="password" name="password">
        </div>

        <div class="mb-3">
            <label for="role" class="form-label">Vai trò:</label>
            <select class="form-control" name="role" id="role">
                <option value="admin" <?= $userToEdit->role === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="staff" <?= $userToEdit->role === 'staff' ? 'selected' : '' ?>>Nhân viên</option>
                <option value="customer" <?= $userToEdit->role === 'customer' ? 'selected' : '' ?>>Khách hàng</option>
            </select>
        </div>



        <div class="mb-3">
            <label for="address" class="form-label">Địa chỉ:</label>
            <input type="text" class="form-control" id="address" name="address" value="<?= htmlspecialchars($userToEdit->address) ?>" required>
        </div>

        <div class="mb-3">
            <label for="gender" class="form-label">Giới tính:</label>
            <select class="form-control" name="gender" id="gender">
                <option value="Nam" <?= $userToEdit->gender === 'Nam' ? 'selected' : '' ?>>Nam</option>
                <option value="Nữ" <?= $userToEdit->gender === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
                <option value="Khác" <?= $userToEdit->gender === 'Khác' ? 'selected' : '' ?>>Khác</option>
            </select>
        </div>

        <div class="mb-3">
            <label for="dob" class="form-label">Ngày sinh:</label>
            <input type="date" class="form-control" id="dob" name="dob" value="<?= htmlspecialchars($userToEdit->dob) ?>" required>
        </div>
        <div class="mb-3">
            <label for="avatar" class="form-label">Avatar (để trống nếu không thay đổi):</label>
            <input type="file" class="form-control" id="avatar" name="avatar">
            <div class="mt-3">
                <p>Avatar hiện tại:</p>
                <img id="currentAvatar" src="<?= htmlspecialchars('/lvtn/public/admin/uploads/user/' . ($userToEdit->avatar ?? 'default-avatar.jpg')) ?>" alt="Avatar Hiện Tại" width="100">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Lưu</button>
    </form>
</body>

</html>