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
if ($offper !== 'DeptSup' && $offper !== 'DeptAdm') { 
    header("Location: " . $provwebhttp);  
    exit(); 
}   

// Array Initialization (Undefined variable errors )
$LineS = []; $LineT = []; $LineE = []; $LineH = []; $LinkA = [];
$LineFSS = []; $LineFST = []; $LineFSE = []; $LineFBS = []; $LineFBT = []; $LineFBE = [];
$LineXS = []; $LineXT = []; $LineXE = []; $LineYS = []; $LineYT = []; $LineYE = [];
// 0 To 1200
for ($x = 0; $x <= 500; $x++) {
    $LineS[$x] = isset($_REQUEST['LS' . $x]) ? test_input($_REQUEST['LS' . $x]) : '';
    $LineT[$x] = isset($_REQUEST['LT' . $x]) ? test_input($_REQUEST['LT' . $x]) : '';
    $LineE[$x] = isset($_REQUEST['LE' . $x]) ? test_input($_REQUEST['LE' . $x]) : '';
}

if ($offper === 'DeptSup') {
    for ($x = 0; $x <= 500; $x++) {
        $LineH[$x] = isset($_REQUEST['LH' . $x]) ? test_input($_REQUEST['LH' . $x]) : '';
        $LinkA[$x] = isset($_REQUEST['LK' . $x]) ? test_input($_REQUEST['LK' . $x]) : '';		
		$LineFSS[$x] = isset($_REQUEST['LFSS' . $x]) ? test_input($_REQUEST['LFSS' . $x]) : '';
		$LineFBS[$x] = isset($_REQUEST['LFBS' . $x]) ? test_input($_REQUEST['LFBS' . $x]) : '';
		$LineXS[$x] = isset($_REQUEST['LXS' . $x]) ? test_input($_REQUEST['LXS' . $x]) : '';
		$LineYS[$x] = isset($_REQUEST['LYS' . $x]) ? test_input($_REQUEST['LYS' . $x]) : '';
		$LineFST[$x] = isset($_REQUEST['LFST' . $x]) ? test_input($_REQUEST['LFST' . $x]) : '';
		$LineFBT[$x] = isset($_REQUEST['LFBT' . $x]) ? test_input($_REQUEST['LFBT' . $x]) : '';
		$LineXT[$x] = isset($_REQUEST['LXT' . $x]) ? test_input($_REQUEST['LXT' . $x]) : '';
		$LineYT[$x] = isset($_REQUEST['LYT' . $x]) ? test_input($_REQUEST['LYT' . $x]) : '';
		$LineFSE[$x] = isset($_REQUEST['LFSE' . $x]) ? test_input($_REQUEST['LFSE' . $x]) : '';
		$LineFBE[$x] = isset($_REQUEST['LFBE' . $x]) ? test_input($_REQUEST['LFBE' . $x]) : '';
		$LineXE[$x] = isset($_REQUEST['LXE' . $x]) ? test_input($_REQUEST['LXE' . $x]) : '';
		$LineYE[$x] = isset($_REQUEST['LYE' . $x]) ? test_input($_REQUEST['LYE' . $x]) : '';
    }
}

$txt1 = '';

