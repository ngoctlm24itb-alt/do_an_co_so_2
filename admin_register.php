<?php 
include 'connect.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    $name = $_POST['full_name'];
    $key  = $_POST['secret_key'];

    // QUAN TRỌNG: Mã bảo mật để chặn người lạ đăng ký làm Admin
    // Bạn có thể đổi "ADMIN123" thành mã khác tùy ý
    if ($key == "ADMIN123") { 
        $hashed_password = password_hash($pass, PASSWORD_DEFAULT);
        
        // Kiểm tra xem username đã tồn tại chưa
        $check_sql = "SELECT * FROM users WHERE username = '$user'";
        if ($conn->query($check_sql)->num_rows > 0) {
            $error = "Tên đăng nhập này đã có người dùng!";
        } else {
            // Lưu với role = 'admin'
            $sql = "INSERT INTO users (username, password, full_name, role) 
                    VALUES ('$user', '$hashed_password', '$name', 'admin')";

            if ($conn->query($sql) === TRUE) {
                echo "<script>alert('Đăng ký Admin thành công! Hãy đăng nhập.'); window.location.href='admin_login.php';</script>";
            } else {
                $error = "Lỗi hệ thống: " . $conn->error;
            }
        }
    } else {
        $error = "Sai Mã bảo mật hệ thống! Bạn không có quyền tạo Admin.";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng Ký Quản Trị - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #2c3e50 0%, #000000 100%); /* Nền tối cho Admin */
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .register-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
            border: 2px solid #fed700;
        }
        .header {
            background-color: #fed700;
            padding: 25px;
            text-align: center;
            color: #000;
        }
        .header h4 { font-weight: 800; margin: 0; text-transform: uppercase; }
        .form-body { padding: 30px; }
        .btn-register {
            background-color: #000;
            color: #fed700;
            font-weight: bold;
            border: none;
            padding: 12px;
            width: 100%;
            border-radius: 8px;
            text-transform: uppercase;
            transition: 0.3s;
        }
        .btn-register:hover { background-color: #333; color: #fff; }
        .form-control:focus { border-color: #fed700; box-shadow: 0 0 0 0.2rem rgba(254, 215, 0, 0.25); }
    </style>
</head>
<body>

    <div class="register-card">
        <div class="header">
            <h4><i class="fa-solid fa-user-shield"></i> Tạo Tài Khoản Admin</h4>
            <small>Hệ thống quản trị Mỹ Ngọc Laptop</small>
        </div>
        
        <div class="form-body">
            <?php if(isset($error)): ?>
                <div class="alert alert-danger text-center"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="fw-bold small">Họ tên quản trị viên:</label>
                    <input type="text" name="full_name" class="form-control" required placeholder="VD: Quản Lý Kho">
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="fw-bold small">Tên đăng nhập:</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="fw-bold small">Mật khẩu:</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="fw-bold small text-danger">Mã bảo mật hệ thống (*):</label>
                    <input type="password" name="secret_key" class="form-control border-danger" required placeholder="Nhập mã bí mật để xác minh quyền">
                    <div class="form-text text-muted">Mã mặc định là: <strong>ADMIN123</strong></div>
                </div>

                <button type="submit" class="btn btn-register">Xác Nhận Tạo Admin</button>
            </form>
            
            <div class="text-center mt-3">
                <a href="admin_login.php" class="text-decoration-none text-dark fw-bold">Quay lại Đăng nhập</a>
            </div>
        </div>
    </div>

</body>
</html>