<?php 
// =========================================================================
// PHẦN 1: DỮ LIỆU CỬA HÀNG (PHP)
// =========================================================================
$stores = [
    [
        'name' => 'Chi Nhánh 1: Trụ sở laptop Mỹ Ngọc',
        'address' => '219 Nguyễn Văn Linh, Đà Nẵng',
        'phone' => '0911 645 414',
        'lat' => 16.05928, // Vĩ độ
        'lng' => 108.21043  // Kinh độ
    ],
    [
        'name' => 'Chi Nhánh 2: Quận CẨM LỆ',
        'address' => '135 Ông Ích Đường, Đà Nẵng',
        'phone' => '0777 789 771',
        'lat' => 16.01777, // Tọa độ 135 Ông Ích Đường
        'lng' => 108.20455
    ],
    [
        'name' => 'Vị trí hiện tại của bạn (Ví dụ)', // Vị trí giả lập 470 Trần Đại Nghĩa
        'address' => '470 Trần Đại Nghĩa, Đà Nẵng',
        'phone' => 'Bạn đang ở đây!',
        'lat' => 15.9782, 
        'lng' => 108.2558,
        'is_user' => true // Đánh dấu là vị trí người dùng
    ]
];
$store_count = count($stores) - 1; // Số lượng cửa hàng thực tế
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📍 Hệ Thống Cửa Hàng </title>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* CSS NỀN VÀ KHUNG CHUNG */
        body { background-color: #f8f9fa; }
        .container { max-width: 1200px; }

        /* TIÊU ĐỀ ĐÃ THU NHỎ */
        .page-header {
            font-size: 2.2rem; 
            font-weight: 900;
            background: linear-gradient(90deg, #d0021b 0%, #ff4d4d 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            color: #d0021b;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
            padding-bottom: 10px;
        }
        .page-subtitle {
            color: #5a6270;
            font-size: 1.1rem;
        }
        
        /* KHU VỰC MAP */
        #map {
            height: 480px; /* ĐÃ TĂNG KÍCH THƯỚC CHIỀU DÀI */
            width: 100%; 
            border-radius: 20px;
            margin-bottom: 50px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.25);
            border: 6px solid #e9ecef;
            overflow: hidden;
        }
        
        /* STICKY MAP */
        @media (min-width: 992px) {
            .map-wrapper {
                position: sticky;
                top: 20px;
                height: auto; 
                padding-top: 50px;
            }
            #map {
                height: 480px; /* Giữ nguyên chiều cao đã điều chỉnh */
            }
        }
        
        /* THẺ TÓM TẮT THỐNG KÊ (ĐÃ CĂN CHỈNH CHIỀU DÀI & FONT) */
        .summary-card {
            background-color: #343a40;
            color: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            margin-left: auto;
            margin-right: auto;
            font-family: 'Arial Black', sans-serif; /* ĐÃ ĐỔI FONT */
            font-size: 1.1rem; 
        }
        .summary-card .count {
            font-size: 2.5rem;
            font-weight: 900;
            color: #ffc107;
        }

        /* THẺ CHI NHÁNH V3 */
        .store-card-v2 {
            border: none;
            border-radius: 15px;
            background-color: white;
            box-shadow: 0 6px 18px rgba(0,0,0,0.1);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            border-top: 5px solid #007bff;
        }
        .store-card-v2:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.25);
            border-top: 5px solid #d0021b;
        }

        .store-title {
            color: #d0021b;
            font-weight: 800;
            font-size: 1.3rem;
            border-bottom: 2px solid #f8f9fa;
            padding-bottom: 8px;
        }
        
        .store-info-line {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
        }
        .store-icon-v2 {
            color: #007bff;
            width: 25px;
            text-align: center;
            font-size: 1.2rem;
        }

        /* Nút chỉ đường */
        .btn-directions {
            background-color: #007bff;
            border: none;
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: bold;
            transition: background-color 0.2s;
            box-shadow: 0 4px 10px rgba(0, 123, 255, 0.5);
        }
        .btn-directions:hover {
            background-color: #d0021b;
            box-shadow: 0 4px 10px rgba(208, 2, 27, 0.5);
        }
        
    </style>
</head>
<body>

