<?php
/**
 * StayEase - FIX ROOM IMAGES FINAL
 * Gán ảnh riêng biệt cho từng phòng trong mỗi khách sạn
 * Đảm bảo KHÔNG trùng lặp ảnh giữa các phòng trong cùng 1 khách sạn
 */

require_once 'config/database.php';

echo "<html><head><meta charset='utf-8'><title>Fix Room Images</title></head><body style='font-family: sans-serif; max-width: 900px; margin: 40px auto; padding: 20px; background: #1a1a2e; color: #eee;'>";
echo "<h1 style='color: #c9a96e;'>🔧 Fix Room Images - Gán ảnh chuẩn cho từng phòng</h1>";
echo "<hr style='border-color: #333;'>";

// ================================================================
// BỘ ẢNH PHÒNG KHÁCH SẠN - ĐA DẠNG, KHÔNG TRÙNG LẶP
// Phân loại theo LOẠI PHÒNG để ảnh phù hợp với tên phòng
// ================================================================

// Ảnh phòng Standard/Tiêu chuẩn (phòng đơn giản, sạch sẽ)
$standardImages = [
    'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1566665797739-1674de7a421a?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1512918728675-ed5a9ecdebfd?q=80&w=800&auto=format&fit=crop',
];

// Ảnh phòng Superior/Giường đôi (phòng rộng hơn, giường đôi)
$superiorImages = [
    'https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1591088398332-8a7791972843?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1595576508898-0ad5c879a061?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1560185893-a55cbc8c57e8?q=80&w=800&auto=format&fit=crop',
];

// Ảnh phòng Deluxe/Cao cấp (nội thất sang trọng)
$deluxeImages = [
    'https://images.unsplash.com/photo-1611892440504-42a792e24d32?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1590073242678-70ee3fc28f8e?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1564501049412-61c2a3083791?q=80&w=800&auto=format&fit=crop',
];

// Ảnh phòng Suite (phòng lớn, có phòng khách riêng)
$suiteImages = [
    'https://images.unsplash.com/photo-1540518614846-7eded433c457?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1560448204-603b3fc33ddc?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1585412727339-54e4bae3bbf9?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1600210491892-03d54c0aaf87?q=80&w=800&auto=format&fit=crop',
];

// Ảnh phòng Gia đình / Family (rộng rãi, 2 giường)
$familyImages = [
    'https://images.unsplash.com/photo-1594741158704-5a784b8e59fb?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1602002418082-a4443e081dd1?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1533104816931-20fa691ff6ca?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1568084680786-a84f91d1153c?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1551918120-9739cb430c6d?q=80&w=800&auto=format&fit=crop',
];

// Ảnh phòng Presidential / Villa / Biệt thự (cực sang trọng)
$villaImages = [
    'https://images.unsplash.com/photo-1582610116397-edb318620f90?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1522798514-97ceb8c4f1c8?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1606402179428-a57976d71fa4?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1445019980597-93fa8acb246c?q=80&w=800&auto=format&fit=crop',
];

/**
 * Phân loại phòng dựa trên tên
 */
function getRoomType($name) {
    $name = mb_strtolower($name, 'UTF-8');
    
    if (strpos($name, 'president') !== false || strpos($name, 'villa') !== false || strpos($name, 'biệt thự') !== false || strpos($name, 'penthouse') !== false) {
        return 'villa';
    }
    if (strpos($name, 'suite') !== false || strpos($name, 'studio') !== false) {
        return 'suite';
    }
    if (strpos($name, 'family') !== false || strpos($name, 'gia đình') !== false) {
        return 'family';
    }
    if (strpos($name, 'deluxe') !== false || strpos($name, 'cao cấp') !== false || strpos($name, 'premium') !== false || strpos($name, 'luxury') !== false || strpos($name, 'executive') !== false) {
        return 'deluxe';
    }
    if (strpos($name, 'superior') !== false || strpos($name, 'giường đôi') !== false || strpos($name, 'double') !== false || strpos($name, 'twin') !== false || strpos($name, 'king') !== false || strpos($name, 'queen') !== false) {
        return 'superior';
    }
    return 'standard';
}

