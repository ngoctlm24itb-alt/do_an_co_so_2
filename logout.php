<?php
session_start(); // Bắt đầu phiên để tìm xem ai đang đăng nhập
session_destroy(); // Xóa sạch phiên làm việc (Đăng xuất)

// QUAN TRỌNG: Chuyển hướng về trang Giới thiệu (intro.php)
header("Location: intro.php"); 
exit();
?>