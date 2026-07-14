<?php
require_once 'config/database.php';

echo "=== TESTING UNIQUE IMAGE URLS ===\n";

$urls = [];

// Get hotel images
$stmt = $conn->query("SELECT DISTINCT image_url FROM hotels");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (!empty($row['image_url'])) {
        $urls[$row['image_url']] = 'hotel';
    }
}

// Get room images
$stmt = $conn->query("SELECT DISTINCT image_url FROM rooms");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (!empty($row['image_url'])) {
        $urls[$row['image_url']] = 'room';
    }
}

// Get location images
$stmt = $conn->query("SELECT DISTINCT image_url FROM locations");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (!empty($row['image_url'])) {
        $urls[$row['image_url']] = 'location';
    }
}

echo "Found " . count($urls) . " unique image URLs to test.\n";

$broken = [];
$checked = 0;

foreach ($urls as $url => $type) {
    $checked++;
    
    // Check using curl (head request for speed)
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
    
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($httpCode !== 200) {
        echo "  ✘ [$httpCode] $type URL is broken: $url\n";
        $broken[] = $url;
    } else {
        // Option to output success periodically to show progress
        if ($checked % 20 === 0) {
            echo "  Checked $checked/" . count($urls) . "...\n";
        }
    }
}

echo "\nTotal checked: $checked, Broken: " . count($broken) . "\n";
