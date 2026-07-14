<?php
require_once 'config/database.php';

$stmt = $conn->query("SELECT name, image_url FROM hotels WHERE name LIKE '%Wanderlust%'");
$h = $stmt->fetch(PDO::FETCH_ASSOC);
if ($h) {
    echo "URL: " . $h['image_url'] . "\n";
} else {
    echo "Khong tim thay khach san Wanderlust\n";
}

// Check other potentially bad images (group by image_url to find duplicates)
$stmt2 = $conn->query("SELECT image_url, COUNT(*) as c FROM hotels GROUP BY image_url HAVING c > 1 ORDER BY c DESC LIMIT 5");
$dup = $stmt2->fetchAll(PDO::FETCH_ASSOC);
foreach($dup as $d) {
    echo "Dup URL (" . $d['c'] . " times): " . $d['image_url'] . "\n";
}
