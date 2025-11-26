<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Staff;
use LVTN\User;

// Khởi tạo đối tượng User
$user = new User($PDO);
$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;
// Khởi tạo đối tượng Staff
$staff = new Staff($PDO);

// Lấy danh sách nhân viên
$staffList = $staff->getAll();
// print_r($staffList);
// exit;
require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<!-- Nội dung chính -->
<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex align-items-center">
            <h5 class="mb-0">Danh Sách Nhân Viên</h5>


            <div class="ml-auto mt-1">
                <a href="add_payroll.php" class="btn btn-success ">
                    <i class="fas fa-plus"></i> Tạo phiếu lương
                </a>
            </div>
        </div>
        <div class="card-body">

            <table id="staffTable" class="table table-striped table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>Mã Nhân Viên</th>
                        <th>Tên Nhân Viên</th>
                        <th>Ảnh</th>
                        <th>Địa Chỉ</th>
                        <th>Giới Tính</th>
                        <th>Số Điện Thoại</th>
                        <th>Chức Vụ</th>
                        <th>Lương</th>
                        <th>Hoa hồng</th>
                        <th>Chức Năng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($staffList)): ?>
                        <tr>
                            <td colspan="9" class="text-center">Không có nhân viên nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($staffList as $staffMember): ?>
                            <tr style="font-size:15px;">
                                <td><?= htmlspecialchars($staffMember->staff_id) ?></td>
                                <td><?= htmlspecialchars($staffMember->username) ?></td>
                                <td>
                                    <?php if (!empty($staffMember->avatar)): ?>
                                        <img src="uploads/user/<?= htmlspecialchars($staffMember->avatar) ?>" alt="Avatar" width="50" height="50">
                                    <?php else: ?>
                                        <img src="uploads/default-avatar.jpg" alt="Avatar" width="50" height="50">
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($staffMember->address) ?></td>
                                <td><?= htmlspecialchars($staffMember->gender) ?></td>
                                <td><?= htmlspecialchars($staffMember->phone) ?></td>
                                <td><?= htmlspecialchars($staffMember->staff_type) ?></td>
                                <td><?= htmlspecialchars($staffMember->salary) ?></td>
                                <td><?= htmlspecialchars($staffMember->commission) ?></td>

                                <td>
                                    <a href="editStaff.php?staff_id=<?= $staffMember->staff_id ?>" class="btn btn-warning btn-sm"><i class="fa fa-pencil-alt"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>

<script>
    $(document).ready(function() {
        $('#staffTable').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.21/i18n/Vietnamese.json"
            },
            "paging": true,
            "searching": true,
            "ordering": true,
            "lengthMenu": [10, 25, 50, 100],
        });
    });
</script>
</body>

</html>