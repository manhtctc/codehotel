<?php
require_once 'config/database.php';

echo "=== UPDATING DATABASE IMAGES ===\n";

$replacements = [
    '1551882547-ff40c0d5bf8f' => '1582719478250-c89cae4dc85b',
    '1542314831-c53cd8b82006' => '1545324418-cc1a3fa10c00',
    '1542314831-c6a4d2706864' => '1566073771259-6a8506099945',
    '1596436889106-be35e843f6a6' => '1590490360182-c33d57733427',
    '1574643156929-51fa098b0394' => '1560200353-ce0a76b1d438',
    '1600011689032-26628de3f3be' => '1606402179428-a57976d71fa4',
    '1542321993-8fc36207c459' => '1455587734955-081b22074882',
    '1631049035634-c1e8f0e5e3e8' => '1611892440504-42a792e24d32',
    '1535827841776-24afc1e3f2d0' => '1529290130-4ca3753253ae',
    '1609956742013-e696328bc639' => '1505693416388-ac5ce068fe85',
    '1536270634288-0f199b5037d4' => '1566665797739-1674de7a421a',
    '1570788390886-f688009b02a2' => '1559592413-7cec4d0cae2b',
    '1509060464153-44667396260f' => '1528127269322-539801943592'
];

$tables = ['hotels', 'rooms', 'locations'];

$totalUpdated = 0;

foreach ($replacements as $oldId => $newId) {
    foreach ($tables as $table) {
        // Find matching rows
        $stmt = $conn->prepare("SELECT id, image_url FROM $table WHERE image_url LIKE ?");
        $stmt->execute(['%' . $oldId . '%']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($rows as $row) {
            $newUrl = str_replace($oldId, $newId, $row['image_url']);
            $update = $conn->prepare("UPDATE $table SET image_url = ? WHERE id = ?");
            $update->execute([$newUrl, $row['id']]);
            echo "  ✔ Updated $table ID {$row['id']} ($oldId -> $newId)\n";
            $totalUpdated++;
        }
    }
}

echo "Total database updates: $totalUpdated\n";
