<?php

define('Notary_DB_SERVER', 'localhost');
define('Notary_DB_USERNAME', 'u654537059_Not_SP');
define('Notary_DB_PASSWORD', '1979721_Sa');
define('Notary_DB_NAME', 'u654537059_Notary');

try {
    $pdo_notary = new PDO(
        "mysql:host=" . Notary_DB_SERVER . ";dbname=" . Notary_DB_NAME . ";charset=utf8mb4", 
        Notary_DB_USERNAME, 
        Notary_DB_PASSWORD
    );
    $pdo_notary->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect to NIC DB. " . $e->getMessage());
}
?>