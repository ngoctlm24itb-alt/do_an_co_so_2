<?php
session_start();
include 'connect.php';

// --- BỔ SUNG LOGIC XỬ LÝ HÀNH ĐỘNG CỦA NGƯỜI DÙNG ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    $order_id_post = intval($_POST['order_id_post']);
    $action = $_POST['action'];
    $new_status = '';
    $redirect_page = '';

    if ($action == 'confirm_ck') {
        // 1. Hành động: Bấm "TÔI ĐÃ CHUYỂN KHOẢN XONG"
        $new_status = 'Đã xác nhận CK';
        $redirect_page = 'thank_you.php?id='; 
    } elseif ($action == 'skip_payment') {
        // 2. Hành động: Bấm "Để sau, quay về trang chủ"
        $new_status = 'Chờ thanh toán'; // Trạng thái Admin theo dõi
        $redirect_page = 'thank_you.php?id='; // VẪN CHUYỂN ĐẾN TRANG CẢM ƠN
    }

    if ($order_id_post > 0 && !empty($new_status)) {
        // Cập nhật trạng thái đơn hàng trong Database
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $new_status, $order_id_post);
        $stmt->execute();
        $stmt->close();
        
        // Chuyển hướng: Nếu bỏ qua, thêm tham số status=skipped cho trang thank_you.php
        header("Location: " . $redirect_page . $order_id_post . ($action == 'skip_payment' ? '&status=skipped' : ''));
        exit();
    }
}
// --- KẾT THÚC LOGIC XỬ LÝ HÀNH ĐỘNG CỦA NGƯỜI DÙNG ---


if (!isset($_GET['id'])) { header("Location: index.php"); exit(); }

$order_id = intval($_GET['id']); // Dùng intval để đảm bảo $order_id là số nguyên

$sql = "SELECT * FROM orders WHERE id = $order_id";
$result = $conn->query($sql);
$order = $result->fetch_assoc();

// Cấu hình tài khoản nhận tiền (Bạn sửa thông tin của bạn vào đây)
$bank_id = "MB"; // Ngân hàng MB (hoặc VCB, TCB...)
$account_no = "45615112006"; // Số tài khoản của bạn
$account_name = "MY NGOC LAPTOP"; // Tên chủ tài khoản
$amount = $order['total_money'];
$content = "DH" . $order_id; // Nội dung chuyển khoản: DH + Mã đơn

// Tạo link QR Code tự động từ VietQR API
$qr_url = "https://img.vietqr.io/image/$bank_id-$account_no-compact2.jpg?amount=$amount&addInfo=$content&accountName=$account_name";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh Toán Đơn Hàng #<?php echo $order_id; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS Style (Giữ nguyên) */
        body { background-color: #f4f6f8; font-family: 'Segoe UI', sans-serif; }
        .payment-card { max-width: 800px; margin: 50px auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; display: flex; flex-wrap: wrap; }
        .payment-left { background-color: #fed700; color: black; padding: 40px; flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
        .payment-right { padding: 40px; flex: 1.2; }
        .qr-img { width: 100%; max-width: 300px; border-radius: 10px; border: 2px solid #000; }
        .info-row { display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px dashed #eee; padding-bottom: 10px; }
        .info-label { color: #666; }
        .info-value { font-weight: bold; color: #000; }
        .copy-btn { cursor: pointer; color: #d0021b; font-size: 12px; margin-left: 5px; }
        .btn-confirm { background-color: #000; color: #fed700; width: 100%; padding: 15px; border-radius: 8px; font-weight: bold; text-transform: uppercase; border: none; margin-top: 20px; }
        .btn-confirm:hover { background-color: #333; color: #fff; }
    </style>
</head>
<body>
    
    <form method="POST" id="payment-action-form" action="payment_gateway.php">
        <input type="hidden" name="order_id_post" value="<?php echo $order_id; ?>">
        <input type="hidden" name="action" id="payment-action-input" value="">
    </form>

    <div class="container">
        <div class="payment-card">
            <div class="payment-left">
                <h4 class="fw-bold mb-3">QUÉT MÃ ĐỂ THANH TOÁN</h4>
                <div class="bg-white p-2 rounded mb-3">
                    <img src="<?php echo $qr_url; ?>" class="qr-img" alt="QR Code">
                </div>
                <small>Sử dụng App Ngân hàng hoặc Momo để quét</small>
                <div class="mt-3 fw-bold fs-5 text-danger">
                    <?php echo number_format($amount); ?>đ
                </div>
            </div>

            <div class="payment-right">
                <h3 class="fw-bold mb-4">Thông tin chuyển khoản</h3>
                
                <div class="info-row">
                    <span class="info-label">Ngân hàng:</span>
                    <span class="info-value">MB BANK (Quân Đội)</span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Chủ tài khoản:</span>
                    <span class="info-value"><?php echo $account_name; ?></span>
                </div>

                <div class="info-row">
                    <span class="info-label">Số tài khoản:</span>
                    <span class="info-value">
                        <?php echo $account_no; ?> 
                        <i class="fa-regular fa-copy copy-btn" onclick="copyText('<?php echo $account_no; ?>')"></i>
                    </span>
                </div>

                <div class="info-row">
                    <span class="info-label">Số tiền:</span>
                    <span class="info-value text-danger">
                        <?php echo number_format($amount); ?>đ
                        <i class="fa-regular fa-copy copy-btn" onclick="copyText('<?php echo $amount; ?>')"></i>
                    </span>
                </div>

                <div class="info-row">
                    <span class="info-label">Nội dung CK:</span>
                    <span class="info-value text-primary">
                        <?php echo $content; ?>
                        <i class="fa-regular fa-copy copy-btn" onclick="copyText('<?php echo $content; ?>')"></i>
                    </span>
                </div>

                <div class="alert alert-warning small mt-3">
                    <i class="fa-solid fa-circle-info"></i> <strong>Lưu ý:</strong> Vui lòng nhập đúng Nội dung chuyển khoản (<strong><?php echo $content; ?></strong>) để đơn hàng được kích hoạt tự động.
                </div>

                <button type="button" class="btn btn-confirm text-decoration-none text-center d-block" onclick="submitPaymentAction('confirm_ck')">
                    TÔI ĐÃ CHUYỂN KHOẢN XONG
                </button>
                <div class="text-center mt-3">
                    <a href="javascript:void(0);" onclick="submitPaymentAction('skip_payment')" class="text-muted small text-decoration-none">Thanh toán sau</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Hàm JavaScript để sao chép
        function copyText(text) {
            navigator.clipboard.writeText(text);
            alert("Đã sao chép: " + text);
        }

        // BỔ SUNG: Hàm JavaScript để gửi form POST ẩn
        function submitPaymentAction(actionType) {
            const actionInput = document.getElementById('payment-action-input');
            actionInput.value = actionType;
            document.getElementById('payment-action-form').submit();
        }
    </script>

</body>
</html>