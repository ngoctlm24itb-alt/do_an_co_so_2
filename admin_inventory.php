<?php
session_start();
include 'connect.php';

// Bảo mật Admin
if (!isset($_SESSION['is_admin'])) { header("Location: admin_login.php"); exit(); }

// Xử lý cập nhật số lượng nhanh
$msg = "";
$msg_type = ""; 

if (isset($_POST['update_stock'])) {
    $id = $_POST['product_id'];
    $qty = $_POST['quantity'];
    
    // 1. Đảm bảo quantity là số nguyên và không âm (>= 0)
    if (filter_var($qty, FILTER_VALIDATE_INT) === false || $qty < 0) {
        $msg = "Số lượng phải lớn hơn hoặc bằng 0.";
        $msg_type = "danger"; 
    } else {
        // Sử dụng Prepared Statements để an toàn hơn
        $safe_qty = (int)$qty;

        $stmt = $conn->prepare("UPDATE products SET quantity = ? WHERE id = ?");
        $stmt->bind_param("ii", $safe_qty, $id);
        
        if ($stmt->execute()) {
            $msg = "Đã cập nhật số lượng thành công!";
            $msg_type = "success";
        } else {
            $msg = "Lỗi khi cập nhật CSDL: " . $stmt->error;
            $msg_type = "danger";
        }
        $stmt->close();
    }
}

// --- LOGIC TÌM KIẾM ĐÃ CHỈNH SỬA ---
$search_keyword = '';
$sql_where = "WHERE 1"; // Điều kiện mặc định

