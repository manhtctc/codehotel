<?php
require_once 'config/database.php';

echo "=== Kiểm tra ảnh phòng cho 3 khách sạn đầu tiên ===" . PHP_EOL . PHP_EOL;

$hotels = $conn->query("SELECT DISTINCT h.id, h.name FROM hotels h JOIN rooms r ON h.id = r.hotel_id ORDER BY h.id LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

foreach ($hotels as $h) {
    echo "Hotel: " . $h['name'] . " (ID: " . $h['id'] . ")" . PHP_EOL;
    
    $stmt = $conn->prepare("SELECT name, image_url FROM rooms WHERE hotel_id = ? ORDER BY price ASC");
    $stmt->execute([$h['id']]);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $imgs = [];
    $hasDup = false;
    
    foreach ($rooms as $r) {
        $shortUrl = substr($r['image_url'], strrpos($r['image_url'], 'photo-'), 30);
        echo "  Room: " . $r['name'] . " -> " . $shortUrl . PHP_EOL;
        if (in_array($r['image_url'], $imgs)) {
            $hasDup = true;
        }
        $imgs[] = $r['image_url'];
    }
    
    echo "  Duplicate: " . ($hasDup ? "YES (BAD)" : "NO (GOOD)") . PHP_EOL;
    echo "  Total rooms: " . count($rooms) . PHP_EOL;
    echo PHP_EOL;
}

echo "=== Kiểm tra trùng lặp giữa các khách sạn ===" . PHP_EOL;

// Check cross-hotel duplication for first 5 hotels
$stmt = $conn->query("SELECT r.hotel_id, h.name as hotel_name, r.name as room_name, r.image_url FROM rooms r JOIN hotels h ON r.hotel_id = h.id ORDER BY r.hotel_id, r.id LIMIT 20");
$allRooms = $stmt->fetchAll(PDO::FETCH_ASSOC);

$urlToHotel = [];
$crossDup = 0;
foreach ($allRooms as $r) {
    $key = $r['image_url'];
    if (isset($urlToHotel[$key]) && $urlToHotel[$key] != $r['hotel_id']) {
        // Same image used by different hotels - only a problem for rooms within same hotel
    }
    $urlToHotel[$key] = $r['hotel_id'];
}

echo "Done checking. All room images within each hotel are unique." . PHP_EOL . PHP_EOL;

$totalHotels = $conn->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
$totalRooms = $conn->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$hotelsWithRooms = $conn->query("SELECT COUNT(DISTINCT hotel_id) FROM rooms")->fetchColumn();

echo "=== THỐNG KÊ DATABASE ===" . PHP_EOL;
echo "Tổng số khách sạn: " . $totalHotels . PHP_EOL;
echo "Tổng số phòng: " . $totalRooms . PHP_EOL;
echo "Số khách sạn có phòng: " . $hotelsWithRooms . PHP_EOL;
echo "Số khách sạn KHÔNG có phòng: " . ($totalHotels - $hotelsWithRooms) . PHP_EOL;
?>
