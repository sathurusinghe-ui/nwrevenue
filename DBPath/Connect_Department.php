<?php

$departmentHost = getenv('DB_HOST') ?: 'revenue-mysql';
$departmentPort = getenv('DB_PORT') ?: '3306';
$departmentUser = getenv('DB_USER') ?: 'root';
$departmentPass = getenv('DB_PASS') ?: '';
$departmentDb   = getenv('DB_NAME_Department') ?: 'Department';

define('Department_DB_SERVER', $departmentHost);
define('Department_DB_USERNAME', $departmentUser);
define('Department_DB_PASSWORD', $departmentPass);
define('Department_DB_NAME', $departmentDb);

try {
    $pdo_Department = new PDO(
        "mysql:host=" . Department_DB_SERVER . ";port=" . $trackerPort . ";dbname=" . Department_DB_NAME . ";charset=utf8mb4",
        Department_DB_USERNAME,
        Department_DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log("Department DB connection failed: " . $e->getMessage());
    die("ERROR: Could not connect to Department DB.");
}