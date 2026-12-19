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
$selbankno = isset($_POST["selbankno"]) ? test_input($_POST["selbankno"]) : '';
$bankcode  = isset($_POST["bankcode"]) ? test_input($_POST["bankcode"]) : '';
$banknames = isset($_POST["banknames"]) ? test_input($_POST["banknames"]) : '';
$banknamet = isset($_POST["banknamet"]) ? test_input($_POST["banknamet"]) : '';
$banknamee = isset($_POST["banknamee"]) ? test_input($_POST["banknamee"]) : '';

if ($selbankno === '00' || empty($bankcode)) { 
    echo "Pl. Insert Correct Bank"; 
    exit; 
}

$txt1='';
$txt1 .= "\nBank Code : " . $bankcode ;
$txt1 .= "\nBank Name : " . $banknames. " " . $banknamet."" . $banknamee ;

$addyear = date("Y");

$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Bank.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Bank Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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



// Check Existence in BankName table
$sqlLandRegAve = "SELECT COUNT(*) FROM bank_name WHERE BankCode = :bankno";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':bankno' => $selbankno]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    // UPDATE Query
    $sqlEditLandReg = "UPDATE bank_name SET 
        BankCode = :bankcode, 
        BankNameS = :banknames, 
        BankNameT = :banknamet, 
        BankNameE = :banknamee, 
        AddLoger = :user, 
        AddDate = :nowday, 
        AddTime = :nowtime 
        WHERE BankCode = :bankno";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':bankcode'  => $bankcode,
        ':banknames' => $banknames, 
        ':banknamet' => $banknamet, 
        ':banknamee' => $banknamee,
        ':user'          => $offuser, 
        ':nowday'        => $nowday, 
        ':nowtime'       => $nowtime, 
        ':bankno'    => $selbankno
    ];
} else {
    // INSERT Query
    $sqlEditLandReg = "INSERT INTO bank_name (
        BankCode, BankNameS, BankNameT, BankNameE, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :bankcode, :banknames, :banknamet, :banknamee,
        :user, :nowday, :nowtime 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':bankcode'  => $bankcode,
        ':banknames' => $banknames, 
        ':banknamet' => $banknamet, 
        ':banknamee' => $banknamee, 
        ':user'          => $offuser, 
        ':nowday'        => $nowday, 
        ':nowtime'       => $nowtime
    ];
}

// **ලිපිය/දත්ත Database එකට Save වන ප්‍රධාන කොටස**
$stmtLandReg->execute($params);

$_SESSION['RefToolBank'] = 'ref';
header("Location: /Tools/Add/Bank.php"); 
exit();
?>