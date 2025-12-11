<?php
session_start();
include 'connect.php';

if (!isset($_GET['id'])) { header("Location: index.php"); exit(); }

$order_id = intval($_GET['id']);
$sql = "SELECT customer_name, payment_method, payment_confirm, status FROM orders WHERE id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) { header("Location: index.php"); exit(); } // Bảo vệ

$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $customer_name = htmlspecialchars($row['customer_name']);
    $payment_method = $row['payment_method'];
    $payment_confirm = $row['payment_confirm'];
    $order_status_db = $row['status']; // Lấy status từ DB
    $stmt->close();
} else {
    header("Location: index.php");
    exit();
}

// ----------------------------------------------------
// BỔ SUNG: LOGIC HIỂN THỊ TRẠNG THÁI (Kiểm tra status từ URL)
// ----------------------------------------------------
// Kiểm tra URL nếu nó đến từ 'skip_payment.php'
$is_skipped = isset($_GET['status']) && $_GET['status'] === 'skipped';

// --- Khởi tạo giá trị hiển thị ---
$main_title = "ĐẶT HÀNG THÀNH CÔNG!";
$payment_status = 'Đã chuyển khoản';
$alert_text = 'Chúng tôi sẽ liên hệ sớm nhất để xác nhận.';
$alert_class = 'alert-success';
$icon_color = '#2ecc71'; // Xanh lá (Mặc định: Thành công)

if ($payment_method == 'COD') {
    // Trường hợp 1: Thanh toán khi nhận hàng (COD)
    $payment_status = 'Thanh toán khi nhận hàng (COD)';
    $alert_text = 'Đơn hàng đang chờ xác nhận. Quý khách vui lòng chuẩn bị tiền mặt khi nhận hàng.';
    $alert_class = 'alert-info';
    $icon_color = '#3498db'; // Xanh dương

} else {
    // Trường hợp 2 & 3: Bank/Momo
    if ($is_skipped || $order_status_db == 'Chờ thanh toán') {
        // Trường hợp 3: Khách hàng chọn "Để sau" (status=skipped)
        $payment_status = "Đang chờ thanh toán qua $payment_method";
        $alert_text = 'Vui lòng hoàn tất thanh toán chuyển khoản để đơn hàng được xử lý giao ngay.';
        $alert_class = 'alert-warning';
        $icon_color = '#f39c12'; // Vàng
        $main_title = "ĐƠN HÀNG ĐÃ ĐƯỢC GHI NHẬN";

    } elseif ($payment_confirm == 'Đã chuyển khoản' || $payment_confirm == 'Đã xác nhận') {
        // Trường hợp 2: Đã thanh toán và được xác nhận
        $payment_status = 'Đã chuyển khoản thành công';
        $alert_text = 'Hệ thống đã ghi nhận khoản thanh toán. Chúng tôi sẽ kiểm tra và giao hàng sớm nhất.';
        $alert_class = 'alert-success';
        $icon_color = '#2ecc71'; // Xanh lá
    }
}
// --- KẾT THÚC LOGIC HIỂN THỊ ---
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cảm Ơn - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background-color: #f4f6f8;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .success-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 50px 40px;
            text-align: center;
            max-width: 500px;
            width: 90%;
            position: relative;
            overflow: hidden;
            border-top: 5px solid #fed700;
        }
        .icon-box {
            width: 90px;
            height: 90px;
            background-color: <?php echo $icon_color; ?>20; 
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .icon-box i {
            font-size: 45px;
            color: <?php echo $icon_color; ?>; 
            animation: popup 0.5s;
        }
        @keyframes popup { 0% { transform: scale(0); } 100% { transform: scale(1); } }
        
        .btn-home {
            background-color: #fed700;
            color: #000;
            font-weight: bold;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            transition: 0.3s;
            display: inline-block;
            margin-top: 20px;
        }
        .btn-home:hover { background-color: #e6c200; transform: translateY(-2px); }
        
        /* Pháo giấy (Giữ nguyên) */
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background-color: #fed700;
            animation: fall 3s linear infinite;
        }
        @keyframes fall {
            0% { top: -10%; opacity: 1; transform: rotate(0deg); }
            100% { top: 110%; opacity: 0; transform: rotate(360deg); }
        }
    </style>
</head>
<body>

    <div class="success-card">
        <div class="icon-box"><i class="fa-solid fa-check"></i></div>
        
        <h2 class="fw-bold text-dark"><?php echo $main_title; ?></h2>
        <p class="text-muted mb-4">Cảm ơn <strong><?php echo $customer_name; ?></strong> đã mua sắm.</p>

        <div class="alert <?php echo $alert_class; ?> small">
            Mã đơn: <strong>#<?php echo $order_id; ?></strong><br>
            Trạng thái thanh toán: <strong><?php echo $payment_status; ?></strong><br>
            <?php echo $alert_text; ?>
        </div>

        <a href="index.php" class="btn-home"><i class="fa-solid fa-arrow-left"></i> Tiếp tục mua sắm</a>
        
        <?php if(isset($_SESSION['user_id'])): ?>
            <div class="mt-3">
                <a href="order_history.php" class="text-muted small text-decoration-underline">Xem lịch sử đơn hàng</a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function createConfetti() {
            const colors = ['#fed700', '#3498db', '#e74c3c', '#2ecc71'];
            for (let i = 0; i < 40; i++) {
                const confetti = document.createElement('div');
                confetti.classList.add('confetti');
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.animationDelay = Math.random() * 2 + 's';
                confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                document.body.appendChild(confetti);
            }
        }
        createConfetti();
    </script>

</body>
</html>