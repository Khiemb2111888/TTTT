<?php
session_start();
require_once __DIR__ . '/../../../src/bootstrap.php';

use LVTN\Product;
use LVTN\User;

$user = new User($PDO);
$role = $user->getUserById($_SESSION['user_id'])->role;
$product = new Product($PDO);


$date = $_POST['date'] ?? $_GET['date'] ?? null;
$month = $_POST['month'] ?? $_GET['month'] ?? null;
$year = $_POST['year'] ?? $_GET['year'] ?? null;




if ($date) {
    $products = $product->getProductsSoldDetailByDate($date);
} elseif ($month && $year) {
    $products = $product->getProductsSoldDetailByMonth($month, $year);
} elseif ($year) {
    $products = $product->getProductsSoldDetailByYear($year);
} else {
    $products = [];
}

require_once __DIR__ . '/../../../src/partials/sidebar_admin.php';
?>

<div class="main-content">
    <div class="card mt-4">
        <div class="card-header bg-info text-white">
            <h5>Danh sách sản phẩm bán ra</h5>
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

            <?php if (count($products) > 0): ?>
                <table class="table table-bordered table-hover">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Tên Sản Phẩm</th>
                            <th>Biến Thể</th>
                            <th>Ảnh</th>
                            <th>Số Lượng Bán</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $index => $item): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($item->product_name) ?></td>
                                <td><?= htmlspecialchars($item->variant_name ?? '-') ?></td>
                                <td> <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($item->image) ?>" alt="Avatar" width="50" height="50"></td>
                                <td><?= number_format($item->quantity) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-warning">Không có dữ liệu cho thời gian đã chọn.</div>
            <?php endif; ?>
        </div>
    </div>
</div>