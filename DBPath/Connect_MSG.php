



<?php
/* Database credentials. Assuming you are running MySQL
server with default setting (user 'root' with no password) */
define('DB_SERVER_MSG', 'localhost');
define('DB_USERNAME_MSG', 'u654537059_KapMSG');
define('DB_PASSWORD_MSG', '1979721_Sa');
define('DB_NAME_MSG', 'u654537059_MSG');
 
/* Attempt to connect to MySQL database */
try{
    $pdo_msg = new PDO("mysql:host=" . DB_SERVER_MSG . ";dbname=" . DB_NAME_MSG, DB_USERNAME_MSG, DB_PASSWORD_MSG);
    // Set the PDO error mode to exception
    $pdo_msg->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("ERROR: Could not connect. " . $e->getMessage());
}
?>