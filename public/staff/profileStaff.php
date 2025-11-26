<?php
include 'controller.php';
include 'navbar.php';
?>

<div class="container mt-5">
    <h2>Hồ Sơ Nhân Viên</h2>
    <ul class="list-group">
        <li class="list-group-item">Tên: <?= htmlspecialchars($staffs->username) ?></li>
        <li class="list-group-item">Email: <?= htmlspecialchars($staffs->email) ?></li>
        <li class="list-group-item">Số điện thoại: <?= htmlspecialchars($staffs->phone) ?></li>
        <li class="list-group-item">Địa chỉ: <?= htmlspecialchars($staffs->address) ?></li>
        <li class="list-group-item">Hoa hồng: <?= number_format($staffs->commission, 0, ',', '.') ?> VNĐ</li>
    </ul>
</div>