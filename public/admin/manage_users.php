<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\User;

// Khởi tạo đối tượng User
$user = new User($PDO);
$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;
// Lấy danh sách người dùng
$users = $user->getAllUsers();
require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>

<!-- Nội dung chính -->
<div class="main-content">
    <!-- Modal Thêm Người Dùng -->
    <div class="modal fade" id="addUserModal" tabindex="-1" role="dialog" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form action="add_user.php" method="post" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addUserModalLabel">Thêm Người Dùng</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Đóng">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="username">Tên người dùng:</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="email">Email:</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone">Số điện thoại:</label>
                            <input type="text" class="form-control" id="phone" name="phone" required>
                        </div>
                        <div class="mb-3">
                            <label for="password">Mật khẩu:</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="role">Vai trò:</label>
                            <select class="form-control" name="role" id="role">
                                <option value="admin">Admin</option>
                                <option value="staff">Nhân viên</option>
                                <option value="customer">Khách hàng</option>
                            </select>
                        </div>
                        <div class="mb-3" id="staff-role-container" style="display: none;">
                            <label for="staff-role">Chức danh nhân viên:</label>
                            <select class="form-control" name="staff_role" id="staff-role">
                                <option value="Giao hàng">Giao hàng</option>
                                <option value="Quản lý">Quản lý</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="address">Địa chỉ:</label>
                            <input type="text" class="form-control" id="address" name="address" required>
                        </div>
                        <div class="mb-3">
                            <label for="gender">Giới tính:</label>
                            <select class="form-control" name="gender" id="gender">
                                <option value="Nam">Nam</option>
                                <option value="Nữ">Nữ</option>
                                <option value="Khác">Khác</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="dob">Ngày sinh:</label>
                            <input type="date" class="form-control" id="dob" name="dob" required>
                        </div>
                        <div class="mb-3">
                            <label for="avatar">Ảnh đại diện:</label>
                            <input type="file" class="form-control" id="avatar" name="avatar">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">Thêm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex align-items-center">
            <h5 class="mb-0">Danh Sách Người Dùng</h5>
            <div class="ml-auto">
                <button class="btn btn-light" data-toggle="modal" data-target="#addUserModal">
                    <i class="fas fa-plus"></i> Thêm Người Dùng
                </button>

                <a href="xlsx.php"><button class="btn btn-success ml-2"><i class="fas fa-file-excel"></i> Xuất Excel</button></a>
                <a href="pdf.php"><button class="btn btn-danger ml-2"><i class="fas fa-file-excel"></i> Xuất PDF</button></a>

            </div>
        </div>
        <div class="card-body">

            <table id="userTable" class="table table-striped table-bordered">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>Họ và Tên</th>
                        <th>Ảnh Thẻ</th>
                        <th>Địa Chỉ</th>
                        <th>Ngày Sinh</th>
                        <th>Giới Tính</th>
                        <th>Số Điện Thoại</th>
                        <th>Chức Vụ</th>
                        <th>Chức Năng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="9" class="text-center">Không có người dùng nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $usr): ?>
                            <tr style="font-size:15px;">
                                <td><?= htmlspecialchars($usr->user_id) ?></td>
                                <td><?= htmlspecialchars($usr->username) ?></td>
                                <td>
                                    <?php if (!empty($usr->avatar)): ?>
                                        <img src="uploads/user/<?= htmlspecialchars($usr->avatar) ?>" alt="Avatar" width="50" height="50">
                                    <?php else: ?>
                                        <img src="uploads/default-avatar.jpg" alt="Avatar" width="50" height="50">
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($usr->address) ?></td>
                                <td><?= htmlspecialchars($usr->dob) ?></td>
                                <td><?= htmlspecialchars($usr->gender) ?></td>
                                <td><?= htmlspecialchars($usr->phone) ?></td>
                                <td><?= htmlspecialchars($usr->role) ?></td>
                                <td>
                                    <a href="editUser.php?id=<?= $usr->user_id ?>" class="btn btn-warning btn-sm" title="Chỉnh sửa">
                                        <i class="fa fa-pencil-alt"></i>
                                    </a>

                                    <?php if ($usr->role !== 'admin'): ?>
                                        <?php if (empty($usr->deleted_at)): ?>
                                            <!-- Nếu chưa bị vô hiệu hóa -->
                                            <form class="d-inline-block" action="deleteUser.php" method="POST" onsubmit="return confirm('Bạn có chắc muốn vô hiệu hóa tài khoản này?');">
                                                <input type="hidden" name="id" value="<?= $usr->user_id ?>">
                                                <button type="submit" class="btn btn-warning btn-sm" title="Vô hiệu hóa">
                                                    <i class="fa fa-ban"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <!-- Nếu đã bị vô hiệu hóa -->
                                            <form class="d-inline-block" action="restoreUser.php" method="POST" onsubmit="return confirm('Bạn có chắc muốn khôi phục tài khoản này?');">
                                                <input type="hidden" name="id" value="<?= $usr->user_id ?>">
                                                <button type="submit" class="btn btn-success btn-sm" title="Khôi phục">
                                                    <i class="fa fa-undo"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>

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
        $('#userTable').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.21/i18n/Vietnamese.json"
            },
            "paging": true,
            "searching": true,
            "ordering": true,
            "lengthMenu": [10, 25, 50, 100],
        });
    });



    document.addEventListener('DOMContentLoaded', function() {
        const roleSelect = document.getElementById('role');
        const staffRoleContainer = document.getElementById('staff-role-container');

        if (roleSelect) {
            roleSelect.addEventListener('change', function() {
                staffRoleContainer.style.display = roleSelect.value === 'staff' ? 'block' : 'none';
            });

            staffRoleContainer.style.display = roleSelect.value === 'staff' ? 'block' : 'none';
        }
    });
</script>
</body>

</html>