<?php

define('Front_Office_DB_SERVER', 'localhost');
define('Front_Office_DB_USERNAME', 'u654537059_kasds');
define('Front_Office_DB_PASSWORD', '1979721_Sa');
define('Front_Office_DB_NAME', 'u654537059_Front_Office');

try {
    $pdo_front_office = new PDO(
        "mysql:host=" . Front_Office_DB_SERVER . ";dbname=" . Front_Office_DB_NAME . ";charset=utf8mb4", 
        Front_Office_DB_USERNAME, 
        Front_Office_DB_PASSWORD
    );
    $pdo_front_office->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect to PaySlip DB. " . $e->getMessage());
}


?>