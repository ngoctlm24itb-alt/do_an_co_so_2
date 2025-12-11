<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$customer_name = $_SESSION['full_name'] ?? 'Khách hàng'; 
$message = '';
$alert_type = '';

if (isset($_GET['cancel_order'])) {
    $order_id_to_cancel = $conn->real_escape_string($_GET['cancel_order']);

    $check_status_q = $conn->query("SELECT status FROM orders WHERE id = $order_id_to_cancel AND user_id = $user_id");
    
    if ($check_status_q && $check_status_q->num_rows > 0) {
        $current_status = $check_status_q->fetch_assoc()['status'];

        if ($current_status == 'Chờ xử lý') {
            $conn->begin_transaction();
            try {
                $conn->query("UPDATE orders SET status = 'Hủy đơn' WHERE id = $order_id_to_cancel");
                $details_q = $conn->query("SELECT product_id, quantity FROM order_details WHERE order_id = $order_id_to_cancel");

                while ($item = $details_q->fetch_assoc()) {
                    $product_id = $item['product_id'];
                    $qty_refund = $item['quantity'];
                    $conn->query("UPDATE products SET quantity = quantity + $qty_refund WHERE id = $product_id");
                }

                $conn->commit();
                $message = "Đơn hàng #$order_id_to_cancel đã hủy thành công.";
                $alert_type = "success";
            } catch (Exception $e) {
                $conn->rollback();
                $message = "Lỗi khi hủy đơn hàng.";
                $alert_type = "danger";
            }
        } else {
            $message = "Chỉ có thể hủy đơn ở trạng thái 'Chờ xử lý'.";
            $alert_type = "warning";
        }
    } else {
        $message = "Không tìm thấy đơn hàng.";
        $alert_type = "danger";
    }

    header("Location: order_history.php?message=" . urlencode($message) . "&type=" . $alert_type);
    exit();
}

if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
    $alert_type = htmlspecialchars($_GET['type']);
}

