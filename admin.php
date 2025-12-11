<?php 
session_start();
include 'connect.php';

// Kiểm tra bảo mật Admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Lấy tên admin để hiển thị
$admin_name = $_SESSION['full_name'] ?? 'Quản Trị Viên'; 


// --- TRUY VẤN DỮ LIỆU ĐỂ HIỂN THỊ TRÊN DASHBOARD ---

// 1. Tổng số sản phẩm trong kho (Tất cả sản phẩm)
$sql_laptops = "SELECT SUM(quantity) AS total_laptops FROM products";
$result_laptops = $conn->query($sql_laptops);
$total_laptops = $result_laptops->fetch_assoc()['total_laptops'] ?? 0;

// 2. Tổng số đơn hàng đang xử lý (Chờ xử lý + Đang giao hàng)
$sql_pending = "SELECT COUNT(*) AS pending_orders 
                FROM orders 
                WHERE status IN ('Chờ xử lý', 'Đang giao hàng')";
$result_pending = $conn->query($sql_pending);
$pending_orders = $result_pending->fetch_assoc()['pending_orders'] ?? 0;

// 3. Số lượng sản phẩm sắp hết kho (quantity < 10)
$sql_low_stock = "SELECT COUNT(*) AS low_stock_count 
                  FROM products 
                  WHERE quantity < 10";
$result_low_stock = $conn->query($sql_low_stock);
$low_stock_count = $result_low_stock->fetch_assoc()['low_stock_count'] ?? 0;

