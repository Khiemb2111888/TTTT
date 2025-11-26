<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Staff;

// Kiểm tra xem có ID nhân viên không
if (!isset($_GET['staff_id']) || empty($_GET['staff_id'])) {
    die("⚠️ Không tìm thấy nhân viên.");
}

$staffId = $_GET['staff_id'];

// Khởi tạo đối tượng Staff
$staff = new Staff($PDO);

// Lấy thông tin nhân viên từ bảng `staff` và `user`
$staffMember = $staff->getByStaffId($staffId);
if (!$staffMember) {
    die("⚠️ Không tìm thấy nhân viên này.");
}
// print_r($staffMember);
// Xử lý khi form được gửi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $salary = (float)$_POST['salary'];
    $staff_type = $_POST['staff_type'];

    // Cập nhật thông tin nhân viên
    if ($staff->update($staffId, $salary, $staff_type)) {
        $_SESSION['success'] = "Cập nhật thông tin nhân viên thành công.";
        header("Location: manage_staff.php"); // Quay lại trang quản lý nhân viên
        exit();
    } else {
        $_SESSION['error'] = "Cập nhật thông tin nhân viên thất bại. Vui lòng thử lại.";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chỉnh Sửa Nhân Viên</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
</head>

<body class="container py-5">
    <h2 class="mb-4">Chỉnh Sửa Nhân Viên: <?= htmlspecialchars($staffMember->username) ?></h2>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <!-- Form chỉnh sửa thông tin nhân viên -->
    <form action="" method="POST">
        <div class="mb-3">
            <label for="username" class="form-label">Tên người dùng:</label>
            <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($staffMember->username) ?>" disabled>
        </div>

        <div class="mb-3">
            <label for="salary" class="form-label">Lương:</label>
            <input type="number" class="form-control" id="salary" name="salary" value="<?= htmlspecialchars($staffMember->salary) ?>" required>
        </div>



        <div class="mb-3">
            <label for="staff_type" class="form-label">Chức vụ:</label>
            <select class="form-control" name="staff_type" id="staff_type">
                <option value="Giao hàng" <?= $staffMember->staff_type == 'Giao hàng' ? 'selected' : '' ?>>Nhân viên giao hàng</option>
                <option value="Quản lý" <?= $staffMember->staff_type == 'Quản lý' ? 'selected' : '' ?>>Nhân viên quản lý</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Cập nhật</button>
        <a href="manage_staff.php" class="btn btn-secondary ml-2">Trở về</a>
    </form>
</body>

</html>