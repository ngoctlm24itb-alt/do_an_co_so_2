<?php
session_start();
include 'connect.php';

if (isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];

    // 1. Lấy chi tiết các món trong đơn hàng cũ
    // Cần lấy cả ảnh (image) từ bảng products để hiển thị trong giỏ
    $sql = "SELECT d.product_id, d.product_name, d.price, d.quantity, p.image 
            FROM order_details d
            LEFT JOIN products p ON d.product_id = p.id
            WHERE d.order_id = $order_id";
    
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // 2. Nếu chưa có giỏ hàng thì tạo mới
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        // 3. Duyệt qua từng món và thêm vào Session Cart
        while ($row = $result->fetch_assoc()) {
            $id = $row['product_id'];
            
            // Nếu sản phẩm đã có trong giỏ -> Cộng dồn số lượng
            if (isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id]['qty'] += $row['quantity'];
            } else {
                // Nếu chưa có -> Thêm mới
                $_SESSION['cart'][$id] = [
                    'name' => $row['product_name'],
                    'price' => $row['price'],
                    'image' => $row['image'], // Ảnh lấy từ bảng products
                    'qty' => $row['quantity']
                ];
            }
        }
        
        // 4. Chuyển hướng đến trang thanh toán
        echo "<script>
                alert('Đã thêm các món từ đơn cũ vào giỏ hàng!'); 
                window.location.href='checkout.php';
              </script>";
    } else {
        echo "<script>alert('Đơn hàng không tồn tại hoặc lỗi dữ liệu.'); window.history.back();</script>";
    }
} else {
    header("Location: index.php");
}
?>