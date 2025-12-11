<?php
session_start();
include 'connect.php'; // Kết nối database

// ----------------------------------------------------
// KIỂM TRA QUYỀN ADMIN (BẮT BUỘC)
// ----------------------------------------------------
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// ----------------------------------------------------
// LOGIC XỬ LÝ FORM SUBMIT
// ----------------------------------------------------
$message = "Truy cập không hợp lệ.";
$alert_type = "error";
$redirect_url = "admin.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Lấy dữ liệu và làm sạch
    $name = $conn->real_escape_string($_POST['name']);
    $price = (float)$_POST['price'];
    $description = $conn->real_escape_string($_POST['description']);
    $brand = $conn->real_escape_string($_POST['brand']);
    $category = $conn->real_escape_string($_POST['category']);
    
    // Giả sử các input khác như quantity cũng có:
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0; 
    
    $image_name = '';

    // 2. Xử lý Upload ảnh
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        $target_name = time() . "_" . basename($_FILES['image']['name']);
        $target_file = $target_dir . $target_name;
        $image_name = $target_name;
        
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $message = "Lỗi khi upload file ảnh. Vui lòng kiểm tra quyền thư mục 'uploads'.";
            $alert_type = "error";
            goto output_modal;
        }
    } else {
         $image_name = 'default.jpg'; // Dùng ảnh mặc định nếu không upload
    }


    // 3. Lưu vào Database
    $sql = "INSERT INTO products (name, brand, category, price, quantity, image, description) 
            VALUES ('$name', '$brand', '$category', '$price', '$quantity', '$image_name', '$description')";

    if ($conn->query($sql) === TRUE) {
        $message = "Thêm sản phẩm thành công!";
        $alert_type = "success";
    } else {
        $message = "Lỗi Database: " . $conn->error;
        $alert_type = "error";
    }
}

// ----------------------------------------------------
// ĐỊNH NGHĨA PHẦN HIỂN THỊ MODAL & CHUYỂN HƯỚNG
// ----------------------------------------------------
output_modal:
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
            border-bottom: 2px solid #000;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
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
            background-color: #333;
            color: #fff;
        }
        .icon-lg { font-size: 3rem; }
    </style>
</head>
<body class="bg-light">
    
    <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 10px;">
          
          <div class="modal-header modal-header-custom">
            <h5 class="modal-title" id="statusModalLabel">
                <i class="fa-solid fa-bell me-2"></i> Thông báo quản trị
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          
          <div class="modal-body text-center py-5">
            <i class="fa-solid <?php echo ($alert_type == 'success' ? 'fa-check-circle text-success' : 'fa-triangle-exclamation text-danger'); ?> mb-3 icon-lg"></i>
            <p id="modalMessage" class="fw-bold fs-5 text-dark"><?php echo htmlspecialchars($message); ?></p>
          </div>
          
          <div class="modal-footer justify-content-center border-0">
            <button type="button" class="btn btn-lg btn-custom-ok" data-bs-dismiss="modal">
                <i class="fa-solid fa-check"></i> HOÀN TẤT
            </button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Khởi tạo và hiển thị Modal ngay khi trang tải xong
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('statusModal');
            
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const statusModal = new bootstrap.Modal(modal);
                statusModal.show();
                
                // Chuyển hướng sau khi Modal đóng (hoặc sau khi đóng)
                modal.addEventListener('hidden.bs.modal', function () {
                    window.location.href = '<?php echo $redirect_url; ?>'; // Chuyển hướng về admin.php
                });
                
                // Dự phòng tự động chuyển hướng sau 2.5 giây
                setTimeout(function(){
                    window.location.href = '<?php echo $redirect_url; ?>';
                }, 2500); 
            } else {
                 // Dự phòng alert cũ nếu JS không load (Không nên xảy ra)
                 alert('<?php echo htmlspecialchars($message); ?>'); 
                 window.location.href = '<?php echo $redirect_url; ?>';
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>