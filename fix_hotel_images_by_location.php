<?php
require_once 'config/database.php';

echo "=== GÁN ẢNH THEO ĐÚNG ĐỊA DANH CHO TOÀN BỘ KHÁCH SẠN ===\n\n";

// Pool ảnh theo từng địa danh (ảnh đặc trưng của đúng nơi đó)
$locationPools = [
    'hạ long' => [
        'https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1544085311-11a028465b03?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1455587734955-081b22074882?q=80&w=800&auto=format&fit=crop',
    ],
    'phú quốc' => [
        'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1544644181-1484b3fdfc62?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1596178065887-1198b6148b2b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1439130490301-25e322d88054?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1559599238-308793637427?q=80&w=800&auto=format&fit=crop',
    ],
    'đà nẵng' => [
        'https://images.unsplash.com/photo-1573843981267-be1999ff37cd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1584132967334-10e028bd69f7?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1560200353-ce0a76b1d438?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1495365200479-c4ed1d35e1aa?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1529290130-4ca3753253ae?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1568495248636-6432b97bd949?q=80&w=800&auto=format&fit=crop',
    ],
    'sapa' => [
        'https://images.unsplash.com/photo-1526398977052-654221a252b1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1580977276076-ae4b8c219b8e?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1501426026826-31c667bdf23d?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1518005020951-eccb494ad742?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1506744038136-46273834b3fb?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1472214222555-d404758b1c42?q=80&w=800&auto=format&fit=crop',
    ],
    'hà nội' => [
        'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1564501049412-61c2a3083791?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1549294413-26f195200c16?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-144201983204-c43cbd584d93?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1508009603885-50cf7c579365?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1568495248636-6432b97bd949?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?q=80&w=800&auto=format&fit=crop',
    ],
    'nha trang' => [
        'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1596178065887-1198b6148b2b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1519449556851-5720b33024e7?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1544644181-1484b3fdfc62?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1506929562872-bb421503ef21?q=80&w=800&auto=format&fit=crop',
    ],
    'hội an' => [
        'https://images.unsplash.com/photo-1583417319070-4a69db38a482?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1605538032432-a9f0c8d9baac?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1569530593440-e41dc18e7dbf?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1508009603885-50cf7c579365?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop',
    ],
    'đà lạt' => [
        'https://images.unsplash.com/photo-1501426026826-31c667bdf23d?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1518005020951-eccb494ad742?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1506744038136-46273834b3fb?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1526398977052-654221a252b1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1447752875215-b2761acb3c5d?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1472214222555-d404758b1c42?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1580977276076-ae4b8c219b8e?q=80&w=800&auto=format&fit=crop',
    ],
    'quy nhơn' => [
        'https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1573843981267-be1999ff37cd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1439130490301-25e322d88054?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1625244724120-1fd1d34d00f6?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1559599238-308793637427?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1596178065887-1198b6148b2b?q=80&w=800&auto=format&fit=crop',
    ],
    'huế' => [
        'https://images.unsplash.com/photo-1583417319070-4a69db38a482?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1605538032432-a9f0c8d9baac?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1569530593440-e41dc18e7dbf?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1476514525535-07fb3b4ae5f1?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1508009603885-50cf7c579365?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop',
    ],
    'hồ chí minh' => [
        'https://images.unsplash.com/photo-1564501049412-61c2a3083791?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1495365200479-c4ed1d35e1aa?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-144201983204-c43cbd584d93?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1584132915807-fd1f5fbc078f?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1560200353-ce0a76b1d438?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1529290130-4ca3753253ae?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1568495248636-6432b97bd949?q=80&w=800&auto=format&fit=crop',
    ],
    'vũng tàu' => [
        'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1544644181-1484b3fdfc62?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1559599238-308793637427?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1439130490301-25e322d88054?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop',
    ],
    'côn đảo' => [
        'https://images.unsplash.com/photo-1573843981267-be1999ff37cd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1544644181-1484b3fdfc62?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1439130490301-25e322d88054?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1559599238-308793637427?q=80&w=800&auto=format&fit=crop',
    ],
    'ninh bình' => [
        'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1506744038136-46273834b3fb?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1447752875215-b2761acb3c5d?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1518005020951-eccb494ad742?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1580977276076-ae4b8c219b8e?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1472214222555-d404758b1c42?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1526398977052-654221a252b1?q=80&w=800&auto=format&fit=crop',
    ],
    'mũi né' => [
        'https://images.unsplash.com/photo-1506929562872-bb421503ef21?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1559599238-308793637427?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1439130490301-25e322d88054?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1596178065887-1198b6148b2b?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1625244724120-1fd1d34d00f6?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?q=80&w=800&auto=format&fit=crop',
        'https://images.unsplash.com/photo-1544644181-1484b3fdfc62?q=80&w=800&auto=format&fit=crop',
    ],
];

