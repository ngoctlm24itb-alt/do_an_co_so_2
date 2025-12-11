<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['is_admin'])) { header("Location: admin_login.php"); exit(); }

$message = '';
$alert_type = '';

// --- Xử lý Thêm Voucher ---
if (isset($_POST['add_voucher'])) {
    // 1. Lấy dữ liệu và làm sạch
    $code = strtoupper($conn->real_escape_string($_POST['code']));
    $discount = $conn->real_escape_string($_POST['discount']);
    $qty = $conn->real_escape_string($_POST['quantity']);
    $date = $conn->real_escape_string($_POST['expiry_date']);

    // 2. Kiểm tra trùng lặp mã (OPTIONAL, nên làm)
    $check_sql = "SELECT code FROM vouchers WHERE code = '$code'";
    $check_result = $conn->query($check_sql);

    if ($check_result->num_rows > 0) {
        $message = "Thất bại! Mã **$code** đã tồn tại trong hệ thống. Vui lòng chọn mã khác.";
        $alert_type = "danger";
    } else {
        // 3. Thực hiện thêm
        $sql = "INSERT INTO vouchers (code, discount, quantity, expiry_date) VALUES ('$code', '$discount', '$qty', '$date')";
        if ($conn->query($sql)) {
            $message = "🎉 Tạo Voucher thành công! Mã **$code** (Giảm ".number_format($discount)."đ) đã được thêm vào hệ thống.";
            $alert_type = "success";
        } else {
            // Lỗi DB không phải do trùng mã (hiếm gặp)
            $message = "Lỗi khi thêm voucher: " . $conn->error;
            $alert_type = "danger";
        }
    }
    
    // Chuyển hướng để hiển thị thông báo
    header("Location: admin_vouchers.php?message=" . urlencode($message) . "&type=" . $alert_type);
    exit();
}

// --- Xử lý Xóa Voucher ---
if (isset($_GET['delete'])) {
    $id = $conn->real_escape_string($_GET['delete']);
    if ($conn->query("DELETE FROM vouchers WHERE id=$id")) {
        $message = "Đã xóa Voucher thành công!";
        $alert_type = "success";
    } else {
        $message = "Lỗi khi xóa Voucher: " . $conn->error;
        $alert_type = "danger";
    }
    header("Location: admin_vouchers.php?message=" . urlencode($message) . "&type=" . $alert_type);
    exit();
}

