<?php
session_start();
include 'connect.php'; 

// 1. KIỂM TRA ĐĂNG NHẬP
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$message = ''; // Dùng để hiển thị thông báo (nếu có)
$data_warning = []; // Mảng chứa thông báo nếu dữ liệu bị thiếu

// 2. TRUY VẤN THÔNG TIN NGƯỜI DÙNG
// Đảm bảo truy vấn lấy đủ các cột: email và phone
$stmt = $conn->prepare("SELECT username, full_name, email, phone FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_info = $result->fetch_assoc();
$stmt->close();

// Kiểm tra nếu không tìm thấy user (rất hiếm)
if (!$user_info) {
    header("Location: logout.php"); 
    exit(); 
}

// 3. KIỂM TRA DỮ LIỆU BỊ THIẾU TỪ CSDL (CHẨN ĐOÁN LỖI HIỂN THỊ)
if (empty($user_info['email'])) {
    $user_info['email'] = 'Chưa có Email';
    $data_warning[] = 'Địa chỉ Email.';
}
if (empty($user_info['phone'])) {
    $user_info['phone'] = 'Chưa có SĐT';
    $data_warning[] = 'Số điện thoại.';
}

if (!empty($data_warning)) {
    $message = "Lưu ý: Bạn chưa cung cấp thông tin cho các mục sau: " . implode(', ', $data_warning) . ". Vui lòng cập nhật!";
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thông tin Tài khoản - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Tông màu Vàng - Đen */
        :root {
            --primary-dark: #000;
            --accent-yellow: #fed700;
            --background-light: #f4f6f8;
        }
        body {
            background-color: var(--background-light);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .profile-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 500px;
        }
        .profile-header {
            background-color: var(--primary-dark);
            color: var(--accent-yellow);
            padding: 20px;
            border-top-left-radius: 15px;
            border-top-right-radius: 15px;
            text-align: center;
        }
        .info-row {
            padding: 10px 0;
            border-bottom: 1px dashed #eee;
            display: flex;
            justify-content: space-between;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            color: #555;
        }
        .info-value {
            font-weight: bold;
            color: #333;
        }
        .btn-action-custom {
            background-color: var(--accent-yellow);
            color: var(--primary-dark);
            font-weight: bold;
            border: 2px solid var(--accent-yellow);
            transition: all 0.3s;
        }
        .btn-action-custom:hover {
            background-color: var(--primary-dark);
            color: var(--accent-yellow);
        }
    </style>
</head>
<body>

    <div class="container mt-5">
        <div class="profile-card mx-auto">
            <div class="profile-header">
                <i class="fa-solid fa-user-circle fa-2x"></i>
                <h4 class="mt-2 mb-0">HỒ SƠ CÁ NHÂN</h4>
            </div>
            
            <div class="card-body p-4">
                
                <?php if ($message): // Hiển thị cảnh báo nếu thiếu Email/SĐT trong CSDL ?>
                    <div class="alert alert-warning" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <h5 class="fw-bold text-dark mb-4 border-bottom pb-2">
                    Thông tin cơ bản
                </h5>

                <div class="mb-4">
                    <div class="info-row">
                        <span class="info-label">Họ và Tên:</span>
                        <span class="info-value"><?php echo htmlspecialchars($user_info['full_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Tên đăng nhập:</span>
                        <span class="info-value"><?php echo htmlspecialchars($user_info['username']); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($user_info['email']); ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Số điện thoại:</span>
                        <span class="info-value"><?php echo htmlspecialchars($user_info['phone']); ?></span>
                    </div>
                </div>
                
                <div class="d-grid gap-2">
                    <a href="change_password.php" class="btn btn-action-custom btn-lg">
                        <i class="fa-solid fa-lock me-2"></i> ĐỔI MẬT KHẨU
                    </a>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left"></i> Quay lại Trang chủ
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>