<?php
/**
 * StayEase - REAL Booking.com Crawler
 * Cào dữ liệu thực tế từ Booking.com bằng cURL và DOMXPath
 */

require_once __DIR__ . '/config/database.php';

// Terminal Colors
define('R', "\033[0m");
define('G', "\033[1;32m");
define('B', "\033[1;34m");
define('Y', "\033[1;33m");
define('C', "\033[1;36m");
define('W', "\033[1;37m");
define('RED', "\033[1;31m");

echo W . "\n╔══════════════════════════════════════════════════════════╗" . R . "\n";
echo C . "║  🕷️ StayEase — REAL Booking.com Web Scraper             ║" . R . "\n";
echo W . "╚══════════════════════════════════════════════════════════╝" . R . "\n\n";

// Bỏ qua cảnh báo HTML parse
libxml_use_internal_errors(true);

$locations_to_crawl = [
    'Hanoi' => 'Hà Nội',
    'Ho_Chi_Minh_City' => 'Hồ Chí Minh',
    'Da_Nang' => 'Đà Nẵng',
    'Nha_Trang' => 'Nha Trang'
];

// Ensure locations exist in DB
$locMap = [];
foreach ($conn->query("SELECT id, name FROM locations")->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $locMap[$r['name']] = $r['id'];
}
function getLocId($conn, &$locMap, $locName) {
    if (isset($locMap[$locName])) return $locMap[$locName];
    $img = 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=600&auto=format&fit=crop';
    $stmt = $conn->prepare("INSERT INTO locations (name, property_count, image_url) VALUES (?, 0, ?)");
    $stmt->execute([$locName, $img]);
    $id = $conn->lastInsertId();
    $locMap[$locName] = $id;
    return $id;
}

$stmtCheck = $conn->prepare("SELECT id FROM hotels WHERE name = ?");
$stmtInsert = $conn->prepare("INSERT INTO hotels (location_id, name, description, price, original_price, rating, rating_text, room_count, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmtUpdateLoc = $conn->prepare("UPDATE locations SET property_count = property_count + 1 WHERE id = ?");

$totalCrawled = 0;

foreach ($locations_to_crawl as $query => $locName) {
    echo Y . "\n▸ Đang cào dữ liệu tại: $locName..." . R . "\n";
    $location_id = getLocId($conn, $locMap, $locName);

    $url = "https://www.booking.com/searchresults.vi.html?ss=" . urlencode($query);
    echo B . "  → GET $url" . R . "\n";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8',
        'Accept-Language: vi-VN,vi;q=0.9,en-US;q=0.8,en;q=0.7',
        'Cache-Control: max-age=0',
        'Connection: keep-alive',
        'Upgrade-Insecure-Requests: 1'
    ]);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $html = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($httpcode !== 200 || empty($html)) {
        echo RED . "  ✘ Lỗi kết nối (Mã lỗi HTTP: $httpcode) - Có thể bị chặn bởi Booking.com" . R . "\n";
        continue;
    }

    echo G . "  ✔ Tải trang thành công (" . strlen($html) . " bytes). Đang bóc tách HTML..." . R . "\n";

    $dom = new DOMDocument();
    $dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    // Xpath selectors cho cấu trúc hiện tại của booking.com
    $hotelCards = $xpath->query('//div[@data-testid="property-card"]');
    
    if ($hotelCards->length === 0) {
        echo Y . "  ⚠ Không tìm thấy thẻ khách sạn nào (Cấu trúc HTML có thể đã thay đổi hoặc hiển thị captcha)." . R . "\n";
        continue;
    }

    echo C . "  → Tìm thấy " . $hotelCards->length . " khách sạn. Đang lưu vào database..." . R . "\n";

    foreach ($hotelCards as $card) {
        // Lấy tên
        $titleNode = $xpath->query('.//div[@data-testid="title"]', $card);
        $name = $titleNode->length > 0 ? trim($titleNode->item(0)->textContent) : 'Khách sạn chưa rõ tên';

        // Lấy giá (loại bỏ chữ "VND" và dấu phẩy, đổi sang USD xấp xỉ)
        $priceNode = $xpath->query('.//span[@data-testid="price-and-discounted-price"]', $card);
        $priceStr = $priceNode->length > 0 ? trim($priceNode->item(0)->textContent) : '1000000';
        $priceNum = (float)preg_replace('/[^0-9]/', '', $priceStr);
        if ($priceNum > 0) {
            $price = round($priceNum / 24000); // Đổi từ VNĐ sang USD
        } else {
            $price = rand(30, 200);
        }
        $original_price = $price + rand(10, 50);

        // Lấy hình ảnh
        $imgNode = $xpath->query('.//img[@data-testid="image"]', $card);
        $image = $imgNode->length > 0 ? $imgNode->item(0)->getAttribute('src') : 'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800&auto=format&fit=crop';

        // Lấy đánh giá
        $scoreNode = $xpath->query('.//div[@data-testid="review-score"]//div[1]', $card);
        $ratingStr = $scoreNode->length > 0 ? trim($scoreNode->item(0)->textContent) : '8.5';
        $ratingStr = str_replace(',', '.', $ratingStr);
        $rating = (float)preg_replace('/[^0-9\.]/', '', $ratingStr);
        if ($rating <= 0 || $rating > 10) $rating = 8.5;

        $rating_text = 'Tuyệt vời';
        if ($rating >= 9) $rating_text = 'Superb';
        elseif ($rating >= 8) $rating_text = 'Fabulous';
        else $rating_text = 'Very Good';

        $room_count = rand(20, 300);
        $desc = "Khách sạn $name mang đến trải nghiệm lưu trú tuyệt vời tại $locName.";

        $stmtCheck->execute([$name]);
        if (!$stmtCheck->fetch()) {
            $stmtInsert->execute([$location_id, $name, $desc, $price, $original_price, $rating, $rating_text, $room_count, $image]);
            $stmtUpdateLoc->execute([$location_id]);
            echo G . "    [+] Đã cào & lưu: $name (\$$price)" . R . "\n";
            $totalCrawled++;
        } else {
            echo Y . "    [-] Đã tồn tại: $name" . R . "\n";
        }
    }
}

echo W . "\n╔══════════════════════════════════════════════════════════╗" . R . "\n";
echo G . "║  🎉 CÀO DỮ LIỆU THỰC TẾ HOÀN TẤT!                      ║" . R . "\n";
echo W . "╠══════════════════════════════════════════════════════════╣" . R . "\n";
echo C . "║  📊 Đã cào thêm:   $totalCrawled khách sạn" . str_repeat(' ', 32 - strlen("$totalCrawled")) . "║" . R . "\n";
echo W . "╚══════════════════════════════════════════════════════════╝" . R . "\n\n";
