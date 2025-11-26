<?php
session_start();
require_once __DIR__ . '/../../../src/bootstrap.php';

use LVTN\Expense;
use LVTN\User;
use LVTN\Staff;
use LVTN\Product;

// Xác thực vai trò
$user = new User($PDO);
$currentUser = $user->getUserById($_SESSION['user_id']);
$role = $currentUser->role;

$expense = new Expense($PDO);
$product = new Product($PDO);
$staff = new Staff($PDO);
// Lấy dữ liệu lọc
$date = $_POST['date'] ?? $_GET['date'] ?? null;
$month = $_POST['month'] ?? $_GET['month'] ?? null;
$year = $_POST['year'] ?? $_GET['year'] ?? null;



// Truy vấn dữ liệu
$expenses = [];
$totalCost = 0;

if ($date) {
    $expenses = $expense->getExpensesByDate($date);
    $totalCost = $expense->getTotalExpenseByDate($date);
} elseif ($month && $year) {
    $expenses = $expense->getExpensesByMonth($month, $year);
    $totalCost = $expense->getTotalExpenseByMonth($month, $year);
} elseif ($year) {
    $expenses = $expense->getExpensesByYear($year);
    $totalCost = $expense->getTotalExpenseByYear($year);
}

function parseExpenseDescription($description)
{
    // Nếu là nhập hàng
    if (
        preg_match('/màu\s+([^-]+)\s*-\s*size\s+([^-]+)\s*-\s*SL\s+(\d+)/i', $description, $matches) &&
        preg_match('/ID\s+(PROD[0-9a-z]+)/i', $description, $idMatch)
    ) {
        return [
            'summary' => trim("{$idMatch[1]} - {$matches[1]} - {$matches[2]} - SL {$matches[3]}"),
            'product_id' => $idMatch[1],
            'color' => trim($matches[1]),
            'size' => trim($matches[2]),
            'quantity' => (int) $matches[3]
        ];
    }

    // Nếu là lương
    if (preg_match('/Lương tháng\s+(\d{2}\/\d{4})\s+cho nhân viên\s+(NV[0-9a-z]+)/i', $description, $matches)) {
        return [
            'summary' => "Lương {$matches[1]} - {$matches[2]}",
            'product_id' => null,
            'color' => null,
            'size' => null,
            'quantity' => null
        ];
    }

    // Mặc định
    return [
        'summary' => mb_strimwidth($description, 0, 40, '...'),
        'product_id' => null,
        'color' => null,
        'size' => null,
        'quantity' => null
    ];
}


require_once __DIR__ . '/../../../src/partials/sidebar_admin.php';
?>



<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-danger text-white">
            <h5>Danh sách chi</h5>
        </div>
        <div class="card-body">
            <form method="POST" class="form-inline mb-4 align-items-end">
                <label class="mr-2">Ngày:</label>
                <input type="date" name="date" value="<?= htmlspecialchars($date ?? '') ?>" class="form-control mr-3">

                <label class="mr-2">Tháng:</label>
                <input type="number" name="month" min="1" max="12" value="<?= htmlspecialchars($month ?? '') ?>" class="form-control mr-3">

                <label class="mr-2">Năm:</label>
                <input type="number" name="year" value="<?= htmlspecialchars($year ?? '') ?>" class="form-control mr-3">

                <button type="submit" class="btn btn-primary mr-2">Lọc</button>

                <?php
                // Xử lý fallback để lấy link back chính xác
                $backMonth = null;
                $backYear = null;

                if (!empty($date)) {
                    $timestamp = strtotime($date);
                    $backMonth = date('n', $timestamp); // tháng không có số 0 phía trước
                    $backYear = date('Y', $timestamp);
                } elseif (!empty($month) && !empty($year)) {
                    $backYear = $year; // Chỉ lấy year, bỏ month
                } elseif (!empty($year)) {
                    $backYear = $year;
                }
                ?>

                <?php if (!empty($backYear)): ?>
                    <a href="../statistics.php?<?= $backMonth ? "month=$backMonth&" : "" ?>year=<?= $backYear ?>" class="btn btn-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Back
                    </a>
                <?php endif; ?>

            </form>



            <h5>Tổng chi phí: <strong><?= number_format(array_sum($totalCost), 0, ',', '.');
                                        ?> VNĐ</strong></h5>

            <?php if (empty($expenses)): ?>
                <p>Không có chi phí nào trong khoảng thời gian đã chọn.</p>
            <?php else: ?>
                <table class="table table-bordered table-hover mt-3" id="expenseTable">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Ngày</th>
                            <th>Người nhập</th>
                            <th>Chi cho</th>
                            <th>Số tiền</th>
                            <th>Mã sản phẩm</th>
                            <th>Biến thể</th>
                            <th>SL</th>
                            <th>Ảnh</th>

                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenses as $index => $item):
                            $creator = $staff->getByStaffId($item->staff_id); ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= date('d/m/Y', strtotime($item->created_at)) ?></td>
                                <td>
                                    <?php
                                    if (($item->staff_id ?? '') === 'ND67f8c225d2237') {
                                        echo 'Quản lý';
                                    } else {
                                        echo htmlspecialchars($creator->username ?? 'Không rõ');
                                    }
                                    ?>
                                    (<?= htmlspecialchars($item->staff_id ?? 'ID?') ?>)
                                </td>

                                <td>
                                    <?= $item->expense_type ?>
                                </td>

                                <td><?= number_format($item->amount, 0, ',', '.') ?> VNĐ</td>
                                <?php
                                // Phân tích mô tả
                                $parsed = parseExpenseDescription($item->description);
                                $productId = $parsed['product_id'];
                                $color = $parsed['color'];
                                $size = $parsed['size'] ?? null;
                                $quantity = $parsed['quantity'] ?? null;
                                $summary = $parsed['summary'] ?? null;

                                // Mặc định không có ảnh
                                $imageUrl = null;

                                // Nếu có product_id và color thì lấy ảnh
                                if ($productId && $color) {
                                    $imageObj = $product->getProductImagesByColor($productId, $color);
                                    if ($imageObj) {
                                        $imageUrl = $imageObj->image;
                                    }
                                }
                                ?>
                                <td><?= htmlspecialchars($productId ?? $summary) ?></td>
                                <td><?= $color && $size ? htmlspecialchars("$color - $size") : '-' ?></td>
                                <td><?= $quantity ?? '-' ?></td>
                                <td>
                                    <?php if ($imageUrl): ?>
                                        <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($imageUrl) ?>" alt="Ảnh" style="width: 60px; height: auto;">
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>


                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

<!-- Khởi tạo DataTables -->
<script>
    $(document).ready(function() {
        $('#expenseTable').DataTable({
            "language": {
                "search": "Tìm kiếm:",
                "lengthMenu": "Hiển thị _MENU_ dòng",
                "info": "Hiển thị _START_ đến _END_ của _TOTAL_ dòng",
                "paginate": {
                    "first": "Đầu",
                    "last": "Cuối",
                    "next": "Sau",
                    "previous": "Trước"
                },
                "emptyTable": "Không có dữ liệu",
                "infoEmpty": "Không có dữ liệu để hiển thị"
            }
        });
    });
</script>