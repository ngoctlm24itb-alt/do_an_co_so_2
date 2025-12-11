<?php 
session_start(); 
include 'connect.php'; 

// Đếm số lượng trong giỏ hàng
$cart_count = 0;
if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['qty'];
    }
}
//hi
// ----------------------------------------------------
// LOGIC LỌC SẢN PHẨM (Dựa trên $_GET)
// ----------------------------------------------------
$where_clauses = ["1=1"];
$min_price_raw = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price_raw = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 50; // Mặc định 50 triệu

$min_price = max(0, $min_price_raw); 
$max_price = max(0, $max_price_raw); 

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $keyword = $conn->real_escape_string($_GET['search']);
    $where_clauses[] = "(name LIKE '%$keyword%' OR brand LIKE '%$keyword%' OR description LIKE '%$keyword%')";
}

if (isset($_GET['category']) && is_array($_GET['category'])) {
    $categories = array_map([$conn, 'real_escape_string'], $_GET['category']);
    $categories_list = "'" . implode("','", $categories) . "'";
    $where_clauses[] = "category IN ($categories_list)";
}

if (isset($_GET['brand']) && is_array($_GET['brand'])) {
    $brands = array_map([$conn, 'real_escape_string'], $_GET['brand']);
    $brands_list = "'" . implode("','", $brands) . "'";
    $where_clauses[] = "brand IN ($brands_list)";
}

$where_clauses[] = "price >= " . ($min_price * 1000000) . " AND price <= " . ($max_price * 1000000);


$sql = "SELECT * FROM products WHERE " . implode(" AND ", $where_clauses) . " ORDER BY id DESC";
$result = $conn->query($sql);

