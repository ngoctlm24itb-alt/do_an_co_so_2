<?php
// Thiết lập header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 

// 1. CẤU HÌNH DATABASE
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "laptop_store"; // THAY TÊN DATABASE CỦA BẠN
$port = 3307; // THAY PORT CỦA BẠN

$conn = new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Lỗi kết nối database: ' . $conn->connect_error]);
    exit();
}

// 2. TRUY VẤN DỮ LIỆU SẢN PHẨM MỚI NHẤT
$query = "SELECT id, name, price, description, image FROM products ORDER BY id DESC LIMIT 3"; 
$result = $conn->query($query);
$products = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => $row['id'],
            'product_name' => $row['name'],
            'description' => $row['description'],
            'price' => $row['price'],
            'image' => $row['image']
        ];
    }
}

// 3. TRẢ VỀ KẾT QUẢ JSON
echo json_encode([
    'status' => 'success', 
    'data' => $products
]);

$conn->close();
?>