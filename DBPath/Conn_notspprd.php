<?php
/* Docker Compose MySQL Settings */
<<<<<<< HEAD
define('DB_SERVER', 'revenue-mysql'); // Docker container service name එක (localhost වෙනුවට db)
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '1979@7#21$Sa');
=======
define('DB_SERVER', 'localhost'); // Docker container service name එක (localhost වෙනුවට db)
define('DB_USERNAME', 'u654537059_sdsp');
define('DB_PASSWORD', '1979@7#21_Sa');
>>>>>>> 72e2fb5 (Migrate DBPath connection files for OpenShift)
define('DB_NAME', 'u654537059_stampduty'); // docker-compose.yml හි ඇති MYSQL_DATABASE නමය
 
/* Attempt to connect to MySQL database */
try{
    $pdo_notsl = new PDO("mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USERNAME, DB_PASSWORD);
    // Set the PDO error mode to exception
    $pdo_notsl->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("ERROR: Could not connect. " . $e->getMessage());
}
