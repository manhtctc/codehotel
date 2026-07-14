<?php
/**
 * StayEase - Database Configuration
 */

$host = 'localhost';
$db_name = 'stayease_db';
$username = 'root'; // XAMPP default
$password = '';     // XAMPP default

try {
    // Note: We don't specify dbname here so we can create it if it doesn't exist in seed.php
    $conn = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Select DB if it exists, otherwise it will be created by seed.php
    $conn->exec("USE `$db_name`");
} catch(PDOException $e) {
    // If database doesn't exist, just keep connection open (for seed.php to use)
    if($e->getCode() == 1049) {
        $conn = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } else {
        echo "Connection Error: " . $e->getMessage();
    }
}
?>
