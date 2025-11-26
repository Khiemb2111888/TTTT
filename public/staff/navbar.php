<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Trang Quản Lý Giao Hàng</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />

    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background-color: #ffffff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .table thead {
            background-color: #343a40;
            color: #ffffff;
        }

        .card-header {
            background-color: #007bff;
            color: #fff;
        }

        .table th,
        .table td {
            vertical-align: middle;
        }

        h2,
        h4 {
            font-weight: bold;
        }

        .btn {
            white-space: nowrap;
        }

        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.875rem;
            }
        }
    </style>
</head>

<body>
    <div class="container mt-5 ">
        <nav class="navbar navbar-expand-lg navbar-light mb-4 border rounded px-3">
            <a class="navbar-brand fw-bold text-primary" href="profileStaff.php">Trang Chủ</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-3">
                    <li class="nav-item"><a class="nav-link" href="orders_pending.php">Nhận Đơn</a></li>
                    <li class="nav-item"><a class="nav-link" href="orders_shipping.php">Giao Đơn</a></li>
                    <li class="nav-item"><a class="nav-link" href="delivered_orders.php">Đơn Hàng Đã Giao</a></li>
                    <li class="nav-item"><a class="nav-link" href="../logout.php">Đăng Xuất</a></li>
                </ul>
            </div>
        </nav>