// Các hãng và danh mục có sẵn để tạo bộ lọc
$all_brands = ['Macbook', 'Dell', 'HP', 'Lenovo', 'Asus', 'Acer', 'MSI'];
$all_categories = ['Gaming – Đồ họa', 'Văn phòng – Học tập', 'Mỏng nhẹ – Cao cấp', 'Máy trạm'];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mỹ Ngọc Laptop - Chính Hãng Giá Rẻ</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        body { background-color: #f4f6f8; font-family: 'Segoe UI', sans-serif; }

        /* --- CSS CHATBOT --- */
        #chat-toggle-button { position: fixed !important; bottom: 30px !important; right: 30px !important; width: 60px !important; height: 60px !important; background-color: #dc3545 !important; /* MÀU ĐỎ */ color: white !important; border: none !important; border-radius: 50% !important; font-size: 24px !important; box-shadow: 0 4px 8px rgba(0,0,0,0.4) !important; cursor: pointer !important; z-index: 999999 !important; }
#chat-container { position: fixed !important; bottom: 100px !important; right: 30px !important; z-index: 999999 !important; }

        /* --- THẺ SẢN PHẨM (ĐÃ PHỤC HỒI THIẾT KẾ ĐẸP & GỌN NHẤT) --- */
        .product-card {
            background: white;
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
            position: relative;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            border: 1px solid #fed700;
        }

        .card-img-wrapper {
            height: 200px; /* Chiều cao cân đối 200px */
            padding: 15px; 
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            position: relative;
            overflow: hidden; 
        }

        .card-img-top {
            max-width: 100%;   
            max-height: 100%;  
            object-fit: contain; /* Giữ nguyên tỷ lệ, không cắt ảnh */
            transition: transform 0.5s;
        }

        .product-card:hover .card-img-top {
            transform: scale(1.1); 
        }

        .card-body {
            padding: 10px 15px 15px; /* ✅ FIX: Giảm padding trên cùng để gọn hơn */
            text-align: center;
        }

        .product-title {
            font-size: 15px; 
            font-weight: 600;
            color: #333;
            margin-bottom: 5px; /* ✅ Tăng margin để có khoảng cách với mô tả */
            height: 38px; 
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2; 
            -webkit-box-orient: vertical;
            line-height: 1.3;
        }

        .product-price {
            color: #d0021b;
            font-weight: 800;
            font-size: 18px; 
            margin-bottom: 8px; /* ✅ Tăng margin để có khoảng cách tốt hơn */
        }
        
        /* Mô tả sản phẩm - ĐÃ SỬA */
        .product-description {
            color: #666;
            font-size: 0.8rem; 
            height: 36px; /* ✅ Tăng từ 30px lên 36px */
            overflow: hidden;
            margin-bottom: 10px; /* ✅ Tăng margin để có khoảng cách tốt hơn */
            display: -webkit-box;
            -webkit-line-clamp: 2; 
            -webkit-box-orient: vertical;
            line-height: 1.4; /* ✅ Thêm dòng này để chữ không bị dính */
        }

        /* Nút "Mua Ngay" và Giỏ hàng theo thiết kế cũ */
        .qty-pill {
            display: inline-flex;
            align-items: center;
            border: 1px solid #ccc; 
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 12px; /* ✅ Tăng margin để có khoảng cách tốt hơn */
        }

        .qty-pill .btn-qty {
background-color: #f8f9fa;
            border: none;
            padding: 5px 10px;
            cursor: pointer;
            color: #333;
            font-weight: bold;
            font-size: 1rem;
            line-height: 1;
            transition: background 0.2s;
        }
        .qty-pill .btn-qty:hover {
            background-color: #fed700;
        }

        .qty-pill .input-qty {
            width: 40px;
            text-align: center;
            border: none;
            outline: none;
            font-weight: bold;
            padding: 5px 0;
        }
        
        .btn-group-action {
            display: flex;
            gap: 5px;
            width: 100%;
        }

        .btn-action {
            flex: 1; 
            padding: 8px 0; /* ✅ FIX: Giảm padding để nút không quá cao */
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s ease;
            text-transform: uppercase;
        }

        .btn-buy {
            background-color: #dc3545; /* Mua Ngay ĐỎ */
            color: white;
            border: 1px solid #dc3545;
        }
        .btn-cart {
            background-color: white;
            color: #dc3545; /* Icon giỏ hàng màu ĐỎ */
            border: 1px solid #dc3545; 
        }

        /* Nhãn giảm giá */
        .badge-custom {
            position: absolute;
            top: 0;
            left: 0;
            background: #d0021b;
            color: white;
            padding: 4px 8px;
            border-bottom-right-radius: 10px; 
            font-size: 11px;
            font-weight: bold;
            z-index: 2;
        }

        /* --- STYLE CHO BỘ LỌC MỚI --- */
        .filter-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 20px;
            position: sticky; top: 100px; 
        }
        .filter-header { font-weight: bold; font-size: 1.1rem; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #eee; }
        .filter-label { font-weight: bold; color: #333; margin-bottom: 10px; }
        .filter-group { margin-bottom: 20px; }
        .price-range-display {
            background-color: #f0f0f0;
            padding: 10px;
            border-radius: 6px;
            font-weight: bold;
            text-align: center;
        }
        
    </style>
</head>
<body>

    <div class="top-header text-end px-5">
        <div class="container d-flex justify-content-end gap-3">
            <a href="intro.php">Giới thiệu</a>
            <a href="warranty.php">Trung tâm bảo hành</a>
           <a href="he_thong_cua_hang.php"> Vị trí</a>
            
            <?php if(isset($_SESSION['is_admin'])): ?>
                <a href="admin.php" class="text-warning fw-bold border-start ps-3 border-secondary">
<i class="fa-solid fa-user-shield"></i> Vào Trang Quản Trị (<?php echo $_SESSION['admin_name']; ?>)
                </a>
            <?php else: ?>
                <a href="admin_login.php" class="text-warning fw-bold border-start ps-3 border-secondary">
                    <i class="fa-solid fa-lock"></i> Kênh Quản Trị
                </a>
            <?php endif; ?>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg main-navbar sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="fa-solid fa-laptop-code fa-lg me-2"></i> MỸ NGỌC LAPTOP
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <form class="d-flex search-form mx-auto my-2 my-lg-0" style="width: 50%;" action="index.php" method="GET">
                    <input class="form-control" type="search" name="search" placeholder="Bạn tìm gì... (VD: Asus, Dell)" 
                                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button type="submit"><i class="fa-solid fa-search"></i></button>
                </form>

                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <a href="checkout.php?type=cart" class="nav-icon-btn btn btn-light border-0 position-relative">
                        <i class="fa-solid fa-cart-shopping"></i> Giỏ hàng 
                        <?php if($cart_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $cart_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="dropdown">
        <a class="nav-icon-btn btn btn-light dropdown-toggle d-flex align-items-center gap-2" 
           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa-solid fa-user-circle fa-lg"></i>
            <span class="d-none d-lg-inline">Hi, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
        </a>

        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
            <!-- Thông tin cá nhân (MỚI) -->
            <li>
                <a class="dropdown-item py-2" href="user_profile.php">
                    <i class="fa-solid fa-id-card text-primary me-2"></i>
                    Thông tin cá nhân
                </a>
            </li>

            <!-- Lịch sử mua hàng -->
            <li>
                <a class="dropdown-item py-2" href="order_history.php">
                    <i class="fa-solid fa-clock-rotate-left text-success me-2"></i>
                    Lịch sử mua hàng
                </a>
            </li>

            <li><hr class="dropdown-divider my-1"></li>

            <!-- Đăng xuất -->
            <li>
                <a class="dropdown-item py-2 text-danger fw-500" href="logout.php">
                    <i class="fa-solid fa-right-from-bracket me-2"></i>
                    Đăng xuất
                </a>
            </li>
        </ul>
    </div>
<?php else: ?>
    <a href="login.php" class="nav-icon-btn btn btn-light">Đăng nhập</a>
    <a href="register.php" class="nav-icon-btn btn btn-light">Đăng ký</a>
<?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <div class="alert alert-warning border-0 shadow-sm d-flex justify-content-between align-items-center mb-4" style="background-color: #fff3cd;">
            <div><strong class="text-danger">🔥 KHUYẾN MÃI SỐC:</strong> Giảm ngay 20% cho Laptop Gaming tuần này!</div>
            <span class="badge bg-danger">Sắp kết thúc</span>
        </div>

        <h4 class="text-uppercase fw-bold mb-3 border-bottom pb-2">
            <?php echo (isset($_GET['search']) && $_GET['search'] != '') ? 'Kết quả tìm kiếm' : 'SẢN PHẨM NỔI BẬT'; ?>
        </h4>

        <div class="row g-4">
            
            <div class="col-md-3">
                <form method="GET" action="index.php" id="filter-form">
                    <div class="filter-card">
                        <h4 class="filter-header text-danger"><i class="fa-solid fa-filter me-2"></i> BỘ LỌC SẢN PHẨM</h4>

                        <div class="filter-group">
                            <h6 class="filter-label"><i class="fa-solid fa-list me-2"></i> Danh mục</h6>
                            <?php foreach ($all_categories as $cat): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="category[]" value="<?php echo $cat; ?>" 
                                        id="cat-<?php echo str_replace(' ', '', $cat); ?>" 
                                        <?php echo (isset($_GET['category']) && in_array($cat, $_GET['category'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="cat-<?php echo str_replace(' ', '', $cat); ?>">
                                        <?php echo $cat; ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="filter-group">
                            <h6 class="filter-label"><i class="fa-solid fa-tag me-2"></i> Thương hiệu</h6>
                            <?php foreach ($all_brands as $brand): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="brand[]" value="<?php echo $brand; ?>" 
                                        id="brand-<?php echo $brand; ?>" 
                                        <?php echo (isset($_GET['brand']) && in_array($brand, $_GET['brand'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="brand-<?php echo $brand; ?>">
<?php echo $brand; ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="filter-group">
                            <h6 class="filter-label"><i class="fa-solid fa-money-bill-wave me-2"></i> Khoảng giá (Triệu đồng)</h6>
                            <div class="row g-2 mb-3">
                                <div class="col-5">
                                    <input type="number" id="min-price-input" name="min_price" class="form-control form-control-sm" placeholder="Từ" value="<?php echo $min_price; ?>" min="0">
                                </div>
                                <div class="col-2 text-center align-self-end small fw-bold" style="padding-bottom: 5px;">đến</div> 
                                <div class="col-5">
                                    <input type="number" id="max-price-input" name="max_price" class="form-control form-control-sm" placeholder="Đến" value="<?php echo $max_price; ?>" min="0">
                                </div>
                            </div>
                            
                            <div class="price-range-display mb-3" id="price-range-text">
                                Khoảng giá: <?php echo number_format($min_price, 1) ?>tr - <?php echo number_format($max_price, 1) ?>tr
                            </div>
                            
                            <?php if(isset($_GET['search'])): ?>
                                <input type="hidden" name="search" value="<?php echo htmlspecialchars($_GET['search']); ?>">
                            <?php endif; ?>
                            
                            <button type="submit" class="btn btn-warning w-100 fw-bold mt-2">
                                <i class="fa-solid fa-magnifying-glass me-2"></i> ÁP DỤNG BỘ LỌC
                            </button>
                            <?php if (isset($_GET['category']) || isset($_GET['brand']) || $min_price > 0 || $max_price < 50): ?>
                                <a href="index.php" class="btn btn-outline-secondary w-100 btn-sm mt-2">Xóa tất cả bộ lọc</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="col-md-9">
                <div class="row g-4">
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): 
                            $stock = $row['quantity']; 
                            $disabled = ($stock <= 0) ? 'disabled' : '';
                        ?>
                            <div class="col-6 col-md-4">
                                <div class="product-card">
                                    <div class="card-img-wrapper">
<div class="badge-custom">-15%</div> 
                                        <img src="uploads/<?php echo $row["image"]; ?>" class="card-img-top" alt="<?php echo $row["name"]; ?>">
                                    </div>
                                    
                                    <div class="card-body">
                                        <div class="product-title" title="<?php echo $row["name"]; ?>"><?php echo $row["name"]; ?></div>
                                        
                                        <p class="product-description">
                                            <?php echo htmlspecialchars($row["description"]); ?> 
                                        </p>
                                        
                                        <div class="product-price"><?php echo number_format($row["price"]); ?>₫</div>
                                        
                                        <form action="cart.php" method="POST">
                                            <input type="hidden" name="product_id" value="<?php echo $row["id"]; ?>">
                                            
                                            <div class="qty-pill">
                                                <button type="button" class="btn-qty" onclick="updateQty(this, -1)"><i class="fa-solid fa-minus"></i></button>
                                                <input type="number" name="quantity" class="input-qty" value="1" min="1" max="<?php echo $stock; ?>" readonly>
                                                <button type="button" onclick="updateQty(this, 1)"><i class="fa-solid fa-plus"></i></button>
                                            </div>

                                            <div class="btn-group-action">
                                                <button type="submit" name="action" value="buynow" class="btn-action btn-buy" <?php echo $disabled; ?>>
                                                    Mua Ngay
                                                </button>
                                                <button type="submit" name="action" value="add" class="btn-action btn-cart" <?php echo $disabled; ?>>
                                                    <i class="fa-solid fa-cart-plus"></i>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <div class="alert alert-danger">
                                <i class="fa-solid fa-exclamation-triangle me-2"></i> Không tìm thấy sản phẩm nào phù hợp với bộ lọc.
</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-white border-top py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0 text-muted small">&copy; 2024 Mỹ Ngọc Laptop. Hệ thống bán lẻ Laptop uy tín.</p>
        </div>
    </footer>

    <script>
        function updateQty(btn, change) {
            const form = btn.closest('form');
            const input = form.querySelector('input[name="quantity"]');
            let newVal = parseInt(input.value) + change;
            let max = parseInt(input.getAttribute('max'));
            if (isNaN(max) || max < 1) return;
            
            if (newVal < 1) newVal = 1;
            if (newVal > max) {
                alert('Kho chỉ còn ' + max + ' sản phẩm!');
                newVal = max;
            }
            input.value = newVal;
        }
        
        // HÀM ĐỒNG BỘ HÓA GIÁ (MỚI)
        function syncPriceDisplay() {
            const minInput = document.getElementById('min-price-input');
            const maxInput = document.getElementById('max-price-input');
            const displayText = document.getElementById('price-range-text');
            
            let minVal = parseFloat(minInput.value) || 0;
            let maxVal = parseFloat(maxInput.value) || 50; 
            
            // Đảm bảo min không lớn hơn max (chỉ cần đổi màu cảnh báo)
            if (minVal > maxVal) {
                minInput.style.borderColor = 'red';
                maxInput.style.borderColor = 'red';
            } else {
                 minInput.style.borderColor = '#ccc';
                 maxInput.style.borderColor = '#ccc';
            }

            // Hiển thị giá trị đã nhập
            displayText.textContent = `Khoảng giá: ${minVal.toFixed(1)}tr - ${maxVal.toFixed(1)}tr`;
        }
        
        // Gán sự kiện cho input giá
        document.getElementById('min-price-input').addEventListener('input', syncPriceDisplay);
        document.getElementById('max-price-input').addEventListener('input', syncPriceDisplay);

        // Chạy lần đầu để thiết lập giá trị ban đầu
        document.addEventListener('DOMContentLoaded', syncPriceDisplay);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 10px;">
          <div class="modal-header bg-success text-white border-0" style="border-top-left-radius: 10px; border-top-right-radius: 10px;">
            <h5 class="modal-title" id="statusModalLabel">
                <i class="fa-solid fa-check-circle me-2"></i> Thông báo thành công
            </h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body text-center py-4">
            <p id="modalMessage" class="fw-bold fs-5 text-dark">Nội dung thông báo sẽ ở đây.</p>
          </div>
          <div class="modal-footer justify-content-center border-0">
            <button type="button" class="btn btn-success" data-bs-dismiss="modal">ĐÓNG</button>
          </div>
        </div>
      </div>
    </div>

    <script src="http://localhost:3000/socket.io/socket.io.js"></script>
    
    <div id="chat-widget-wrapper">
        <button id="chat-toggle-button" style="position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; background-color: #dc3545; color: white; border: none; border-radius: 50%; font-size: 24px; box-shadow: 0 4px 8px rgba(0,0,0,0.4); cursor: pointer; z-index: 999999;">
            <i class="fa-solid fa-comments"></i>
        </button>
        <div id="chat-container" style="display: none; position: fixed; bottom: 100px; right: 30px; width: 320px; height: 450px; border-radius: 10px; background: white; z-index: 999999;">
            <div id="chat-header" style="background-color: #dc3545; color: white; padding: 15px; border-top-left-radius: 10px; border-top-right-radius: 10px; font-weight: bold; position: relative;">
                Trợ lý AI Mỹ Ngọc Laptop
                <button id="close-chat-button" style="position: absolute; top: 15px; right: 15px; background: none; border: none; color: white; font-size: 16px; cursor: pointer; line-height: 1;"><i class="fa-solid fa-times"></i></button>
            </div>
            <div id="chat-messages" style="height: 320px; overflow-y: scroll; padding: 15px; border-bottom: 1px solid #eee;"></div>
            <div style="padding: 10px; border-top: 1px solid #eee;">
                <input type="text" id="message-input" placeholder="Nhập tin nhắn..." style="width: 70%; padding: 10px; border: 1px solid #ccc; border-radius: 20px;">
                <button id="send-button" style="width: 25%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 20px; cursor: pointer; float: right;">Gửi</button>
            </div>
        </div>
    </div>

    <script>
        // Hàm hiển thị Modal tùy chỉnh (để dùng trong cart.php)
        function showCustomAlert(message, type = 'success', title = 'Thông báo') {
            const modal = document.getElementById('statusModal');
            const modalTitle = document.getElementById('statusModalLabel');
            const modalMessage = document.getElementById('modalMessage');
            const modalHeader = modal.querySelector('.modal-header');
            const modalCloseBtn = modal.querySelector('.modal-footer button');
            
            let headerClass = '';
            let btnClass = '';
            let icon = '';

            if (type === 'success') {
headerClass = 'bg-success';
                btnClass = 'btn-success';
                icon = 'fa-check-circle';
            } else if (type === 'error') {
                headerClass = 'bg-danger';
                btnClass = 'btn-danger';
                icon = 'fa-times-circle';
            } else { 
                headerClass = 'bg-warning';
                btnClass = 'btn-warning';
                icon = 'fa-exclamation-triangle';
            }

            // Xóa class cũ và thêm class mới
            modalHeader.className = `modal-header ${headerClass} text-white border-0`;
            modalTitle.innerHTML = `<i class="fa-solid ${icon} me-2"></i> ${title}`;
            modalMessage.textContent = message;
            modalCloseBtn.className = `btn ${btnClass}`;
            
            // Khởi tạo và hiển thị Modal
            const statusModal = new bootstrap.Modal(modal);
            statusModal.show();
        }


        // Khởi tạo Socket
        const socket = io('http://localhost:3000');
        
        // Khai báo DOM
        const chatBox = document.getElementById('chat-messages'); 
        const messageInput = document.getElementById('message-input'); 
        const sendButton = document.getElementById('send-button');
        const chatContainer = document.getElementById('chat-container');
        const chatToggleButton = document.getElementById('chat-toggle-button');
        const closeChatButton = document.getElementById('close-chat-button');
        
        const closeChat = () => { chatContainer.style.display = 'none'; };
        
        chatToggleButton.addEventListener('click', function() {
            if (chatContainer.style.display === 'none' || chatContainer.style.display === '') {
                chatContainer.style.display = 'block';
                chatBox.scrollTop = chatBox.scrollHeight;
            } else {
                closeChat();
            }
        });
        closeChatButton.addEventListener('click', closeChat);

        // Hàm Thêm Tin Nhắn vào Giao Diện 
        function addMessage(sender, content, type = 'text', products = []) {
            const messageDiv = document.createElement('div');
            messageDiv.style.marginBottom = '10px';
            
            if (sender === 'user') {
                messageDiv.style.textAlign = 'right';
                messageDiv.innerHTML = `<span style="background-color: #007bff; color: white; padding: 8px 12px; border-radius: 15px; display: inline-block; max-width: 80%;">${content}</span>`;
            } else if (sender === 'ai') {
                messageDiv.style.textAlign = 'left';
                
                if (type === 'html') {
                    messageDiv.innerHTML = `<div style="background-color: #f0f8ff; padding: 10px; border-radius: 10px; text-align: left; max-width: 100%; box-sizing: border-box;">🤖 ${content}</div>`;
                } else {
messageDiv.innerHTML = `<span style="background-color: #eee; padding: 8px 12px; border-radius: 15px; display: inline-block; max-width: 80%;">🤖 ${content}</span>`;
                }
            }

            // Xử lý hiển thị danh sách sản phẩm (Logic thẻ tương tác)
            if (type.includes('product_list')) {
                let html = `<strong>${content}</strong><br><div style="display: flex; overflow-x: scroll; gap: 10px; padding: 10px 0;">`;
                
                products.forEach((product) => {
                    const formattedPrice = new Intl.NumberFormat('vi-VN').format(product.price);
                    const detailLink = `index.php?product_id=${product.id}`; // Link xem chi tiết
                    const imageURL = `uploads/${product.image}`;

                    html += `
                        <div style="flex: 0 0 160px; border: 1px solid #ddd; border-radius: 8px; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05); overflow: hidden;">
                            <div style="height: 100px; display: flex; align-items: center; justify-content: center; background: #f8f8f8;">
                                <img src="${imageURL}" alt="${product.product_name}" style="max-height: 90%; max-width: 90%; object-fit: contain;">
                            </div>
                            <div style="padding: 10px; text-align: center;">
                                <strong style="font-size: 14px; display: block; height: 36px; overflow: hidden; margin-bottom: 5px;">${product.product_name}</strong>
                                <p style="font-weight: bold; color: #dc3545; margin: 0 0 10px;">${formattedPrice}₫</p>
                                
                                <a href="${detailLink}" target="_blank" style="display: block; padding: 6px; margin-bottom: 5px; background: #007bff; color: white; border-radius: 5px; text-decoration: none; font-size: 12px;">
                                   Xem chi tiết
                                </a>
                                <button onclick="window.location.href='cart.php?action=add&product_id=${product.id}&quantity=1';" style="width: 100%; padding: 6px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 12px;">
                                    Thêm vào giỏ
                                </button>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                
                messageDiv.innerHTML = `<div style="background-color: #f0f8ff; padding: 10px; border-radius: 10px; text-align: left; max-width: 100%; box-sizing: border-box;">🤖 ${content}</div>`;
            }

            chatBox.appendChild(messageDiv);
            chatBox.scrollTop = chatBox.scrollHeight; 
        }

        // 4. Xử lý sự kiện nhận tin nhắn từ AI
socket.on('ai_response', function(data) {
            addMessage('ai', data.content, data.type, data.products);
        });

        // 5. Xử lý sự kiện gửi tin nhắn từ người dùng
        function sendMessageHandler() {
            const message = messageInput.value.trim();
            if (message) {
                addMessage('user', message);
                socket.emit('user_message', message);
                messageInput.value = '';
            }
        }

        sendButton.addEventListener('click', sendMessageHandler);
        messageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessageHandler();
                e.preventDefault(); 
            }
        });
    </script>
    
    </body>
</html>