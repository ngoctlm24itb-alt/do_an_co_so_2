<?php
session_start();
include 'connect.php'; 

// Bảo mật: Chỉ Admin mới được vào
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// ----------------------------------------------------
// LOGIC TÍNH TOÁN VÀ THỐNG KÊ (KPIs)
// ----------------------------------------------------

// 1. Tổng tiền nhận được & Số đơn thành công (Hoàn tất)
$sql_kpis = "SELECT SUM(total_money) AS total_revenue, COUNT(id) AS successful_orders 
                FROM orders 
                WHERE status = 'Hoàn tất'";
$kpis_result = $conn->query($sql_kpis)->fetch_assoc();
$total_revenue = $kpis_result['total_revenue'] ?? 0;
$successful_orders = $kpis_result['successful_orders'] ?? 0;

// 2. Lấy dữ liệu Doanh thu theo Tháng (Cho Biểu đồ Đường)
$current_year = date('Y');
$sql_monthly_revenue = "
    SELECT 
        MONTH(created_at) AS month, 
        SUM(total_money) AS monthly_revenue
    FROM orders
    WHERE YEAR(created_at) = '$current_year' AND status = 'Hoàn tất'
    GROUP BY MONTH(created_at)
    ORDER BY month ASC
";
$monthly_result = $conn->query($sql_monthly_revenue);

// Chuẩn bị dữ liệu cho Chart.js (Biểu đồ Đường)
$revenue_data = array_fill(1, 12, 0); 
if ($monthly_result->num_rows > 0) {
    while($row = $monthly_result->fetch_assoc()) {
        $revenue_data[$row['month']] = $row['monthly_revenue'];
    }
}
$chart_labels = json_encode(array_map(function($m){ return 'Thg ' . $m; }, range(1, 12)));
$chart_data = json_encode(array_values($revenue_data));


// 3. Lấy dữ liệu Số đơn hàng (Hoàn tất vs Hủy) theo Tháng (Cho Biểu đồ Cột)
$sql_monthly_counts = "
    SELECT 
        MONTH(created_at) AS month, 
        SUM(CASE WHEN status = 'Hoàn tất' THEN 1 ELSE 0 END) AS completed_count,
        SUM(CASE WHEN status = 'Hủy đơn' THEN 1 ELSE 0 END) AS cancelled_count
    FROM orders
    WHERE YEAR(created_at) = '$current_year'
    GROUP BY MONTH(created_at)
    ORDER BY month ASC
";
$monthly_counts_result = $conn->query($sql_monthly_counts);

// Chuẩn bị dữ liệu đếm cho Chart.js
$completed_counts = array_fill(1, 12, 0); 
$cancelled_counts = array_fill(1, 12, 0); 

if ($monthly_counts_result->num_rows > 0) {
    while($row = $monthly_counts_result->fetch_assoc()) {
        $completed_counts[$row['month']] = $row['completed_count'];
        $cancelled_counts[$row['month']] = $row['cancelled_count'];
    }
}
$chart_count_data_completed = json_encode(array_values($completed_counts));
$chart_count_data_cancelled = json_encode(array_values($cancelled_counts));


// 4. Thống kê số đơn hàng theo trạng thái (Cho Bảng Chi tiết)
$sql_stats = "SELECT status, COUNT(id) AS count FROM orders GROUP BY status";
$stats_result = $conn->query($sql_stats);

$order_counts = [
    'Tổng đơn hàng' => 0, 
    'Chờ xử lý' => 0,
    'Hủy đơn' => 0,
    'Chờ thanh toán' => 0,
    'Đã xác nhận CK' => 0,
    'Đã chuyển khoản' => 0,
    'Đang giao hàng' => 0
];

if ($stats_result->num_rows > 0) {
    $total_orders = 0;
    while($stat = $stats_result->fetch_assoc()) {
        $status_key = $stat['status'];
        $count = $stat['count'];
        
        if (isset($order_counts[$status_key])) {
            $order_counts[$status_key] = $count;
        }
        $total_orders += $count; 
    }
    $order_counts['Tổng đơn hàng'] = $total_orders;
}

// 5. Lấy danh sách Đơn hàng Hoàn tất chi tiết (Để hiển thị trong bảng)
$sql_completed_orders = "SELECT id, customer_name, total_money, payment_method, created_at 
                         FROM orders 
                         WHERE status = 'Hoàn tất' 
                         ORDER BY created_at DESC 
                         LIMIT 20";
