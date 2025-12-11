<?php
session_start();
include 'connect.php';

/// Xử lý đăng nhập
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['username']) && !isset($_POST['email'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        // -------------------------
        // KIỂM TRA TRẠNG THÁI TÀI KHOẢN
        // -------------------------
        if (isset($row['status']) && $row['status'] === 'blocked') {
            $error = "Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên!";
        } else {
            // Kiểm tra mật khẩu
            if (password_verify($password, $row['password'])) {
                if ($row['role'] == 'user') {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['full_name'] = $row['full_name'];
                    $_SESSION['phone'] = $row['phone'];
                    $_SESSION['email'] = $row['email'] ?? '';
                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Tài khoản Admin vui lòng sang trang quản trị!";
                }
            } else {
                $error = "Mật khẩu không chính xác!";
            }
        }
    } else {
        $error = "Tài khoản không tồn tại!";
    }
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Đăng Nhập - Mỹ Ngọc Laptop</title>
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
.login-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    overflow: hidden;
    width: 100%;
    max-width: 450px;
    border: 1px solid rgba(0,0,0,0.05);
}
.login-header {
    background-color: #fed700;
    padding: 30px 20px;
    text-align: center;
    color: #000;
}
.login-header h3 {
    font-weight: 800;
    margin: 0;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.login-header p {
    margin: 5px 0 0;
    font-size: 14px;
    opacity: 0.8;
}
.login-body { padding: 40px 30px; }
.form-control {
    border-radius: 8px;
    padding: 12px 15px;
    background-color: #f8f9fa;
    border: 1px solid #eee;
    transition: all 0.3s;
}
.form-control:focus {
    background-color: #fff;
    border-color: #fed700;
    box-shadow: 0 0 0 0.25rem rgba(254, 215, 0, 0.25);
}
.input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
    z-index: 10;
}
.position-relative { margin-bottom: 20px; }
.btn-login {
    background-color: #000;
    color: #fed700;
    font-weight: bold;
    padding: 12px;
    border-radius: 8px;
    width: 100%;
    text-transform: uppercase;
    border: 2px solid #000;
    transition: all 0.3s;
}
.btn-login:hover {
    background-color: #fed700;
    color: #000;
    border-color: #fed700;
}
.divider {
    display: flex;
    align-items: center;
    text-align: center;
    margin: 20px 0;
    color: #999;
    font-size: 13px;
}
.divider::before, .divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid #eee;
}
.home-link {
    position: absolute;
    top: 20px;
    left: 20px;
    text-decoration: none;
    color: #333;
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 5px;
}
.home-link:hover { color: #d0021b; }
</style>
</head>
<body>

<a href="intro.php" class="home-link">Về Giới Thiệu</a>

<div class="login-card">
    <div class="login-header">
        <h3>MỸ NGỌC LAPTOP</h3>
        <p>Đăng nhập để nhận ưu đãi thành viên</p>
    </div>
    
    <div class="login-body">
        <?php if(isset($error)): ?>
            <div class="alert alert-danger text-center py-2 mb-4">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="position-relative">
                <i class="fa-solid fa-user input-icon"></i>
                <input type="text" name="username" class="form-control ps-5" placeholder="Tên đăng nhập" required>
            </div>
            
            <div class="position-relative">
                <i class="fa-solid fa-lock input-icon"></i>
                <input type="password" name="password" class="form-control ps-5" placeholder="Mật khẩu" required>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember">
                    <label class="form-check-label small text-muted" for="remember">Ghi nhớ mật khẩu</label>
                </div>
                <a href="#" class="small text-muted text-decoration-none" data-bs-toggle="modal" data-bs-target="#forgotModal">
                    Quên mật khẩu?
                </a>
            </div>

            <button type="submit" class="btn btn-login">
                Đăng Nhập
            </button>
        </form>

        <div class="divider">Hoặc</div>

        <div class="text-center">
            <p class="mb-0 text-muted small">Bạn chưa có tài khoản?</p>
            <a href="register.php" class="text-uppercase fw-bold" style="color: #d0021b;">
                Đăng ký miễn phí ngay
            </a>
        </div>
    </div>
</div>

<!-- MODAL QUÊN MẬT KHẨU -->
<div class="modal fade" id="forgotModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark border-0">
                <h5 class="modal-title fw-bold">Quên mật khẩu?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="forgot_process.php" method="POST">
                <div class="modal-body text-center">
                    <p class="text-muted small mb-3">
                        Nhập <strong>email bạn đã đăng ký</strong> để nhận mã OTP
                    </p>
                    <div class="position-relative mb-3">
                        <i class="fa-solid fa-envelope input-icon"></i>
                        <input type="email" name="email" class="form-control ps-5 text-center" 
                               placeholder="email@example.com" 
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                               required autofocus>
                    </div>
                    <?php if(isset($_SESSION['forgot_error'])): ?>
                        <div class="alert alert-danger small py-2">
                            <?= $_SESSION['forgot_error']; unset($_SESSION['forgot_error']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if(isset($_SESSION['forgot_success'])): ?>
                        <div class="alert alert-success small py-2">
                            <?= $_SESSION['forgot_success']; unset($_SESSION['forgot_success']); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-0 justify-content-center">
                    <button type="submit" class="btn btn-warning text-dark fw-bold px-5">
                        Gửi mã OTP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Mở modal nếu có lỗi/thành công
    <?php if(isset($_SESSION['forgot_error']) || isset($_SESSION['forgot_success'])): ?>
        var modal = new bootstrap.Modal(document.getElementById('forgotModal'));
        modal.show();
    <?php endif; ?>

    // Nếu OTP gửi thành công, chuyển sang reset_password.php
    <?php if(isset($_SESSION['reset_email']) && isset($_SESSION['forgot_success'])): ?>
        window.location.href = "reset_password.php";
    <?php endif; ?>
});
</script>

</body>
</html>
