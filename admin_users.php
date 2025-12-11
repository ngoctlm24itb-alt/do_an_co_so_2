<?php
session_start();
include 'connect.php'; // Đảm bảo kết nối database

// ----------------------------------------------------
// KIỂM TRA QUYỀN ADMIN (BẮT BUỘC)
// ----------------------------------------------------
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: admin_login.php');
    exit();
}

// ----------------------------------------------------
// KHAI BÁO TÊN CỘT THEO DATABASE CỦA BẠN
// ----------------------------------------------------
$col_username = 'username';     // Cột Tên Đăng Nhập / Email
$col_phone = 'phone';           // Cột Số Điện Thoại
$col_full_name = 'full_name';   // Cột Tên Đầy Đủ
$col_role = 'role';             // Cột Quyền hạn (admin/user)
$col_sort = 'id';               // Cột sắp xếp (Vì không có created_at)
$col_status = 'status';         // Cột trạng thái 'active' hoặc 'locked' (bạn phải có cột này trong DB)

// ----------------------------------------------------
// XỬ LÝ KHÓA/MỞ NGƯỜI DÙNG
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'toggle_status' && isset($_GET['user_id'])) {
    $user_id_to_toggle = $conn->real_escape_string($_GET['user_id']);
    
    // Ngăn Admin tự thao tác tài khoản admin khác hoặc chính mình
    if ($user_id_to_toggle != ($_SESSION['user_id'] ?? null)) {
        // Lấy trạng thái hiện tại
        $stmt = $conn->prepare("SELECT {$col_status} FROM users WHERE id = ?");
        $stmt->bind_param("s", $user_id_to_toggle);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $current_status = $row[$col_status];

            // Chỉ cho phép toggle nếu không phải admin (hoặc bạn có thể thêm logic nếu muốn)
            $stmtRole = $conn->prepare("SELECT {$col_role} FROM users WHERE id = ?");
            $stmtRole->bind_param("s", $user_id_to_toggle);
            $stmtRole->execute();
            $resultRole = $stmtRole->get_result();
            $rowRole = $resultRole->fetch_assoc();
            $role = $rowRole[$col_role];
            $stmtRole->close();

            if (strtolower($role) !== 'admin') {
                $new_status = ($current_status == 'active') ? 'locked' : 'active';
                $stmtUpdate = $conn->prepare("UPDATE users SET {$col_status} = ? WHERE id = ?");
                $stmtUpdate->bind_param("ss", $new_status, $user_id_to_toggle);
                if ($stmtUpdate->execute()) {
                    $message = "Người dùng có ID $user_id_to_toggle đã được " . ($new_status == 'active' ? 'mở' : 'khóa') . " thành công.";
                    $alert_type = "success";
                } else {
                    $message = "Lỗi khi cập nhật trạng thái người dùng: " . $stmtUpdate->error;
                    $alert_type = "danger";
                }
                $stmtUpdate->close();
            } else {
                $message = "Bạn không thể khóa/mở tài khoản Admin khác hoặc chính mình.";
                $alert_type = "warning";
            }
        } else {
            $message = "Người dùng không tồn tại.";
            $alert_type = "warning";
        }
        $stmt->close();
    } else {
        $message = "Bạn không thể thao tác tài khoản của chính mình.";
        $alert_type = "warning";
    }
    header('Location: admin_users.php?message=' . urlencode($message) . '&type=' . $alert_type);
    exit();
}

// ----------------------------------------------------
// XỬ LÝ XÓA NGƯỜI DÙNG
// ----------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['user_id'])) {
    $user_id_to_delete = $conn->real_escape_string($_GET['user_id']);
    
    // Ngăn Admin tự xóa tài khoản của chính mình hoặc admin khác
    if ($user_id_to_delete != ($_SESSION['user_id'] ?? null)) {
        $stmtRole = $conn->prepare("SELECT {$col_role} FROM users WHERE id = ?");
        $stmtRole->bind_param("s", $user_id_to_delete);
        $stmtRole->execute();
        $resultRole = $stmtRole->get_result();
        $rowRole = $resultRole->fetch_assoc();
        $role = $rowRole[$col_role];
        $stmtRole->close();

        if (strtolower($role) !== 'admin') {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("s", $user_id_to_delete);

            if ($stmt->execute()) {
                $message = "Người dùng có ID $user_id_to_delete đã được xóa thành công.";
                $alert_type = "success";
            } else {
                $message = "Lỗi khi xóa người dùng: " . $stmt->error;
                $alert_type = "danger";
            }
            $stmt->close();
        } else {
            $message = "Bạn không thể xóa tài khoản Admin khác hoặc chính mình.";
            $alert_type = "warning";
        }
    } else {
        $message = "Bạn không thể tự xóa tài khoản của chính mình.";
        $alert_type = "warning";
    }
    header('Location: admin_users.php?message=' . urlencode($message) . '&type=' . $alert_type);
    exit();
}

