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
    if (is_null($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8'); 
}

// Auto Log Off Logic
$inactivity_time = ($offlogofftime ?? 30) * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: ' . $provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

$offuser = $_SESSION['offuse_sd'] ?? '';
if (empty($offuser)) { 
    header("Location: " . $provwebhttp); 
    exit();
}
    
$offid    = $_SESSION['offuseid_sd'] ?? '';
$offper   = $_SESSION['offper_sd'] ?? '';
$offoffno = $_SESSION['offoffno_sd'] ?? ''; 
$lang     = $_SESSION['offlang_sd'] ?? 'en';

$ipadd = $_SESSION['ipadd'] ?? '';
$clientna = $_SESSION['clientna'] ?? '';
$conna = $_SESSION['conna'] ?? '';
$cityna = $_SESSION['cityna'] ?? '';
$writehistory = $_SESSION['writehistory'] ?? '';

date_default_timezone_set("Asia/Colombo");
$nowday  = date("Y-m-d");
$nowtime = date("H:i:s");

// POST Variables Safe Initialization
$selunitno = isset($_POST["selunitno"]) ? test_input($_POST["selunitno"]) : '';
$unitno    = isset($_POST["unitno"]) ? test_input($_POST["unitno"]) : '';
$unitnames = isset($_POST["unitnames"]) ? test_input($_POST["unitnames"]) : '';
$unitnamet = isset($_POST["unitnamet"]) ? test_input($_POST["unitnamet"]) : '';
$unitnamee = isset($_POST["unitnamee"]) ? test_input($_POST["unitnamee"]) : '';

if ($selunitno === '00' || empty($unitno)) { 
    echo "Pl. Insert Correct Unit"; 
    exit; 
}

$txt1='';
$txt1 .= "\nUnit No : " . $unitno ;
$txt1 .= "\nUnit Name : " . $unitnames. " " . $unitnamet."" . $unitnamee ;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Unit.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Unit Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
           " \n by : - IP: " . ($ipadd ?? 'No IP') . 
           " - CN - " . ($clientna ?? '') . 
           " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
           " - DT: " . $nowday . " - " . $nowtime .
           " \n : " . ($txt1 ?? 'No Data') . 
           "\n------------------------------------------------------------------- ";
            
    fwrite($myfile, $txt);
    fclose($myfile);
} else {
    error_log("Unable to write web history log to: " . $file_path);
}

// Check Existence in Unit table
$sqlLandRegAve = "SELECT COUNT(*) FROM unit WHERE No = :unitno";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':unitno' => $unitno]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    // UPDATE Query
    $sqlEditLandReg = "UPDATE unit SET 
        UnitS = :unitnames, 
        UnitT = :unitnamet, 
        UnitE = :unitnamee, 
        AddLoger = :user, 
        AddDate = :nowday, 
        AddTime = :nowtime 
        WHERE No = :unitno";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':unitnames' => $unitnames, 
        ':unitnamet' => $unitnamet, 
        ':unitnamee' => $unitnamee, 
        ':user'          => $offuser, 
        ':nowday'        => $nowday, 
        ':nowtime'       => $nowtime, 
        ':unitno'    => $unitno
    ];
} else {
    // INSERT Query
    $sqlEditLandReg = "INSERT INTO unit (
        No, UnitS, UnitT, UnitE,
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :unitno, :unitnames, :unitnamet, :unitnamee,
        :user, :nowday, :nowtime 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':unitno'    => $unitno, 
        ':unitnames' => $unitnames, 
        ':unitnamet' => $unitnamet, 
        ':unitnamee' => $unitnamee, 
        ':user'          => $offuser, 
        ':nowday'        => $nowday, 
        ':nowtime'       => $nowtime
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolUnit'] = 'ref';
header("Location: /Tools/Add/Unit.php"); 
exit();
?>