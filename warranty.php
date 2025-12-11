<?php
session_start();
include 'connect.php';

// --- LOGIC TRA CỨU BẢO HÀNH ---
$search_results = [];
$message = "";
$has_result = false;

if (isset($_GET['keyword']) && !empty($_GET['keyword'])) {
    $keyword = $_GET['keyword'];
    
    // SQL: Lấy thông tin đơn hàng và sản phẩm
    $sql = "SELECT o.id as order_id, o.customer_name, o.customer_phone, o.created_at, d.product_name 
            FROM orders o
            JOIN order_details d ON o.id = d.order_id
            WHERE o.id = '$keyword' OR o.customer_phone = '$keyword'
            ORDER BY o.created_at DESC";
            
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $has_result = true;
    } else {
        $message = "Không tìm thấy thông tin bảo hành nào khớp với từ khóa '$keyword'.";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trung Tâm Bảo Hành - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        body { font-family: 'Segoe UI', sans-serif; overflow-x: hidden; background-color: #f8f9fa; }
        
        /* HERO BANNER */
        .warranty-hero {
            background: linear-gradient(to right, rgba(0,0,0,0.9), rgba(0,0,0,0.6)), url('https://images.unsplash.com/photo-1591799264318-7e6ef8ddb7ea?q=80&w=1974&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            padding: 80px 0 120px;
            color: white;
            position: relative;
        }
        
        /* SEARCH BOX */
        .search-box-area {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            margin-top: -60px;
            position: relative;
            z-index: 10;
            border-top: 5px solid #fed700;
        }
        
        .btn-check {
            background-color: #fed700;
            color: #000;
            font-weight: bold;
            border: none;
            padding: 10px 30px;
            transition: 0.3s;
        }
        .btn-check:hover { background-color: #e6c200; color: #000; transform: translateY(-2px); }

        /* KẾT QUẢ TRA CỨU */
        .result-item {
            background: #fff;
            border: 1px solid #eee;
            border-left: 5px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            transition: 0.3s;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .result-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Trạng thái màu sắc */
        .border-active { border-left-color: #2ecc71 !important; }
        .border-expired { border-left-color: #e74c3c !important; }
        
        .text-active { color: #2ecc71; font-weight: bold; }
        .text-expired { color: #e74c3c; font-weight: bold; }

        /* POLICY CARDS */
        .policy-card {
            background: #fff; padding: 25px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            height: 100%; transition: 0.3s;
            border-bottom: 3px solid transparent;
        }
        .policy-card:hover { transform: translateY(-5px); border-bottom-color: #fed700; }
        
        /* Quy trình */
        .process-step { text-align: center; margin-bottom: 30px; }
        .step-icon {
            width: 70px; height: 70px;
            background: #000; color: #fed700;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 25px; margin: 0 auto 15px;
            border: 3px solid #fed700;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center text-warning fw-bold" href="index.php">
                <i class="fa-solid fa-arrow-left me-2"></i> MỸ NGỌC LAPTOP
            </a>
            <span class="text-white text-uppercase fw-bold small">Trung tâm bảo hành</span>
        </div>
    </nav>

    <!-- 1. BANNER -->
    <div class="warranty-hero text-center">
        <div class="container" data-aos="fade-down">
            <h1 class="fw-bold display-5 text-uppercase">Tra Cứu Bảo Hành</h1>
            <p class="lead opacity-75">Nhanh chóng - Chính xác - Tiện lợi</p>
        </div>
    </div>

    <div class="container pb-5">
        <!-- Hộp Tra Cứu -->
        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10">
                <div class="search-box-area" data-aos="fade-up">
                    <form action="" method="GET" class="d-flex gap-2 mb-4">
                        <input type="text" name="keyword" class="form-control form-control-lg" 
                               placeholder="Nhập số điện thoại hoặc mã đơn hàng..." 
                               value="<?php echo isset($_GET['keyword']) ? htmlspecialchars($_GET['keyword']) : ''; ?>" required>
                        <button type="submit" class="btn btn-check btn-lg"><i class="fa-solid fa-search"></i></button>
                    </form>

                    <!-- HIỂN THỊ KẾT QUẢ TRA CỨU -->
                    <?php if ($has_result): ?>
                        <div data-aos="fade-in">
                            <div class="alert alert-info small mb-3">
                                <i class="fa-solid fa-info-circle"></i> Tìm thấy <strong><?php echo $result->num_rows; ?></strong> sản phẩm liên quan đến thông tin của bạn.
                            </div>

                            <?php 
                            while($row = $result->fetch_assoc()): 
                                // --- [FIX LỖI NGÀY] CHUYỂN HẾT VỀ 00:00 GIỜ ĐỂ TÍNH TRÒN NGÀY ---
                                $created_at_timestamp = strtotime($row['created_at']);
                                
                                // Chỉ lấy Ngày-Tháng-Năm, bỏ qua Giờ-Phút-Giây
                                $purchase_date_str = date('Y-m-d', $created_at_timestamp);
                                $purchase_date_ts = strtotime($purchase_date_str); // Timestamp lúc 00:00
                                
                                // Ngày hết hạn = Ngày mua + 1 năm
                                $warranty_end_ts = strtotime('+1 year', $purchase_date_ts);
                                
                                // Ngày hiện tại (cũng lấy 00:00)
                                $current_date_ts = strtotime(date('Y-m-d'));
                                
                                // Kiểm tra hạn
                                $is_active = ($current_date_ts <= $warranty_end_ts);
                                
                                // Tính số ngày còn lại
                                $diff_seconds = $warranty_end_ts - $current_date_ts;
                                $remaining_days = floor($diff_seconds / (60 * 60 * 24)); // Làm tròn xuống cho chính xác
                                
                                $border_class = $is_active ? 'border-active' : 'border-expired';
                                $status_text = $is_active ? '<span class="text-active"><i class="fa-solid fa-shield-check"></i> CÒN BẢO HÀNH</span>' : '<span class="text-expired"><i class="fa-solid fa-circle-xmark"></i> ĐÃ HẾT HẠN</span>';
                            ?>
                                <div class="result-item <?php echo $border_class; ?>">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <h5 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-laptop text-secondary me-2"></i><?php echo $row['product_name']; ?></h5>
                                            <div class="text-muted small mb-2">
                                                Mã đơn: <strong>#<?php echo $row['order_id']; ?></strong> | Khách hàng: <?php echo $row['customer_name']; ?>
                                            </div>
                                            <div class="d-flex gap-4 small">
                                                <div>Ngày mua: <strong><?php echo date('d/m/Y', $created_at_timestamp); ?></strong></div>
                                                <div>Hết hạn: <strong><?php echo date('d/m/Y', $warranty_end_ts); ?></strong></div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 text-md-end mt-3 mt-md-0">
                                            <div class="mb-1"><?php echo $status_text; ?></div>
                                            <?php if($is_active): ?>
                                                <small class="text-success">Còn lại: <?php echo $remaining_days; ?> ngày</small>
                                            <?php else: ?>
                                                <small class="text-muted">Vui lòng liên hệ hỗ trợ</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>

                    <?php elseif ($message != ""): ?>
                        <div class="text-center py-4">
                            <img src="https://cdn-icons-png.flaticon.com/512/6134/6134065.png" width="80" class="mb-3 opacity-50">
                            <h6 class="text-danger"><?php echo $message; ?></h6>
                            <p class="small text-muted">Vui lòng kiểm tra lại Số điện thoại hoặc Mã đơn hàng.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2. CHÍNH SÁCH -->
        <div class="row mt-5 g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="policy-card text-center">
                    <i class="fa-solid fa-rotate fa-3x text-warning mb-3"></i>
                    <h5>1 ĐỔI 1 TRONG 30 NGÀY</h5>
                    <p class="text-muted small">Lỗi phần cứng đổi ngay máy mới.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="policy-card text-center">
                    <i class="fa-solid fa-screwdriver-wrench fa-3x text-warning mb-3"></i>
                    <h5>BẢO HÀNH TẬN TÂM</h5>
                    <p class="text-muted small">Kỹ thuật viên chuyên nghiệp, linh kiện chính hãng.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="policy-card text-center">
                    <i class="fa-solid fa-headset fa-3x text-warning mb-3"></i>
                    <h5>HỖ TRỢ TRỌN ĐỜI</h5>
                    <p class="text-muted small">Vệ sinh, cài đặt phần mềm miễn phí vĩnh viễn.</p>
                </div>
            </div>
        </div>

    </div>

    <footer class="bg-white border-top py-3 mt-4 text-center">
        <small class="text-muted">&copy; 2024 Mỹ Ngọc Laptop Warranty Center.</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script> AOS.init(); </script>
</body>
</html>