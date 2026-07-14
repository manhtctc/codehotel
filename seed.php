<?php
require_once 'config/database.php';

echo "<html><head><meta charset='utf-8'><title>StayEase - Database Seeder</title></head><body style='font-family: sans-serif; max-width: 800px; margin: 40px auto; padding: 20px;'>";
echo "<h1 style='color: #1a1a2e;'>🏨 StayEase Database Seeder</h1>";
echo "<p style='color: #666;'>Đang nạp dữ liệu khách sạn thực tế tại Việt Nam...</p><hr>";

try {
    $conn->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->exec("USE `$db_name`");

    $sql = "
    DROP TABLE IF EXISTS hotels;
    DROP TABLE IF EXISTS locations;

    CREATE TABLE locations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        property_count INT DEFAULT 0,
        image_url VARCHAR(500)
    );

    CREATE TABLE hotels (
        id INT AUTO_INCREMENT PRIMARY KEY,
        location_id INT,
        name VARCHAR(200) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        original_price DECIMAL(10,2) DEFAULT NULL,
        rating DECIMAL(3,1) NOT NULL,
        rating_text VARCHAR(50),
        room_count INT DEFAULT 0,
        image_url VARCHAR(500),
        FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
    );
    ";
    $conn->exec($sql);
    echo "<p style='color:green;'>✅ Tables created successfully.</p>";

    // ═══════════════════════════════════════
    //  LOCATIONS (15 địa điểm)
    // ═══════════════════════════════════════
    $locations = [
        ['Vịnh Hạ Long',  224, 'https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=600&auto=format&fit=crop'],
        ['Phú Quốc',      342, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=600&auto=format&fit=crop'],
        ['Đà Nẵng',       512, 'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?q=80&w=600&auto=format&fit=crop'],
        ['Sapa',           156, 'https://images.unsplash.com/photo-1508873696983-2df519f0397e?q=80&w=600&auto=format&fit=crop'],
        ['Hà Nội',         425, 'https://images.unsplash.com/photo-1509060464153-4466739f7f40?q=80&w=600&auto=format&fit=crop'],
        ['Nha Trang',      298, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=600&auto=format&fit=crop'],
        ['Hội An',         189, 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=600&auto=format&fit=crop'],
        ['Đà Lạt',         245, 'https://images.unsplash.com/photo-1506929562872-bb421503ef21?q=80&w=600&auto=format&fit=crop'],
        ['Quy Nhơn',       134, 'https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=600&auto=format&fit=crop'],
        ['Huế',            167, 'https://images.unsplash.com/photo-1583417319070-4a69db38a482?q=80&w=600&auto=format&fit=crop'],
        ['Hồ Chí Minh',    680, 'https://images.unsplash.com/photo-1508189860359-777d945909ef?q=80&w=600&auto=format&fit=crop'],
        ['Vũng Tàu',       195, 'https://images.unsplash.com/photo-1544085311-11a028465b03?q=80&w=600&auto=format&fit=crop'],
        ['Côn Đảo',         78, 'https://images.unsplash.com/photo-1573843981267-be1999ff37cd?q=80&w=600&auto=format&fit=crop'],
        ['Ninh Bình',      112, 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=600&auto=format&fit=crop'],
        ['Mũi Né',         178, 'https://images.unsplash.com/photo-1501426026826-31c667bdf23d?q=80&w=600&auto=format&fit=crop'],
    ];

    $stmt = $conn->prepare("INSERT INTO locations (name, property_count, image_url) VALUES (?, ?, ?)");
    foreach ($locations as $l) $stmt->execute($l);
    echo "<p style='color:green;'>✅ " . count($locations) . " địa điểm đã được nạp.</p>";

    // Build location map
    $locMap = [];
    foreach ($conn->query("SELECT id, name FROM locations")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $locMap[$r['name']] = $r['id'];
    }

    // ═══════════════════════════════════════
    //  HOTELS (40+ khách sạn thực tế VN)
    //  Nguồn: Crawl từ Mixivivu.com + bổ sung
    // ═══════════════════════════════════════
    // Format: [location_id, name, description, price, original_price, rating, rating_text, room_count, image_url]
    $hotels = [

        // ── VỊNH HẠ LONG ──
        [$locMap['Vịnh Hạ Long'], 'Citadines Marina Hạ Long',
         'Khách sạn căn hộ cao cấp nằm bên bờ vịnh Hạ Long, với 580 phòng tiện nghi hiện đại, view trực diện vịnh và hệ thống nhà hàng quốc tế.',
         64.00, 80.00, 9.4, 'Superb', 580,
         'https://minio.fares.vn/mixivivu-dev/tour/citadines-marina-halong/thumbnail/dle1lmlm692jzgmm.webp'],

        [$locMap['Vịnh Hạ Long'], 'Ambassador Cruise Hạ Long',
          'Du thuyền 5 sao sang trọng bậc nhất vịnh Hạ Long với 46 cabin đẳng cấp, nhà hàng fine-dining và dịch vụ butler riêng 24/7.',
          380.00, 450.00, 9.6, 'Exceptional', 46,
          'https://images.unsplash.com/photo-1529290130-4ca3753253ae?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Vịnh Hạ Long'], 'FLC Grand Hotel Hạ Long',
         'Tổ hợp nghỉ dưỡng 5 sao tọa lạc tại trung tâm Bãi Cháy, với bể bơi ngoài trời, spa và tầm nhìn panorama toàn cảnh vịnh di sản.',
         95.00, 120.00, 9.1, 'Superb', 450,
         'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Vịnh Hạ Long'], 'Vinpearl Resort & Spa Hạ Long',
         'Khu nghỉ dưỡng đẳng cấp quốc tế trên đảo Rều, nổi bật với kiến trúc châu Âu cổ điển, hồ bơi vô cực và bãi biển riêng tư.',
         150.00, 200.00, 9.5, 'Superb', 384,
         'https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=800&auto=format&fit=crop'],

        // ── PHÚ QUỐC ──
        [$locMap['Phú Quốc'], 'JW Marriott Phu Quoc Emerald Bay',
         'Kiệt tác nghỉ dưỡng bên bãi Kem, thiết kế bởi Bill Bensley. Kiến trúc lấy cảm hứng từ trường đại học Lamarck huyền thoại.',
         650.00, 850.00, 9.8, 'Exceptional', 234,
         'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Phú Quốc'], 'Sol by Meliá Phú Quốc',
         'Resort phong cách Địa Trung Hải tại bãi Trường, với 284 phòng sang trọng, hồ bơi sát biển và dịch vụ all-inclusive cao cấp.',
         94.00, 100.00, 9.3, 'Superb', 284,
         'https://minio.fares.vn/mixivivu-dev/tour/sol-by-melia-phu-quoc/thumbnail/ry26eu53zeu7x4he.webp'],

        [$locMap['Phú Quốc'], 'Premier Residences Phu Quoc Emerald Bay',
         'Khu nghỉ dưỡng gia đình với thiết kế phóng khoáng, nằm kề bên JW Marriott. Phù hợp cho kỳ nghỉ dài ngày với bếp riêng và phòng khách rộng.',
         120.00, 160.00, 9.2, 'Superb', 210,
         'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Phú Quốc'], 'Vinpearl Wonderworld Phú Quốc',
         'Tổ hợp nghỉ dưỡng và giải trí khổng lồ với công viên VinWonders, Safari và hệ thống khách sạn 5 sao đẳng cấp.',
         180.00, 250.00, 9.4, 'Superb', 1200,
         'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop'],

        // ── ĐÀ NẴNG ──
        [$locMap['Đà Nẵng'], 'InterContinental Danang Sun Peninsula',
         'Nép mình bên bán đảo Sơn Trà, khu resort được thiết kế bởi Bill Bensley với 4 tầng kiến trúc tượng trưng cho Thiên đường, Biển, Đất và Địa ngục.',
         550.00, 720.00, 9.7, 'Exceptional', 197,
         'https://images.unsplash.com/photo-1564501049412-61c2a3083791?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Đà Nẵng'], 'Grand Tourane Hotel Đà Nẵng',
         'Khách sạn boutique 5 sao tại trung tâm thành phố, với 188 phòng thiết kế tinh tế, nhà hàng tầng thượng và hồ bơi rooftop tuyệt đẹp.',
         66.00, 72.00, 9.2, 'Superb', 188,
         'https://minio.fares.vn/mixivivu-dev/tour/Grand-tourane-hotel-danang/thumbnail/ndl44zdj6bfv2t5x.webp'],

        [$locMap['Đà Nẵng'], 'Hyatt Regency Danang Resort & Spa',
         'Resort ven biển Non Nước sang trọng với bể bơi vô cực dài 200m, câu lạc bộ trẻ em, spa và 5 nhà hàng đa phong cách.',
         220.00, 290.00, 9.5, 'Superb', 227,
         'https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Đà Nẵng'], 'Naman Retreat',
         'Khu nghỉ dưỡng xanh tọa lạc tại bãi biển Non Nước, nổi tiếng với thiết kế tre xanh độc đáo và trải nghiệm wellness đỉnh cao.',
         280.00, 350.00, 9.6, 'Exceptional', 100,
         'https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=800&auto=format&fit=crop'],

        // ── SAPA ──
        [$locMap['Sapa'], 'Hotel de la Coupole – MGallery',
         'Khách sạn mang phong cách Art Deco hoài cổ nước Pháp, tọa lạc giữa lòng thị trấn Sapa, với tầm nhìn tuyệt đẹp ra đỉnh Fansipan.',
         320.00, 400.00, 9.5, 'Superb', 249,
         'https://images.unsplash.com/photo-1540518614846-7eded433c457?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Sapa'], 'Sapa Jade Hill Resort & Spa',
         'Resort nghỉ dưỡng giữa thung lũng Mường Hoa, 66 phòng biệt thự riêng biệt với bể sục ngoài trời và tầm nhìn ruộng bậc thang.',
         101.00, 108.00, 9.3, 'Superb', 66,
         'https://minio.fares.vn/mixivivu-dev/tour/sapa-jade-hill-resort-and-spa/thumbnail/c20oo1kec30p7kyx.webp'],

        [$locMap['Sapa'], 'Topas Ecolodge',
         'Khu nghỉ sinh thái nằm trên đỉnh đồi, với 33 bungalow đá granite và tầm nhìn 360 độ ra thung lũng Sapa huyền ảo.',
         180.00, 220.00, 9.4, 'Superb', 33,
         'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?q=80&w=800&auto=format&fit=crop'],

        // ── HÀ NỘI ──
        [$locMap['Hà Nội'], 'Capella Hanoi',
          'Nằm gần Hồ Hoàn Kiếm, Capella Hanoi tái hiện một lữ quán xa hoa thời kỳ hoàng kim của nghệ thuật Opera những năm 1920.',
          450.00, 580.00, 9.9, 'Exceptional', 47,
          'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Hà Nội'], 'Sofitel Legend Metropole Hanoi',
         'Khách sạn di sản mang đậm phong cách thuộc địa Pháp, điểm dừng chân quen thuộc của các nguyên thủ quốc gia và người nổi tiếng.',
         320.00, 420.00, 9.8, 'Exceptional', 364,
         'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Hà Nội'], 'Pan Pacific Hanoi',
         'Khách sạn 5 sao bên hồ Tây thơ mộng, với phòng nghỉ sang trọng, nhà hàng ẩm thực quốc tế Ming và summit lounge trên tầng cao.',
         160.00, 200.00, 9.3, 'Superb', 329,
         'https://images.unsplash.com/photo-1512918728675-ed5a9ecdebfd?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Hà Nội'], 'Lotte Hotel Hanoi',
          'Tòa tháp khách sạn 65 tầng tại Liễu Giai, mang đến trải nghiệm nghỉ dưỡng đỉnh cao với sky bar và hồ bơi vô cực trên tầng 34.',
          130.00, 170.00, 9.2, 'Superb', 318,
          'https://images.unsplash.com/photo-1495365200479-c4ed1d35e1aa?q=80&w=800&auto=format&fit=crop'],

        // ── NHA TRANG ──
        [$locMap['Nha Trang'], 'Six Senses Ninh Van Bay',
         'Khu nghỉ dưỡng biệt lập ẩn mình trong vịnh Ninh Vân hoang sơ. Các biệt thự được xây dựng hoàn toàn từ vật liệu thiên nhiên bên vách đá.',
         850.00, 1100.00, 9.9, 'Exceptional', 62,
         'https://images.unsplash.com/photo-1590073242678-70ee3fc28f8e?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Nha Trang'], 'Nha Trang Marriott Resort & Spa',
         'Resort 5 sao quốc tế tại Hòn Tre với 829 phòng, bãi biển riêng, hệ thống hồ bơi đa tầng và spa chăm sóc sức khỏe toàn diện.',
         102.00, 108.00, 9.5, 'Superb', 829,
         'https://minio.fares.vn/mixivivu-dev/tour/nha-trang-marriott-resort-and-spa/thumbnail/ea0t53p5bpzy59uc.webp'],

        [$locMap['Nha Trang'], 'Vinpearl Resort Nha Trang Bay',
         'Nằm trên đảo Hòn Tre thơ mộng, mang đến tầm nhìn toàn cảnh vịnh Nha Trang xanh mát cùng kiến trúc cánh cung sang trọng.',
         180.00, 240.00, 9.3, 'Superb', 621,
         'https://images.unsplash.com/photo-1625244724120-1fd1d34d00f6?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Nha Trang'], 'Amiana Resort Nha Trang',
         'Khu nghỉ dưỡng boutique sang trọng tại Cam Ranh, với biệt thự có bể bơi riêng, spa khoáng nóng và nhà hàng hải sản cao cấp.',
         250.00, 320.00, 9.6, 'Exceptional', 113,
         'https://images.unsplash.com/photo-1560185893-a55cbc8c57e8?q=80&w=800&auto=format&fit=crop'],

        // ── HỘI AN ──
        [$locMap['Hội An'], 'Four Seasons Resort The Nam Hai',
         'Kiệt tác nghỉ dưỡng dọc bờ biển Hà My nguyên sơ, tôn vinh kiến trúc truyền thống kết hợp tinh thần hiếu khách của người Việt.',
         750.00, 950.00, 9.8, 'Exceptional', 100,
         'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Hội An'], 'Anantara Hoi An Resort',
         'Resort boutique nằm bên bờ sông Thu Bồn, thiết kế theo phong cách phố cổ với vườn nhiệt đới xanh mát và pool bar lãng mạn.',
         280.00, 340.00, 9.5, 'Superb', 93,
         'https://images.unsplash.com/photo-1568084680786-a84f91d1153c?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Hội An'], 'Victoria Hoi An Beach Resort & Spa',
         'Resort phong cách thuộc địa Pháp tại bãi biển Cửa Đại, với kiến trúc nhà rường truyền thống, hồ bơi lớn và vườn dừa riêng tư.',
         160.00, 200.00, 9.3, 'Superb', 109,
         'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?q=80&w=800&auto=format&fit=crop'],

        // ── ĐÀ LẠT ──
        [$locMap['Đà Lạt'], 'Ana Mandara Villas Dalat Resort & Spa',
         'Quần thể biệt thự cổ kiểu Pháp xây dựng từ những năm 1920-1930, nép mình dưới rặng thông xanh ngút ngàn của thành phố sương mù.',
         140.00, 180.00, 9.2, 'Superb', 82,
         'https://images.unsplash.com/photo-1582610116397-edb318620f90?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Đà Lạt'], 'Dalat Palace Heritage Hotel',
          'Khách sạn di sản 5 sao có tuổi đời hơn 100 năm, tọa lạc trên đồi cao nhìn ra hồ Xuân Hương thơ mộng với kiến trúc Pháp cổ điển.',
          200.00, 260.00, 9.6, 'Exceptional', 43,
          'https://images.unsplash.com/photo-1600210491892-03d54c0aaf87?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Đà Lạt'], 'Terracotta Hotel & Resort Dalat',
         'Khu nghỉ dưỡng phong cách địa trung hải tại thành phố ngàn hoa, với sân golf 9 lỗ, hồ bơi nước ấm và dịch vụ BBQ ngoài trời.',
         85.00, 110.00, 9.0, 'Excellent', 220,
         'https://images.unsplash.com/photo-1560200353-ce0a76b1d438?q=80&w=800&auto=format&fit=crop'],

        // ── QUY NHƠN ──
        [$locMap['Quy Nhơn'], 'Anya Hotel Quy Nhơn',
         'Khách sạn 5 sao hiện đại tại trung tâm thành phố biển Quy Nhơn, 229 phòng view biển, rooftop bar và nhà hàng hải sản tươi sống.',
         50.00, 56.00, 9.1, 'Superb', 229,
         'https://minio.fares.vn/mixivivu-dev/tour/anya-hotel-quy-nhon/thumbnail/b6jhhjis6518fdjf.webp'],

        [$locMap['Quy Nhơn'], 'AVANI Quy Nhon Resort & Spa',
         'Resort nghỉ dưỡng tọa lạc trên bãi biển hoang sơ Bãi Dài, với biệt thự riêng, vườn nhiệt đới và dịch vụ thiền yoga buổi sáng.',
         180.00, 220.00, 9.4, 'Superb', 63,
         'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?q=80&w=800&auto=format&fit=crop'],

        // ── HUẾ ──
        [$locMap['Huế'], 'Azerai La Residence Huế',
         'Khách sạn Art Deco tọa lạc bên bờ sông Hương, từng là dinh thự của Toàn quyền Đông Dương. View trực diện Kinh thành Huế tuyệt đẹp.',
         220.00, 280.00, 9.5, 'Superb', 122,
         'https://images.unsplash.com/photo-1533104816931-20fa691ff6ca?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Huế'], 'Pilgrimage Village Boutique Resort',
         'Khu nghỉ sinh thái nằm giữa vườn cây nhiệt đới tại chân đồi Thiên Mụ, mang đến trải nghiệm wellness và ẩm thực cung đình Huế.',
         130.00, 170.00, 9.3, 'Superb', 139,
         'https://images.unsplash.com/photo-1600585154084-4e5fe7c39198?q=80&w=800&auto=format&fit=crop'],

        // ── HỒ CHÍ MINH ──
        [$locMap['Hồ Chí Minh'], 'Park Hyatt Saigon',
          'Khách sạn 5 sao sang trọng bậc nhất Sài Gòn, tọa lạc ngay trước Nhà hát Thành phố, với kiến trúc thuộc địa Pháp và dịch vụ hoàn hảo.',
          350.00, 450.00, 9.7, 'Exceptional', 245,
          'https://images.unsplash.com/photo-1595576508898-0ad5c879a061?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Hồ Chí Minh'], 'The Reverie Saigon',
         'Khách sạn siêu sang tọa lạc tại tòa nhà Times Square, nổi tiếng với nội thất hoàng gia Italia, nhà hàng R&J và Spa Beau.',
         400.00, 520.00, 9.8, 'Exceptional', 286,
         'https://images.unsplash.com/photo-1512918728675-ed5a9ecdebfd?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Hồ Chí Minh'], 'Hotel des Arts Saigon – MGallery',
          'Khách sạn nghệ thuật phong cách Pháp với bộ sưu tập tranh quý hiếm, nằm tại quận 3 sầm uất. Hồ bơi tầng thượng cực ấn tượng.',
          200.00, 250.00, 9.4, 'Superb', 168,
          'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop'],

        // ── VŨNG TÀU ──
        [$locMap['Vũng Tàu'], 'Pullman Vung Tau',
         'Khách sạn nghỉ dưỡng 5 sao mới nhất tại Bãi Sau, với hồ bơi vô cực tầng cao, phòng gym hiện đại và nhà hàng buffet hải sản.',
         120.00, 160.00, 9.2, 'Superb', 356,
         'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Vũng Tàu'], 'Melia Ho Tram Beach Resort',
         'Resort 5 sao tại bãi biển Hồ Tràm hoang sơ, cách Vũng Tàu 30 phút lái xe, với sân golf championship 18 lỗ và casino đẳng cấp.',
         200.00, 260.00, 9.5, 'Superb', 152,
         'https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=800&auto=format&fit=crop'],

        // ── CÔN ĐẢO ──
        [$locMap['Côn Đảo'], 'Six Senses Côn Đảo',
         'Khu nghỉ dưỡng xa xỉ bậc nhất Việt Nam, nằm trên bãi biển Đầm Trầu nguyên sơ, với 50 biệt thự có hồ bơi riêng và dịch vụ quản gia 24/7.',
         1200.00, 1500.00, 9.9, 'Exceptional', 50,
         'https://images.unsplash.com/photo-1596178065887-1198b6148b2b?q=80&w=800&auto=format&fit=crop'],

        // ── NINH BÌNH ──
        [$locMap['Ninh Bình'], 'Ninh Binh Hidden Charm Hotel & Resort',
         'Resort 5 sao giữa vùng di sản Tràng An, thiết kế hòa quyện với thiên nhiên núi đá vôi, hồ bơi trong hang và nhà hàng BBQ.',
         110.00, 140.00, 9.3, 'Superb', 206,
         'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Ninh Bình'], 'Tam Coc Garden Resort',
         'Khu nghỉ dưỡng sinh thái nép mình giữa cánh đồng lúa Tam Cốc, với bungalow tre độc đáo và trải nghiệm chèo thuyền kayak.',
         75.00, 95.00, 9.3, 'Superb', 46,
         'https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=800&auto=format&fit=crop'],

        // ── MŨI NÉ ──
        [$locMap['Mũi Né'], 'Anantara Mui Ne Resort',
         'Resort sang trọng tại bãi biển Mũi Né, phong cách làng chài Việt Nam kết hợp tiện nghi 5 sao, với hồ bơi xanh mát bên hàng dừa.',
         190.00, 240.00, 9.4, 'Superb', 89,
         'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop'],

        [$locMap['Mũi Né'], 'The Cliff Resort & Residences',
         'Khách sạn boutique tọa lạc trên vách đá nhìn ra biển Mũi Né, với kiến trúc trắng Santorini và bể bơi vô cực panorama tuyệt đẹp.',
         130.00, 170.00, 9.2, 'Superb', 140,
         'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?q=80&w=800&auto=format&fit=crop'],
    ];

    $stmt = $conn->prepare("INSERT INTO hotels (location_id, name, description, price, original_price, rating, rating_text, room_count, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($hotels as $h) $stmt->execute($h);
    $total = count($hotels);
    echo "<p style='color:green;'>✅ <strong>$total khách sạn</strong> đã được nạp thành công!</p>";

    echo "<hr>";
    echo "<h2 style='color: green;'>🎉 Database Setup Complete!</h2>";
    echo "<p>Hệ thống đã nạp thành công <strong>" . count($locations) . " địa điểm</strong> và <strong>$total khách sạn/resort</strong> trải dài khắp Việt Nam.</p>";
    echo "<p>📌 Nguồn dữ liệu: Crawl từ <strong>Mixivivu.com</strong> + bổ sung thêm các khách sạn nổi tiếng.</p>";
    echo "<p>👉 <a href='index.php' style='color: #c9a96e; font-weight: bold;'>Truy cập Trang chủ StayEase</a></p>";
    echo "<p>👉 <a href='hotels.php' style='color: #c9a96e; font-weight: bold;'>Xem danh sách khách sạn</a></p>";

} catch(PDOException $e) {
    echo "<h2 style='color:red;'>❌ Error: " . $e->getMessage() . "</h2>";
    echo "<p>Hãy đảm bảo MySQL trong XAMPP đang chạy.</p>";
}

echo "</body></html>";
?>
