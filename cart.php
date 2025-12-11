<?php
session_start();
include 'connect.php';

// Xử lý khi bấm nút Thêm hoặc Mua ngay từ trang chủ (POST request)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['product_id'];
    $qty = (int)$_POST['quantity'];
    $action = $_POST['action']; // 'add' hoặc 'buynow'

    if ($qty < 1) $qty = 1;

    // Lấy thông tin sản phẩm từ DB
    $sql = "SELECT * FROM products WHERE id = $id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();

        $item_data = [
            'name' => $product['name'],
            'price' => $product['price'],
            'image' => $product['image'],
            'qty' => $qty
        ];

        if ($action == 'add') {
            // --- TRƯỜNG HỢP 1: THÊM VÀO GIỎ HÀNG (Cart) ---
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['qty'] += $qty;
            } else {
                $_SESSION['cart'][$id] = $item_data;
            }
            
            // ✅ ĐÃ SỬA: XUẤT HTML MODAL & SCRIPT TRƯỚC KHI DỪNG CHƯƠNG TRÌNH
            ?>
            <!DOCTYPE html>
            <html lang="vi">
            <head>
                <meta charset="UTF-8">
                <title>Thông báo</title>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
                <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
                <style>
                    /* CSS TÙY CHỈNH MÀU VÀNG - ĐEN */
                    .modal-header-custom {
                        background-color: #fed700; /* Vàng */
                        color: #000; /* Chữ Đen */
                        font-weight: bold;
                        border-bottom: 2px solid #000; /* Viền đen đậm */
                        border-top-left-radius: 10px;
                        border-top-right-radius: 10px;
                    }
                    .btn-custom-close {
                        background: none;
                        border: none;
                        color: #000; /* Nút X màu đen */
                        font-size: 1.2rem;
                        opacity: 1;
                        line-height: 1;
                        padding: 0;
                        margin: 0;
                    }
                    .btn-custom-ok {
                        background-color: #000; /* Nền Đen */
                        color: #fed700; /* Chữ Vàng */
                        border: 2px solid #000;
                        font-weight: bold;
                        transition: all 0.2s;
                        text-transform: uppercase;
                    }
                    .btn-custom-ok:hover {
                        background-color: #fed700;
                        color: #000;
                    }
                    .btn-view-cart {
                        background-color: #fff;
                        color: #000;
                        border: 2px solid #000;
                        font-weight: bold;
                        text-transform: uppercase;
                    }
                </style>
            </head>
            <body class="bg-light">
                
                <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 10px;">
                      
                      <div class="modal-header modal-header-custom">
                        <h5 class="modal-title" id="statusModalLabel">
                            <i class="fa-solid fa-check-circle me-2"></i> THÀNH CÔNG
                        </h5>
                        <button type="button" class="btn-custom-close" data-bs-dismiss="modal" aria-label="Close">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                      </div>
                      
                      <div class="modal-body text-center py-5">
                        <i class="fa-solid fa-shopping-cart text-success mb-3" style="font-size: 3rem; color: #fed700 !important;"></i>
                        <p id="modalMessage" class="fw-bold fs-5 text-dark">Sản phẩm đã được thêm vào giỏ hàng!</p>
                      </div>
                      
                      <div class="modal-footer justify-content-center border-0 d-grid gap-2 d-md-flex">
                        <button type="button" class="btn btn-lg btn-custom-ok flex-fill" onclick="window.location.href='index.php'">
                            <i class="fa-solid fa-arrow-left"></i> Tiếp tục Mua sắm
                        </button>
                        <a href="checkout.php?type=cart" class="btn btn-lg btn-view-cart flex-fill">
                            <i class="fa-solid fa-shopping-cart"></i> Xem Giỏ hàng
                        </a>
                      </div>
                    </div>
                  </div>
                </div>

                <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
                <script>
                    // Khởi tạo và hiển thị Modal ngay khi trang tải xong
                    document.addEventListener('DOMContentLoaded', function() {
                        const modal = document.getElementById('statusModal');
                        
                        // Fix: Đảm bảo Modal được tạo instance
                        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                            const statusModal = new bootstrap.Modal(modal);
                            statusModal.show();
                            
                            // Chuyển hướng sau khi Modal đóng (nếu người dùng không tương tác)
                            setTimeout(function(){
                                if (modal.style.display !== 'none') {
                                    window.location.href = 'index.php';
                                }
                            }, 4000); // 4 giây
                        } else {
                             // Dự phòng alert cũ nếu Bootstrap chưa tải
                             alert('Đã thêm sản phẩm vào giỏ hàng!'); 
                             window.location.href = 'index.php';
                        }
                    });
                </script>
            </body>
            </html>
            <?php
            exit(); // Dừng chương trình sau khi hiển thị Modal
        } 
        elseif ($action == 'buynow') {
            // --- TRƯỜNG HỢP 2: MUA NGAY (Buy Now) ---
            $_SESSION['buy_now'] = [$id => $item_data]; 
            header("Location: checkout.php?type=buynow");
            exit();
        }
    } else {
        // Xử lý lỗi nếu ID sản phẩm không tồn tại
        header("Location: index.php?error=product_not_found");
        exit();
    }
}

// Xử lý xóa sản phẩm (GET request, từ trang checkout)
if (isset($_GET['remove_id'])) {
    $id = $_GET['remove_id'];
    $type = $_GET['type'] ?? 'cart';
    
    if ($type == 'buynow' && isset($_SESSION['buy_now'][$id])) {
        unset($_SESSION['buy_now'][$id]);
    } elseif ($type == 'cart' && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    }

    header("Location: checkout.php?type=" . $type);
    exit();
}
?>