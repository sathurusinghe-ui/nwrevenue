
<?php
/* Database credentials. Assuming you are running MySQL
server with default setting (user 'root' with no password) */
define('DB_SERVERSPPRD', 'localhost');
define('DB_USERNAMESPPRD', 'u654537059_kapsp');
define('DB_PASSWORDSPPRD', '1979721_Sa');
define('DB_NAMESPPRD', 'u654537059_spprd');
 
/* Attempt to connect to MySQL database */
try{
    $pdo_spprd = new PDO("mysql:host=" . DB_SERVERSPPRD . ";dbname=" . DB_NAMESPPRD, DB_USERNAMESPPRD, DB_PASSWORDSPPRD);
    // Set the PDO error mode to exception
    $pdo_spprd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("ERROR: Could not connect. " . $e->getMessage());
}
?>