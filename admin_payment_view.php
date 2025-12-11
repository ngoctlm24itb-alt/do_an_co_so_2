<?php
session_start();
include 'connect.php'; 

// Bảo mật: Chỉ Admin mới được vào
if (!isset($_SESSION['is_admin'])) { header("Location: admin_login.php"); exit(); }

if (!isset($_GET['id'])) { header("Location: admin_orders.php"); exit(); }

$order_id = intval($_GET['id']);
// Truy vấn chi tiết đơn hàng (Sử dụng tên cột chính xác)
$sql = "SELECT * FROM orders WHERE id = $order_id"; 
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    die("Không tìm thấy đơn hàng.");
}
$order = $result->fetch_assoc();

// CẤU HÌNH THÔNG TIN NHẬN TIỀN CỐ ĐỊNH (PHẢI KHỚP VỚI CỦA BẠN)
$bank_id = "MB"; 
$account_no = "45615112006";
$account_name = "MY NGOC LAPTOP";
$amount = $order['total_money'];
$content = "DH" . $order_id; 

// Tạo link QR Code tĩnh (Chỉ để hiển thị cho Admin tham khảo)
$qr_url = "https://img.vietqr.io/image/$bank_id-$account_no-compact2.jpg?amount=$amount&addInfo=$content&accountName=$account_name";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bill CK - Đơn hàng #<?php echo $order_id; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f8; font-family: 'Segoe UI', sans-serif; }
        .bill-card { max-width: 650px; margin: 30px auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); overflow: hidden; }
        .bill-header { background-color: #000; color: #fed700; padding: 20px; text-align: center; font-weight: 700; font-size: 1.5rem; }
        .bill-body { padding: 30px; }
        .qr-section { background-color: #f8f8f8; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .qr-img { max-width: 150px; border: 1px solid #ddd; border-radius: 8px; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .info-label { color: #555; font-size: 0.9rem; }
        .info-value { font-weight: bold; }
        .total-amount { font-size: 1.8rem; color: #d0021b; }
        .btn-back { background-color: #fed700; color: #000; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="bill-card">
        <div class="bill-header">
            THÔNG TIN XÁC MINH CHUYỂN KHOẢN
        </div>
        <div class="bill-body">
            <h4 class="mb-4 text-center text-primary">Đơn hàng #<?php echo $order_id; ?></h4>

            <div class="row">
                <div class="col-4 text-center">
                    <img src="<?php echo $qr_url; ?>" class="qr-img" alt="QR Code">
                </div>
                <div class="col-8">
                    <div class="info-row">
                        <span class="info-label">Khách hàng:</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Số ĐT:</span>
                        <span class="info-value"><?php echo $order['customer_phone']; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Phương thức:</span>
                        <span class="info-value"><?php echo $order['payment_method']; ?></span>
                    </div>
                </div>
            </div>
            
            <hr>

            <div class="qr-section">
                <h5 class="fw-bold mb-3 text-center">CHI TIẾT GIAO DỊCH CẦN ĐỐI CHIẾU</h5>
                
                <div class="info-row">
                    <span class="info-label">Ngân hàng nhận:</span>
                    <span class="info-value">MB BANK</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Chủ tài khoản:</span>
                    <span class="info-value"><?php echo $account_name; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Số tài khoản:</span>
                    <span class="info-value text-danger"><?php echo $account_no; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Nội dung CK bắt buộc:</span>
                    <span class="info-value text-primary"><?php echo $content; ?></span>
                </div>
                <div class="info-row pt-2 border-top">
                    <span class="info-label fw-bold">TỔNG SỐ TIỀN:</span>
                    <span class="total-amount fw-bold"><?php echo number_format($amount); ?>₫</span>
                </div>
            </div>

            <p class="small text-muted text-center">Sử dụng thông tin này để kiểm tra sao kê ngân hàng.</p>
            
            <div class="d-grid mt-4">
                <a href="admin_orders.php" class="btn btn-back">
                    <i class="fa-solid fa-arrow-left"></i> Quay lại Quản lý Đơn hàng
                </a>
            </div>
        </div>
    </div>
</div>

</body>
</html>