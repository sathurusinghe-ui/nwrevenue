<?php

define('Insp_DB_SERVER', 'localhost');
define('Insp_DB_USERNAME', 'u654537059_KapIns');
define('Insp_DB_PASSWORD', '1979721_Sa');
define('Insp_DB_NAME', 'u654537059_Inspection');

try {
    $pdo_inspection = new PDO(
        "mysql:host=" . Insp_DB_SERVER . ";dbname=" . Insp_DB_NAME . ";charset=utf8mb4", 
        Insp_DB_USERNAME, 
        Insp_DB_PASSWORD
    );
    $pdo_inspection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect to PaySlip DB. " . $e->getMessage());
}
