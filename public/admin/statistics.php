<?php
session_start();
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Order;
use LVTN\Product;
use LVTN\User;
use LVTN\Expense;

$user = new User($PDO);
$role = $user->getUserById($_SESSION['user_id'])->role;
$order = new Order($PDO);
$product = new Product($PDO);
$expense = new Expense($PDO);

$month = $_GET['month'] ?? null;
$year = $_GET['year'] ?? date('Y');


$statistics = [];

if ($month && $year) {
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    $expenseStatistics = [];

    for ($day = 1; $day <= $daysInMonth; $day++) {
        $dayStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $statistics[] = [
            'label' => $dayStr,
            'revenue' => $order->getTotalRevenueByDate($dayStr) ?? 0,
            'orders' => $order->getTotalOrdersByDate($dayStr) ?? 0,
            'products_sold' => $product->getTotalProductsSoldByDate($dayStr) ?? 0,
        ];

        // Lấy chi phí từng loại trong ngày
        $expensesByDate = $expense->getTotalExpenseByDate($dayStr);
        foreach ($expensesByDate as $item) {
            $type = $item['expense_type'];
            $expenseStatistics[$type][$dayStr] = $item['total'];
        }
    }

    // Thống kê trạng thái đơn hàng trong tháng
    $statusStatistics = $order->getOrderStatusStatsByMonthYear($month, $year);
} elseif ($year && !$month) {
    $expenseStatistics = [];

    for ($m = 1; $m <= 12; $m++) {
        $label = "Tháng $m";
        $statistics[] = [
            'label' => $label,
            'revenue' => $order->getTotalRevenueByMonth($m, $year) ?? 0,
            'orders' => $order->getTotalOrdersByMonth($m, $year) ?? 0,
            'products_sold' => $product->getTotalProductsSoldByMonth($m, $year) ?? 0,
        ];

        // Lấy chi phí từng loại theo tháng
        $expensesByMonth = $expense->getTotalExpenseByMonth($m, $year);
        foreach ($expensesByMonth as $item) {
            $type = $item['expense_type'];
            $expenseStatistics[$type]["$year-$m"] = $item['total'];
        }
    }

    // Thống kê trạng thái đơn hàng trong năm
    $statusStatistics = $order->getOrderStatusStatsByYear($year);
}

// echo '<pre>';
// print_r($expenseStatistics);
// echo '</pre>';

// Lấy dữ liệu top theo tháng hoặc năm
$topSellingMonth = $product->getProductsSoldDetailByMonthTop($month, $year);
$topSellingYear = $product->getProductsSoldDetailByYearTop($year);

$slowSellingMonth = $product->getProductsSoldDetailByMonthBottom($month, $year);
$slowSellingYear = $product->getProductsSoldDetailByYearBottom($year);
$topCustomersMonth = $order->getTop5CustomersWithTotalPrice($month, $year);
$topCustomersYear = $order->getTop5CustomersByYearWithTotalPrice($year);
$lowStockProducts = $product->getLowStockProducts(); // Mặc định < 10

// Gán lại biến chung để dùng trong giao diện
$topSelling = $month ? $topSellingMonth : $topSellingYear;
$slowSelling = $month ? $slowSellingMonth : $slowSellingYear;
$topCustomers = $month ? $topCustomersMonth : $topCustomersYear;

require_once __DIR__ . '/../../src/partials/sidebar_admin.php';
?>
<style>
    .chart-wrapper {
        width: 100%;
        overflow-x: auto;
    }

    .chart-wrapper canvas {
        min-width: 700px;
        max-width: 100%;
    }

    .main-content {
        margin-left: 280px;
    }

    .chart-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
        padding: 20px;
    }

    .chart-box {
        background-color: #fff;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        height: 100%;
        max-height: 500px;
    }

    .chart-box h3 {
        text-align: center;
        margin-bottom: 15px;
        font-size: 18px;
    }