$total_completed_orders_result = $conn->query($sql_completed_orders);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Doanh Thu - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script> 
    
    <style>
        :root { --primary-dark: #000; --accent-yellow: #fed700; --background-color: #f4f6f8; }
        body { background-color: var(--background-color); font-family: 'Segoe UI', sans-serif; }
        .navbar-custom { background-color: var(--primary-dark) !important; padding: 12px 0; }
        .navbar-brand { color: var(--accent-yellow) !important; font-weight: 700; text-transform: uppercase; }
        .navbar-title { color: #fff !important; font-size: 1.25rem; font-weight: 700; }
        
        /* CSS cho Dashboard Cards */
        .card-stat { border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .card-revenue { background: #1a1a1a; color: var(--accent-yellow); }
        .card-list-item { display: flex; justify-content: space-between; padding: 8px 15px; border-bottom: 1px dashed #f0f0f0; }
        .chart-container { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .table-custom { font-size: 0.9rem; }
        .main-icon { font-size: 2.5rem; }

        /* Dot colors for status list */
        .status-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 8px; }
        .dot-complete { background: #198754; }
        .dot-shipped { background: #0d6efd; }
        .dot-pending { background: #ffc107; }
        .dot-cancelled { background: #dc3545; }
        .dot-transfer { background: #0d6efd; }
        .dot-skipped { background: #6c757d; }
        .dot-total { background: #000; }
        .fw-bolder { font-weight: 900; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark navbar-custom mb-4">
        <div class="container-fluid px-4">
            <a href="admin.php" class="navbar-brand"><i class="fa-solid fa-arrow-left me-2"></i> TRANG CHỦ ADMIN</a>
            <span class="navbar-title">BÁO CÁO DOANH THU & THỐNG KÊ</span>
        </div>
    </nav>

    <div class="container-fluid px-4">
        <h4 class="mb-4 fw-bold text-dark"><i class="fa-solid fa-chart-bar me-2"></i> Tổng quan Hoạt động Kinh doanh (<?php echo $current_year; ?>)</h4>
        
        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="card card-revenue card-stat">
                    <div class="card-body">
                        <i class="fa-solid fa-dollar-sign main-icon mb-2 text-success"></i>
                        <h6 class="text-warning fw-bold mb-2">TỔNG DOANH THU THUẦN</h6>
                        <h1 class="fw-bolder"><?php echo number_format($total_revenue); ?>₫</h1>
                        <p class="small text-white opacity-75">Từ <?php echo number_format($successful_orders); ?> đơn hoàn tất</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card bg-white text-dark card-stat">
                    <div class="card-body">
                        <i class="fa-solid fa-check-circle main-icon mb-2 text-success"></i>
                        <h6 class="text-success fw-bold mb-2">ĐƠN HÀNG HOÀN TẤT</h6>
                        <h1 class="fw-bolder text-success"><?php echo number_format($successful_orders); ?></h1>
                        <p class="small text-muted">Số đơn đã nhận tiền và hoàn tất</p>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card bg-white text-dark card-stat">
                    <div class="card-body">
                        <i class="fa-solid fa-ban main-icon mb-2 text-danger"></i>
                        <h6 class="text-danger fw-bold mb-2">TỔNG ĐƠN BỊ HỦY</h6>
                        <h4 class="fw-bolder text-danger"><?php echo number_format($order_counts['Hủy đơn']); ?></h4>
                        <p class="small text-muted">Tổng số đơn bị hủy bỏ</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-lg-12">
                <div class="chart-container">
                    <h5 class="fw-bold mb-3 text-primary"><i class="fa-solid fa-chart-line me-2"></i> Biểu đồ Doanh thu theo tháng</h5>
                    <canvas id="monthlyRevenueChart" height="85"></canvas>
                </div>
            </div>
        </div>
        
        <h4 class="mt-5 mb-3 fw-bold"><i class="fa-solid fa-list-check me-2"></i> Chi tiết các Đơn hàng Hoàn tất gần nhất</h4>
        
        <div class="card card-stat mb-5">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 table-custom">
                    <thead class="table-dark">
                        <tr>
                            <th>Mã Đơn</th>
                            <th>Ngày đặt</th>
                            <th>Khách hàng</th>
                            <th>Thanh toán</th>
                            <th>Tổng tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($total_completed_orders_result->num_rows > 0):
                            while($order_row = $total_completed_orders_result->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="fw-bold text-primary">#<?php echo $order_row['id']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($order_row['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($order_row['customer_name']); ?></td>
                                <td><?php echo $order_row['payment_method']; ?></td>
                                <td class="fw-bold text-danger"><?php echo number_format($order_row['total_money']); ?>₫</td>
                            </tr>
                        <?php 
                            endwhile;
                        else:
                            echo '<tr><td colspan="5" class="text-center text-muted">Chưa có đơn hàng nào được hoàn tất trong hệ thống.</td></tr>';
                        endif;
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <h4 class="mt-5 mb-3 fw-bold"><i class="fa-solid fa-table me-2"></i> Thống kê Trạng thái Đơn hàng</h4>
        <div class="card card-stat mb-5">
            <div class="card-header bg-light card-stat-header">PHÂN LOẠI TRẠNG THÁI HIỆN TẠI</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php 
                    $status_order = [
                        'Đã chuyển khoản', 'Hoàn tất', 'Đang giao hàng', 'Đã xác nhận CK',
                        'Chờ xử lý', 'Chờ thanh toán', 'Hủy đơn'
                    ];

                    $status_map = [
                        'Đã chuyển khoản' => ['class' => 'dot-complete', 'label' => 'Đã chuyển khoản (Tiền về)'],
                        'Hoàn tất' => ['class' => 'dot-complete', 'label' => 'Đã hoàn tất'],
                        'Đã xác nhận CK' => ['class' => 'dot-transfer', 'label' => 'Đã xác nhận CK (Chờ tiền về)'],
                        'Đang giao hàng' => ['class' => 'dot-shipped', 'label' => 'Đang giao hàng'],
                        'Chờ xử lý' => ['class' => 'dot-pending', 'label' => 'Chờ xử lý (COD Mới)'],
                        'Chờ thanh toán' => ['class' => 'dot-skipped', 'label' => 'Chờ thanh toán (Bỏ qua CK)'],
                        'Hủy đơn' => ['class' => 'dot-cancelled', 'label' => 'Đã bị Hủy']
                    ];
                    
                    foreach ($status_order as $status):
                        $count = $order_counts[$status] ?? 0;
                        if ($count > 0):
                    ?>
                        <div class="card-list-item">
                            <span class="fw-bold">
                                <span class="status-dot <?php echo $status_map[$status]['class']; ?>"></span>
                                <?php echo $status_map[$status]['label']; ?>
                            </span>
                            <span class="fw-bold fs-5 text-dark"><?php echo number_format($count); ?> đơn</span>
                        </div>
                    <?php 
                        endif; 
                    endforeach; 
                    ?>
                    <div class="card-list-item" style="background-color: #f0f0f0;">
                        <span class="fw-bold text-danger">TỔNG ĐƠN HÀNG</span>
                        <span class="fw-bold fs-5 text-danger"><?php echo number_format($order_counts['Tổng đơn hàng']); ?> đơn</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row g-4 mt-4 mb-5">
            <div class="col-lg-12">
                <div class="chart-container">
                    <h5 class="fw-bold mb-3 text-danger"><i class="fa-solid fa-list-check me-2"></i> So sánh Đơn hàng Hoàn tất & Hủy đơn theo tháng</h5>
                    <canvas id="monthlyCountChart" height="80"></canvas> 
                </div>
            </div>
        </div>
        </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // --- SCRIPT VẼ BIỂU ĐỒ ĐƯỜNG (DOANH THU) ---
        const ctx = document.getElementById('monthlyRevenueChart');

        const labels = <?php echo $chart_labels; ?>;
        const dataValues = <?php echo $chart_data; ?>;

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: dataValues,
                    borderColor: '#fed700', // Màu Vàng
                    backgroundColor: 'rgba(254, 215, 0, 0.2)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Doanh thu năm <?php echo $current_year; ?>',
                        font: {
                            size: 16
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value, index, ticks) {
                                // Định dạng tiền tệ cho trục Y (ví dụ: 1000000 -> 1 Tr)
                                if (value >= 1000000) {
                                    return (value / 1000000).toFixed(0) + ' Tr';
                                }
                                return value;
                            }
                        }
                    }
                }
            }
        });
        
        // --- SCRIPT VẼ BIỂU ĐỒ CỘT (HOÀN TẤT VS HỦY) ---
        const ctxCount = document.getElementById('monthlyCountChart');

        const labelsCount = <?php echo $chart_labels; ?>; // Dùng lại labels (Thg 1, Thg 2,...)
        const completedData = <?php echo $chart_count_data_completed; ?>;
        const cancelledData = <?php echo $chart_count_data_cancelled; ?>;

        new Chart(ctxCount, {
            type: 'bar', // Biểu đồ CỘT
            data: {
                labels: labelsCount,
                datasets: [
                    {
                        label: 'Hoàn tất',
                        data: completedData,
                        backgroundColor: '#198754', // Xanh lá
                        borderColor: '#198754',
                        borderWidth: 1
                    },
                    {
                        label: 'Hủy đơn',
                        data: cancelledData,
                        backgroundColor: '#dc3545', // Đỏ
                        borderColor: '#dc3545',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        stacked: false, // Để các cột nằm cạnh nhau
                    },
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Số lượng Đơn hàng'
                        },
                        ticks: {
                            // Đảm bảo chỉ hiển thị số nguyên
                            callback: function(value) { if (value % 1 === 0) return value; }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>