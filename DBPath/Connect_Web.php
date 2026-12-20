<?php
/* Database credentials. Assuming you are running MySQL
server with default setting (user 'root' with no password) */
define('DB_SERVER_Web', 'localhost');
define('DB_USERNAME_Web', 'u654537059_kapwe');
define('DB_PASSWORD_Web', '1979721_Sa');
define('DB_NAME_Web', 'u654537059_websp');
 
/* Attempt to connect to MySQL database */
try{
    $pdo_web = new PDO("mysql:host=" . DB_SERVER_Web . ";dbname=" . DB_NAME_Web, DB_USERNAME_Web, DB_PASSWORD_Web);
    // Set the PDO error mode to exception
    $pdo_web->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("ERROR: Could not connect. " . $e->getMessage());
}