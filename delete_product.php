<?php
session_start();


if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

// 2. Code xử lý xóa cũ (giữ nguyên)
include 'connect.php';
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // (Nâng cao: Nên xóa cả ảnh trong thư mục uploads để đỡ rác máy)
    // Lấy tên ảnh trước khi xóa
    $sql_get_img = "SELECT image FROM products WHERE id=$id";
    $result = $conn->query($sql_get_img);
    if ($row = $result->fetch_assoc()) {
        $file_path = "uploads/" . $row['image'];
        if (file_exists($file_path)) {
            unlink($file_path); // Xóa file ảnh vật lý
        }
    }

    // Xóa dữ liệu trong DB
    $sql = "DELETE FROM products WHERE id=$id";
    $conn->query($sql);
}

// 3. Xóa xong quay lại trang quản lý
header("Location: admin.php");
?>