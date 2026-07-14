<?php
require 'config/database.php';

$images = [
    'Vịnh Hạ Long' => 'https://images.unsplash.com/photo-1528127269322-539801943592?q=80&w=400',
    'Phú Quốc' => 'https://images.unsplash.com/photo-1538332576228-eb5b4c4de6f5?q=80&w=400',
    'Đà Nẵng' => 'https://images.unsplash.com/photo-1559592413-7cec4d0cae2b?q=80&w=400',
    'Sapa' => 'https://images.unsplash.com/photo-1549488344-1f9b8d2bd1f3?q=80&w=400',
    'Hà Nội' => 'https://images.unsplash.com/photo-1583417319070-4f69d20ea5ce?q=80&w=400',
    'Nha Trang' => 'https://images.unsplash.com/photo-1587399859598-6ce2b02f6eaf?q=80&w=400',
    'Hội An' => 'https://images.unsplash.com/photo-1559556880-998db69cda44?q=80&w=400',
    'Đà Lạt' => 'https://images.unsplash.com/photo-1586524345511-20921cb97bf2?q=80&w=400'
];

foreach ($images as $name => $url) {
    $stmt = $conn->prepare("UPDATE locations SET image_url = :url WHERE name = :name");
    $stmt->execute(['url' => $url, 'name' => $name]);
    echo "Updated $name\n";
}
echo "Done";
?>
