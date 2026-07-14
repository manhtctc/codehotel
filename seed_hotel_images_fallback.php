<?php
/**
 * StayEase - Fallback Hotel Gallery Seeder
 * Populates hotel_images table with location-specific unique Unsplash galleries for hotels that don't have them.
 */

require_once 'config/database.php';

echo "=== Gán ảnh Gallery đẹp và riêng biệt cho toàn bộ khách sạn ===" . PHP_EOL . PHP_EOL;

// 1. Định nghĩa các pool ảnh chất lượng cao theo đặc trưng vùng miền/loại hình
$pools = [
    'sea' => [ // Phú Quốc, Vũng Tàu, Côn Đảo, Mũi Né, Nha Trang, Quy Nhơn
        'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1573843981267-be1999ff37cd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1439130490301-25e322d88054?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1559599238-308793637427?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1625244724120-1fd1d34d00f6?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1506929562872-bb421503ef21?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1519449556851-5720b33024e7?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1596178065887-1198b6148b2b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1544644181-1484b3fdfc62?q=80&w=800&auto=format&fit=crop',
    ],
    'bay' => [ // Vịnh Hạ Long
        'https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1573052905904-34ad8c27f0cc?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1544085311-11a028465b03?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1455587734955-081b22074882?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?q=80&w=800&auto=format&fit=crop',
    ],
    'mountain' => [ // Sapa, Đà Lạt, Ninh Bình
        'https://images.unsplash.com/photo-1526398977052-654221a252b1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1580977276076-ae4b8c219b8e?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1586611292717-f828b167408c?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1501426026826-31c667bdf23d?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1518005020951-eccb494ad742?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1506744038136-46273834b3fb?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1447752875215-b2761acb3c5d?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1472214222555-d404758b1c42?q=80&w=800&auto=format&fit=crop',
    ],
    'city' => [ // Hà Nội, Hồ Chí Minh, Đà Nẵng
        'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1564501049412-61c2a3083791?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1549294413-26f195200c16?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1560200353-ce0a76b1d438?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1495365200479-c4ed1d35e1aa?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-144201983204-c43cbd584d93?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1529290130-4ca3753253ae?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1568495248636-6432b97bd949?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop',
    ],
    'culture' => [ // Hội An, Huế
        'https://images.unsplash.com/photo-1583417319070-4a69db38a482?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1605538032432-a9f0c8d9baac?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1508009603885-50cf7c579365?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1569530593440-e41dc18e7dbf?q=80&w=800&auto=format&fit=crop',
    ]
];

// Hàm xác định loại pool cho từng location
function getPoolKey($locName) {
    $locName = mb_strtolower($locName, 'UTF-8');
    if (strpos($locName, 'hạ long') !== false) return 'bay';
    if (strpos($locName, 'sapa') !== false || strpos($locName, 'đà lạt') !== false || strpos($locName, 'ninh bình') !== false) return 'mountain';
    if (strpos($locName, 'hội an') !== false || strpos($locName, 'huế') !== false) return 'culture';
    if (strpos($locName, 'hà nội') !== false || strpos($locName, 'hồ chí minh') !== false || strpos($locName, 'đà nẵng') !== false) return 'city';
    return 'sea'; // Mặc định là biển (Phú Quốc, Nha Trang, Vũng Tàu, Côn Đảo, Quy Nhơn, Mũi Né...)
}

try {
    // 2. Tạo bảng hotel_images nếu chưa có
    $conn->exec("
        CREATE TABLE IF NOT EXISTS hotel_images (
            id INT AUTO_INCREMENT PRIMARY KEY,
            hotel_id INT NOT NULL,
            image_url VARCHAR(500) NOT NULL,
            sort_order INT DEFAULT 0,
            image_type VARCHAR(20) DEFAULT 'gallery',
            UNIQUE KEY uq_hotel_image (hotel_id, image_url(255)),
            FOREIGN KEY (hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
        )
    ");

    // 3. Lấy danh sách khách sạn
    $hotels = $conn->query("
        SELECT h.id, h.name, h.image_url, l.name AS location_name
        FROM hotels h
        JOIN locations l ON h.location_id = l.id
        ORDER BY h.id
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo "Phát hiện tổng cộng: " . count($hotels) . " khách sạn." . PHP_EOL;

    $seededCount = 0;
    $mainImgFixedCount = 0;

    foreach ($hotels as $hotel) {
        $hotelId = $hotel['id'];
        
        // Kiểm tra xem khách sạn đã có gallery chưa
        $stmtCheck = $conn->prepare("SELECT COUNT(*) FROM hotel_images WHERE hotel_id = ?");
        $stmtCheck->execute([$hotelId]);
        $hasGallery = $stmtCheck->fetchColumn() > 0;
        
        $poolKey = getPoolKey($hotel['location_name']);
        $pool = $pools[$poolKey];
        $poolSize = count($pool);

        // Sinh 8 ảnh gallery riêng biệt dùng offset xoay vòng theo ID khách sạn
        $galleryImages = [];
        $offset = ($hotelId * 3) % $poolSize;
        
        for ($i = 0; $i < 8; $i++) {
            $imgIdx = ($offset + $i) % $poolSize;
            $galleryImages[] = $pool[$imgIdx];
        }

        // Nếu chưa có gallery, thêm mới
        if (!$hasGallery) {
            $stmtInsert = $conn->prepare("INSERT INTO hotel_images (hotel_id, image_url, sort_order) VALUES (?, ?, ?)");
            foreach ($galleryImages as $sortOrder => $imgUrl) {
                try {
                    $stmtInsert->execute([$hotelId, $imgUrl, $sortOrder]);
                } catch (PDOException $e) {
                    // Bỏ qua nếu trùng UNIQUE
                }
            }
            $seededCount++;
        }

        // Cập nhật ảnh chính của khách sạn nếu là rỗng hoặc unsplash/placeholder cũ
        $currentMainImg = $hotel['image_url'];
        if (empty($currentMainImg) || strpos($currentMainImg, 'unsplash.com') !== false || strpos($currentMainImg, 'placeholder') !== false) {
            // Lấy ảnh đầu tiên của gallery làm ảnh chính
            $newMainImg = $galleryImages[0];
            $stmtUpdateMain = $conn->prepare("UPDATE hotels SET image_url = ? WHERE id = ?");
            $stmtUpdateMain->execute([$newMainImg, $hotelId]);
            $mainImgFixedCount++;
        }
    }

    echo PHP_EOL . "=== KẾT QUẢ SEEDING ===" . PHP_EOL;
    echo "✔ Đã tạo gallery ảnh thành công cho: $seededCount khách sạn." . PHP_EOL;
    echo "✔ Đã chuẩn hóa/cập nhật ảnh chính cho: $mainImgFixedCount khách sạn." . PHP_EOL;
    echo "✔ Hoàn tất 100%! Toàn bộ dữ liệu ảnh khách sạn đã được chuẩn hóa." . PHP_EOL;

} catch (PDOException $e) {
    echo "Lỗi: " . $e->getMessage() . PHP_EOL;
}
