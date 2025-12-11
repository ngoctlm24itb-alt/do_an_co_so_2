<?php
session_start();

// QUAN TRỌNG: Chỉ xóa phiên làm việc của Admin
// Dùng unset() thay vì session_destroy() để không ảnh hưởng đến khách hàng
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['is_admin']);

// Sau khi thoát, quay về trang đăng nhập Admin
header("Location: admin_login.php");
exit();
?>