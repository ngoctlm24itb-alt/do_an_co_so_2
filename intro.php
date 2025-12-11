<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Về Mỹ Ngọc Laptop</title>
    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Thư viện Animation AOS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        /* --- CẤU HÌNH CHUNG --- */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden; /* Tránh thanh cuộn ngang */
        }
        
        /* --- HERO SECTION (BANNER CHÍNH) --- */
        .hero-section {
            position: relative;
            height: 100vh; /* Full màn hình */
            
            /* --- [SỬA LẠI ĐÚNG ĐƯỜNG DẪN ẢNH CỦA BẠN] --- */
            /* uploads: tên thư mục */
            /* hinh-nen.jpg: tên file ảnh */
            background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.6)), url('uploads/hinh-nen.jpg');
            
            background-size: cover;
            background-position: center;
            background-attachment: fixed; /* Hiệu ứng Parallax */
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
        }

        .hero-content h1 {
            font-size: 4rem;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 20px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }
        
        .hero-content .highlight {
            color: #fed700; /* Màu vàng thương hiệu */
        }

        .hero-content p {
            font-size: 1.5rem;
            font-weight: 300;
            margin-bottom: 40px;
        }

        /* Nút bấm Hero */
        .btn-hero {
            padding: 15px 40px;
            font-size: 1.2rem;
            font-weight: bold;
            border-radius: 50px;
            transition: all 0.3s;
            text-transform: uppercase;
            margin: 10px;
        }

        .btn-primary-mc {
            background-color: #fed700;
            color: #000;
            border: 2px solid #fed700;
        }

        .btn-primary-mc:hover {
            background-color: transparent;
            color: #fed700;
            transform: translateY(-3px);
        }

        .btn-outline-mc {
            background-color: transparent;
            color: #fff;
            border: 2px solid #fff;
        }

        .btn-outline-mc:hover {
            background-color: #fff;
            color: #000;
            transform: translateY(-3px);
        }

        /* --- FEATURES SECTION (LÝ DO CHỌN) --- */
        .feature-box {
            padding: 40px 20px;
            border-radius: 15px;
            background: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            height: 100%;
        }

        .feature-box:hover {
            transform: translateY(-10px);
            border-bottom: 5px solid #fed700;
        }

        .icon-circle {
            width: 80px;
            height: 80px;
            background-color: #fff9c4; /* Vàng nhạt */
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: #fbc02d;
            font-size: 30px;
        }

        /* --- CATEGORY SHOWCASE (HÌNH ẢNH MINH HỌA) --- */
        .cat-card {
            position: relative;
            border-radius: 15px;
            overflow: hidden;
            height: 250px;
            cursor: pointer;
        }

        .cat-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .cat-card:hover img {
            transform: scale(1.1);
        }

        .cat-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            background: linear-gradient(transparent, rgba(0,0,0,0.8));
            padding: 20px;
            color: white;
        }

        /* --- FOOTER --- */
        footer {
            background-color: #1a1a1a;
            color: #aaa;
            padding: 50px 0 20px;
        }
        footer h5 { color: #fff; font-weight: bold; margin-bottom: 20px; }
        footer a { color: #aaa; text-decoration: none; transition: 0.3s; }
        footer a:hover { color: #fed700; }
        
    </style>
</head>
<body>

    <!-- 1. HERO SECTION -->
    <div class="hero-section">
        <div class="hero-content container" data-aos="zoom-in" data-aos-duration="1000">
            <h1>Chào mừng đến với <br> <span class="highlight">MY NGOC LAPTOP</span></h1>
            <p>Công nghệ đỉnh cao - Giá sinh viên - Bảo hành trọn đời</p>
            
            <div class="d-flex justify-content-center flex-wrap">
                <!-- Nút dẫn vào shop -->
                <a href="index.php" class="btn btn-hero btn-primary-mc">
                    <i class="fa-solid fa-shop me-2"></i> Xem Sản Phẩm
                </a>
                <!-- Nút đăng nhập/đăng ký -->
                <a href="login.php" class="btn btn-hero btn-outline-mc">
                    <i class="fa-solid fa-user me-2"></i> Đăng Nhập Ngay
                </a>
            </div>
            <div class="mt-4 text-white-50">
                <small> Bạn chưa có tài khoản? <a href="register.php" class="text-warning fw-bold text-decoration-none">Đăng ký tại đây</a></small>
            </div>
        </div>
        
        <!-- Mũi tên chỉ xuống -->
        <div style="position: absolute; bottom: 30px; animation: bounce 2s infinite;">
            <i class="fa-solid fa-chevron-down text-white fa-2x"></i>
        </div>
    </div>

    <!-- 2. VÌ SAO CHỌN CHÚNG TÔI? -->
    <div class="container py-5 my-5">
        <div class="text-center mb-5" data-aos="fade-up">
            <h6 class="text-warning fw-bold text-uppercase">Giá trị cốt lõi</h6>
            <h2 class="fw-bold">VÌ SAO CHỌN LAPTOP MỸ NGỌC?</h2>
            <div style="width: 60px; height: 3px; background: #fed700; margin: 10px auto;"></div>
        </div>

        <div class="row text-center g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-box">
                    <div class="icon-circle"><i class="fa-solid fa-check-to-slot"></i></div>
                    <h4>Chính Hãng 100%</h4>
                    <p class="text-muted">Cam kết đền bù gấp 10 lần nếu phát hiện hàng giả, hàng dựng. Xuất xứ rõ ràng.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-box">
                    <div class="icon-circle"><i class="fa-solid fa-truck-fast"></i></div>
                    <h4>Giao Hàng Hỏa Tốc</h4>
                    <p class="text-muted">Nhận máy chỉ sau 2h tại nội thành. Miễn phí vận chuyển toàn quốc.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-box">
                    <div class="icon-circle"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                    <h4>Bảo Hành Tận Tâm</h4>
                    <p class="text-muted">Hỗ trợ kỹ thuật trọn đời. Đổi mới trong 30 ngày đầu nếu có lỗi.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. DANH MỤC NỔI BẬT -->
    <div class="bg-light py-5">
        <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
                <h2 class="fw-bold">KHÁM PHÁ THẾ GIỚI LAPTOP</h2>
                <p class="text-muted">Dù bạn là ai, chúng tôi đều có chiếc máy phù hợp cho bạn.</p>
            </div>

            <div class="row g-4">
                <!-- Card 1 -->
                <div class="col-md-4" data-aos="flip-left">
                    <div class="cat-card" onclick="window.location.href='index.php?category=Gaming'">
                        <img src="https://images.unsplash.com/photo-1593640408182-31c70c8268f5?w=600&q=80" alt="Gaming">
                        <div class="cat-overlay">
                            <h4>GAMING GEAR</h4>
                            <p class="m-0 text-warning">Chiến game đỉnh cao <i class="fa-solid fa-arrow-right"></i></p>
                        </div>
                    </div>
                </div>
                <!-- Card 2 -->
                <div class="col-md-4" data-aos="flip-left" data-aos-delay="100">
                    <div class="cat-card" onclick="window.location.href='index.php?category=Macbook'">
                        <!-- Đã thay link ảnh Macbook mới ở đây -->
                        <img src="https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?auto=format&fit=crop&w=600&q=80" alt="Macbook">
                        <div class="cat-overlay">
                            <h4>MACBOOK / CAO CẤP</h4>
                            <p class="m-0 text-warning">Sang trọng & Đẳng cấp <i class="fa-solid fa-arrow-right"></i></p>
                        </div>
                    </div>
                </div>
                <!-- Card 3 -->
                <div class="col-md-4" data-aos="flip-left" data-aos-delay="200">
                    <div class="cat-card" onclick="window.location.href='index.php?category=Văn phòng'">
                        <img src="https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=600&q=80" alt="Office">
                        <div class="cat-overlay">
                            <h4>VĂN PHÒNG / HỌC TẬP</h4>
                            <p class="m-0 text-warning">Bền bỉ & Hiệu quả <i class="fa-solid fa-arrow-right"></i></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. CALL TO ACTION -->
    <div class="container py-5 text-center" data-aos="zoom-in">
        <div class="p-5 bg-dark text-white rounded-3 shadow">
            <h2 class="fw-bold mb-3">Sẵn sàng nâng cấp trải nghiệm?</h2>
            <p class="lead mb-4">Đăng ký thành viên ngay hôm nay để nhận voucher giảm giá 500k cho đơn hàng đầu tiên!</p>
            <a href="register.php" class="btn btn-primary-mc btn-lg px-5 fw-bold">ĐĂNG KÝ NGAY</a>
        </div>
    </div>

    <!-- 5. FOOTER -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5 class="text-warning">MY NGOC LAPTOP</h5>
                    <p>Địa chỉ tin cậy cho các tín đồ công nghệ. Chúng tôi mang đến những sản phẩm chất lượng nhất với giá thành hợp lý nhất.</p>
                    <div>
                        <a href="#" class="me-2"><i class="fa-brands fa-facebook fa-lg"></i></a>
                        <a href="#" class="me-2"><i class="fa-brands fa-youtube fa-lg"></i></a>
                        <a href="#" class="me-2"><i class="fa-brands fa-instagram fa-lg"></i></a>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>LIÊN KẾT NHANH</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="index.php">Trang chủ</a></li>
                        <li class="mb-2"><a href="login.php">Đăng nhập</a></li>
                        <li class="mb-2"><a href="register.php">Đăng ký</a></li>
                        <li class="mb-2"><a href="#">Chính sách bảo hành</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>LIÊN HỆ</h5>
                    <p><i class="fa-solid fa-location-dot me-2"></i> 470 Trần Đại Nghĩa, Ngũ Hành Sơn, Đà Nẵng</p>
                    <p><i class="fa-solid fa-phone me-2"></i> 0777 789 771 (Miễn phí)</p>
                    <p><i class="fa-solid fa-envelope me-2"></i> contact@myngoclaptop.com</p>
                    <p><i class="fa-solid fa-envelope me-2"></i> ngoctlm.24itb@vku.udn.vn</p>
                </div>
            </div>
            <hr>
            <div class="text-center small">
                &copy; 2024 Mỹ Ngọc Laptop Project. Design by Tran Le My Ngoc.
            </div>
        </div>
    </footer>

    <!-- Script Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Script Animation AOS -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Kích hoạt hiệu ứng động
        AOS.init();
    </script>
    </div>
</main>
    <footer>...</footer>

    <div id="chat-container" style="..."></div>
    
    <script src="http://localhost:3000/socket.io/socket.io.js"></script>
    <script>
        // ... Logic Socket Client ...
    </script>
    </body> </html>
</body>
</html>