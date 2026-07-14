<?php
require_once 'config/database.php';
require_once 'includes/hotel_image_helper.php';

$all_images = get_all_pool_images();
$total_pool = count($all_images);

echo "<html><head><meta charset='utf-8'><title>Fix Hotel Images - Name Hash + Dedup</title></head>
<body style='font-family:sans-serif;background:#1a1a2e;color:#fff;padding:30px;max-width:1200px;margin:0 auto;'>";
echo "<h1 style='color:#c9a96e;'>Fix Ảnh Khách Sạn — Name-Hash + Chống Trùng</h1>";
echo "<p>Pool tổng: <strong>$total_pool</strong> ảnh</p>";

try {
    $stmt = $conn->query("SELECT id, name, image_url FROM hotels ORDER BY id ASC");
    $hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $total = count($hotels);

    $updateStmt = $conn->prepare("UPDATE hotels SET image_url = ? WHERE id = ?");
    $count_updated = 0;
    $count_kept_bstatic = 0;
    $assignments = [];
    $category_counts = [];
    $used_global = [];

    foreach ($hotels as $h) {
        $id = (int)$h['id'];
        $old_url = $h['image_url'];

        // Giữ nguyên ảnh thật từ booking.com
        if (strpos($old_url, 'bstatic.com') !== false) {
            $count_kept_bstatic++;
            continue;
        }

        // Name-hash để chọn ảnh từ pool (deterministic, cùng tên → cùng ảnh)
        $cat = detect_hotel_category($h['name']);
        $new_url = get_hotel_image_by_name($h['name'], $used_global);

        if (!isset($category_counts[$cat])) $category_counts[$cat] = 0;
        $category_counts[$cat]++;

        $updateStmt->execute([$new_url, $id]);
        preg_match('/photo-([a-zA-Z0-9]+)/', $new_url, $m);
        $pid = $m[1] ?? 'N/A';
        $assignments[] = [$id, htmlspecialchars($h['name']), $new_url, $cat, $pid];
        $count_updated++;
    }

    echo "<div style='display:flex;gap:16px;margin:20px 0;flex-wrap:wrap;'>";
    echo "<div style='background:#d4edda;padding:16px 24px;border-radius:12px;text-align:center;color:#155724;'><span style='font-size:1.8rem;font-weight:700;display:block;'>$count_updated</span><span>Đã cập nhật</span></div>";
    echo "<div style='background:#cce5ff;padding:16px 24px;border-radius:12px;text-align:center;color:#004085;'><span style='font-size:1.8rem;font-weight:700;display:block;'>$count_kept_bstatic</span><span>Ảnh thật (giữ)</span></div>";
    echo "<div style='background:#fff;padding:16px 24px;border-radius:12px;text-align:center;color:#1a1a2e;'><span style='font-size:1.8rem;font-weight:700;display:block;'>$total</span><span>Tổng số</span></div></div>";

    echo "<h3>Phân loại khách sạn:</h3><div style='display:flex;gap:12px;flex-wrap:wrap;'>";
    foreach ($category_counts as $cat => $cnt) {
        echo "<div style='background:#2d2d5e;padding:10px 18px;border-radius:8px;text-align:center;'>
          <span style='font-size:1.3rem;font-weight:700;display:block;'>$cnt</span>
          <span style='color:#c9a96e;font-size:0.85rem;'>$cat</span></div>";
    }
    echo "</div>";

    echo "<h3>Kiểm tra trùng toàn bộ DB:</h3>";
    $all_urls = array_column($assignments, 2);
    $dup_count = count($all_urls) - count(array_unique($all_urls));
    echo "<p>" . ($dup_count > 0 ? "⚠️ $dup_count ảnh bị trùng (mong đợi với $total_pool ảnh cho $count_updated KS)" : "✅ Không ảnh nào trùng") . "</p>";

    echo "<h3>Kiểm tra trùng seed hotels (ID 2-44):</h3>";
    $seed_urls = [];
    $seed_dup = 0;
    foreach ($assignments as $a) {
        if ($a[0] > 44) break;
        if (in_array($a[2], $seed_urls)) $seed_dup++;
        $seed_urls[] = $a[2];
    }
    echo "<p>" . ($seed_dup > 0 ? "⚠️ $seed_dup bị trùng" : "✅ Không trùng") . "</p>";

    echo "<h3>Kiểm tra trùng page đầu (30 KS đầu theo rating DESC):</h3>";
    try {
        $page_ids = $conn->query("SELECT id FROM hotels WHERE image_url NOT LIKE '%bstatic%' ORDER BY rating DESC LIMIT 30")->fetchAll(PDO::FETCH_COLUMN);
        $page_urls = [];
        $page_dup = 0;
        foreach ($assignments as $a) {
            if (in_array($a[0], $page_ids)) {
                if (in_array($a[2], $page_urls)) $page_dup++;
                $page_urls[] = $a[2];
            }
        }
        echo "<p>" . ($page_dup > 0 ? "⚠️ $page_dup ảnh trùng trên page đầu (30 KS)" : "✅ Không ảnh nào trùng trên page đầu") . "</p>";
    } catch (Exception $e) {
        echo "<p style='color:orange;'>Không thể kiểm tra page: " . $e->getMessage() . "</p>";
    }

    echo "<p>👉 <a href='hotels.php' style='color:#c9a96e;font-weight:bold;'>Xem danh sách khách sạn</a></p>";

    $log = fopen(__DIR__ . '/fix_image_log.txt', 'w');
    fwrite($log, "FIX IMAGE - v6 NAME-HASH\n=========================\n");
    fwrite($log, "Total pool: $total_pool images\n\n");
    foreach ($assignments as $a) {
        fwrite($log, "[{$a[0]}] {$a[1]} -> [{$a[3]}] {$a[4]}\n");
    }
    fwrite($log, "\nTotal updated: $count_updated\n");
    fclose($log);
    echo "<p>Log: <code>fix_image_log.txt</code></p>";

} catch (PDOException $e) {
    echo "<p style='color:red;'>Loi: " . $e->getMessage() . "</p>";
}

echo "</body></html>";
?>