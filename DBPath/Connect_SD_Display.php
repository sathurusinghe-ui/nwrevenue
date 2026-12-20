<?php

/* Database config */
$servername = "localhost";
$username = "u654537059_ksdsp";
$password = "1979721_Sa";
$dbname = "u654537059_sdsp";

// Create connection
$connsd = new mysqli($servername, $username, $password, $dbname);
// Check connection
if ($connsd->connect_error) {
die("Connection failed: " . $connsd->connect_error);
} 

?>