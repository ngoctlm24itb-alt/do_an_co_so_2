<?php
session_start();
include 'connect.php'; 

// BẬT HIỂN THỊ LỖI PHÍA SERVER (Tạm thời để debug)
//ini_set('display_errors', 1); // Đã comment vì code đã được fix
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);

// ----------------------------------------------------
// 1. XỬ LÝ XÓA VOUCHER KHI CÓ YÊU CẦU
// ----------------------------------------------------
if (isset($_GET['remove_voucher'])) {
    unset($_SESSION['voucher_applied']);
    $redirect_type = isset($_GET['type']) ? $_GET['type'] : 'cart';
    header("Location: checkout.php?type=" . $redirect_type);
    exit();
}

// ----------------------------------------------------
// 2. XÁC ĐỊNH NGUỒN HÀNG VÀ DỮ LIỆU CẦN XỬ LÝ
// ----------------------------------------------------
$order_type = isset($_GET['type']) ? $_GET['type'] : 'cart'; 
$items = [];
$title_header = "ĐƠN HÀNG CỦA BẠN";

if ($order_type == 'buynow' && isset($_SESSION['buy_now'])) {
    $items = $_SESSION['buy_now'];
    $title_header = "SẢN PHẨM MUA NGAY";
} else {
    $items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
    $order_type = 'cart'; 
}

// ----------------------------------------------------
// 3. TÍNH TỔNG TIỀN GỐC (Dùng cho tính toán ban đầu)
// ----------------------------------------------------
$total_money = 0;
foreach ($items as $item) {
    $total_money += $item['price'] * $item['qty'];
}

// ----------------------------------------------------
// 4. XỬ LÝ VOUCHER (MÃ GIẢM GIÁ)
// ----------------------------------------------------
$discount_money = 0;
$voucher_code = "";
$voucher_msg = "";

// A. Xử lý khi người dùng bấm nút "Áp dụng"
if (isset($_POST['check_voucher']) && isset($_POST['voucher_code'])) {
    $input_code = strtoupper(trim($_POST['voucher_code']));
    $current_date = date('Y-m-d');

    // Sử dụng biến truy vấn khác (voucher_result) để tránh xung đột
    $voucher_sql = "SELECT * FROM vouchers WHERE code = '$input_code' AND expiry_date >= '$current_date' AND quantity > 0";
    $voucher_result = $conn->query($voucher_sql);

    if ($voucher_result && $voucher_result->num_rows > 0) {
        $voucher = $voucher_result->fetch_assoc();
        $discount_money_calculated = $voucher['discount'];

        $_SESSION['voucher_applied'] = [
            'code' => $voucher['code'],
            'discount' => $discount_money_calculated
        ];
        $voucher_msg = "<div class='alert alert-success py-2 mt-2 small mb-0 fw-bold'><i class='fa-solid fa-check-circle'></i> Áp dụng thành công! Giảm " . number_format($discount_money_calculated) . "đ</div>";
    } else {
        unset($_SESSION['voucher_applied']);
        $voucher_msg = "<div class='alert alert-danger py-2 mt-2 small mb-0 fw-bold'><i class='fa-solid fa-circle-xmark'></i> Mã không hợp lệ hoặc hết lượt!</div>";
    }
    
    // Ngăn chặn chuyển hướng (đã được fix)
}

// B. Áp dụng voucher đã lưu (Nếu có)
if (isset($_SESSION['voucher_applied'])) {
    $discount_money = $_SESSION['voucher_applied']['discount'];
    $voucher_code = $_SESSION['voucher_applied']['code'];
}

// Tiền cuối cùng khách phải trả (tính tạm ban đầu)
$final_total = $total_money - $discount_money;
if ($final_total < 0) $final_total = 0;

