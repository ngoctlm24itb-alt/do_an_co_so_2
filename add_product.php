<?php
session_start();

// Bảo mật Admin
if (!isset($_SESSION['is_admin'])) {
    header("Location: admin_login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <title>Thêm Sản Phẩm Mới</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f6f8; font-family: 'Segoe UI', sans-serif; }
        .form-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            overflow: hidden;
            border: none;
        }
        .card-header-custom {
            background-color: #fed700;
            padding: 20px;
            font-weight: bold;
            color: #000;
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
        .btn-save {
            background-color: #000;
            color: #fed700;
            font-weight: bold;
            padding: 12px 30px;
            border-radius: 8px;
            border: none;
            transition: 0.3s;
        }
        .btn-save:hover { background-color: #333; color: #fff; }
    </style>
</head>
<body>

    <!-- Navbar nhỏ -->
    <nav class="navbar navbar-dark bg-dark mb-4 shadow-sm">
        <div class="container">
            <a href="admin.php" class="navbar-brand text-warning fw-bold">
                <i class="fa-solid fa-arrow-left me-2"></i> Về Dashboard
            </a>
            <span class="text-white">THÊM SẢN PHẨM</span>
        </div>
    </nav>

    <div class="container pb-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card form-card">
                    <div class="card-header-custom text-center">
                        <i class="fa-solid fa-box-open me-2"></i> Nhập thông tin sản phẩm mới
                    </div>
                    <div class="card-body p-4">
                        <form action="save_product.php" method="POST" enctype="multipart/form-data">
                            
                            <div class="mb-4">
                                <label class="form-label">Tên Laptop (*)</label>
                                <input type="text" name="name" class="form-control" required placeholder="Ví dụ: Macbook Air M1 2020...">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Hãng sản xuất (*)</label>
                                    <select name="brand" class="form-select" required>
                                        <option value="">-- Chọn hãng --</option>
                                        <option value="Asus">Asus</option>
                                        <option value="Dell">Dell</option>
                                        <option value="Acer">Acer</option>
                                        <option value="Lenovo">Lenovo</option>
                                        <option value="Macbook">Macbook</option>
                                        <option value="HP">HP</option>
                                        <option value="MSI">MSI</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Dòng máy (*)</label>
                                    <select name="category" class="form-select" required>
                                        <option value="">-- Chọn phân loại --</option>
                                        <option value="Gaming">Gaming - Đồ họa</option>
                                        <option value="Văn phòng">Văn phòng - Học tập</option>
                                        <option value="Cao cấp">Mỏng nhẹ - Cao cấp</option>
                                        <option value="Workstation">Máy trạm</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Giá bán (VNĐ) (*)</label>
                                    <div class="input-group">
                                        <input type="number" name="price" class="form-control" required placeholder="Nhập số tiền...">
                                        <span class="input-group-text bg-light">đ</span>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label class="form-label">Hình ảnh đại diện (*)</label>
                                    <input type="file" name="image" class="form-control" required>
                                    <div class="form-text small">Nên chọn ảnh tỉ lệ 4:3 hoặc vuông, đuôi .jpg, .png</div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Mô tả chi tiết</label>
                                <textarea name="description" class="form-control" rows="5" placeholder="Cấu hình chi tiết: CPU, RAM, SSD..."></textarea>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <a href="admin.php" class="text-decoration-none text-secondary"><i class="fa-solid fa-xmark me-1"></i> Hủy bỏ</a>
                                <button type="submit" class="btn btn-save shadow">
                                    <i class="fa-solid fa-floppy-disk me-2"></i> LƯU SẢN PHẨM
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>