<?php

define('PAYSLIP_DB_SERVER', 'localhost');
define('PAYSLIP_DB_USERNAME', 'u654537059_kpays');
define('PAYSLIP_DB_PASSWORD', '1979721_Sa');
define('PAYSLIP_DB_NAME', 'u654537059_PaySlipIssue');

try {
    $pdo_payslip_issue = new PDO(
        "mysql:host=" . PAYSLIP_DB_SERVER . ";dbname=" . PAYSLIP_DB_NAME . ";charset=utf8mb4", 
        PAYSLIP_DB_USERNAME, 
        PAYSLIP_DB_PASSWORD
    );
    $pdo_payslip_issue->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect to PaySlip DB. " . $e->getMessage());
}
?>