// Lấy tồn kho thực tế cho tất cả sản phẩm trong giỏ hàng (Cần thiết cho JS)
$stock_limits = [];
$product_ids = array_keys($items);
if (!empty($product_ids)) {
    $ids_str = implode(',', $product_ids);
    $stock_q = $conn->query("SELECT id, quantity FROM products WHERE id IN ($ids_str)");
    while ($row = $stock_q->fetch_assoc()) {
        $stock_limits[$row['id']] = $row['quantity'];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thanh Toán - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* CSS GIAO DIỆN VÀNG - ĐEN */
        body { background-color: #f4f6f8; font-family: 'Segoe UI', sans-serif; }
        .checkout-header { background: #fff; padding: 15px 0; border-top: 4px solid #fed700; margin-bottom: 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); position: sticky; top: 0; z-index: 999; }
        .brand-logo { font-weight: 800; font-size: 24px; color: #000; text-decoration: none; text-transform: uppercase; }
        .checkout-card { background: white; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); margin-bottom: 20px; overflow: hidden; }
        .card-header-custom { background: #000; color: #fed700; padding: 15px 20px; font-weight: bold; text-transform: uppercase; font-size: 14px; letter-spacing: 1px; }
        .card-body-custom { padding: 25px; }
        
        /* Sản phẩm (Thay đổi lớn) */
        .cart-item { display: flex; align-items: center; padding: 15px 0; border-bottom: 1px dashed #eee; }
        .cart-item:last-child { border-bottom: none; }
        .item-img { width: 60px; height: 60px; object-fit: contain; border: 1px solid #eee; border-radius: 6px; margin-right: 15px; }
        .item-info h6 { margin: 0 0 5px; font-size: 14px; color: #333; }
        .item-price { color: #d0021b; font-weight: bold; font-size: 14px; }
        
        /* Nút tăng giảm */
        .qty-control { display: flex; align-items: center; border: 1px solid #ddd; border-radius: 4px; overflow: hidden; width: 90px; }
        .qty-control input { width: 30px; text-align: center; border: none; height: 30px; outline: none; padding: 0; }
        .qty-control button { border: none; background: #fff; width: 30px; height: 30px; line-height: 1; cursor: pointer; transition: 0.2s; }
        .qty-control button:hover { background: #eee; }

        .form-control:focus { border-color: #fed700; box-shadow: 0 0 0 0.2rem rgba(254, 215, 0, 0.25); }
        .form-label { font-weight: 600; font-size: 13px; color: #555; }
        
        .payment-option { border: 1px solid #eee; border-radius: 8px; padding: 15px; margin-bottom: 10px; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; }
        .payment-option:hover { background-color: #fffdf0; border-color: #fed700; }
        .payment-option input { margin-right: 15px; width: 18px; height: 18px; accent-color: #d0021b; }
        .payment-icon { font-size: 20px; margin-right: 10px; width: 30px; text-align: center; }
        
        .total-section { background-color: #f9f9f9; padding: 20px; border-radius: 8px; margin-top: 20px; }
        .btn-order { background: #d0021b; color: white; font-weight: bold; padding: 15px; width: 100%; border: none; border-radius: 6px; text-transform: uppercase; font-size: 16px; transition: 0.3s; margin-top: 20px; }
        .btn-order:hover { background: #a80014; color: white; box-shadow: 0 5px 15px rgba(208, 2, 27, 0.3); transform: translateY(-2px); }
        
        .step-indicator { display: flex; align-items: center; color: #888; font-size: 14px; }
        .step-active { color: #000; font-weight: bold; }
    </style>
</head>
<body>

    <header class="checkout-header">
        <div class="container d-flex justify-content-between align-items-center">
            <a href="index.php" class="brand-logo"><i class="fa-solid fa-laptop-code text-warning"></i> MỸ NGỌC LAPTOP</a>
            <div class="step-indicator d-none d-md-flex">
                <span class="me-3"><i class="fa-solid fa-cart-shopping"></i> Giỏ hàng</span>
                <span class="me-3"><i class="fa-solid fa-chevron-right"></i></span>
                <span class="step-active text-danger"><i class="fa-solid fa-credit-card"></i> Thanh toán</span>
                <span class="mx-3"><i class="fa-solid fa-chevron-right"></i></span>
                <span><i class="fa-solid fa-check-circle"></i> Hoàn tất</span>
            </div>
            <a href="index.php" class="btn btn-outline-dark btn-sm"><i class="fa-solid fa-arrow-left"></i> Mua thêm</a>
        </div>
    </header>

    <div class="container pb-5">
        <!-- Thay đổi ID form chính để JS có thể bắt được tất cả dữ liệu -->
        <form action="submit_order.php" method="POST" id="main-order-form">
            <div class="row">
                
                <div class="col-lg-7 mb-4">
                    <div class="checkout-card">
                        <div class="card-header-custom"><i class="fa-solid fa-location-dot me-2"></i> 1. Thông tin nhận hàng</div>
                        <div class="card-body-custom">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Họ và tên (*)</label>
                                    <input type="text" name="name" id="input-name" class="form-control" required placeholder="Nguyễn Văn A"
                                            value="<?php echo isset($_SESSION['full_name']) ? $_SESSION['full_name'] : ''; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Số điện thoại (*)</label>
                                    <input type="text" name="phone" id="input-phone" class="form-control" required placeholder="09xxxxxxxx"
                                            pattern="0[0-9]{9}" title="Nhập đúng 10 số"
                                            oninput="this.setCustomValidity('')"
                                            oninvalid="this.setCustomValidity('Số điện thoại không hợp lệ! Phải đủ 10 số bắt đầu bằng 0')"
                                            value="<?php echo isset($_SESSION['phone']) ? $_SESSION['phone'] : ''; ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Địa chỉ chi tiết (*)</label>
                                    <!-- Thêm ID để JS có thể truy cập -->
                                    <textarea name="address" id="input-address" class="form-control" rows="2" required placeholder="Số nhà, tên đường, phường/xã, quận/huyện..."></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Ghi chú đơn hàng (Tùy chọn)</label>
                                    <!-- Thêm ID để JS có thể truy cập -->
                                    <input type="text" name="note" id="input-note" class="form-control" placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao...">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="checkout-card">
                        <div class="card-header-custom"><i class="fa-solid fa-wallet me-2"></i> 2. Phương thức thanh toán</div>
                        <div class="card-body-custom">
                            <label class="payment-option">
                                <input type="radio" name="payment" value="COD" checked>
                                <div class="payment-icon text-success"><i class="fa-solid fa-money-bill-wave"></i></div>
                                <div><strong>Thanh toán khi nhận hàng (COD)</strong><div class="small text-muted">Kiểm tra hàng rồi mới thanh toán</div></div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment" value="BANK">
                                <div class="payment-icon text-primary"><i class="fa-solid fa-building-columns"></i></div>
                                <div><strong>Chuyển khoản Ngân hàng (QR Code)</strong><div class="small text-muted">Giảm ngay 50k khi chuyển khoản trước</div></div>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="payment" value="MOMO">
                                <div class="payment-icon text-danger"><i class="fa-solid fa-qrcode"></i></div>
                                <div><strong>Ví điện tử Momo</strong><div class="small text-muted">Nhanh chóng, tiện lợi</div></div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="checkout-card">
                        <div class="card-header-custom bg-warning text-dark">
                            <i class="fa-solid fa-bag-shopping me-2"></i> <?php echo $title_header; ?>
                        </div>
                        <div class="card-body-custom">
                            
                            <div class="cart-list" id="cart-list-items" style="max-height: 400px; overflow-y: auto;">
                                <?php if (count($items) > 0): ?>
                                    <?php foreach ($items as $id => $item): ?>
                                        <div class="cart-item" data-id="<?php echo $id; ?>" data-price="<?php echo $item['price']; ?>" data-max-stock="<?php echo $stock_limits[$id] ?? $item['qty']; ?>">
                                            
                                            <input type="checkbox" name="selected_items[<?php echo $id; ?>]" value="<?php echo $item['qty']; ?>" checked class="form-check-input me-3 item-checkbox" onchange="updateCheckoutTotals()">
                                            
                                            <img src="uploads/<?php echo $item['image']; ?>" class="item-img" alt="SP">
                                            
                                            <div class="item-info flex-grow-1">
                                                <h6><?php echo $item['name']; ?></h6>
                                                
                                                <div class="d-flex justify-content-between align-items-center mt-1">
                                                    <div class="qty-control">
                                                        <button type="button" onclick="updateQty(<?php echo $id; ?>, -1)"><i class="fa-solid fa-minus"></i></button>
                                                        <input type="number" id="qty-<?php echo $id; ?>" data-item-id="<?php echo $id; ?>" value="<?php echo $item['qty']; ?>" min="1" max="<?php echo $stock_limits[$id] ?? $item['qty']; ?>" class="item-qty-input" onchange="updateCheckoutTotals()">
                                                        <button type="button" onclick="updateQty(<?php echo $id; ?>, 1)"><i class="fa-solid fa-plus"></i></button>
                                                    </div>
                                                    
                                                    <span class="fw-bold text-danger item-subtotal"><?php echo number_format($item['price'] * $item['qty']); ?>₫</span>
                                                </div>
                                            </div>
                                            
                                            <?php if($order_type == 'cart'): ?>
                                                <a href="cart.php?remove_id=<?php echo $id; ?>&type=<?php echo $order_type; ?>" class="ms-2 text-secondary" title="Xóa"><i class="fa-solid fa-trash-can"></i></a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-center text-muted py-3">Giỏ hàng đang trống!</p>
                                <?php endif; ?>
                            </div>

                            <hr>

                            <div class="mt-3 p-3 bg-light border rounded mb-3">
                                <label class="form-label small mb-2 fw-bold text-dark"><i class="fa-solid fa-ticket text-danger"></i> Mã giảm giá</label>
                                <div class="input-group">
                                    <!-- Đặt form action tại đây để nó không bị ảnh hưởng bởi main-order-form -->
                                    <input type="text" form="voucher-form" name="voucher_code" 
                                            class="form-control form-control-sm text-uppercase fw-bold" 
                                            placeholder="Nhập mã..." value="<?php echo $voucher_code; ?>">
                                    
                                    <?php if (!empty($voucher_code)): ?>
                                        <a href="checkout.php?type=<?php echo $order_type; ?>&remove_voucher=1" class="btn btn-outline-secondary btn-sm" title="Xóa mã">
                                            <i class="fa-solid fa-xmark"></i>
                                        </a>
                                    <?php else: ?>
                                        <button type="submit" form="voucher-form" name="check_voucher" class="btn btn-dark btn-sm">Áp dụng</button>
                                    <?php endif; ?>
                                </div>
                                <?php echo $voucher_msg; ?>
                            </div>

                            <div class="total-section bg-light p-3 rounded">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted">Tạm tính:</span>
                                    <span class="fw-bold" id="subtotal-amount"><?php echo number_format($total_money); ?>₫</span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-1 text-success">
                                    <span><i class="fa-solid fa-tag"></i> Voucher giảm:</span>
                                    <span class="fw-bold" id="discount-amount">-<?php echo number_format($discount_money); ?>₫</span>
                                </div>
                                
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Vận chuyển:</span>
                                    <span class="text-success fw-bold">Miễn phí</span>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between align-items-center mb-4">
                                    <span class="fw-bold fs-5">THÀNH TIỀN:</span>
                                    <span class="text-danger fw-bold fs-3" id="final-total-amount"><?php echo number_format($final_total); ?>₫</span>
                                </div>
                                
                                <input type="hidden" form="main-order-form" name="total" id="final-total-input" value="<?php echo $final_total; ?>">
                                <input type="hidden" form="main-order-form" name="discount_code" value="<?php echo $voucher_code; ?>">
                                <input type="hidden" form="main-order-form" name="order_type" value="<?php echo $order_type; ?>">

                                <div id="selected-items-output">
                                    <?php 
                                    // Giữ nguyên logic này để PHP đảm bảo các input ẩn cho lần đầu tải trang
                                    foreach ($items as $id => $item) {
                                        echo '<input type="hidden" name="checkout_items['.$id.'][qty]" id="item-output-'.$id.'-qty" value="'.$item['qty'].'">';
                                        echo '<input type="hidden" name="checkout_items['.$id.'][price]" value="'.$item['price'].'">';
                                    }
                                    ?>
                                </div>


                                <?php if (count($items) > 0): ?>
                                    <button type="submit" form="main-order-form" class="btn-order shadow-sm">ĐẶT HÀNG NGAY</button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-secondary w-100 mt-3" disabled>Chưa có sản phẩm</button>
                                <?php endif; ?>
                                
                                <p class="text-center mt-3 small text-muted mb-0">
                                    <i class="fa-solid fa-shield-halved"></i> Cam kết bảo mật thông tin
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
        
        <!-- Form Voucher riêng biệt để tránh gửi kèm toàn bộ dữ liệu Order -->
        <form id="voucher-form" method="POST" action="checkout.php?type=<?php echo $order_type; ?>"></form>
        
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Lấy thông tin discount từ PHP
        const PHP_DISCOUNT_AMOUNT = <?php echo $discount_money; ?>;
        const CHECKOUT_FORM_KEY = 'checkout_form_data'; // Khóa sessionStorage

        // Hàm chuyển đổi số tiền sang chuỗi có dấu phẩy (1234567 -> 1,234,567)
        function formatCurrency(amount) {
            return amount.toLocaleString('vi-VN', { style: 'currency', currency: 'VND' }).replace('₫', '').trim();
        }

        // =======================================================
        // PHẦN FIX LỖI: LƯU VÀ KHÔI PHỤC DỮ LIỆU FORM TRƯỚC KHI REFRESH
        // =======================================================

        function saveFormData() {
            const data = {
                name: document.getElementById('input-name').value,
                phone: document.getElementById('input-phone').value,
                address: document.getElementById('input-address').value,
                note: document.getElementById('input-note').value,
                // Lưu phương thức thanh toán
                payment: document.querySelector('input[name="payment"]:checked')?.value,
            };
            sessionStorage.setItem(CHECKOUT_FORM_KEY, JSON.stringify(data));
        }

        function restoreFormData() {
            const data = sessionStorage.getItem(CHECKOUT_FORM_KEY);
            if (data) {
                const formValues = JSON.parse(data);
                
                // Khôi phục Name và Phone (chỉ khi không có giá trị từ PHP session)
                // Trong trường hợp này, ta sẽ dùng JS để ghi đè, vì PHP đã lấy từ session user
                if (!document.getElementById('input-name').value) {
                     document.getElementById('input-name').value = formValues.name || '';
                }
                if (!document.getElementById('input-phone').value) {
                    document.getElementById('input-phone').value = formValues.phone || '';
                }
                
                // Khôi phục Address và Note
                document.getElementById('input-address').value = formValues.address || '';
                document.getElementById('input-note').value = formValues.note || '';

                // Khôi phục Payment
                if (formValues.payment) {
                    const radio = document.querySelector(`input[name="payment"][value="${formValues.payment}"]`);
                    if (radio) radio.checked = true;
                }
                
                // Xóa dữ liệu tạm sau khi khôi phục thành công
                sessionStorage.removeItem(CHECKOUT_FORM_KEY);
            }
        }

        // Gắn sự kiện lưu form trước khi trang unload (do submit voucher)
        document.getElementById('voucher-form').addEventListener('submit', function() {
            saveFormData();
        });
        
        // =======================================================
        // LOGIC TĂNG GIẢM SỐ LƯỢNG TRỰC TIẾP (GIỮ NGUYÊN)
        // =======================================================

        function updateQty(itemId, change) {
            const input = document.getElementById(`qty-${itemId}`);
            let newVal = parseInt(input.value) + change;
            let max = parseInt(input.getAttribute('max')); 
            
            if (newVal < 1) newVal = 1;
            if (newVal > max) {
                // Hiển thị alert nhẹ (có thể dùng custom modal nếu muốn)
                alert('Kho chỉ còn ' + max + ' sản phẩm!');
                newVal = max;
            }
            input.value = newVal;
            
            // Bắt buộc gọi hàm tính tổng sau khi thay đổi số lượng
            updateCheckoutTotals();
        }
        
        // =======================================================
        // LOGIC TÍNH TỔNG TIỀN VÀ CẬP NHẬT GIAO DIỆN (GIỮ NGUYÊN)
        // =======================================================

        function updateCheckoutTotals() {
            let runningTotal = 0;
            const itemsList = document.querySelectorAll('.cart-item');
            const outputDiv = document.getElementById('selected-items-output');
            outputDiv.innerHTML = ''; // Reset các input ẩn

            itemsList.forEach(itemDiv => {
                const itemId = itemDiv.dataset.id;
                const price = parseFloat(itemDiv.dataset.price);
                const checkbox = itemDiv.querySelector('.item-checkbox');
                const qtyInput = itemDiv.querySelector('.item-qty-input');
                const qty = parseInt(qtyInput.value);
                
                // Cập nhật giá tổng món hàng
                const subtotalSpan = itemDiv.querySelector('.item-subtotal');
                const itemSubtotal = price * qty;
                subtotalSpan.textContent = formatCurrency(itemSubtotal) + '₫';

                if (checkbox.checked) {
                    runningTotal += itemSubtotal;
                    
                    // Tạo INPUT ẨN để gửi dữ liệu của các món được CHỌN và QTY mới
                    outputDiv.innerHTML += `
                        <input type="hidden" name="checkout_items[${itemId}][qty]" value="${qty}">
                        <input type="hidden" name="checkout_items[${itemId}][price]" value="${price}">
                    `;
                }
            });

            // 1. Tạm tính
            document.getElementById('subtotal-amount').textContent = formatCurrency(runningTotal) + '₫';

            // 2. Thành tiền (Sau khi trừ voucher)
            let finalTotal = runningTotal - PHP_DISCOUNT_AMOUNT;
            if (finalTotal < 0) finalTotal = 0;

            // 3. Cập nhật giao diện tổng tiền
            document.getElementById('discount-amount').textContent = '-' + formatCurrency(PHP_DISCOUNT_AMOUNT) + '₫';
            document.getElementById('final-total-amount').textContent = formatCurrency(finalTotal) + '₫';
            document.getElementById('final-total-input').value = finalTotal; // Cập nhật input ẩn cho submit_order.php
        }

        // Gán sự kiện cho tất cả các ô input thay đổi
        document.addEventListener('DOMContentLoaded', function() {
            // KHÔI PHỤC DỮ LIỆU FORM KHI TẢI TRANG (sau khi submit voucher)
            restoreFormData(); 

            const listContainer = document.getElementById('cart-list-items');
            if (listContainer) {
                // Gắn sự kiện cho checkbox và input số lượng
                listContainer.querySelectorAll('.item-checkbox, .item-qty-input, .qty-control button').forEach(element => {
                    element.addEventListener('click', updateCheckoutTotals);
                    element.addEventListener('change', updateCheckoutTotals); // Để bắt sự kiện khi gõ tay
                });
            }
            
            // Tính toán lần đầu khi trang tải xong
            updateCheckoutTotals();
        });
    </script>
</body>
</html>