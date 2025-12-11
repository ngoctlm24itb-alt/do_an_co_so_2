<?php
session_start();
include 'connect.php';

// BẬT HIỂN THỊ LỖI PHÍA SERVER (Giữ lại để debug lỗi database cuối cùng)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$order_success = false;
$order_id_new = 0;
$customer_name = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit();
}

// 1. NHẬN DỮ LIỆU TỪ FORM VÀ LÀM SẠCH
$name = $conn->real_escape_string($_POST['name']);
$phone = $conn->real_escape_string($_POST['phone']);
$address = $conn->real_escape_string($_POST['address']);
$note = isset($_POST['note']) ? $conn->real_escape_string($_POST['note']) : '';
$payment = $conn->real_escape_string($_POST['payment']);
$total = (float)$_POST['total'];
$voucher_code = isset($_POST['discount_code']) ? $conn->real_escape_string($_POST['discount_code']) : ''; // Nhận từ discount_code
$order_type = $_POST['order_type'] ?? 'cart';

// Lấy các mặt hàng đã được CHỌN MUA (Từ JS/Form)
$checkout_items = $_POST['checkout_items'] ?? []; 

// Xử lý user_id cho SQL (NULL nếu chưa đăng nhập)
$user_id = $_SESSION['user_id'] ?? 0;
$user_id_sql = ($user_id > 0) ? $user_id : 'NULL'; 
$customer_name = $name;
$current_time = date('Y-m-d H:i:s');

if (empty($checkout_items)) {
    echo "<script>alert('Vui lòng chọn ít nhất một sản phẩm để đặt hàng.'); window.location.href='checkout.php?type=$order_type';</script>";
    exit();
}

// ====================================================================
// 2. SỬ DỤNG TRANSACTION ĐỂ LƯU ĐƠN HÀNG AN TOÀN
// ====================================================================
$conn->begin_transaction();

try {
    // 2.1. LƯU ĐƠN HÀNG CHÍNH (Bảng orders)
    // SỬA LỖI SQL: total_amount -> total_money, order_date -> created_at, voucher_code -> discount_code
    $sql_order = "INSERT INTO orders (user_id, total_money, payment_method, status, created_at, customer_name, customer_phone, customer_address, order_note, discount_code) 
                  VALUES ({$user_id_sql}, $total, '$payment', 'Chờ xử lý', '$current_time', '$name', '$phone', '$address', '$note', '$voucher_code')";

    if ($conn->query($sql_order) === FALSE) {
          throw new Exception("Lỗi khi tạo đơn hàng chính: " . $conn->error);
    }
    $order_id_new = $conn->insert_id;

    // 2.2. LƯU CHI TIẾT & TRỪ KHO (Sử dụng Prepared Statement)
    $stmt_detail = $conn->prepare("INSERT INTO order_details (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
    $stmt_update_stock = $conn->prepare("UPDATE products SET quantity = quantity - ?, sold = sold + ? WHERE id = ?");

    if (!$stmt_detail || !$stmt_update_stock) {
        throw new Exception("Lỗi chuẩn bị câu lệnh Prepared Statement: " . $conn->error);
    }

    foreach ($checkout_items as $prod_id => $item) {
        $p_id = (int)$prod_id;
        $p_qty = (int)$item['qty'];
        $p_price = (float)$item['price'];
        
        // Lấy tên sản phẩm từ DB
        $res_name = $conn->query("SELECT name FROM products WHERE id = $p_id");
        $p_name = $res_name->num_rows > 0 ? $conn->real_escape_string($res_name->fetch_assoc()['name']) : 'Sản phẩm không rõ';
        
        // LƯU chi tiết đơn hàng (iisdi: integer, integer, string, double, integer)
        $stmt_detail->bind_param("iisdi", $order_id_new, $p_id, $p_name, $p_price, $p_qty);
        if (!$stmt_detail->execute()) {
              throw new Exception("Lỗi chi tiết đơn hàng: " . $stmt_detail->error);
        }
        
        // TRỪ tồn kho
        $stmt_update_stock->bind_param("iii", $p_qty, $p_qty, $p_id);
        if (!$stmt_update_stock->execute()) {
              throw new Exception("Lỗi khi trừ tồn kho cho sản phẩm ID: " . $p_id);
        }

        // 3. Xóa mặt hàng này ra khỏi GIỎ HÀNG GỐC TRONG SESSION
        if ($order_type == 'cart' && isset($_SESSION['cart'][$p_id])) {
            unset($_SESSION['cart'][$p_id]);
        } elseif ($order_type == 'buynow' && isset($_SESSION['buy_now'][$p_id])) {
            unset($_SESSION['buy_now']);
        }
    }
    
    // 2.3. Trừ Voucher (nếu có)
    if (!empty($voucher_code)) {
        // Lệnh này UPDATE bảng VOUCHERS
        if ($conn->query("UPDATE vouchers SET quantity = quantity - 1 WHERE code = '$voucher_code' AND quantity > 0") === FALSE) {
            throw new Exception("Lỗi khi trừ số lượng voucher.");
        }
    }
    // Dọn dẹp session voucher
    unset($_SESSION['voucher_applied']);

    // COMMIT: Hoàn tất Transaction
    $conn->commit();
    $order_success = true;

} catch (Exception $e) {
    // ROLLBACK: Hoàn tác tất cả các thay đổi nếu có lỗi
    $conn->rollback();
    $error_message = $e->getMessage(); 
    error_log("ĐẶT HÀNG THẤT BẠI CHI TIẾT: " . $error_message); 
}

// ----------------------------------------------------
// 3. CHUYỂN HƯỚNG VÀ HIỂN THỊ KẾT QUẢ
// ----------------------------------------------------
if ($order_success) {
    if ($payment == 'BANK' || $payment == 'MOMO') {
        // Chuyển hướng đến cổng thanh toán
        header("Location: payment_gateway.php?id=$order_id_new");
        exit();
    } else {
        // COD hoặc thành công, chuyển hướng đến trang cảm ơn
        header("Location: thank_you.php?id=$order_id_new");
        exit();
    }
} else {
    // Nếu có lỗi, chuyển hướng về Checkout với thông báo lỗi chi tiết
   $alert_msg = "Đặt hàng thất bại. Vui lòng thử lại. Lỗi: " . htmlspecialchars($error_message);
echo "<script>alert('".$alert_msg."'); window.location.href='checkout.php?type=$order_type';</script>";

    exit();
}

// KHÔNG CẦN HTML DƯỚI ĐÂY VÌ PHP LUÔN CHUYỂN HƯỚNG TRƯỚC KHI TỚI ĐÂY
?>