<?php
/* OpenShift / Environment MySQL Settings */
$dbHost = getenv('DB_HOST') ?: 'revenue-mysql';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') ?: '';
$dbName = getenv('DB_NAME') ?: 'Department';

define('DB_SERVER', $dbHost);
define('DB_USERNAME', $dbUser);
define('DB_PASSWORD', $dbPass);
define('DB_NAME', $dbName);

/* Attempt to connect to MySQL database */
try {
    $pdo_notsl = new PDO(
        "mysql:host=" . DB_SERVER . ";port=" . $dbPort . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USERNAME,
        DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log("Conn_notspprd DB connection failed: " . $e->getMessage());
    die("ERROR: Could not connect.");
}