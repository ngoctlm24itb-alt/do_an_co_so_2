<?php 
include 'connect.php'; 
session_start();

// Biến giữ trạng thái thành công để hiển thị modal
$registration_success = false;
$new_user_fullname = '';

// TỰ ĐỘNG THÊM CỘT EMAIL NẾU CHƯA CÓ (CHẠY 1 LẦN DUY NHẤT)
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(100) UNIQUE AFTER username");

// Xử lý đăng ký
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email    = trim(strtolower($_POST['email']));
    $password = $_POST['password'];
    $fullname = trim($_POST['full_name']);
    $phone    = $_POST['phone'];

    $error = "";

    // Kiểm tra định dạng email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ!";
    }
    // Kiểm tra trùng username hoặc email
    elseif ($conn->query("SELECT id FROM users WHERE username='$username' OR email='$email'")->num_rows > 0) {
        $check_user = $conn->query("SELECT id FROM users WHERE username='$username'")->num_rows > 0;
        $check_mail = $conn->query("SELECT id FROM users WHERE email='$email'")->num_rows > 0;
        if ($check_user && $check_mail) $error = "Tên đăng nhập và email đã được sử dụng!";
        elseif ($check_user) $error = "Tên đăng nhập đã có người dùng!";
        elseif ($check_mail) $error = "Email này đã được đăng ký!";
    }
    // Kiểm tra độ dài mật khẩu
    elseif (strlen($password) < 6) {
        $error = "Mật khẩu phải ít nhất 6 ký tự!";
    }
    else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, 'user')");
        $stmt->bind_param("sssss", $username, $email, $hashed, $fullname, $phone);

        if ($stmt->execute()) {
            // THAY THẾ LOGIC alert() BẰNG CHUYỂN TRẠNG THÁI PHP
            $registration_success = true;
            $new_user_fullname = $fullname;
        } else {
            $error = "Lỗi hệ thống, vui lòng thử lại!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng Ký Thành Viên - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #fff3cd 0%, #ffffff 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        /* CSS GỐC */
        .register-card { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; width: 100%; max-width: 500px; border: 1px solid rgba(0,0,0,0.05); }
        .register-header { background-color: #fed700; padding: 25px 20px; text-align: center; color: #000; }
        .register-header h3 { font-weight: 800; margin: 0; text-transform: uppercase; letter-spacing: 1px; font-size: 22px; }
        .register-header p { margin: 5px 0 0; font-size: 13px; opacity: 0.9; font-weight: 500; }
        .register-body { padding: 30px; }
        .form-control { border-radius: 8px; padding: 10px 15px; padding-left: 40px; background-color: #f8f9fa; border: 1px solid #eee; transition: all 0.3s; font-size: 14px; }
        .form-control:focus { background-color: #fff; border-color: #fed700; box-shadow: 0 0 0 0.2rem rgba(254, 215, 0, 0.25); }
        .input-icon { position: absolute; left: 15px; top: 11px; color: #999; z-index: 10; }
        .position-relative { margin-bottom: 20px; }
        .btn-register { background-color: #000; color: #fed700; font-weight: bold; padding: 12px; border-radius: 8px; width: 100%; text-transform: uppercase; border: 2px solid #000; transition: all 0.3s; }
        .btn-register:hover { background-color: #fed700; color: #000; border-color: #fed700; }
        .divider { display: flex; align-items: center; text-align: center; margin: 20px 0; color: #999; font-size: 13px; }
        .divider::before, .divider::after { content: ''; flex: 1; border-bottom: 1px solid #eee; }
        .divider:not(:empty)::before { margin-right: .25em; }
        .divider:not(:empty)::after { margin-left: .25em; }
        .home-link { position: absolute; top: 20px; left: 20px; text-decoration: none; color: #333; font-weight: bold; display: flex; align-items: center; gap: 5px; font-size: 14px; }
        .home-link:hover { color: #d0021b; }
        .form-label { font-weight: 600; font-size: 13px; margin-bottom: 5px; color: #555; }

        /* --- CSS CHO MODAL THÀNH CÔNG (Vàng/Đen) --- */
        .success-modal .modal-header {
            background-color: #000;
            color: #fed700;
            border-bottom: 2px solid #fed700;
        }
        .success-modal .modal-body {
            text-align: center;
            padding: 40px 20px;
        }
        .success-modal .modal-body i {
            font-size: 3rem;
            color: #fed700;
            border: 3px solid #fed700;
            border-radius: 50%;
            padding: 10px;
            margin-bottom: 20px;
            background-color: #000;
        }
        .success-modal .modal-footer {
            border-top: none;
            justify-content: center;
        }
        .success-modal .btn-login {
            background-color: #fed700;
            color: #000;
            font-weight: bold;
            border: 2px solid #fed700;
            transition: all 0.3s;
        }
        .success-modal .btn-login:hover {
            background-color: #000;
            color: #fed700;
        }
    </style>
</head>
<body>

    <a href="intro.php" class="home-link">Về Giới Thiệu</a>

    <div class="register-card">
        <div class="register-header">
            <h3>ĐĂNG KÝ THÀNH VIÊN</h3>
            <p>Trở thành khách hàng thân thiết của Mỹ Ngọc Laptop</p>
        </div>
        
        <div class="register-body">
            <?php if(!empty($error)): ?>
                <div class="alert alert-danger text-center py-2 small mb-4">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Thông tin cá nhân</label>
                    <div class="position-relative">
                        <i class="fa-solid fa-user-tag input-icon"></i>
                        <input type="text" name="full_name" class="form-control" required placeholder="Họ và tên">
                    </div>
                    <div class="position-relative">
                        <i class="fa-solid fa-phone input-icon"></i>
                        <input type="text" name="phone" class="form-control" required placeholder="Số điện thoại" pattern="[0-9]{10,11}" title="Chỉ nhập số">
                    </div>
                    <div class="position-relative">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" name="email" class="form-control" required placeholder="Email của bạn (nhận OTP)">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Thông tin tài khoản</label>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <div class="position-relative">
                                <i class="fa-solid fa-user input-icon"></i>
                                <input type="text" name="username" class="form-control" required placeholder="Tên đăng nhập">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="position-relative">
                                <i class="fa-solid fa-lock input-icon"></i>
                                <input type="password" name="password" class="form-control" required placeholder="Mật khẩu (tối thiểu 6 ký tự)">
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-register shadow-sm">
                    Hoàn tất đăng ký
                </button>
            </form>
            
            <div class="divider">Đã có tài khoản?</div>
            <div class="text-center">
                <a href="login.php" class="text-decoration-none fw-bold text-dark">
                    Đăng nhập ngay
                </a>
            </div>
        </div>
    </div>

    <?php if ($registration_success): ?>
    <div class="modal fade success-modal show d-block" id="successModal" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" aria-labelledby="successModalLabel" aria-hidden="true" aria-modal="true" role="dialog">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 10px;">
                <div class="modal-header">
                    <h5 class="modal-title" id="successModalLabel">
                        <i class="fa-solid fa-star"></i> THÀNH VIÊN MỚI
                    </h5>
                    <button type="button" class="btn-close" onclick="window.location.href='login.php'" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <i class="fa-solid fa-trophy"></i>
                    <h4 class="fw-bold text-dark mt-3">CHÚC MỪNG BẠN!</h4>
                    <p>Chào mừng **<?php echo htmlspecialchars($new_user_fullname); ?>** đến với Mỹ Ngọc Laptop. Bạn đã sẵn sàng mua sắm!</p>
                </div>
                <div class="modal-footer">
                    <a href="login.php" class="btn btn-login w-75">
                        ĐĂNG NHẬP NGAY
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script>
        // JS Tự động chuyển hướng sau khi Modal hiển thị
        document.addEventListener('DOMContentLoaded', function() {
            // Tạo instance Modal (dù đã show d-block, vẫn cần instance để control)
            const successModal = new bootstrap.Modal(document.getElementById('successModal'));
            
            // Xử lý khi modal đóng (dùng nút X hoặc click bên ngoài)
            successModal._element.addEventListener('hidden.bs.modal', function () {
                window.location.href = 'login.php';
            });
            
            // Tự động chuyển hướng sau 5 giây nếu không tương tác
            setTimeout(function() {
                window.location.href = 'login.php';
            }, 5000); 
        });
    </script>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

</body>
</html>