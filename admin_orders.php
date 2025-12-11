<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['is_admin'])) { 
    header("Location: admin_login.php"); 
    exit(); 
}

// --- XÓA ĐƠN HÀNG ---
if (isset($_POST['delete_order'])) {
    $order_id = intval($_POST['delete_order']);
    
    // XÓA luôn các bảng liên quan nếu có (order_items, payment_proof, v.v.)
    $conn->query("DELETE FROM orders WHERE id = $order_id");
    // Nếu mày có bảng order_items thì thêm dòng này:
    // $conn->query("DELETE FROM order_items WHERE order_id = $order_id");
    
    header("Location: admin_orders.php?deleted=1");
    exit();
}

// --- Cập nhật trạng thái ---
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status   = $_POST['status'];
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $order_id);
    $stmt->execute();
    $stmt->close();
    header("Refresh:0");
}

if (isset($_POST['toggle_payment_confirm'])) {
    $order_id   = intval($_POST['order_id']);
    $new_status = $_POST['new_status'];
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $new_status, $order_id);
    $stmt->execute();
    $stmt->close();
    header("Refresh:0");
}

// --- Tìm kiếm ---
$search_keyword = '';
$sql_where = "WHERE 1";
if (isset($_GET['search_keyword']) && trim($_GET['search_keyword']) !== '') {
    $search_keyword = $conn->real_escape_string($_GET['search_keyword']);
    $sql_where .= " AND (id LIKE '%$search_keyword%' OR customer_name LIKE '%$search_keyword%' OR customer_phone LIKE '%$search_keyword%')";
}