</style>


<body class="main-content py-5">
    <h2 class="mb-4">Báo cáo thống kê</h2>

    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-2">
            <label>Tháng:</label>
            <input type="number" name="month" min="1" max="12" value="<?= htmlspecialchars($month) ?>" class="form-control">
        </div>
        <div class="col-md-2">
            <label>Năm:</label>
            <input type="number" name="year" min="2020" max="<?= date('Y') ?>" value="<?= htmlspecialchars($year) ?>" class="form-control" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary">Xem thống kê</button>
        </div>
    </form>

    <?php if (!empty($statistics)): ?>
        <style>
            .chart-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
                gap: 20px;
                padding: 20px;
            }

            .chart-box {
                background-color: #fff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
                height: 100%;
            }

            .chart-box h3 {
                text-align: center;
                margin-bottom: 15px;
                font-size: 18px;
            }
        </style>

        <!-- TAB NAV -->
        <ul class="nav nav-tabs mb-4" id="statsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="revenue-tab" data-bs-toggle="tab" data-bs-target="#revenue" type="button" role="tab">Doanh thu</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="orders-tab" data-bs-toggle="tab" data-bs-target="#orders" type="button" role="tab">Đơn hàng</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="products-tab" data-bs-toggle="tab" data-bs-target="#products" type="button" role="tab">Sản phẩm</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="expenses-tab" data-bs-toggle="tab" data-bs-target="#expenses" type="button" role="tab">Chi phí</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="customers-tab" data-bs-toggle="tab" data-bs-target="#customers" type="button" role="tab">Khách hàng</button>
            </li>
        </ul>

        <!-- TAB CONTENT -->
        <div class="tab-content" id="statsTabContent">
            <!-- Doanh thu -->
            <div class="tab-pane fade show active" id="revenue" role="tabpanel">
                <div class="chart-box">
                    <h3>Biểu đồ doanh thu<?= $month ? "(tháng $month/$year)" : "(năm $year)" ?></h3>
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Đơn hàng -->
            <div class="tab-pane fade" id="orders" role="tabpanel">
                <div class="chart-box">
                    <h3>Biểu đồ số lượng đơn hàng<?= $month ? "(tháng $month/$year)" : "(năm $year)" ?></h3>
                    <canvas id="orderChart"></canvas>
                </div>
                <div class="chart-box mt-4">
                    <h3>Biểu đồ trạng thái đơn hàng <?= $month ? "(tháng $month/$year)" : "(năm $year)" ?></h3>
                    <canvas id="statusPieChart"></canvas>
                </div>
            </div>

            <!-- Sản phẩm -->
            <div class="tab-pane fade" id="products" role="tabpanel">
                <div class="chart-box">
                    <h3>Biểu đồ bán sản phẩm <?= $month ? "(tháng $month/$year)" : "(năm $year)" ?></h3>
                    <canvas id="productChart"></canvas>
                </div>



                <div class="chart-box" style="height:550px !important">
                    <h4>Biểu đồ sản phẩm bán chạy <?= $month ? "(tháng $month/$year)" : "(năm $year)" ?></h4>
                    <canvas id="topSellingChart" width="1000" height="100"></canvas>

                </div>
                <script>
                    const topSellingProducts = <?= json_encode(array_map(function ($item) {
                                                    return [
                                                        'product_id' => $item->product_id,
                                                        'product_name' => $item->product_name,
                                                        'quantity' => $item->quantity,
                                                        'image' => $item->image ?? 'default.jpg'
                                                    ];
                                                }, $topSelling)) ?>;
                </script>



                <div class="row mt-4">
                    <div class="col-md-6">
                        <h4>5 Sản phẩm bán chậm</h4>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>STT</th>
                                    <th>ID sản phẩm</th>
                                    <th>Tên sản phẩm</th>
                                    <th>Số lượng bán</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($slowSelling as $index => $item): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td> <a href="product_detail.php?id=<?= $item->product_id ?>">
                                                <?= htmlspecialchars($item->product_id) ?>
                                            </a></td>
                                        <td><?= htmlspecialchars($item->product_name) ?></td>
                                        <td><?= $item->quantity ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4">
                    <h4>Sản phẩm sắp hết kho</h4>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>STT</th>
                                <th>ID sản phẩm</th> <!-- Thêm cột mới -->
                                <th>Tên sản phẩm</th>
                                <th>Biến thể</th>
                                <th>Ảnh</th>
                                <th>Tồn kho</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lowStockProducts as $index => $item): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <a href="product_detail.php?id=<?= $item->product_id ?>">
                                            <?= htmlspecialchars($item->product_id) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($item->product_name) ?></td>
                                    <td><?= htmlspecialchars($item->color . ' / ' . $item->size) ?></td>
                                    <td>
                                        <img src="/lvtn/public/admin/uploads/product_variants/<?= htmlspecialchars($item->image ?? 'default.jpg') ?>" width="50" height="50">
                                    </td>
                                    <td><?= $item->quantity_in_stock ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Chi phí -->
            <div class="tab-pane fade" id="expenses" role="tabpanel">
                <div class="chart-box">
                    <h3>Biểu đồ chi phí <?= $month ? "(tháng $month/$year)" : "(năm $year)" ?></h3>
                    <canvas id="expenseLineChart"></canvas>
                </div>
            </div>

            <!-- Khách hàng -->
            <div class="tab-pane fade" id="customers" role="tabpanel">

                <div class="chart-box">
                    <h4>Top khách hàng mua sắm nhiều <?= $month ? "(tháng $month/$year)" : "(năm $year)" ?></h4>
                    <canvas id="topCustomerChart" height="300"></canvas>
                </div>


            </div>
        </div>


        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const topCustomers = <?= json_encode($topCustomers) ?>;

            const customerLabels = topCustomers.map(c => `${c.username} (${c.user_id})`);
            const customerTotalSpent = topCustomers.map(c => c.total_spent);

            const ctxCustomer = document.getElementById('topCustomerChart').getContext('2d');
            const topCustomerChart = new Chart(ctxCustomer, {
                type: 'bar',
                data: {
                    labels: customerLabels,
                    datasets: [{
                        label: 'Tổng tiền (VNĐ)',
                        data: customerTotalSpent,
                        backgroundColor: 'rgba(255, 99, 132, 0.7)',
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ` ${context.dataset.label}: ${Number(context.raw).toLocaleString()} đ`;
                                }
                            }
                        },
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value.toLocaleString() + ' đ';
                                }
                            }
                        },
                        y: {
                            ticks: {
                                font: {
                                    size: 13
                                }
                            }
                        }
                    }
                }
            });
        </script>

        <script>
            const statusStats = <?= json_encode($statusStatistics) ?>;
            const statusLabels = statusStats.map(item => item.status);
            const statusCounts = statusStats.map(item => item.total);

            const ctx = document.getElementById('statusPieChart').getContext('2d');

            const statusChart = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusCounts,
                        backgroundColor: [
                            'rgba(75, 192, 192, 0.7)',
                            'rgba(255, 159, 64, 0.7)',
                            'rgba(255, 99, 132, 0.7)',
                            'rgba(54, 162, 235, 0.7)',
                            'rgba(153, 102, 255, 0.7)',
                            'rgba(201, 203, 207, 0.7)'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'right'
                        },
                        tooltip: {
                            callbacks: {
                                label: (context) => `${context.label}: ${context.raw}`
                            }
                        }
                    },
                    onClick: (e, elements) => {
                        if (elements.length > 0) {
                            const chartElement = elements[0];
                            const rawLabel = statusChart.data.labels[chartElement.index];

                            // Tách trạng thái (giả sử label dạng: "Đã giao", "Chờ xác nhận", v.v.)
                            const status = rawLabel.trim();
                            const encodedStatus = encodeURIComponent(status);

                            // Lấy từ PHP gán vào JS
                            const month = <?= $month ? (int)$month : 'null' ?>;
                            const year = <?= (int)$year ?>;

                            let url = `manage_orders.php?status=${encodedStatus}`;
                            if (month !== null) {
                                url += `&month=${month}`;
                            }
                            if (year) {
                                url += `&year=${year}`;
                            }

                            window.location.href = url;
                        }
                    }



                }
            });


            // Biểu đồ cột - Doanh thu, Đơn hàng, Sản phẩm
            const dataFromServer = <?= json_encode($statistics) ?>;
            const labels = dataFromServer.map(item => item.label);
            const revenues = dataFromServer.map(item => item.revenue);
            const orders = dataFromServer.map(item => item.orders);
            const products = dataFromServer.map(item => item.products_sold);

            const createChart = (id, label, data, color, type) => {
                const ctx = document.getElementById(id).getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: label,
                            data: data,
                            backgroundColor: color,
                            barPercentage: 1.0,
                            categoryPercentage: 1.0
                        }]
                    },
                    options: {
                        responsive: true,
                        interaction: {
                            mode: 'nearest',
                            intersect: false
                        },
                        onClick: (e, elements) => {
                            if (elements.length > 0) {
                                const index = elements[0].index;
                                const labelValue = labels[index];
                                let url = "";
                                let params = "";

                                if (<?= json_encode($month) ?> && <?= json_encode($year) ?>) {
                                    params = `date=${labelValue}`;
                                } else if (<?= json_encode($year) ?>) {
                                    const month = labelValue.replace("Tháng ", "");
                                    params = `month=${month}&year=<?= $year ?>`;
                                }

                                switch (type) {
                                    case 'revenue':
                                    case 'orders':
                                        url = "statistics/orders_list.php";
                                        break;
                                    case 'products':
                                        url = "statistics/products_sold_detail.php";
                                        break;
                                    case 'expense':
                                        url = "statistics/costs_detail.php";
                                        break;
                                    default:
                                        return;
                                }

                                window.location.href = `${url}?type=${type}&${params}`;
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: value => value.toLocaleString()
                                }
                            },
                            x: {
                                ticks: {
                                    maxRotation: 45,
                                    minRotation: 30
                                }
                            }
                        }
                    }
                });
            };
            const rawData = <?= json_encode($expenseStatistics) ?>;

            // Lấy toàn bộ các tháng/ngày có trong dữ liệu
            const allDatesSet = new Set();
            for (const type in rawData) {
                for (const date in rawData[type]) {
                    allDatesSet.add(date);
                }
            }

            // Sắp xếp theo thời gian
            const allDates = Array.from(allDatesSet).sort((a, b) => {
                const [yearA, monthA, dayA = 1] = a.split('-').map(Number);
                const [yearB, monthB, dayB = 1] = b.split('-').map(Number);
                if (yearA !== yearB) return yearA - yearB;
                if (monthA !== monthB) return monthA - monthB;
                return dayA - dayB;
            });

            // Tạo datasets cho từng loại chi phí
            const datasets = Object.entries(rawData).map(([type, data], index) => {
                const values = allDates.map(date => data[date] ?? 0);
                return {
                    label: type,
                    data: values,
                    fill: false,
                    tension: 0.3,
                };
            });

            const ctxt = document.getElementById('expenseLineChart').getContext('2d');
            const expenseChart = new Chart(ctxt, {
                type: 'line',
                data: {
                    labels: allDates,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    plugins: {
                        title: {
                            display: true,
                            text: 'Biểu đồ chi phí theo thời gian'
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                        }
                    },
                    interaction: {
                        mode: 'nearest',
                        axis: 'x',
                        intersect: false
                    },
                    onClick: function(evt) {

                        const points = expenseChart.getElementsAtEventForMode(evt, 'nearest', {
                            intersect: false // ← Sửa tại đây
                        }, true);

                        if (points.length > 0) {
                            const point = points[0];
                            const clickedIndex = point.index;
                            const clickedDatasetIndex = point.datasetIndex;

                            const date = expenseChart.data.labels[clickedIndex];
                            const expenseType = expenseChart.data.datasets[clickedDatasetIndex].label;


                            const [year, month] = date.split('-'); // nếu định dạng là "YYYY-MM"

                            const encodedType = encodeURIComponent(expenseType);

                            window.location.href = `statistics/costs_detail.php?month=${month}&year=${year}`;

                        }
                    },

                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: value => value.toLocaleString('vi-VN') + ' đ'
                            }
                        }
                    }
                }
            });

            const topSellingCtx = document.getElementById('topSellingChart').getContext('2d');

            const labeles = topSellingProducts.map(item => item.product_name);
            const data = topSellingProducts.map(item => item.quantity);
            const images = topSellingProducts.map(item => `/lvtn/public/admin/uploads/product_variants/${item.image}`);
            const productLinks = topSellingProducts.map(item => `product_detail.php?id=${item.product_id}`);


            const imageSize = 35;
            const imageOffset = 10;

            const topSellingChart = new Chart(topSellingCtx, {
                type: 'bar',
                data: {
                    labels: labeles,
                    datasets: [{
                        label: 'Số lượng bán',
                        data: data,
                        backgroundColor: 'rgba(75, 192, 192, 0.7)',
                        borderRadius: 8,
                        barThickness: 28
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: {
                            left: imageSize + imageOffset + 15
                        }
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return ` ${context.dataset.label}: ${context.raw}`;
                                }
                            }
                        },
                        legend: {
                            display: false
                        }
                    },
                    onClick: (e, elements) => {
                        if (elements.length > 0) {
                            const index = elements[0].index;
                            window.location.href = productLinks[index];
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        },
                        y: {
                            categoryPercentage: 0.2, // GIÃN MẠNH HÀNG
                            barPercentage: 0.4, // MẢNH GỌN
                            ticks: {
                                callback: () => '',
                                padding: 15
                            }
                        }
                    }
                },
                plugins: [{
                    id: 'customImageLabels',
                    afterDatasetsDraw(chart) {
                        const {
                            ctx,
                            chartArea: {
                                left
                            },
                            scales: {
                                y
                            }
                        } = chart;

                        topSellingProducts.forEach((item, index) => {
                            const yPos = y.getPixelForValue(index);
                            const img = new Image();
                            img.src = images[index];

                            if (img.complete) {
                                drawRoundedImage(ctx, img, yPos);
                            } else {
                                img.onload = () => drawRoundedImage(ctx, img, yPos);
                            }
                        });

                        function drawRoundedImage(ctx, img, yPos) {
                            const x = left - imageSize - imageOffset;

                            ctx.save();
                            ctx.beginPath();
                            ctx.arc(x + imageSize / 2, yPos, imageSize / 2, 0, Math.PI * 2);
                            ctx.clip();
                            ctx.drawImage(img, x, yPos - imageSize / 2, imageSize, imageSize);
                            ctx.restore();
                        }
                    }
                }]
            });

            // Gọi tạo biểu đồ cột
            createChart('revenueChart', 'Doanh thu (VNĐ)', revenues, 'rgba(75, 192, 192, 0.7)', 'revenue');
            createChart('orderChart', 'Số đơn hàng', orders, 'rgba(54, 162, 235, 0.7)', 'orders');
            createChart('productChart', 'Sản phẩm bán ra', products, 'rgba(255, 159, 64, 0.7)', 'products');
        </script>

    <?php else: ?>
        <div class="alert alert-warning mt-4">Vui lòng chọn tháng hoặc năm để xem thống kê.</div>
    <?php endif; ?>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</html>