// Lấy thông báo từ URL (nếu có)
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
    $alert_type = htmlspecialchars($_GET['type']);
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Quản Lý Voucher</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- Tông màu Đen & Vàng/Gold --- */
        :root {
            --primary-color: #000;
            --accent-color: #fed700;
            --background-color: #f4f6f8;
            --card-success: #198754;
        }

        body { background-color: var(--background-color); font-family: 'Segoe UI', sans-serif; }
        
        /* HEADER VÀNG/ĐEN */
        .admin-header {
            background-color: var(--primary-color);
            padding: 15px 0;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .admin-header h2 {
            font-weight: 800;
            color: var(--accent-color);
            margin: 0;
            text-transform: uppercase;
        }
        .btn-back {
            color: var(--accent-color);
            border-color: var(--accent-color);
            font-weight: bold;
        }
        .btn-back:hover {
            background-color: var(--accent-color);
            color: var(--primary-color);
        }

        /* Card Styles */
        .card-shadow-custom {
            border-radius: 10px;
            border: none;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }

        /* Form/Add Card */
        .card-add .card-header {
            background-color: var(--card-success) !important;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
            font-size: 1.1rem;
        }
        .card-add .btn-success {
            background-color: var(--card-success);
            border: none;
            font-weight: 600;
            padding: 10px;
            transition: 0.2s;
        }
        .card-add .btn-success:hover {
            background-color: #146c43;
        }
        .form-control:focus { 
            border-color: var(--accent-color); 
            box-shadow: 0 0 0 0.25rem rgba(254, 215, 0, 0.25); 
        }

        /* List Card */
        .card-list .card-header {
            background-color: var(--accent-color) !important;
            color: var(--primary-color);
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
            font-size: 1.1rem;
        }
        .table thead th {
            background-color: #333 !important;
            color: #fff;
            font-weight: 600;
        }
        .table tbody tr:hover {
            background-color: #fffaf0;
        }
        .table td {
            vertical-align: middle;
        }

        /* Status Badges */
        .badge {
            font-size: 0.85em;
            padding: 0.4em 0.8em;
            border-radius: 4px;
        }
        .text-expired { color: #e74c3c; font-weight: bold; }
        .row-expired { background-color: #fde8e8; }
    </style>
</head>
<body>

<div class="admin-header">
    <div class="container d-flex justify-content-between align-items-center">
        <h2><i class="fa-solid fa-ticket-simple me-2"></i> QUẢN LÝ MÃ GIẢM GIÁ</h2>
        <a href="admin.php" class="btn btn-outline-warning btn-back">
            <i class="fa-solid fa-arrow-left me-2"></i> VỀ TRANG CHỦ
        </a>
    </div>
</div>

<div class="container">
    
    <!-- HIỂN THỊ THÔNG BÁO THÀNH CÔNG/THẤT BẠI -->
    <?php 
    if ($message): 
        // Thay thế nội dung alert mặc định bằng biểu tượng và định dạng đẹp mắt
        $icon = ($alert_type == 'success') ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark';
    ?>
        <div class="alert alert-<?php echo $alert_type; ?> alert-dismissible fade show shadow-sm fw-bold" role="alert">
            <i class="<?php echo $icon; ?> me-2"></i> <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Form Thêm Mã -->
        <div class="col-md-4">
            <div class="card card-shadow-custom card-add">
                <div class="card-header bg-success text-white fw-bold"><i class="fa-solid fa-magic me-2"></i> TẠO MÃ VOUCHER MỚI</div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Mã Code (VD: SALE100):</label>
                            <input type="text" name="code" class="form-control" required style="text-transform: uppercase;">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Số tiền giảm (VNĐ):</label>
                            <input type="number" name="discount" class="form-control" required placeholder="50000" min="1000">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Số lượng (Lượt áp dụng):</label>
                            <input type="number" name="quantity" class="form-control" value="100" required min="1">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Hết hạn ngày:</label>
                            <input type="date" name="expiry_date" class="form-control" required>
                        </div>
                        <button type="submit" name="add_voucher" class="btn btn-success w-100 shadow-sm mt-3">
                            <i class="fa-solid fa-circle-plus me-2"></i> TẠO VOUCHER
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Danh Sách Mã -->
        <div class="col-md-8">
            <div class="card card-shadow-custom card-list">
                <div class="card-header fw-bold"><i class="fa-solid fa-list-ul me-2"></i> DANH SÁCH MÃ ĐANG HOẠT ĐỘNG</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped mb-0 align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Mã Code</th>
                                    <th>Giảm giá</th>
                                    <th>SL còn lại</th>
                                    <th>Hạn dùng</th>
                                    <th>Trạng thái</th>
                                    <th>Xóa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $result = $conn->query("SELECT * FROM vouchers ORDER BY expiry_date DESC");
                                if ($result->num_rows > 0):
                                    while ($row = $result->fetch_assoc()) {
                                        // Kiểm tra hạn & số lượng
                                        $is_expired = (strtotime($row['expiry_date']) < time());
                                        $is_out_of_stock = ($row['quantity'] <= 0);
                                        $row_class = '';
                                        $status_text = 'Đang chạy';
                                        $status_badge = 'bg-success';

                                        if ($is_expired) {
                                            $status_text = 'HẾT HẠN';
                                            $status_badge = 'bg-danger';
                                            $row_class = 'row-expired';
                                        } elseif ($is_out_of_stock) {
                                            $status_text = 'Hết lượt';
                                            $status_badge = 'bg-warning text-dark';
                                            $row_class = 'row-expired';
                                        }

                                        echo "<tr class='$row_class'>
                                            <td class='fw-bold text-primary'>".$row['code']."</td>
                                            <td>".number_format($row['discount'])."đ</td>
                                            <td>".$row['quantity']."</td>
                                            <td>".date('d/m/Y', strtotime($row['expiry_date']))."</td>
                                            <td><span class='badge $status_badge'>$status_text</span></td>
                                            <td>
                                                <a href='admin_vouchers.php?delete=".$row['id']."' class='btn btn-sm btn-outline-danger' onclick='return confirm(\"Bạn có chắc chắn muốn xóa mã ".$row['code']." này không?\")'>
                                                    <i class='fa-solid fa-trash-can'></i>
                                                </a>
                                            </td>
                                        </tr>";
                                    }
                                else:
                                    echo "<tr><td colspan='6' class='text-center py-4 text-muted'>Chưa có mã giảm giá nào được tạo.</td></tr>";
                                endif;
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>