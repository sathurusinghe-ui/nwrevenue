<?php

define('NIC_DB_SERVER', 'localhost');
define('NIC_DB_USERNAME', 'u654537059_kelec');
define('NIC_DB_PASSWORD', '1979721_Sa');
define('NIC_DB_NAME', 'u654537059_Election');

try {
    $pdo_nic = new PDO(
        "mysql:host=" . NIC_DB_SERVER . ";dbname=" . NIC_DB_NAME . ";charset=utf8mb4", 
        NIC_DB_USERNAME, 
        NIC_DB_PASSWORD
    );
    $pdo_nic->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect to NIC DB. " . $e->getMessage());
}
?>