function getLocationKey($locName) {
    $locName = mb_strtolower($locName, 'UTF-8');
    if (strpos($locName, 'hạ long') !== false || strpos($locName, 'cát bà') !== false) return 'hạ long';
    if (strpos($locName, 'phú quốc') !== false) return 'phú quốc';
    if (strpos($locName, 'đà nẵng') !== false) return 'đà nẵng';
    if (strpos($locName, 'sapa') !== false || strpos($locName, 'sa pa') !== false) return 'sapa';
    if (strpos($locName, 'hà nội') !== false) return 'hà nội';
    if (strpos($locName, 'nha trang') !== false) return 'nha trang';
    if (strpos($locName, 'hội an') !== false) return 'hội an';
    if (strpos($locName, 'đà lạt') !== false) return 'đà lạt';
    if (strpos($locName, 'quy nhơn') !== false) return 'quy nhơn';
    if (strpos($locName, 'huế') !== false) return 'huế';
    if (strpos($locName, 'hồ chí minh') !== false) return 'hồ chí minh';
    if (strpos($locName, 'vũng tàu') !== false) return 'vũng tàu';
    if (strpos($locName, 'côn đảo') !== false) return 'côn đảo';
    if (strpos($locName, 'ninh bình') !== false) return 'ninh bình';
    if (strpos($locName, 'mũi né') !== false || strpos($locName, 'phan thiết') !== false) return 'mũi né';
    if (strpos($locName, 'cần thơ') !== false) return 'cần thơ';
    if (strpos($locName, 'tuy hòa') !== false) return 'tuy hòa';
    if (strpos($locName, 'vĩnh hy') !== false) return 'vĩnh hy';
    if (strpos($locName, 'buôn ma thuột') !== false) return 'buôn ma thuột';
    if (strpos($locName, 'tam đảo') !== false) return 'tam đảo';
    if (strpos($locName, 'mộc châu') !== false) return 'mộc châu';
    if (strpos($locName, 'hà giang') !== false) return 'hà giang';
    return 'general';
}

$generalPool = [
    'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1571896349842-33c89424de2d?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1611892440504-42a792e24d32?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1512918728675-ed5a9ecdebfd?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1564501049412-61c2a3083791?q=80&w=800&auto=format&fit=crop',
];

try {
    // Lấy danh sách khách sạn kèm location
    $stmt = $conn->query("
        SELECT h.id, h.name, h.image_url, l.name as location_name
        FROM hotels h
        JOIN locations l ON h.location_id = l.id
        ORDER BY l.name, h.id
    ");
    $hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Tổng số khách sạn: " . count($hotels) . "\n\n";

    $countByLocation = [];
    $fixed = 0;

    foreach ($hotels as $h) {
        $locKey = getLocationKey($h['location_name']);
        $pool = isset($locationPools[$locKey]) ? $locationPools[$locKey] : $generalPool;
        
        if (!isset($countByLocation[$locKey])) {
            $countByLocation[$locKey] = 0;
        }
        $idx = $countByLocation[$locKey] % count($pool);
        $countByLocation[$locKey]++;
        
        $newImg = $pool[$idx];
        
        $conn->prepare("UPDATE hotels SET image_url = ? WHERE id = ?")->execute([$newImg, $h['id']]);
        echo "  ✔ {$h['name']} ({$h['location_name']}) → {$locKey}\n";
        $fixed++;
    }

    echo "\n=== KẾT QUẢ ===\n";
    echo "Tổng số đã cập nhật: $fixed\n";
    echo "Phân bổ theo địa danh:\n";
    foreach ($countByLocation as $loc => $count) {
        echo "  - $loc: $count khách sạn\n";
    }
    echo "\n🎉 HOÀN TẤT! Ảnh đã được gán đúng theo từng địa danh.\n";

} catch (PDOException $e) {
    echo "LỖI: " . $e->getMessage() . "\n";
}
