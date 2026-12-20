<?php

$trackerHost = getenv('DB_HOST') ?: 'revenue-mysql';
$trackerPort = getenv('DB_PORT') ?: '3306';
$trackerUser = getenv('DB_USER') ?: 'root';
$trackerPass = getenv('DB_PASS') ?: '';
$trackerDb   = getenv('DB_NAME_TRACKER') ?: 'Tracker';

define('Tracker_DB_SERVER', $trackerHost);
define('Tracker_DB_USERNAME', $trackerUser);
define('Tracker_DB_PASSWORD', $trackerPass);
define('Tracker_DB_NAME', $trackerDb);

try {
    $pdo_Tracker = new PDO(
        "mysql:host=" . Tracker_DB_SERVER . ";port=" . $trackerPort . ";dbname=" . Tracker_DB_NAME . ";charset=utf8mb4",
        Tracker_DB_USERNAME,
        Tracker_DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log("Tracker DB connection failed: " . $e->getMessage());
    die("ERROR: Could not connect to Tracker DB.");
}