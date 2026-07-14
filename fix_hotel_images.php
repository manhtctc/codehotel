<?php
require_once 'config/database.php';

$badKeywords = ['award', 'badge', 'review', 'placeholder', 'generic', 'extranet'];

$stmt = $conn->query("SELECT id, name, image_url FROM hotels");
$hotels = $stmt->fetchAll(PDO::FETCH_ASSOC);

$fallbacks = [
    'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=800&auto=format&fit=crop',
    'https://images.unsplash.com/photo-1540541338287-41700207dee6?q=80&w=800&auto=format&fit=crop'
];

$count = 0;
foreach ($hotels as $h) {
    $isBad = false;
    foreach ($badKeywords as $kw) {
        if (stripos($h['image_url'], $kw) !== false) {
            $isBad = true;
            break;
        }
    }
    
    // Sometimes Booking's award image is something like "8b51d08e5e8ea502" without clear keywords. 
    // Let's just output it if we suspect it.
    if ($isBad) {
        $newImg = $fallbacks[array_rand($fallbacks)];
        $update = $conn->prepare("UPDATE hotels SET image_url = ? WHERE id = ?");
        $update->execute([$newImg, $h['id']]);
        echo "Fixed: " . $h['name'] . "\n";
        $count++;
    }
}
echo "Total fixed by keywords: $count\n";

// Also check if any rooms have the same bad images
$stmtRooms = $conn->query("SELECT id, name, image_url FROM rooms");
$rooms = $stmtRooms->fetchAll(PDO::FETCH_ASSOC);
$rCount = 0;
foreach ($rooms as $r) {
    $isBad = false;
    foreach ($badKeywords as $kw) {
        if (stripos($r['image_url'], $kw) !== false) {
            $isBad = true;
            break;
        }
    }
    if ($isBad || empty($r['image_url'])) {
        $newImg = $fallbacks[array_rand($fallbacks)];
        $update = $conn->prepare("UPDATE rooms SET image_url = ? WHERE id = ?");
        $update->execute([$newImg, $r['id']]);
        $rCount++;
    }
}
echo "Total room images fixed: $rCount\n";
