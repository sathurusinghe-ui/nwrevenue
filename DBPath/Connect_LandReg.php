<?php

define('LandReg_DB_SERVER', 'localhost');
define('LandReg_DB_USERNAME', 'u654537059_deedLandReg');
define('LandReg_DB_PASSWORD', '1979721_Sa');
define('LandReg_DB_NAME', 'u654537059_Deed');

try {
    $pdo_landreg = new PDO(
        "mysql:host=" . LandReg_DB_SERVER . ";dbname=" . LandReg_DB_NAME . ";charset=utf8mb4", 
        LandReg_DB_USERNAME, 
        LandReg_DB_PASSWORD
    );
    $pdo_landreg->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect to PaySlip DB. " . $e->getMessage());
}
?>