<div class="container my-5">
    <h2 class="text-center page-header">
        <i class="fas fa-satellite-dish me-3"></i> TÌM KIẾM CHI NHÁNH & HỖ TRỢ
    </h2>
    <p class="text-center page-subtitle mb-5">
        Xác định vị trí hiện tại của bạn và xem lộ trình nhanh nhất đến các cửa hàng!
    </p>
    
   
    <div class="row">
        <div class="col-lg-7 d-none d-lg-block">
            <div class="map-wrapper">
                <div class="alert alert-info fw-bold d-flex align-items-center justify-content-center mx-auto mb-3" id="user-location-info" style="max-width: 500px; border-radius: 8px;">
                    <i class="fas fa-spinner fa-spin me-2"></i> Đang cố gắng xác định vị trí của bạn...
                </div>
                <div id="map"></div>
            </div>
        </div>

        <div class="col-lg-5">
            <h3 class="mb-4 fw-bold text-dark border-bottom pb-2">Danh sách Chi nhánh</h3>
            <div class="row g-4">
                <?php foreach ($stores as $store): 
                    if (isset($store['is_user'])) continue;
                ?>
                <div class="col-12">
                    <div class="card store-card-v2 h-100 p-3">
                        <div class="card-body">
                            <h5 class="store-title mb-3"><?php echo $store['name']; ?></h5>
                            <p class="card-text">
                                <span class="store-info-line">
                                    <i class="fas fa-map-marker-alt store-icon-v2 me-3"></i> 
                                    Địa chỉ: <?php echo $store['address']; ?>
                                </span>
                                <span class="store-info-line">
                                    <i class="fas fa-phone store-icon-v2 me-3"></i> 
                                    Điện thoại: <?php echo $store['phone']; ?>
                                </span>
                                <span class="store-info-line">
                                    <i class="fas fa-clock store-icon-v2 me-3"></i> 
                                    Giờ mở cửa: 8:00 - 21:00 (Hàng ngày)
                                </span>
                            </p>
                            
                            <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($store['address']); ?>" target="_blank" class="btn btn-directions mt-3 text-white">
                                <i class="fas fa-route me-1"></i> BẮT ĐẦU CHỈ ĐƯỜNG
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // =========================================================================
    // FIX LỖI ICON VÀ TÙY CHỈNH MÀU SẮC
    // =========================================================================
    delete L.Icon.Default.prototype._getIconUrl;
    L.Icon.Default.mergeOptions({
        iconRetinaUrl: 'https://unpkg.com/leaflet/dist/images/marker-icon-2x.png',
        iconUrl: 'https://unpkg.com/leaflet/dist/images/marker-icon.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
    });

    // === ĐỊNH NGHĨA ICON CỬA HÀNG (Màu Đỏ) ===
    const RedIcon = new L.Icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    // === ĐỊNH NGHĨA ICON NGƯỜI DÙNG (Màu Xanh Lá cây) ===
    const GreenIcon = new L.Icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });


    // Lấy dữ liệu cửa hàng từ PHP
    const ALL_LOCATIONS = <?php echo json_encode($stores); ?>;
    const STORES = ALL_LOCATIONS.filter(loc => !loc.is_user);
    const USER_LOCATION = ALL_LOCATIONS.find(loc => loc.is_user);
    
    const CENTER_LAT = USER_LOCATION ? USER_LOCATION.lat : 16.0544; 
    const CENTER_LNG = USER_LOCATION ? USER_LOCATION.lng : 108.2022;

    const map = L.map('map').setView([CENTER_LAT, CENTER_LNG], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // 3. Đánh dấu vị trí các Cửa hàng (Stores) - Dùng RedIcon
    STORES.forEach(store => {
        L.marker([store.lat, store.lng], {icon: RedIcon}) 
            .addTo(map)
            .bindPopup(`<b>${store.name}</b><br>${store.address}<br>ĐT: ${store.phone}`)
            .on('click', function (e) {
                map.setView(e.latlng, 15);
            });
    });

    
    // 5. Lấy vị trí thực tế của người dùng bằng Geolocation API
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            const currentLat = position.coords.latitude;
            const currentLng = position.coords.longitude;
            const currentLatLng = [currentLat, currentLng];

            map.setView(currentLatLng, 15);

            // Sử dụng GreenIcon cho vị trí thực tế
            L.marker(currentLatLng, {icon: GreenIcon}).addTo(map)
                .bindPopup("<b>Vị trí hiện tại của bạn</b>").openPopup();
            
            const infoDiv = document.getElementById('user-location-info');
            infoDiv.className = 'alert alert-success fw-bold d-flex align-items-center justify-content-center mx-auto mb-4';
            infoDiv.innerHTML = `<i class="fas fa-check-circle me-2"></i> Đã xác định vị trí thực tế của bạn.`;
            
        }, function(error) {
            console.warn(`Lỗi định vị: ${error.message}`);
            
            const infoDiv = document.getElementById('user-location-info');
            infoDiv.className = 'alert alert-warning fw-bold d-flex align-items-center justify-content-center mx-auto mb-4';
            infoDiv.innerHTML = `<i class="fas fa-exclamation-triangle me-2"></i> Vui lòng cho phép định vị để xem vị trí hiện tại.`;
        });
    }

</script>

</body>
</html>