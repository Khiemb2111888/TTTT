<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Expense;
use LVTN\Staff;
use LVTN\User;

$expense = new Expense($PDO);
$staff = new Staff($PDO);
$user = new User($PDO);

$userole = $user->getUserById($_SESSION['user_id']);
$role = $userole->role;
$staffList = $staff->getAll();
$creator = $userole;

$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_id = $_POST['staff_id'];
    $month = $_POST['month'];
    $base_salary = (int)$_POST['base_salary'];
    $bonus = (float)$_POST['bonus'];
    $note = trim($_POST['note'] ?? '');
    $total = $base_salary + $bonus;

    if ($expense->hasPayrollForMonth($staff_id, $month)) {
        $error = "Nhân viên đã nhận lương tháng " . date('m/Y', strtotime($month)) . ".";
    } else {
        $expenseId = uniqid('EXP');
        $expenseType = 'Lương';
        $description = "Lương tháng " . date('m/Y', strtotime($month)) . " cho nhân viên $staff_id";
        if ($note) $description .= " - $note";

        $success = $expense->create(
            $expenseId,
            $expenseType,
            $total,
            $_SESSION['user_id'],
            $description,
            null,
            $staff_id
        );

        if ($success) {
            $staff->resetCommission($staff_id);
            $success = "Tạo phiếu lương thành công!";
        } else {
            $error = "Không thể tạo phiếu lương.";
        }
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Tạo phiếu lương</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>

    <?php require_once __DIR__ . '/../../src/partials/sidebar_admin.php'; ?>

    <div class="main-content p-4">
        <h2><i class="fas fa-sack-dollar"></i> Tạo phiếu lương nhân viên</h2>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php elseif ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" class="mt-4">
            <div class="form-group">
                <label>Nhân viên:</label>
                <select name="staff_id" id="staffSelect" class="form-control" required>
                    <option value="">-- Chọn nhân viên --</option>
                    <?php foreach ($staffList as $st): ?>
                        <option
                            value="<?= $st->staff_id ?>"
                            data-salary="<?= $st->base_salary ?>"
                            data-bonus="<?= $st->bonus ?>">
                            <?= $st->staff_id ?> - <?= $st->username ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Tháng:</label>
                <input type="month" name="month" id="monthInput" class="form-control" required>
            </div>

            <div id="salary-warning" class="alert alert-danger d-none"></div>

            <div class="form-group">
                <label>Lương cơ bản:</label>
                <input type="number" name="base_salary" class="form-control" required>
            </div>

            <div class="form-group">
                <label>Thưởng:</label>
                <input type="number" name="bonus" class="form-control" value="0">
            </div>



            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Tạo phiếu lương
            </button>
            <a href="payroll_list.php" class="btn btn-secondary">Danh sách phiếu lương</a>
        </form>
    </div>

    <!-- JS xử lý tự động hiển thị lương thưởng và kiểm tra đã trả lương -->
    <script>
        const staffSelect = document.getElementById('staffSelect');
        const monthInput = document.getElementById('monthInput');
        const salaryInput = document.querySelector('input[name="base_salary"]');
        const bonusInput = document.querySelector('input[name="bonus"]');
        const warningBox = document.getElementById('salary-warning');

        function checkPayrollStatus() {
            const staffId = staffSelect.value;
            const month = monthInput.value;
            if (!staffId || !month) return;

            fetch(`check_salary_paid.php?staff_id=${staffId}&month=${month}`)
                .then(res => res.json())
                .then(data => {
                    if (data.paid) {
                        warningBox.textContent = 'Nhân viên đã nhận lương tháng này!';
                        warningBox.classList.remove('d-none');
                        salaryInput.value = '';
                        bonusInput.value = '';
                    } else {
                        warningBox.classList.add('d-none');
                        salaryInput.value = data.base_salary;
                        bonusInput.value = data.bonus;
                    }
                });
        }

        staffSelect.addEventListener('change', checkPayrollStatus);
        monthInput.addEventListener('change', checkPayrollStatus);
    </script>

</body>

</html>