<?php

define('DeptSD_DB_SERVER', 'localhost');
define('DeptSD_DB_USERNAME', 'u654537059_ksdsp');
define('DeptSD_DB_PASSWORD', '1979721_Sa');
define('DeptSD_DB_NAME', 'u654537059_sdsp');

try {
    $pdo_deptsd = new PDO(
        "mysql:host=" . DeptSD_DB_SERVER . ";dbname=" . DeptSD_DB_NAME . ";charset=utf8mb4", 
        DeptSD_DB_USERNAME, 
        DeptSD_DB_PASSWORD
    );
    $pdo_deptsd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect to PaySlip DB. " . $e->getMessage());
}
?>
