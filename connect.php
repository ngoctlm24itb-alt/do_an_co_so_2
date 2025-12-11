<?php
// BẮT BUỘC đặt múi giờ ở đây để ảnh hưởng đến tất cả các file include nó
date_default_timezone_set('Asia/Ho_Chi_Minh'); 

$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "laptop_store";
$port = 3307; 

// Tạo kết nối 
$conn = new mysqli($servername, $username, $password, $dbname, $port);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// KHUYẾN NGHỊ: Đặt múi giờ cho kết nối MySQL để đảm bảo TIMESTAMP/DATETIME chính xác hơn
// $conn->query("SET time_zone = '+7:00'"); // Có thể thêm dòng này nếu vẫn bị sai giờ

// Nếu chạy đến đây nghĩa là thành công.
?>