// Thông báo xóa thành công
$delete_success = isset($_GET['deleted']);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Đơn Hàng - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #000;
            --accent-color: #fed700;
            --background-color: #f4f6f8;
        }
        body { background-color: var(--background-color); font-family: 'Segoe UI', sans-serif; }
        .navbar-custom { background-color: var(--primary-color) !important; padding: 12px 0; }
        .navbar-brand { color: var(--accent-color) !important; font-weight: 700; }
        .navbar-title { color: #fff !important; font-size: 1.25rem; font-weight: 700; }
        .card-shadow-custom { border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); overflow: hidden; }
        .table thead th { background-color: #1a1a1a; color: #fff; text-align: center; }
        .btn-update-status { background-color: var(--accent-color); color: #000; border: none; font-weight: bold; }
        .btn-update-status:hover { background-color: #ffda4a; }
        .btn-delete { background-color: #dc3545; color: white; border: none; padding: 0.4rem 0.6rem; font-size: 0.8rem; }
        .btn-delete:hover { background-color: #c82333; }
        .badge { padding: 0.5em 0.8em; border-radius: 0.5rem; font-weight: 600; }
        .bg-pending { background-color: #ffc107; color: #000; }
        .bg-transfer-confirmed { background-color: #0d6efd; color: #fff; }
        .bg-skipped { background-color: #6c757d; color: #fff; }
        .bg-transfer-done { background-color: #198754; color: #fff; }
        .bg-cod-confirmed { background-color: #ff7f00; color: #fff; }
        .bg-shipping { background-color: #00bcd4; color: #000; }
        .bg-complete { background-color: #198754; color: #fff; }
        .bg-cancelled { background-color: #dc3545; color: #fff; }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark navbar-custom mb-4">
        <div class="container-fluid px-4">
            <a href="admin.php" class="navbar-brand"><i class="fa-solid fa-arrow-left me-2"></i> Về Trang Chủ</a>
            <span class="navbar-title">QUẢN LÝ ĐƠN HÀNG</span>
        </div>
    </nav>

    <?php if ($delete_success): ?>
        <div class="container-fluid px-4 mb-3">
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fa-solid fa-check-circle"></i> Đơn hàng đã được xóa thành công!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    <?php endif; ?>

    <div class="container-fluid px-4">
        <div class="card card-shadow-custom">
            <div class="card-header bg-white p-4">
                <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-list-ul me-2"></i> Danh Sách Đơn Hàng</h5>
            </div>
            <div class="card-body">
                <!-- Tìm kiếm -->
                <div class="mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <form method="GET" class="d-flex gap-2 align-items-center">
                        <input type="text" name="search_keyword" class="form-control" placeholder="Tìm mã đơn, tên, số điện thoại..." style="width: 350px;" value="<?= htmlspecialchars($search_keyword) ?>">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
                        <?php if (!empty($search_keyword)): ?>
                            <a href="admin_orders.php" class="btn btn-outline-danger btn-sm">Xóa lọc</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Mã Đơn</th>
                                <th>Khách hàng</th>
                                <th>Tổng tiền</th>
                                <th>PTTT</th>
                                <th>Ngày đặt</th>
                                <th>Voucher / Hành động</th>
                                <th>Trạng thái</th>
                                <th class="text-center">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT *, discount_code FROM orders $sql_where ORDER BY created_at DESC";
                            $result = $conn->query($sql);

                            if ($result->num_rows > 0):
                                while ($row = $result->fetch_assoc()):
                                    $stt_class = match($row['status']) {
                                        'Đã xác nhận CK' => 'bg-transfer-confirmed',
                                        'Chờ thanh toán' => 'bg-skipped',
                                        'Đã chuyển khoản' => 'bg-transfer-done',
                                        'Đã xác nhận COD' => 'bg-cod-confirmed',
                                        'Đang giao hàng' => 'bg-shipping',
                                        'Hoàn tất' => 'bg-complete',
                                        'Hủy đơn' => 'bg-cancelled',
                                        default => 'bg-pending',
                                    };

                                    $payment_method = $row['payment_method'];
                                    $button_html = '';

                                    if ($payment_method == 'BANK' || $payment_method == 'MOMO') {
                                        if (in_array($row['status'], ['Chờ thanh toán', 'Đã xác nhận CK'])) {
                                            $button_html = "
                                                <a href='admin_payment_view.php?id={$row['id']}' target='_blank' class='btn btn-sm btn-outline-primary mb-1'>
                                                    <i class='fa-solid fa-image'></i> Bill
                                                </a><br>
                                                <form method='POST' class='d-inline'>
                                                    <input type='hidden' name='order_id' value='{$row['id']}'>
                                                    <input type='hidden' name='new_status' value='Đã chuyển khoản'>
                                                    <button name='toggle_payment_confirm' class='btn btn-success btn-sm'>
                                                        <i class='fa-solid fa-check'></i> Đã CK
                                                    </button>
                                                </form>
                                            ";
                                        }
                                    } elseif ($payment_method == 'COD' && $row['status'] == 'Chờ xử lý') {
                                        $button_html = "
                                            <form method='POST' class='d-inline'>
                                                <input type='hidden' name='order_id' value='{$row['id']}'>
                                                <input type='hidden' name='new_status' value='Đã xác nhận COD'>
                                                <button name='toggle_payment_confirm' class='btn btn-warning btn-sm text-white'>
                                                    XÁC NHẬN COD
                                                </button>
                                            </form>
                                        ";
                                    }
                            ?>
                                    <tr>
                                        <td><strong class="text-primary">#<?= $row['id'] ?></strong></td>
                                        <td>
                                            <div class="fw-bold"><?= htmlspecialchars($row['customer_name']) ?></div>
                                            <small class="text-muted"><?= htmlspecialchars($row['customer_phone']) ?></small>
                                        </td>
                                        <td class="text-danger fw-bold"><?= number_format($row['total_money']) ?>đ</td>
                                        <td><?= $payment_method ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                                        <td class="small">
                                            <div><strong>Voucher:</strong> 
                                                <?= empty(trim($row['discount_code'])) ? 'không sử dụng' : htmlspecialchars($row['discount_code']) ?>
                                            </div>
                                            <?= $button_html ?>
                                        </td>
                                        <td><span class="badge <?= $stt_class ?>"><?= $row['status'] ?></span></td>
                                        <td class="text-center">
                                            <div class="d-flex gap-1 justify-content-center">
                                                <!-- Nút cập nhật trạng thái -->
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="order_id" value="<?= $row['id'] ?>">
                                                    <select name="status" class="form-select form-select-sm d-inline-block" style="width: auto;">
                                                        <option value="Chờ xử lý" <?= $row['status']=='Chờ xử lý'?'selected':'' ?>>Chờ xử lý</option>
                                                        <option value="Chờ thanh toán" <?= $row['status']=='Chờ thanh toán'?'selected':'' ?>>Chờ TT</option>
                                                        <option value="Đã xác nhận CK" <?= $row['status']=='Đã xác nhận CK'?'selected':'' ?>>Xác nhận CK</option>
                                                        <option value="Đã chuyển khoản" <?= $row['status']=='Đã chuyển khoản'?'selected':'' ?>>Đã CK</option>
                                                        <option value="Đã xác nhận COD" <?= $row['status']=='Đã xác nhận COD'?'selected':'' ?>>Xác nhận COD</option>
                                                        <option value="Đang giao hàng" <?= $row['status']=='Đang giao hàng'?'selected':'' ?>>Đang giao</option>
                                                        <option value="Hoàn tất" <?= $row['status']=='Hoàn tất'?'selected':'' ?>>Hoàn tất</option>
                                                        <option value="Hủy đơn" <?= $row['status']=='Hủy đơn'?'selected':'' ?>>Hủy đơn</option>
                                                    </select>
                                                    <button name="update_status" class="btn btn-update-status btn-sm">
                                                        <i class="fa-solid fa-floppy-disk"></i>
                                                    </button>
                                                </form>

                                                <!-- Nút XÓA -->
                                                <button type="button" class="btn btn-delete btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal" 
                                                        data-order-id="<?= $row['id'] ?>" data-order-name="<?= htmlspecialchars($row['customer_name']) ?>">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                            <?php
                                endwhile;
                            else: ?>
                                <tr><td colspan="8" class="text-center py-5 text-muted">Không có đơn hàng nào</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal xác nhận xóa -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fa-solid fa-triangle-exclamation"></i> Xác nhận xóa đơn hàng</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Bạn có chắc chắn muốn <strong class="text-danger">XÓA VĨNH VIỄN</strong> đơn hàng này không?</p>
                    <p class="fw-bold text-primary">Mã đơn: <span id="modal-order-id"></span></p>
                    <p>Khách hàng: <span id="modal-order-name"></span></p>
                    <div class="alert alert-warning mt-3">
                        <i class="fa-solid fa-warning"></i> Hành động này <strong>không thể hoàn tác</strong>!
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="delete_order" id="delete-order-id">
                        <button type="submit" class="btn btn-danger">XÓA NGAY</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const orderId = button.getAttribute('data-order-id');
            const orderName = button.getAttribute('data-order-name');

            document.getElementById('modal-order-id').textContent = '#' + orderId;
            document.getElementById('modal-order-name').textContent = orderName;
            document.getElementById('delete-order-id').value = orderId;
        });
    </script>
</body>
</html>