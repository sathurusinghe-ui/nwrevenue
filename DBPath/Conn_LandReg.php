<?php
/* Docker Compose MySQL Settings */
define('DB_SERVERLand', 'db'); // Docker container service name එක (localhost වෙනුවට db)
define('DB_USERNAMELand', 'root');
define('DB_PASSWORDLand', '1979@7#21$Sa');
define('DB_NAMELand', 'LandReg'); // docker-compose.yml හි ඇති MYSQL_DATABASE නමය
 
/* Attempt to connect to MySQL database */
try{
    $pdo_landreg = new PDO("mysql:host=" . DB_SERVERLand . ";dbname=" . DB_NAMELand . ";charset=utf8mb4", DB_USERNAMELand, DB_PASSWORDLand);
    // Set the PDO error mode to exception
    $pdo_landreg->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("ERROR: Could not connect. " . $e->getMessage());
}