try {
    // Lấy tất cả khách sạn kèm giá cơ bản
    $hotels = $conn->query("SELECT id, name, price FROM hotels ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    
    $totalFixed = 0;
    $totalRooms = 0;
    
    foreach ($hotels as $hotel) {
        // Lấy danh sách phòng của khách sạn này
        $stmt = $conn->prepare("SELECT id, name, image_url FROM rooms WHERE hotel_id = ? ORDER BY price ASC");
        $stmt->execute([$hotel['id']]);
        $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($rooms)) {
            // Generate standard room templates for this hotel
            $basePrice = floatval($hotel['price']);
            if ($basePrice <= 0) {
                $basePrice = 100.00; // default base price
            }
            
            $defaultRooms = [
                [
                    'name' => 'Phòng Tiêu Chuẩn (Standard Room)',
                    'price' => $basePrice,
                    'capacity' => 2,
                    'bed_type' => '1 Giường đôi lớn'
                ],
                [
                    'name' => 'Phòng Superior Giường Đôi (Superior Double)',
                    'price' => $basePrice * 1.25,
                    'capacity' => 2,
                    'bed_type' => '1 Giường đôi cực lớn'
                ],
                [
                    'name' => 'Phòng Deluxe Ban Công (Deluxe Room)',
                    'price' => $basePrice * 1.5,
                    'capacity' => 2,
                    'bed_type' => '1 Giường King-size hoặc 2 Giường đơn'
                ],
                [
                    'name' => 'Phòng Suite Gia Đình (Family Suite)',
                    'price' => $basePrice * 2.0,
                    'capacity' => 4,
                    'bed_type' => '2 Giường đôi lớn'
                ],
                [
                    'name' => 'Biệt Thự Hướng Biển / Sân Vườn (Luxury Villa)',
                    'price' => $basePrice * 3.0,
                    'capacity' => 6,
                    'bed_type' => '3 Giường King-size lớn'
                ]
            ];
            
            foreach ($defaultRooms as $dr) {
                $ins = $conn->prepare("INSERT INTO rooms (hotel_id, name, price, capacity, bed_type) VALUES (?, ?, ?, ?, ?)");
                $ins->execute([$hotel['id'], $dr['name'], $dr['price'], $dr['capacity'], $dr['bed_type']]);
            }
            
            // Re-fetch rooms after generation
            $stmt->execute([$hotel['id']]);
            $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo "<div style='margin: 15px 0; padding: 15px; border: 1px solid #333; border-radius: 8px; background: #222;'>";
        echo "<h3 style='color: #c9a96e; margin: 0 0 10px;'>🏨 " . htmlspecialchars($hotel['name']) . " (" . count($rooms) . " phòng)</h3>";
        
        // Track ảnh đã dùng trong khách sạn này để tránh trùng lặp
        $usedImages = [];
        
        foreach ($rooms as $index => $room) {
            $roomType = getRoomType($room['name']);
            
            // Chọn pool ảnh phù hợp với loại phòng
            switch ($roomType) {
                case 'villa':     $pool = $villaImages; break;
                case 'suite':     $pool = $suiteImages; break;
                case 'family':    $pool = $familyImages; break;
                case 'deluxe':    $pool = $deluxeImages; break;
                case 'superior':  $pool = $superiorImages; break;
                default:          $pool = $standardImages; break;
            }
            
            // Tìm ảnh chưa bị dùng trong khách sạn này
            $selectedImg = null;
            foreach ($pool as $img) {
                if (!in_array($img, $usedImages)) {
                    $selectedImg = $img;
                    break;
                }
            }
            
            // Nếu tất cả ảnh trong pool đã dùng hết, dùng ảnh từ pool khác
            if ($selectedImg === null) {
                $allPools = array_merge($standardImages, $superiorImages, $deluxeImages, $suiteImages, $familyImages, $villaImages);
                foreach ($allPools as $img) {
                    if (!in_array($img, $usedImages)) {
                        $selectedImg = $img;
                        break;
                    }
                }
            }
            
            // Trường hợp cuối: dùng ảnh đầu tiên trong pool + thêm seed parameter
            if ($selectedImg === null) {
                $selectedImg = $pool[0] . '&seed=' . $room['id'];
            }
            
            $usedImages[] = $selectedImg;
            
            // Cập nhật database
            $update = $conn->prepare("UPDATE rooms SET image_url = ? WHERE id = ?");
            $update->execute([$selectedImg, $room['id']]);
            
            echo "<p style='margin: 5px 0; color: #aaa;'>";
            echo "  ✔ <strong style='color: #fff;'>" . htmlspecialchars($room['name']) . "</strong>";
            echo " <span style='color: #888;'>(Loại: $roomType)</span>";
            echo " → <span style='color: #4caf50;'>Ảnh mới gán thành công</span>";
            echo "</p>";
            
            $totalFixed++;
            $totalRooms++;
        }
        
        echo "</div>";
    }
    
    echo "<div style='margin: 30px 0; padding: 20px; border: 2px solid #c9a96e; border-radius: 10px; text-align: center; background: #1e1e3a;'>";
    echo "<h2 style='color: #4caf50;'>🎉 HOÀN TẤT!</h2>";
    echo "<p style='font-size: 18px;'><strong style='color: #c9a96e;'>$totalFixed phòng</strong> đã được gán ảnh mới</p>";
    echo "<p style='font-size: 14px; color: #888;'>Mỗi phòng trong cùng khách sạn đều có ảnh riêng biệt, không trùng lặp</p>";
    echo "<p style='margin-top: 15px;'><a href='hotels.php' style='color: #c9a96e; font-weight: bold; font-size: 16px;'>→ Xem danh sách khách sạn</a></p>";
    echo "</div>";

} catch (PDOException $e) {
    echo "<h2 style='color: red;'>❌ Lỗi: " . $e->getMessage() . "</h2>";
}

echo "</body></html>";
?>
