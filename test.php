<?php
require 'config/database.php';
$stmt = $conn->query("SELECT name FROM locations");
$locs = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($locs as $l) {
    echo "'" . $l['name'] . "' (" . bin2hex($l['name']) . ")\n";
}
?>
