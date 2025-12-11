<?php
session_start();

// Bảo mật Admin: Chỉ cho phép Admin truy cập
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}

include 'connect.php';

// Lấy thông tin sản phẩm cũ để hiển thị lên form
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "SELECT * FROM products WHERE id=$id";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
    } else {
        echo "<script>alert('Sản phẩm không tồn tại!'); window.location.href='admin.php';</script>";
        exit();
    }
} else {
    header("Location: admin.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Sửa Sản Phẩm - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f8; font-family: 'Segoe UI', sans-serif; }
        
        /* Card chứa form */
        .form-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            overflow: hidden;
            border: none;
        }
        
        .card-header-custom {
            background-color: #000; /* Màu đen để phân biệt với trang Thêm */
            padding: 20px;
            font-weight: bold;
            color: #fed700; /* Chữ vàng */
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .form-label { font-weight: 600; color: #555; font-size: 14px; }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 10px 15px;
            border: 1px solid #e0e0e0;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #fed700;
            box-shadow: 0 0 0 0.2rem rgba(254, 215, 0, 0.25);
        }
        
        .btn-update {
            background-color: #fed700;
            color: #000;
            font-weight: bold;
            padding: 12px 30px;
            border-radius: 8px;
            border: none;
            transition: 0.3s;
        }
        .btn-update:hover { background-color: #e6c200; transform: translateY(-2px); }
        
        .current-img-box {
            text-align: center;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 8px;
            border: 1px dashed #ccc;
            margin-bottom: 10px;
        }
        .current-img-box img {
            max-height: 150px;
            object-fit: contain;
        }
    </style>
</head>
<body>

    <!-- Navbar nhỏ -->
    <nav class="navbar navbar-dark bg-dark mb-4 shadow-sm">
        <div class="container">
            <a href="admin.php" class="navbar-brand text-warning fw-bold">
                <i class="fa-solid fa-arrow-left me-2"></i> Về Dashboard
            </a>
            <span class="text-white">CẬP NHẬT SẢN PHẨM</span>
        </div>
    </nav>

    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card form-card">
                    <div class="card-header-custom text-center">
                        <i class="fa-solid fa-pen-to-square me-2"></i> Chỉnh sửa: <?php echo $row['name']; ?>
                    </div>
                    
                    <div class="card-body p-4">
                        <!-- Form gửi dữ liệu về chính trang này -->
                        <form action="" method="POST" enctype="multipart/form-data">
                            
                            <div class="row">
                                <!-- CỘT TRÁI: THÔNG TIN CHÍNH -->
                                <div class="col-md-8 border-end pe-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Tên Laptop</label>
                                        <input type="text" name="name" class="form-control" value="<?php echo $row['name']; ?>" required>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Hãng sản xuất</label>
                                            <select name="brand" class="form-select">
                                                <option value="<?php echo $row['brand']; ?>" selected hidden><?php echo $row['brand']; ?> (Hiện tại)</option>
                                                <option value="Asus">Asus</option>
                                                <option value="Dell">Dell</option>
                                                <option value="Acer">Acer</option>
                                                <option value="Lenovo">Lenovo</option>
                                                <option value="Macbook">Macbook</option>
                                                <option value="HP">HP</option>
                                                <option value="MSI">MSI</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Dòng máy</label>
                                            <select name="category" class="form-select">
                                                <option value="<?php echo $row['category']; ?>" selected hidden><?php echo $row['category']; ?> (Hiện tại)</option>
                                                <option value="Gaming">Gaming</option>
                                                <option value="Văn phòng">Văn phòng</option>
                                                <option value="Cao cấp">Cao cấp</option>
                                                <option value="Workstation">Máy trạm</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Giá bán (VNĐ)</label>
                                        <div class="input-group">
                                            <input type="number" name="price" class="form-control" value="<?php echo $row['price']; ?>" required>
                                            <span class="input-group-text bg-light">đ</span>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Mô tả chi tiết</label>
                                        <textarea name="description" class="form-control" rows="5"><?php echo $row['description']; ?></textarea>
                                    </div>
                                </div>

                                <!-- CỘT PHẢI: ẢNH ĐẠI DIỆN -->
                                <div class="col-md-4 ps-md-4 d-flex flex-column">
                                    <label class="form-label">Hình ảnh hiện tại</label>
                                    <div class="current-img-box">
                                        <img src="uploads/<?php echo $row['image']; ?>" alt="Ảnh cũ" class="img-fluid">
                                    </div>
                                    
                                    <div class="mt-3 p-3 bg-light rounded border">
                                        <label class="form-label small text-muted mb-2"><i class="fa-solid fa-upload"></i> Tải ảnh mới (Nếu muốn thay đổi)</label>
                                        <input type="file" name="image" class="form-control form-control-sm">
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                <a href="admin.php" class="btn btn-outline-secondary border-0"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
                                <button type="submit" name="update" class="btn btn-update shadow-sm">
                                    <i class="fa-solid fa-check me-2"></i> LƯU THAY ĐỔI
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
    // --- XỬ LÝ LOGIC PHP CẬP NHẬT ---
    if (isset($_POST['update'])) {
        $name = $_POST['name'];
        $price = $_POST['price'];
        $brand = $_POST['brand'];
        $category = $_POST['category'];
        $desc = $_POST['description'];
        
        // Kiểm tra nếu người dùng có chọn ảnh mới
        if ($_FILES['image']['name']) {
            // Có chọn ảnh mới -> Upload ảnh mới và cập nhật cột 'image'
            $image = $_FILES['image']['name'];
            $target = "uploads/" . basename($image);
            move_uploaded_file($_FILES['image']['tmp_name'], $target);
            
            $sql_update = "UPDATE products SET name='$name', price='$price', brand='$brand', category='$category', description='$desc', image='$image' WHERE id=$id";
        } else {
            // Không chọn ảnh mới -> Giữ nguyên ảnh cũ (không update cột 'image')
            $sql_update = "UPDATE products SET name='$name', price='$price', brand='$brand', category='$category', description='$desc' WHERE id=$id";
        }
        
        if ($conn->query($sql_update) === TRUE) {
            echo "<script>alert('Đã cập nhật sản phẩm thành công!'); window.location.href='admin.php';</script>";
        } else {
            echo "<div class='alert alert-danger text-center mt-3 mx-5'>Lỗi: " . $conn->error . "</div>";
        }
    }
    ?>

</body>
</html>