$sql_orders = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
$result_orders = $conn->query($sql_orders);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lịch Sử Mua Hàng - Mỹ Ngọc Laptop</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: Arial, Helvetica, sans-serif !important; }
        :root { --accent-color: #fed700; --danger-color: #dc3545; }

        .history-header {
            background-color: var(--accent-color); padding: 20px; border-radius: 10px; margin-bottom: 20px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .order-card { border: 1px solid rgba(0,0,0,0.5); box-shadow: 0 5px 15px rgba(0,0,0,0.15); margin-bottom: 20px;
            border-radius: 10px; overflow: hidden; background: white; transition: 0.2s; }
        .order-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.25); }

        .order-header { background:#f8f9fa; padding:15px; border-bottom:1px solid #bbb;
            display:flex; justify-content:space-between; align-items:center; }
        .order-body { padding: 20px; }

        .product-item { display:flex; align-items:center; margin-bottom:15px; padding-bottom:15px;
            border-bottom:1px dashed #ccc; }
        .product-item:last-child { border-bottom:none; margin-bottom:0; padding-bottom:0; }

        .thumb-img { width:70px; height:70px; object-fit:contain; border:1px solid #ccc; border-radius:5px; margin-right:15px; }

        .status-badge {
            font-size:13px; padding:6px 15px; border-radius:20px; font-weight:bold;
            text-transform:uppercase; letter-spacing:0.5px;
        }

        /* MÀU MỚI - SIÊU ĐẸP */
        .status-cho-thanh-toan   { background:#dc3545 !important; color:#fff !important; } /* đỏ */
        .status-da-chuyen-khoan  { background:#28a745 !important; color:#fff !important; } /* xanh lá */

        .shipping-details { background:#f0f8ff; border-radius:5px; padding:10px; margin-top:10px; }
        #orderSearch:focus { border-color:var(--accent-color); box-shadow:0 0 0 0.25rem rgba(254,215,0,0.25); }
        .modal-header-danger { background:var(--danger-color); color:white; }
    </style>
</head>
<body class="bg-light">

    <!-- Header -->
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fa-solid fa-arrow-left me-2"></i> Quay lại trang chủ</a>
            <span class="fw-bold text-white">Xin chào, <?php echo htmlspecialchars($customer_name); ?></span>
        </div>
    </nav>

    <div class="container pb-5">
        <div class="history-header shadow-sm">
            <h4 class="m-0 text-dark fw-bold"><i class="fa-solid fa-clock-rotate-left"></i> LỊCH SỬ ĐƠN HÀNG</h4>
            <span class="badge bg-dark text-warning">Khách hàng thân thiết</span>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $alert_type; ?> alert-dismissible fade show shadow-sm fw-bold">
                <i class="fa-solid <?php echo $alert_type=='success'?'fa-circle-check':'fa-circle-xmark'; ?> me-2"></i>
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-center mb-4">
            <input type="text" id="orderSearch" class="form-control form-control-lg"
                   placeholder="Tìm kiếm theo Mã đơn, Tên sản phẩm..." style="width:600px; border:2px solid var(--accent-color);">
        </div>

        <div id="orderList">
            <?php if ($result_orders->num_rows > 0): ?>
                <?php while($order = $result_orders->fetch_assoc()): 
                    $stt = $order['status'];
                    $is_cancellable = ($stt == 'Chờ xử lý');

                    // ---- XỬ LÝ TRẠNG THÁI + HIỂN THỊ ĐẸP ----
                    $stt_class = 'bg-secondary text-white';
                    $icon      = 'fa-circle-question';
                    $show_text = $stt;   // văn bản hiển thị

                    if ($stt == 'Chờ xử lý') {
                        $stt_class = 'bg-warning text-dark'; $icon = 'fa-clock';
                    } elseif ($stt == 'Đang giao hàng') {
                        $stt_class = 'bg-info text-dark'; $icon = 'fa-truck-fast';
                    } elseif ($stt == 'Hoàn tất') {
                        $stt_class = 'bg-success text-white'; $icon = 'fa-check-circle';
                    } elseif ($stt == 'Hủy đơn') {
                        $stt_class = 'bg-danger text-white'; $icon = 'fa-ban';
                    }
                    // CHỜ THANH TOÁN → ĐỎ RỰC
                    elseif ($stt == 'Chờ thanh toán') {
                        $stt_class = 'status-cho-thanh-toan';
                        $icon = 'fa-clock';
                        $show_text = 'Chờ thanh toán';
                    }
                    // ĐÃ CHUYỂN KHOẢN (HOẶC ĐÃ XÁC NHẬN CK) → XANH LÁ
                    elseif (in_array($stt, ['Đã chuyển khoản', 'Đã xác nhận CK', 'ĐÃ XÁC NHẬN CK', 'Da xac nhan CK'])) {
                        $stt_class = 'status-da-chuyen-khoan';
                        $icon = 'fa-check';
                        $show_text = 'Đã chuyển khoản';
                    }

                    // Lấy chi tiết sản phẩm
                    $order_id = $order['id'];
                    $sql_details = "SELECT d.*, p.image FROM order_details d LEFT JOIN products p ON d.product_id = p.id WHERE d.order_id = $order_id";
                    $result_details = $conn->query($sql_details);

                    $search_content = strtolower('#' . $order['id'] . ' ');
                    $items = [];
                    while ($item = $result_details->fetch_assoc()) {
                        $search_content .= strtolower($item['product_name'] . ' x' . $item['quantity'] . ' ');
                        $items[] = $item;
                    }
                ?>

                    <div class="card order-card" data-search-content="<?php echo htmlspecialchars($search_content); ?>">
                        <div class="order-header">
                            <div>
                                <strong>Mã đơn: #<?php echo $order['id']; ?></strong>
                                <span class="text-muted small ms-2">
                                    <i class="fa-regular fa-calendar"></i> <?php echo date("d/m/Y H:i", strtotime($order['created_at'])); ?>
                                </span>
                            </div>
                            <div>
                                <span class="status-badge <?php echo $stt_class; ?>">
                                    <i class="fa-solid <?php echo $icon; ?>"></i> <?php echo $show_text; ?>
                                </span>
                            </div>
                        </div>

                        <div class="order-body">
                            <div class="row">
                                <div class="col-md-8 border-end">
                                    <?php foreach($items as $item): ?>
                                        <div class="product-item">
                                            <img src="uploads/<?php echo $item['image']; ?>" class="thumb-img" alt="SP">
                                            <div>
                                                <h6 class="mb-1 text-dark fw-bold"><?php echo $item['product_name']; ?></h6>
                                                <small class="text-muted">Số lượng: x<?php echo $item['quantity']; ?></small>
                                                <div class="text-danger fw-bold"><?php echo number_format($item['price']); ?>₫</div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="col-md-4 ps-md-4 d-flex flex-column justify-content-center">
                                    <p class="mb-1"><i class="fa-solid fa-sack-dollar text-success"></i> <strong>Tổng thanh toán:</strong></p>
                                    <h4 class="text-danger fw-bold mb-3"><?php echo number_format($order['total_money']); ?>₫</h4>

                                    <button class="btn btn-outline-dark btn-sm mb-3" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#shipping-details-<?php echo $order['id']; ?>">
                                        <i class="fa-solid fa-location-dot"></i> Xem Chi Tiết Giao Hàng
                                    </button>

                                    <div class="d-flex gap-2">
                                        <?php if (($order['payment_method']=='BANK' || $order['payment_method']=='MOMO') && 
                                                  ($stt=='Chờ xử lý' || $stt=='Chờ thanh toán')): ?>
                                            <a href="payment_gateway.php?id=<?php echo $order['id']; ?>" 
                                               class="btn btn-primary btn-sm flex-fill fw-bold">
                                                <i class="fa-solid fa-credit-card"></i> Thanh toán ngay
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($is_cancellable): ?>
                                            <button type="button" class="btn btn-outline-danger btn-sm flex-fill fw-bold btn-cancel-order"
                                                    data-bs-toggle="modal" data-bs-target="#cancelConfirmModal"
                                                    data-order-id="<?php echo $order['id']; ?>">
                                                <i class="fa-solid fa-ban"></i> Hủy Đơn
                                            </button>
                                        <?php endif; ?>

                                        <a href="reorder.php?order_id=<?php echo $order['id']; ?>" 
                                           class="btn btn-warning btn-sm flex-fill fw-bold">
                                            <i class="fa-solid fa-rotate-right"></i> Mua Lại
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="collapse" id="shipping-details-<?php echo $order['id']; ?>">
                                <div class="shipping-details mt-3">
                                    <p class="fw-bold mb-1 text-primary"><i class="fa-solid fa-truck-fast"></i> Thông tin giao hàng:</p>
                                    <div class="small">
                                        <p>Người nhận: <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong> (<?php echo $order['customer_phone']; ?>)</p>
                                        <p>Địa chỉ: <strong><?php echo htmlspecialchars($order['customer_address']); ?></strong></p>
                                        <?php if (!empty($order['order_note'])): ?>
                                            <p class="text-muted mb-0">Ghi chú: <?php echo htmlspecialchars($order['order_note']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <img src="https://cdn-icons-png.flaticon.com/512/2038/2038854.png" width="100" class="mb-3">
                    <h5>Bạn chưa có đơn hàng nào!</h5>
                    <a href="index.php" class="btn btn-warning mt-2">Đi mua sắm ngay</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal hủy đơn -->
    <div class="modal fade" id="cancelConfirmModal" tabindex="-1">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header modal-header-danger">
                    <h5 class="modal-title"><i class="fa-solid fa-triangle-exclamation me-2"></i> XÁC NHẬN HỦY ĐƠN</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <p class="fw-bold">Hủy đơn hàng <span id="modal-order-id" class="text-danger"></span>?</p>
                    <p class="small text-muted">Sản phẩm sẽ được hoàn lại kho ngay lập tức.</p>
                </div>
                <div class="modal-footer">
                    <div class="row g-2 w-100 mx-0">
                        <div class="col-6"><button type="button" class="btn btn-secondary w-100" data-bs-dismiss="modal">Quay lại</button></div>
                        <div class="col-6"><a id="confirmCancelLink" href="#" class="btn btn-danger w-100">Đồng ý</a></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function(){
            $("#orderSearch").on("keyup", function() {
                var kw = $(this).val().toLowerCase().trim();
                $("#orderList .order-card").each(function() {
                    var content = $(this).data('search-content') || '';
                    $(this).toggle(kw === '' || content.indexOf(kw) > -1);
                });
            });

            $('#cancelConfirmModal').on('show.bs.modal', function (e) {
                var orderId = $(e.relatedTarget).data('order-id');
                $(this).find('#modal-order-id').text('#' + orderId);
                $(this).find('#confirmCancelLink').attr('href', 'order_history.php?cancel_order=' + orderId);
            });
        });
    </script>
</body>
</html>