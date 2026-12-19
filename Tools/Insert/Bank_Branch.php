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
    return $data; 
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
$add_date = date("Y-m-d");
$add_time = date("H:i:s");

// POST Variables Safe Initialization
$selbranchno = isset($_POST["selbranchno"]) ? test_input($_POST["selbranchno"]) : '';
$bank  = isset($_POST["bank"]) ? test_input($_POST["bank"]) : '';
//$branchnoa   = isset($_POST["branchnoa"]) ? test_input($_POST["branchnoa"]) : '';
$branchcode    = isset($_POST["branchcode"]) ? test_input($_POST["branchcode"]) : '';
$branchnames = isset($_POST["branchnames"]) ? test_input($_POST["branchnames"]) : '';
$branchnamet = isset($_POST["branchnamet"]) ? test_input($_POST["branchnamet"]) : '';
$branchnamee = isset($_POST["branchnamee"]) ? test_input($_POST["branchnamee"]) : '';
$branchname  = trim($branchnamee . " " . $branchnames . " " . $branchnamet);

if ($selbranchno === '00' || empty($branchcode)) { 
    echo "Pl. Insert Correct Bank Branch"; 
    exit; 
}

$bankbranchcode = $bank."".$branchcode;

// Get Province Details with Fallbacks
$bankcode = $bank;
$bankname = ''; $banknames = ''; $banknamet = ''; $banknamee = '';
//echo $bankno; exit;
$sqlpc = "SELECT BankCode,  BankNameS, BankNameT, BankNameE FROM bank_name WHERE BankCode = ? LIMIT 1";
$stmtpc = $pdo_notsl->prepare($sqlpc);
$stmtpc->execute([$bank]);

if ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
    $bankcode   = $rowpc['BankCode'] ?? $bank;
   // $bankname = $rowpc['PCName'] ?? '';
    $banknames = $rowpc['BankNameS'] ?? '';
    $banknamet = $rowpc['BankNameT'] ?? '';
    $banknamee = $rowpc['BankNameE'] ?? '';
}
$bankname= $banknamee." ".$banknames." ".$banknamet;
//echo $bank."--".$bankname."-".$banknames; exit;
// History Text Log Preparation
$txt1  = "\nBank  : " . $bankname;
$txt1 .= "\nBranch Code   : " . $branchcode;
$txt1 .= "\nBranch Name : " . $branchname;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Bank_Branch.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Bank Branch Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
           " \n by : - IP: " . ($ipadd ?? 'No IP') . 
           " - CN - " . ($clientna ?? '') . 
           " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
           " - DT: " . $add_date . " - " . $add_time .
           " \n : " . $txt1 . 
           "\n------------------------------------------------------------------- ";
            
    fwrite($myfile, $txt);
    fclose($myfile);
} else {
    error_log("Unable to write web history log to: " . $file_path);
}

// Check Existence in GS_Div table
$sqlLandRegAve = "SELECT COUNT(*) FROM bank_branch_name WHERE BranchCode = :branchnoa";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':branchnoa' => $selbranchno]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    $sqlEditLandReg = "UPDATE bank_branch_name SET 
        Bank = :bankcode, 
        BranchCode = :bankbranchcode, 
        BankBranchCode = :branchcode, 
        BranchAll = :branchname,
        BranchNameS = :branchnames, 
        BranchNameT = :branchnamet, 
        BranchNameE = :branchnamee, 
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE BranchCode = :branchnoa";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':bankcode'   => $bankcode,
        ':bankbranchcode'        => $bankbranchcode,
        ':branchcode'        => $branchcode,
        ':branchname'      => $branchname,
        ':branchnames'     => $branchnames, 
        ':branchnamet'     => $branchnamet, 
        ':branchnamee'     => $branchnamee, 
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time, 
        ':branchnoa'       => $selbranchno
    ];
} else {
    $sqlEditLandReg = "INSERT INTO bank_branch_name (
        Bank, 
        BranchCode, BankBranchCode, BranchAll, BranchNameS, BranchNameT, BranchNameE, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :bankcode, 
        :bankbranchcode, :branchcode, :branchname, :branchnames, :branchnamet, :branchnamee, 
        :user, :add_date, :add_time 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':bankcode'    => $bankcode, 
        ':bankbranchcode'        => $bankbranchcode, 
        ':branchcode'        => $branchcode, 
        ':branchname'      => $branchname,
        ':branchnames'     => $branchnames, 
        ':branchnamet'     => $branchnamet, 
        ':branchnamee'     => $branchnamee,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolBankBranch'] = 'ref';
header("Location: /Tools/Add/Bank_Branch.php"); 
exit();
?>