// ----------------------------------------------------
// XỬ LÝ TÌM KIẾM
// ----------------------------------------------------
$search_keyword = '';
$sql_where = "WHERE 1"; // Điều kiện mặc định

if (isset($_GET['search_keyword']) && !empty($_GET['search_keyword'])) {
    $search_keyword = $conn->real_escape_string($_GET['search_keyword']);
    
    // Thêm điều kiện tìm kiếm theo ID, Tên Đầy Đủ, Số Điện Thoại
    $sql_where .= " 
        AND (
            id LIKE '%$search_keyword%' OR 
            {$col_full_name} LIKE '%$search_keyword%' OR
            {$col_phone} LIKE '%$search_keyword%'
        )
    ";
}

// ----------------------------------------------------
// TRUY VẤN DANH SÁCH NGƯỜI DÙNG (CÓ LỌC)
// ----------------------------------------------------
$users_query = "SELECT id, {$col_full_name}, {$col_username}, {$col_phone}, {$col_role}, {$col_status} 
                FROM users 
                {$sql_where} 
                ORDER BY {$col_sort} DESC";
$users_result = $conn->query($users_query);

$page_title = "Quản Lý Tài Khoản Người Dùng";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        /* --- Tông màu Đen & Vàng/Gold --- */
        :root {
            --primary-color: #000;
            --accent-color: #fed700;
            --background-color: #f4f6f8;
        }
        body {
            background-color: var(--background-color);
        }
        /* HEADER VÀNG/ĐEN */
        .admin-header {
            background-color: var(--primary-color); /* Nền Đen */
            color: var(--accent-color); /* Chữ Vàng */
            padding: 15px 0;
            margin-bottom: 30px;
        }
        .admin-header h2 {
            font-weight: 900;
            margin: 0;
            letter-spacing: 1px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
        }
        .admin-header a {
            color: var(--accent-color);
            border-color: var(--accent-color);
            font-weight: bold;
        }
        .admin-header a:hover {
            background-color: var(--accent-color);
            color: var(--primary-color);
        }
        /* Form tìm kiếm */
        .search-form-container {
            padding: 15px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .search-input {
            border: 2px solid #ddd;
            border-radius: 6px;
        }
        .search-input:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(254, 215, 0, 0.25);
        }
        .btn-search {
            background-color: var(--accent-color);
            color: var(--primary-color);
            font-weight: bold;
            border: none;
            border-radius: 6px;
        }
        .btn-search:hover {
            background-color: #ffda4a;
        }
        /* Table */
        .table thead th {
            background-color: var(--primary-color);
            color: var(--accent-color);
            font-weight: 600;
        }
        .table tbody tr:hover {
            background-color: #fffaf0;
        }
        .table-warning {
            /* Highlight tài khoản admin */
            --bs-table-bg-type: #fff3cd; 
        }
        /* Badge trạng thái */
        .badge-status-active {
            background-color: #198754; /* xanh lá */
        }
        .badge-status-locked {
            background-color: #dc3545; /* đỏ */
        }
        /* Nút hành động */
        .btn-lock {
            background-color: #dc3545;
            border: none;
            color: #fff;
            font-weight: bold;
            border-radius: 6px;
        }
        .btn-unlock {
            background-color: #198754;
            border: none;
            color: #fff;
            font-weight: bold;
            border-radius: 6px;
        }
        .btn-delete {
            background-color: #dc3545;
            border: none;
            color: #fff;
            font-weight: bold;
            border-radius: 6px;
            margin-left: 5px;
        }
    </style>
</head>
<body>

<div class="admin-header shadow">
    <div class="container d-flex justify-content-between align-items-center">
        <h2 class="text-warning"><i class="fa-solid fa-users me-2"></i> QUẢN LÝ TÀI KHOẢN NGƯỜI DÙNG</h2>
        <a href="admin.php" class="btn btn-outline-warning fw-bold">
            <i class="fa-solid fa-arrow-left me-2"></i> VỀ TRANG CHỦ
        </a>
    </div>
