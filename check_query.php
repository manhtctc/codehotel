<?php
require_once 'config/database.php';

$search = '';
$location_id = 5;
$max_price = 1000;
$min_rating = 9.5;

$queryStr = "
    SELECT h.id, h.name, h.image_url, h.price, h.rating, l.name as location_name 
    FROM hotels h 
    JOIN locations l ON h.location_id = l.id
    WHERE 1=1
";
$params = [];

if ($location_id > 0) {
    $queryStr .= " AND h.location_id = ?";
    $params[] = $location_id;
}

if ($max_price > 0 && $max_price < 1000) {
    $queryStr .= " AND h.price <= ?";
    $params[] = $max_price;
}

if ($min_rating > 0) {
    $queryStr .= " AND h.rating >= ?";
    $params[] = $min_rating;
}

$queryStr .= " ORDER BY h.rating DESC";

$stmtHotels = $conn->prepare($queryStr);
$stmtHotels->execute($params);
$hotels = $stmtHotels->fetchAll(PDO::FETCH_ASSOC);

echo "Found " . count($hotels) . " hotels.\n";
foreach ($hotels as $hotel) {
    echo "ID: {$hotel['id']}, Name: {$hotel['name']}, Rating: {$hotel['rating']}, Price: {$hotel['price']}, Image: {$hotel['image_url']}\n";
}
