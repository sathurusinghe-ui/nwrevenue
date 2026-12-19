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

// Auto Log Off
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
if ($offuser == '') { 
    header("Location: " . $provwebhttp); 
    exit();
}

$offper = $_SESSION['offper_sd'] ?? '';

$arrivaltime = $_SESSION['totime'] ?? '';
$arrivaldate = $_SESSION['today'] ?? '';
$ipadd       = $_SESSION['ipadd'] ?? '';
$clientna    = $_SESSION['clientna'] ?? '';
$conna       = $_SESSION['conna'] ?? '';
$cityna      = $_SESSION['cityna'] ?? '';
$patha       = $_SESSION['patha'] ?? '';

// Permission Check
if ($offper !== 'DeptSup') { 
    header("Location: " . $provwebhttp);  
    exit(); 
}   

// Array Initialization (Undefined variable errors )
$LineS = []; $LineT = []; $LineE = []; $LineH = [];

// 0 To 50
for ($x = 0; $x <= 50; $x++) {
    $LineS[$x] = isset($_REQUEST['LS' . $x]) ? test_input($_REQUEST['LS' . $x]) : '';
    $LineT[$x] = isset($_REQUEST['LT' . $x]) ? test_input($_REQUEST['LT' . $x]) : '';
    $LineE[$x] = isset($_REQUEST['LE' . $x]) ? test_input($_REQUEST['LE' . $x]) : '';
}

if ($offper === 'DeptSup') {
    for ($x = 0; $x <= 50; $x++) {
        $LineH[$x] = isset($_REQUEST['LH' . $x]) ? test_input($_REQUEST['LH' . $x]) : '';
    }
}

$txt1 = '';

try {
    for ($x = 0; $x <= 50; $x++) {
        $lh  = $LineH[$x] ?? '';
        $le  = $LineE[$x] ?? '';
        $ls  = $LineS[$x] ?? '';
        $lt  = $LineT[$x] ?? '';
		$ut  = $le . " " .$ls ." ".$lt; 

        // if Data then Process
        if ($le !== '' || $ls !== '' || $lt !== '' || $lh !== '') {
            
            $txt1 .= "\n" . $x . " -\t " . $lh . ">>\t" . $le . "\t" . $ls . "\t" . $lt;

            // are There Record
            $stmtCheck = $pdo_notsl->prepare("SELECT Code FROM User_Type WHERE Code = :code");
            $stmtCheck->execute([':code' => $lh]);

            if ($stmtCheck->rowCount() > 0) {
                // UPDATE Queries
                if ($offper === 'DeptSup') {
                    $sqlUpdate = "UPDATE User_Type SET 
                        UserType = :ut, UserTypeE = :le, UserTypeS = :ls, UserTypeT = :lt
                        WHERE Code = :code";
                    
                    $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);
                    $stmtUpdate->execute([
                        ':ut' => $ut, ':le' => $le, ':ls' => $ls, ':lt' => $lt,
                        ':code' => $lh
                    ]);
                } else {
                    $sqlUpdate = "UPDATE User_Type SET UserType = :ut, UserTypeE = :le, UserTypeS = :ls, UserTypeT = :lt WHERE Code = :code";
                    $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);
                    $stmtUpdate->execute([':ut' => $ut, ':le' => $le, ':ls' => $ls, ':lt' => $lt, ':code' => $lh]);
                }
            } else {
                // INSERT Query
                if ($offper === 'DeptSup') {
                    $sqlInsert = "INSERT INTO User_Type 
                        (UserType, UserTypeE, UserTypeS, UserTypeT, Code) 
                        VALUES (:ut, :le, :ls, :lt, :lh)";
                    
                    $stmtInsert = $pdo_notsl->prepare($sqlInsert);
                    $stmtInsert->execute([
                        ':ut' => $ut, ':le' => $le, ':ls' => $ls, ':lt' => $lt, ':lh' => $lh
                    ]);
                }
            }
        }
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}



// Login Details & Logging
date_default_timezone_set("Asia/Colombo");
$add_date = date("Y-m-d");
$add_time = date("H:i:s");
$addyear  = date("Y");

$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_User_Type.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New User Type Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
           " \n by : - IP: " . ($ipadd ?? 'No IP') . 
           " - CN - " . ($clientna ?? '') . 
           " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
           " - DT: " . $add_date . " - " . $add_time .
           " \n : " . ($txt1 ?? 'No Data') . 
           "\n------------------------------------------------------------------- ";
            
    fwrite($myfile, $txt);
    fclose($myfile);
} else {
    error_log("Unable to write web history log to: " . $file_path);
}


$_SESSION['RefToolUserType'] = 'ref';
header("Location: /Tools/Add/User_Type.php");
exit();
?>