// 4. Lấy dữ liệu sản phẩm cho bảng
$sql_products = "SELECT * FROM products ORDER BY id DESC";
$result_products = $conn->query($sql_products);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Quản Trị - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* --- Tông màu Đen & Vàng/Gold --- */
        :root {
            --primary-color: #000;
            --accent-color: #fed700;
            --background-color: #f4f6f8;
            --secondary-bg: #fff;
        }

        body {
            background-color: var(--background-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Navbar */
        .navbar-custom {
            background-color: var(--primary-color) !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 12px 0;
        }
        .navbar-brand {
            font-size: 1.2rem;
            color: var(--accent-color) !important;
            font-weight: 800;
            text-transform: uppercase;
        }
        
        /* Dashboard Header (Hero Banner) */
        .dashboard-hero {
            background: linear-gradient(135deg, var(--primary-color), #333);
            color: #fff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            margin-bottom: 30px;
        }
        .hero-title {
            color: var(--accent-color);
            font-weight: 800;
        }
        .hero-summary {
            font-size: 1.1rem;
            margin-top: 15px;
            border-left: 5px solid var(--accent-color);
            padding-left: 15px;
        }

        /* Stat Cards */
        .stat-card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        .card-icon {
            font-size: 2.5rem;
            opacity: 0.7;
        }
        .card-body h3 {
            font-weight: 700;
            margin-bottom: 0;
            font-size: 2rem;
        }
        .card-body p {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: bold;
        }

        /* Màu sắc cho từng thẻ */
        .card-inventory { border-bottom: 5px solid #2ecc71; background: #e8f5e9; } /* Green */
        .card-orders { border-bottom: 5px solid #3498db; background: #e8f4ff; } /* Blue */
        .card-low-stock { border-bottom: 5px solid #e74c3c; background: #fbecec; } /* Red */
        .card-inventory:hover { background: #dcebdc; }
        .card-orders:hover { background: #dce6f5; }
        .card-low-stock:hover { background: #f5e4e4; }


        /* Nút hành động chính */
        .btn-main-action {
            background-color: var(--accent-color);
            color: var(--primary-color);
            font-weight: 700;
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            transition: 0.3s;
        }
        .btn-main-action:hover {
            background-color: #ffda4a;
            color: var(--primary-color);
            transform: translateY(-1px);
        }
        .btn-secondary-action {
            border: 2px solid var(--accent-color);
            color: var(--accent-color);
            font-weight: 700;
            padding: 10px 25px;
            border-radius: 8px;
            transition: 0.3s;
        }
        .btn-secondary-action:hover {
            background-color: var(--accent-color);
            color: var(--primary-color);
        }
        
        /* Table Style */
        .table thead th {
            background-color: var(--primary-color);
            color: var(--accent-color);
            font-weight: 600;
        }
        .table tbody img {
            border-radius: 4px;
        }
        .table tbody tr:hover {
            background-color: #fffaf0;
        }

        /* Nút hành động của bảng (giữ nguyên phong cách cũ) */
        .btn-action-group a {
            transition: transform 0.2s;
        }
        .btn-action-group a:hover {
            transform: scale(1.1);
        }

        .btn-action-list {
            transition: transform 0.2s;
            font-weight: bold;
            font-size: 0.95rem; 
        }
        .btn-action-list:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2) !important;
        }
    </style>
</head>
<body class="bg-light">
    
    <!-- Navbar (Giữ nguyên phong cách cũ) -->
    <nav class="navbar navbar-dark bg-dark navbar-custom mb-4 shadow">
        <div class="container-fluid px-5">
            <a class="navbar-brand" href="admin.php">
                <i class="fa-solid fa-shield-halved"></i> QUẢN TRỊ VIÊN
            </a>
            <div class="d-flex align-items-center">
                <span class="text-white me-3">Xin chào, <strong class="text-info"><?php echo $_SESSION['admin_name']; ?></strong></span>
               
                <a href="index.php" class="btn btn-outline-light btn-sm me-2" target="_blank">Xem Web</a>
                <a href="admin_logout.php" class="btn btn-danger btn-sm">Đăng xuất</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-5">

        <!-- HEADER CHÀO MỪNG (HERO BANNER) -->
        <div class="dashboard-hero">
            <h1 class="hero-title"><i class="fa-solid fa-gauge-high me-2"></i>  Quản Lý Kho</h1>
            <p class="hero-summary">
                Chào mừng <?php echo htmlspecialchars($admin_name); ?>! 
                Bạn có <strong class="text-warning"><?php echo number_format($pending_orders); ?></strong> đơn hàng đang chờ xử lý và <strong class="text-danger"><?php echo number_format($low_stock_count); ?></strong> sản phẩm cần bổ sung ngay lập tức.
            </p>
            <hr class="text-warning opacity-75">
            <div class="d-flex gap-3">
                <a href="admin_orders.php" class="btn btn-main-action"><i class="fa-solid fa-truck-fast me-2"></i> Xử lý Đơn hàng ngay</a>
                <a href="admin_inventory.php" class="btn btn-secondary-action"><i class="fa-solid fa-boxes-stacked me-2"></i> Quản lý Kho</a>
            </div>
        </div>

        <!-- THẺ THÔNG TIN NHANH (STAT CARDS) -->
        <div class="row g-4 mb-5">
            
            <!-- Thẻ 1: Tổng Sản phẩm trong kho -->
            <div class="col-md-4">
                <div class="card stat-card card-inventory" onclick="window.location.href='admin_inventory.php'">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-success">TỔNG SẢN PHẨM TRONG KHO</p>
                            <h3 class="text-success"><?php echo number_format($total_laptops); ?></h3>
                        </div>
                        <i class="fa-solid fa-box-archive card-icon text-success"></i>
                    </div>
                </div>
            </div>

            <!-- Thẻ 2: Đơn hàng Đang xử lý -->
            <div class="col-md-4">
                <div class="card stat-card card-orders" onclick="window.location.href='admin_orders.php'">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-primary">ĐƠN HÀNG CẦN XỬ LÝ</p>
                            <h3 class="text-primary"><?php echo number_format($pending_orders); ?></h3>
                        </div>
                        <i class="fa-solid fa-hand-holding-box card-icon text-primary"></i>
                    </div>
                </div>
            </div>

            <!-- Thẻ 3: Sản phẩm Sắp hết -->
            <div class="col-md-4">
                <div class="card stat-card card-low-stock" onclick="window.location.href='admin_inventory.php'">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-1 text-danger">SẢN PHẨM SẮP HẾT KHO ( < 10)</p>
                            <h3 class="text-danger"><?php echo number_format($low_stock_count); ?></h3>
                        </div>
                        <i class="fa-solid fa-triangle-exclamation card-icon text-danger"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- KHU VỰC CHỨC NĂNG VÀ DANH SÁCH SẢN PHẨM -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 p-3 bg-white rounded shadow-sm border">
            <h3 class="m-0 text-dark"><i class="fa-solid fa-list-ul"></i> Danh sách Laptop</h3>
            
            <div class="d-flex gap-2">
                <!-- Các nút chức năng chính (đổi tên class để đồng bộ style) -->
                <a href="add_product.php" class="btn btn-success btn-action-list shadow-sm">
                    <i class="fa-solid fa-plus"></i> Thêm Mới
                </a>
                <!-- ĐÃ BỎ: Quản lý Đơn Hàng (Vì đã có ở trên) 
                <a href="admin_orders.php" class="btn btn-info text-white btn-action-list shadow-sm">
                    <i class="fa-solid fa-list-check"></i> Q.Lý Đơn Hàng
                </a>
                -->
                <a href="admin_vouchers.php" class="btn btn-danger text-white btn-action-list shadow-sm">
                    <i class="fa-solid fa-ticket"></i> Quản Lý Voucher
                </a>
                <a href="admin_users.php" class="btn btn-primary text-white btn-action-list shadow-sm">
                    <i class="fa-solid fa-users me-2"></i> Quản Lý Tài khoản
                </a>
                <a href="admin_revenue.php" class="btn btn-success btn-action-list shadow-sm" style="background-color: #198754;">
            <i class="fa-solid fa-chart-bar me-2"></i> Quản Lý Doanh Thu
        </a>
                <!-- ĐÃ BỎ: Quản lý Kho (Vì đã có ở trên) 
                <a href="admin_inventory.php" class="btn btn-warning text-dark btn-action-list shadow-sm">
                    <i class="fa-solid fa-boxes-stacked"></i> Q.Lý Kho
                </a>
                -->
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <table class="table table-hover table-striped mb-0 align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Hình ảnh</th>
                            <th>Tên Laptop</th>
                            <th>Hãng</th>
                            <th>Tồn kho</th>
                            <th>Giá bán</th>
                            <th class="text-center">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Sử dụng $result_products đã truy vấn ở trên
                        if ($result_products->num_rows > 0) {
                            while($row = $result_products->fetch_assoc()) {
                                // Tô màu đỏ nếu sắp hết hàng
                                $stock_alert = ($row['quantity'] < 10) ? 'text-danger fw-bold' : 'text-success'; // Đổi ngưỡng cảnh báo từ 5 lên 10
                                
                                echo "<tr>";
                                echo "<td>".$row['id']."</td>";
                                echo "<td><img src='uploads/".$row['image']."' width='50' class='rounded border'></td>";
                                echo "<td class='fw-bold'>".htmlspecialchars($row['name'])."</td>";
                                echo "<td><span class='badge bg-secondary'>".htmlspecialchars($row['brand'])."</span></td>";
                                echo "<td class='$stock_alert'>".$row['quantity']." cái</td>";
                                echo "<td class='text-danger fw-bold'>".number_format($row['price'])." đ</td>";
                                echo "<td class='text-center btn-action-group'>
                                        <a href='edit_product.php?id=".$row['id']."' class='btn btn-warning btn-sm' title='Sửa'><i class='fa-solid fa-pen'></i></a>
                                        <a href='delete_product.php?id=".$row['id']."' class='btn btn-danger btn-sm ms-1' onclick='return confirm(\"Bạn có chắc chắn muốn xóa sản phẩm này?\")' title='Xóa'><i class='fa-solid fa-trash'></i></a>
                                    </td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' class='text-center py-4'>Chưa có sản phẩm nào. Hãy thêm mới!</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <br><br>
</body>
</html>