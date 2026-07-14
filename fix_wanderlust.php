<?php
require_once 'config/database.php';
$img = 'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?q=80&w=800&auto=format&fit=crop';
$stmt = $conn->prepare("UPDATE hotels SET image_url = ? WHERE image_url LIKE '%819184689%' OR name LIKE '%Wanderlust%'");
$stmt->execute([$img]);
echo "Fixed Wanderlust image!\n";
