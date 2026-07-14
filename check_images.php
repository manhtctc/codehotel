<?php
require_once 'config/database.php';

echo "=== KIỂM TRA TẤT CẢ BẢNG CÓ ẢNH ===\n\n";

// Kiểm tra bảng locations
echo "[1] Bảng locations:\n";
$stmt = $conn->query("SELECT id, name, image_url FROM locations");
$locs = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($locs as $l) {
    $ok = (strpos($l['image_url'], 'https://images.unsplash.com') === 0) ? '✔' : '✘ LỖI';
    echo "  $ok  {$l['name']}: {$l['image_url']}\n";
}

// Kiểm tra hotels - chỉ show ảnh LỖI
echo "\n[2] Khách sạn còn ảnh lỗi (KHÔNG phải Unsplash):\n";
$stmt2 = $conn->query("SELECT id, name, image_url FROM hotels WHERE image_url NOT LIKE 'https://images.unsplash.com%' OR image_url IS NULL OR image_url = ''");
$bad = $stmt2->fetchAll(PDO::FETCH_ASSOC);
if (empty($bad)) {
    echo "  ✔ Tất cả khách sạn đều OK!\n";
} else {
    foreach ($bad as $b) {
        echo "  ✘ [{$b['id']}] {$b['name']}: {$b['image_url']}\n";
    }
}

// Kiểm tra rooms  
echo "\n[3] Phòng còn ảnh lỗi:\n";
$stmt3 = $conn->query("SELECT id, name, image_url FROM rooms WHERE image_url NOT LIKE 'https://images.unsplash.com%' OR image_url IS NULL OR image_url = ''");
$badR = $stmt3->fetchAll(PDO::FETCH_ASSOC);
if (empty($badR)) {
    echo "  ✔ Tất cả phòng đều OK!\n";
} else {
    echo "  ✘ " . count($badR) . " phòng còn lỗi\n";
    foreach (array_slice($badR, 0, 5) as $r) {
        echo "    [{$r['id']}] {$r['name']}: {$r['image_url']}\n";
    }
}

// Tổng số  
echo "\n[4] Tổng số bản ghi:\n";
$c1 = $conn->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
$c2 = $conn->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$c3 = $conn->query("SELECT COUNT(*) FROM locations")->fetchColumn();
echo "  Hotels: $c1 | Rooms: $c2 | Locations: $c3\n";