</div>

<div class="container">
    <?php 
    if (isset($_GET['message'])): 
    ?>
        <div class="alert alert-<?php echo htmlspecialchars($_GET['type']); ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($_GET['message']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="search-form-container">
        <form method="GET" action="admin_users.php" class="d-flex gap-2 align-items-center">
            <input type="text" name="search_keyword" 
                   class="form-control search-input" 
                   placeholder="Tìm theo ID, Tên Đầy Đủ, hoặc Số Điện Thoại..." 
                   style="max-width: 400px;"
                   value="<?php echo htmlspecialchars($search_keyword); ?>">
            <button type="submit" class="btn btn-search">
                <i class="fa-solid fa-magnifying-glass"></i> Tìm kiếm
            </button>
            <?php if (!empty($search_keyword)): ?>
                <a href="admin_users.php" class="btn btn-outline-danger">Xóa bộ lọc</a>
                <span class="text-muted small ms-3">
                    Tìm thấy <?php echo $users_result->num_rows; ?> kết quả cho "<?php echo htmlspecialchars($search_keyword); ?>"
                </span>
            <?php endif; ?>
        </form>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <?php if ($users_result && $users_result->num_rows > 0): ?>
                <table class="table table-striped table-hover mb-0 align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Họ Tên</th>
                            <th>Tên Đăng Nhập / Email</th>
                            <th>Điện thoại</th>
                            <th>Quyền</th>
                            <th>Trạng thái</th>
                            <th class="text-center">Hành Động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $is_logged_in_admin = (isset($_SESSION['role']) && strtolower($_SESSION['role']) === 'admin');
                        $current_user_id = $_SESSION['user_id'] ?? 0;

                        while($user = $users_result->fetch_assoc()): 
                            $is_current_user = ($user['id'] == $current_user_id);
                            $is_user_admin = (strtolower($user[$col_role]) === 'admin');
                            $row_class = $is_user_admin ? 'table-warning' : '';
                        ?>
                            <tr class="<?php echo $row_class; ?>">
                                <td>#<?php echo $user['id']; ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($user[$col_full_name]); ?></td>
                                <td><?php echo htmlspecialchars($user[$col_username]); ?></td>
                                <td><?php echo htmlspecialchars($user[$col_phone] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $is_user_admin ? 'danger' : 'success'; ?>">
                                        <?php echo htmlspecialchars($user[$col_role]); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?php echo ($user[$col_status] == 'active') ? 'badge-status-active' : 'badge-status-locked'; ?>">
                                        <?php echo ($user[$col_status] == 'active') ? 'Hoạt động' : 'Đã khóa'; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if (!$is_current_user && !$is_user_admin): ?>

                                        <!-- Hiện nút khóa/mở -->
                                        <a href="admin_users.php?action=toggle_status&user_id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm <?php echo ($user[$col_status] == 'active') ? 'btn-lock' : 'btn-unlock'; ?>"
                                           onclick="return confirm('Bạn có chắc chắn muốn <?php echo $user[$col_status] == 'active' ? 'khóa' : 'mở'; ?> người dùng <?php echo htmlspecialchars($user[$col_full_name]); ?>?');">
                                            <i class="fa-solid fa-<?php echo ($user[$col_status] == 'active') ? 'lock' : 'unlock'; ?>"></i> 
                                            <?php echo ($user[$col_status] == 'active') ? 'Khóa' : 'Mở'; ?>
                                        </a>

                                        <!-- Nút Xóa -->
                                        <a href="admin_users.php?action=delete&user_id=<?php echo $user['id']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('CẢNH BÁO: Xóa người dùng này sẽ không thể khôi phục. Bạn có chắc chắn muốn xóa <?php echo htmlspecialchars($user[$col_full_name]); ?>?');">
                                            <i class="fa-solid fa-trash-can"></i> Xóa
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">Không thể thao tác tài khoản Admin hoặc chính bạn</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info mb-0 text-center">
                    <?php if (!empty($search_keyword)): ?>
                        Không tìm thấy người dùng nào khớp với từ khóa: <strong>"<?php echo htmlspecialchars($search_keyword); ?>"</strong>
                    <?php else: ?>
                        Chưa có người dùng nào đăng ký.
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php $conn->close(); ?>
