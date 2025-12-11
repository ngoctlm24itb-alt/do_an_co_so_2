<?php
session_start();
include 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE username='$username'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        if (password_verify($password, $row['password'])) {
            if ($row['role'] == 'admin') {
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['admin_name'] = $row['full_name'];
                $_SESSION['is_admin'] = true;
                
                header("Location: admin.php"); 
                exit();
            } else {
                $error = "Bạn chỉ là Khách hàng, không có quyền vào đây!";
            }
        } else {
            $error = "Sai mật khẩu!";
        }
    } else {
        $error = "Tài khoản Admin không tồn tại!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cổng Quản Trị - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            /* --- [THAY ẢNH NỀN Ở ĐÂY] --- */
            /* Cách 1: Dùng link ảnh trên mạng (như bên dưới) */
            /* Cách 2: Dùng ảnh trong máy -> url('uploads/ten-anh-cua-ban.jpg') */
            
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.9)), url('uploads/admin-bg.jpg');
            
            background-size: cover;       /* Ảnh phủ kín màn hình */
            background-position: center;  /* Căn giữa ảnh */
            background-attachment: fixed; /* Ảnh đứng yên khi cuộn */
            
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }

        .login-card {
            background: rgba(45, 45, 45, 0.9); /* Màu nền thẻ làm trong suốt nhẹ */
            backdrop-filter: blur(10px); /* Hiệu ứng mờ kính phía sau */
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            width: 100%;
            max-width: 400px;
            padding: 40px;
            color: white;
            border-top: 5px solid #fed700;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .btn-login {
            background-color: #fed700;
            color: #000;
            font-weight: bold;
            border: none;
            padding: 12px;
            width: 100%;
            margin-top: 20px;
            border-radius: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
        }
        .btn-login:hover { 
            background-color: #fff; 
            box-shadow: 0 0 15px #fed700; /* Hiệu ứng phát sáng khi hover */
        }

        .form-control {
            background-color: rgba(255, 255, 255, 0.1); /* Ô nhập liệu trong suốt */
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
        }
        .form-control:focus {
            background-color: rgba(255, 255, 255, 0.2);
            border-color: #fed700;
            color: white;
            box-shadow: none;
        }
        .form-control::placeholder { color: #bbb; }
        
        .input-group-text {
            background-color: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fed700;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="text-center mb-4">
            <h3 class="fw-bold text-uppercase" style="color: #fed700; text-shadow: 0 0 10px rgba(254, 215, 0, 0.5);">
                <i class="fa-solid fa-shield-cat"></i> Admin Panel
            </h3>
            <p class="text-white-50 small">Hệ thống quản trị Mỹ Ngọc Laptop</p>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert alert-danger py-2 text-center border-0 small mb-4 bg-danger text-white">
                <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="small text-warning fw-bold">Tài khoản quản trị:</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user-astronaut"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Nhập username..." required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="small text-warning fw-bold">Mật mã:</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-key"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Nhập password..." required>
                </div>
            </div>

            <button type="submit" class="btn btn-login">Đăng nhập hệ thống</button>
        </form>

        <div class="text-center mt-4">
            <a href="index.php" class="text-decoration-none text-white-50 small me-3 hover-light">
                <i class="fa-solid fa-arrow-left"></i> Về trang chủ
            </a>
            <a href="admin_register.php" class="text-decoration-none text-warning small hover-light">
                <i class="fa-solid fa-user-plus"></i> Tạo Admin mới
            </a>
        </div>
    </div>

</body>
</html>