try {
    for ($x = 0; $x <= 500; $x++) {
        $lh  = $LineH[$x] ?? '';
        $le  = $LineE[$x] ?? '';
        $lfse  = $LineFSE[$x] ?? '';
        $lfbe  = $LineFBE[$x] ?? '';
        $lxe  = $LineXE[$x] ?? '';
        $lye  = $LineYE[$x] ?? '';
        $ls  = $LineS[$x] ?? '';
        $lfss  = $LineFSS[$x] ?? '';
        $lfbs  = $LineFBS[$x] ?? '';
        $lxs  = $LineXS[$x] ?? '';
        $lys  = $LineYS[$x] ?? '';
        $lt  = $LineT[$x] ?? '';
        $lfst  = $LineFST[$x] ?? '';
        $lfbt  = $LineFBT[$x] ?? '';
        $lxt  = $LineXT[$x] ?? '';
        $lyt  = $LineYT[$x] ?? '';
        $lka = $LinkA[$x] ?? '';

        // if Data then Process
        if ($le != '' || $ls != '' || $lt != '' || $lh != '') {
            
            $txt1 .= "\n" . $x . " -\t " . $lh . ">>\t" . $le . "\t" . $lfse . "\t" . $lfbe . "\t" . $lxe . "\t" . $lye . "\t" . $ls . "\t" . $lfss . "\t" . $lfbs . "\t" . $lxs . "\t" . $lys . "\t". $lt . "\t" . $lfst . "\t" . $lfbt . "\t" . $lxt . "\t" . $lyt . "\t" . $lka . "\t" . $ldo . "\t" . $lda . "\t" . $lds . "\t" . $llo . "\t" . $lla . "\t" . $lgo . "\t" . $lco . "\t" . $oth;

            // are There Record
            $stmtCheck = $pdo_notsl->prepare("SELECT No FROM Bank_Certificate_Dept_Prog WHERE No = :no");
            $stmtCheck->execute([':no' => $x]);

            if ($stmtCheck->rowCount() > 0) {
                // UPDATE Queries
                if ($offper === 'DeptSup') {
                    $sqlUpdate = "UPDATE Bank_Certificate_Dept_Prog SET 
                        WordE = :le, FontSizeE = :lfse, FontBoldE = :lfbe, CoXE = :lxe, CoYE = :lye, 
						WordS = :ls, FontSizeS = :lfss, FontBoldS = :lfbs, CoXS = :lxs, CoYS = :lys, 
						WordT = :lt, FontSizeT = :lfst, FontBoldT = :lfbt, CoXT = :lxt, CoYT = :lyt, WordH = :lh, LinkA = :lka 
                        WHERE No = :no";
                    
                    $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);
                    $stmtUpdate->execute([
                        ':le' => $le, ':lfse' => $lfse, ':lfbe' => $lfbe, ':lxe' => $lxe, ':lye' => $lye, 
						':ls' => $ls, ':lfss' => $lfss, ':lfbs' => $lfbs, ':lxs' => $lxs, ':lys' => $lys,
						':lt' => $lt, ':lfst' => $lfst, ':lfbt' => $lfbt, ':lxt' => $lxt, ':lyt' => $lyt, ':lh' => $lh, ':lka' => $lka,
                        ':no' => $x
                    ]);
                } else {
                    $sqlUpdate = "UPDATE Bank_Certificate_Dept_Prog SET WordE = :le, WordS = :ls, WordT = :lt WHERE No = :no";
                    $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);
                    $stmtUpdate->execute([':le' => $le, ':ls' => $ls, ':lt' => $lt, ':no' => $x]);
                }
            } else {
                // INSERT Query
                if ($offper === 'DeptSup') {
                    $sqlInsert = "INSERT INTO Bank_Certificate_Dept_Prog 
                        (No, WordE, FontSizeE, FontBoldE, CoXE, CoYE, WordS, FontSizeS, FontBoldS, CoXS, CoYS, WordT, FontSizeT, FontBoldT, CoXT, CoYT, WordH, LinkA) 
                        VALUES (:no, :le, :lfse, :lfbe, :lxe, :lye, :ls, :lfss, :lfbs, :lxs, :lys, :lt, :lfst, :lfbt, :lxt, :lyt, :lh, :lka)";
                    
                    $stmtInsert = $pdo_notsl->prepare($sqlInsert);
                    $stmtInsert->execute([
                        ':no' => $x, ':le' => $le, ':lfse' => $lfse, ':lfbe' => $lfbe, ':lxe' => $lxe, ':lye' => $lye,
						':ls' => $ls, ':lfss' => $lfss, ':lfbs' => $lfbs, ':lxs' => $lxs, ':lys' => $lys,
						':lt' => $lt, ':lfst' => $lfst, ':lfbt' => $lfbt, ':lxt' => $lxt, ':lyt' => $lyt, ':lh' => $lh, ':lka' => $lka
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

$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Setting/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Setting_Bank_Certificate.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n Bank Certificate Setting Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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

$ref = 'ref';
header("Location: /Setting/Add/Bank_Certificate.php?ref=$ref");
exit();
?>