if (isset($_GET['search_keyword']) && !empty($_GET['search_keyword'])) {
    // 1. Lấy từ khóa và làm sạch
    $search_keyword = $conn->real_escape_string($_GET['search_keyword']);
    
    // 2. Kiểm tra nếu tìm kiếm bằng ID (có ký tự #)
    if (strpos($search_keyword, '#') === 0) {
        $id_search = substr($search_keyword, 1); // Loại bỏ ký tự '#'
        
        // SỬA LỖI: Chỉ tìm kiếm chính xác ID bằng toán tử =
        $sql_where .= " 
            AND id = '$id_search'
        ";
    } else {
        // 3. Xây dựng điều kiện lọc theo Tên sản phẩm, Hãng, hoặc Danh mục
        $sql_where .= " 
            AND (
                id LIKE '%$search_keyword%' OR 
                name LIKE '%$search_keyword%' OR
                brand LIKE '%$search_keyword%' OR
                category LIKE '%$search_keyword%'
            )
        ";
    }
}
// --- KẾT THÚC LOGIC TÌM KIẾM ---
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Kho - Mỹ Ngọc Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- CSS TRANG TRÍ --- */
        :root {
            --primary-color: #000;
            --accent-color: #fed700;
            --background-color: #f4f6f8;
        }
        body {
            background-color: var(--background-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar-custom {
            background-color: var(--primary-color) !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 12px 0;
        }
        .navbar-brand {
            font-weight: 800;
            color: var(--accent-color) !important;
            text-transform: uppercase;
            font-size: 18px;
        }
        .btn-back { color: #fff; text-decoration: none; font-weight: 500; transition: 0.3s; }
        .btn-back:hover { color: var(--accent-color); }
        .inventory-card { background: white; border-radius: 12px; border: none; box-shadow: 0 5px 20px rgba(0,0,0,0.05); overflow: hidden; margin-top: 30px; }
        .card-header-custom { background-color: var(--accent-color); color: var(--primary-color); padding: 20px; font-weight: bold; text-transform: uppercase; display: flex; justify-content: space-between; align-items: center; }
        .table thead th { background-color: #1a1a1a; color: #fff; border: none; font-weight: 600; padding: 15px; text-align: center; }
        .table tbody td { vertical-align: middle; padding: 15px; border-bottom: 1px solid #f0f0f0; }
        .product-img { width: 50px; height: 50px; object-fit: contain; border-radius: 6px; border: 1px solid #eee; margin-right: 10px; background: #fff; }
        .input-qty { width: 80px; text-align: center; font-weight: bold; border: 2px solid #eee; border-radius: 6px; }
        .input-qty:focus { border-color: var(--accent-color); box-shadow: 0 0 0 0.25rem rgba(254, 215, 0, 0.25); }
        .btn-update { background-color: var(--primary-color); color: var(--accent-color); border: none; padding: 6px 12px; font-size: 13px; font-weight: bold; border-radius: 6px; transition: 0.2s; }
        .btn-update:hover { background-color: #333; color: #fff; transform: translateY(-2px); }
        .stock-low { color: #e74c3c; background-color: #fdeeaebb; }
        .stock-ok { color: #2ecc71; }

        /* Style cho thanh tìm kiếm */
        .search-input-custom {
            border: 2px solid #ddd;
            border-radius: 6px;
            transition: border-color 0.3s;
        }
        .search-input-custom:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(254, 215, 0, 0.25);
        }
        .btn-search-custom {
            background-color: var(--accent-color);
            color: var(--primary-color);
            font-weight: bold;
        }
        .btn-search-custom:hover {
            background-color: #ffda4a;
        }
    </style>
</head>
<body>
    
    <nav class="navbar navbar-dark navbar-custom mb-4">
        <div class="container">
            <span class="navbar-brand"><i class="fa-solid fa-boxes-stacked me-2"></i> Quản Lý Kho Hàng</span>
            <a href="admin.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Về Trang Chủ</a>
        </div>
    </nav>

    <div class="container pb-5">
        <?php if($msg): ?>
            <div class="alert alert-<?php echo $msg_type ?: 'success'; ?> alert-dismissible fade show shadow-sm" role="alert">
                <?php if ($msg_type == 'danger'): ?>
                    <i class="fa-solid fa-circle-xmark me-2"></i> 
                <?php else: ?>
                    <i class="fa-solid fa-circle-check me-2"></i> 
                <?php endif; ?>
                <?php echo $msg; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="inventory-card">
            <div class="card-header-custom">
                <span><i class="fa-solid fa-list-check"></i> Tình trạng tồn kho</span>
                <span class="badge bg-dark text-warning">Live Update</span>
            </div>
            
            <div class="card-body p-4">
                <!-- KHU VỰC TÌM KIẾM MỚI -->
                <div class="mb-4">
                    <form method="GET" action="admin_inventory.php" class="d-flex gap-2">
                        <input type="text" name="search_keyword" 
                                class="form-control search-input-custom" 
                                placeholder="Tìm theo ID (#Mã), Tên, Hãng (Dell, HP,...) hoặc Danh mục (Laptop, Phụ kiện...)" 
                                style="max-width: 550px;"
                                value="<?php echo htmlspecialchars($search_keyword); ?>">
                        
                        <button type="submit" class="btn btn-search-custom shadow-sm">
                            <i class="fa-solid fa-magnifying-glass"></i> Tìm kiếm
                        </button>
                        
                        <?php if (!empty($search_keyword)): ?>
                            <a href="admin_inventory.php" class="btn btn-outline-danger shadow-sm">Xóa bộ lọc</a>
                        <?php endif; ?>
                    </form>
                </div>
                <!-- KẾT THÚC KHU VỰC TÌM KIẾM MỚI -->

                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th class="text-start ps-4">Sản phẩm</th>
                                <th>Giá bán</th>
                                <th>Đã bán</th>
                                <th>Tồn kho (Cái)</th>
                                <th>Cập nhật</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // SỬ DỤNG $sql_where ĐỂ LỌC KẾT QUẢ
                            $sql = "SELECT * FROM products $sql_where ORDER BY quantity ASC";
                            $result = $conn->query($sql);
                            
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    $is_low_stock = ($row['quantity'] < 10);
                                    $row_class = $is_low_stock ? 'bg-danger bg-opacity-10' : '';
                                    $qty_class = $is_low_stock ? 'text-danger' : 'text-success';
                            ?>
                            <tr class="<?php echo $row_class; ?>">
                                <td class="text-center fw-bold text-muted">#<?php echo $row['id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="uploads/<?php echo $row['image']; ?>" class="product-img">
                                        <div>
                                            <div class="fw-bold text-dark"><?php echo $row['name']; ?></div>
                                            <div class="small text-muted"><?php echo $row['brand']; ?> | <?php echo $row['category']; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-danger fw-bold"><?php echo number_format($row['price']); ?>đ</td>
                                <td class="text-center fw-bold text-primary"><?php echo $row['sold']; ?></td>
                                <form method="POST">
                                    <td class="text-center">
                                        <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                                        <input type="number" 
                                               name="quantity" 
                                               min="0" 
                                               class="form-control input-qty mx-auto <?php echo $qty_class; ?>" 
                                               value="<?php echo $row['quantity']; ?>"
                                               oninvalid="this.setCustomValidity('Số lượng phải là số nguyên dương ')"
                                               oninput="this.setCustomValidity('')">
                                        <?php if($is_low_stock): ?>
                                            <div class="small text-danger mt-1 fw-bold">
                                                <i class="fa-solid fa-triangle-exclamation"></i> Sắp hết
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="submit" name="update_stock" class="btn-update shadow-sm">
                                            <i class="fa-solid fa-rotate"></i> Lưu
                                        </button>
                                    </td>
                                </form>
                            </tr>
                            <?php
                                }
                            } else {
                                $no_results_msg = !empty($search_keyword) ? 
                                    "Không tìm thấy sản phẩm nào khớp với từ khóa: <strong>\"".htmlspecialchars($search_keyword)."\"</strong>" : 
                                    "Kho hàng trống trơn!";
                                echo "<tr><td colspan='6' class='text-center py-5 text-muted'>{$no_results_msg}</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>