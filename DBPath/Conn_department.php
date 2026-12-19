<?php
/* Docker Compose MySQL Settings */
define('DB_SERVERDepartment', 'db'); 
define('DB_USERNAMEDepartment', 'root');
define('DB_PASSWORDDepartment', '1979@7#21$Sa');
define('DB_NAMEDepartment', 'Department'); 
 
/* Attempt to connect to MySQL database */
try{
    $pdo_department = new PDO("mysql:host=" . DB_SERVERDepartment . ";dbname=" . DB_NAMEDepartment . ";charset=utf8mb4", DB_USERNAMEDepartment, DB_PASSWORDDepartment);
    // Set the PDO error mode to exception
    $pdo_department->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("ERROR: Could not connect. " . $e->getMessage());
}