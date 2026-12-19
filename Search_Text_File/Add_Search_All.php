<?php

ob_start();

    require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
    include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";

    if (session_status() === PHP_SESSION_NONE) {
    	require_once ROOT_PATH_NOT . 'DBPath/SessionHandler.php';
    	$handler = new DatabaseSessionHandler($pdo_notsl);
    	session_set_save_handler($handler, true);
    	session_start();
    }
    
    function test_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

// Auto Log Off සැකසුම්
$inactivity_time = $offlogofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

$offuser = $_SESSION['offuse_sd'] ?? '';
if ($offuser === '') { 
    header("Location: " . $provwebhttp); 
    exit();
}
      
$offper = $_SESSION['offper_sd'] ?? '';

if ($offper !== 'DeptSup' && $offper !== 'DeptAdm') { 
    header("Location: " . $provwebhttp); 
    exit();
}

date_default_timezone_set("Asia/Colombo");
$addyear = date("Y");

$addfolder = $_SESSION['AddFolder'] ?? '';
$addsearch = $_SESSION['AddSearch'] ?? '';

for ($x = 2021; $x <= $addyear; $x++) {
    $target_dir = ROOT_PATH_NOT . "History/Program/" . $x . "/" . trim($addfolder, '/') . "/";
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . $addsearch . ".txt";
    
    if (file_exists($file_path)) {
        $lines = file($file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES); 
        
        if ($lines !== false) {
            foreach ($lines as $line) {
                echo htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . "<br>";
            }
        } else {
            echo "File එක කියවීමට නොහැකි විය.";
        }
    } else {
      //  echo "සොයන ලද File එක සොයා ගැනීමට නැත: " . htmlspecialchars($file_path, ENT_QUOTES, 'UTF-8');
    }
}

?>