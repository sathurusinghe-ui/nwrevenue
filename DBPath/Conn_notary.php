<?php
/* Docker Compose MySQL Settings */
define('DB_SERVERNotary', 'db'); 
define('DB_USERNAMENotary', 'root');
define('DB_PASSWORDNotary', '1979@7#21$Sa');
define('DB_NAMENotary', 'Notary'); 
 
/* Attempt to connect to MySQL database */
try{
    $pdo_notary = new PDO("mysql:host=" . DB_SERVERNotary . ";dbname=" . DB_NAMENotary . ";charset=utf8mb4", DB_USERNAMENotary, DB_PASSWORDNotary);
    // Set the PDO error mode to exception
    $pdo_notary->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("ERROR: Could not connect. " . $e->getMessage());
}