<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Sản Phẩm - Admin</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.21/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-size: 0.8em;
            margin-top: -25px;
            padding: 0;
        }

        /* Thanh điều hướng */
        .sidebar {
            height: 100vh;
            width: 250px;
            position: fixed;
            top: 0;
            left: 0;
            background-color: #343a40;
            color: white;
            padding-top: 20px;
        }

        .sidebar a {
            display: block;
            color: white;
            padding: 12px;
            text-decoration: none;
            font-size: 16px;
            white-space: nowrap;
        }

        .sidebar a:hover {
            background-color: #575d63;
        }

        .main-content {
            margin-left: 250px;

        }


        /* Thiết lập bảng */
        .table th,
        .table td {
            vertical-align: middle;
            text-align: center;

        }

        .table td ul {
            list-style-type: none;
            padding-left: 0;
            text-align: left;
        }

        .table img {
            max-width: 70px;
            border-radius: 5px;
        }

        /* Giới hạn chiều rộng cột */
        .col-id {
            width: 80px;
        }

        .col-name {
            width: 250px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .col-image {
            width: 100px;
        }

        .col-quantity {
            width: 100px;
        }

        .col-status {
            width: 120px;
        }

        .col-price {
            width: 120px;
        }

        .col-category {
            width: 150px;
        }

        .col-actions {
            width: 120px;
        }

        /* Trạng thái */
        .status-instock {
            background-color: green;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .status-outstock {
            background-color: red;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .modal-body label,
        .modal-title {
            display: block;
            color: #333;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .chart-box {
            width: 100%;
            max-width: 800px;
            margin: 30px auto;
        }

        h2 {
            text-align: center;
        }
    </style>
</head>

<body>

    <!-- Thanh điều hướng -->
    <div class="sidebar">
        <h3 class="text-center">Quản lý</h3>
        <?php if ($role === 'admin'): ?>
            <a href="/lvtn/public/admin/manage_users.php"><i class="fas fa-users-cog"></i> Quản lý Người dùng</a>
            <a href="/lvtn/public/admin/manage_staff.php"><i class="fas fa-user-tie"></i> Quản lý nhân viên</a>
        <?php endif; ?>
        <a href="/lvtn/public/admin/statistics.php"><i class="fas fa-chart-line"></i> Thống kê</a>
        <a href="/lvtn/public/admin/reception_staff.php"><i class="fas fa-cogs"></i> Quản lý Sản phẩm</a>
        <a href="/lvtn/public/admin/add_product.php"><i class="fas fa-cart-plus"></i> Nhập sản phẩm</a>
        <a href="/lvtn/public/admin/manage_orders.php"><i class="fas fa-box-open"></i> Quản lý Đơn hàng</a>
        <a href="/lvtn/public/admin/manage_deliveries.php"><i class="fas fa-truck"></i> Quản lý Giao hàng</a>
        <a href="/lvtn/public/admin/manage_discounts.php"><i class="fas fa-percent"></i> Khuyến mãi</a>
        <a href="/lvtn/public/admin/chat.php"><i class="fas fa-message"></i>Tư vấn khách hàng</a>
        <a href="/lvtn/public/logout.php"><i class="fa-solid fa-right-from-bracket me-1"></i> Đăng xuất</a>
    </div>