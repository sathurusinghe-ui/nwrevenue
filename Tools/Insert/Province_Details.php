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
$selprovinceno = isset($_POST["selprovinceno"]) ? test_input($_POST["selprovinceno"]) : '';
$provinceno    = isset($_POST["provinceno"]) ? test_input($_POST["provinceno"]) : '';
$provincecode  = isset($_POST["provincecode"]) ? test_input($_POST["provincecode"]) : '';
$provincenames = isset($_POST["provincenames"]) ? test_input($_POST["provincenames"]) : '';
$provincenamet = isset($_POST["provincenamet"]) ? test_input($_POST["provincenamet"]) : '';
$provincenamee = isset($_POST["provincenamee"]) ? test_input($_POST["provincenamee"]) : '';
$provinceweb   = isset($_POST["provinceweb"]) ? test_input($_POST["provinceweb"]) : '';
$apipath   = isset($_POST["apipath"]) ? test_input($_POST["apipath"]) : '';
$bankcertprefix   = isset($_POST["bankcertprefix"]) ? test_input($_POST["bankcertprefix"]) : '';
$defslipprefix   = isset($_POST["defslipprefix"]) ? test_input($_POST["defslipprefix"]) : '';

if ($selprovinceno === '00' || empty($provinceno)) { 
    echo "Pl. Insert Correct Province"; 
    exit; 
}

$txt1='';
$txt1 .= "\nProvince No : " . $provinceno ;
$txt1 .= "\nProvince Code : " . $provincecode ;
$txt1 .= "\nProvince Name : " . $provincenames. " " . $provincenamet."" . $provincenamee ;
$txt1 .= "\nProvince Web : " . $provinceweb ;
$txt1 .= "\nProvince API Path : " . $apipath;
$txt1 .= "\nProvince Bank Cert Prefix : " . $bankcertprefix ;
$txt1 .= "\nProvince Def Slip Prefix : " . $defslipprefix ;

$addyear = date("Y");

$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Province_Details.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Province Details Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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



// Check Existence in PCName table
$sqlLandRegAve = "SELECT COUNT(*) FROM PCName WHERE PCID = :provinceno";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':provinceno' => $provinceno]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    // UPDATE Query
    $sqlEditLandReg = "UPDATE PCName SET 
        PCCode = :provincecode, 
        PCNameS = :provincenames, 
        PCNameT = :provincenamet, 
        PCNameE = :provincenamee, 
        PCWebSiteName = :provinceweb, 
        APIPath = :apipath, 
        BankCertPrefix = :bankcertprefix, 
        DefSlipPrefix = :defslipprefix, 
        AddLoger = :user, 
        AddDate = :nowday, 
        AddTime = :nowtime 
        WHERE PCID = :provinceno";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':provincecode'  => $provincecode,
        ':provincenames' => $provincenames, 
        ':provincenamet' => $provincenamet, 
        ':provincenamee' => $provincenamee, 
        ':provinceweb'   => $provinceweb,
        ':apipath'   => $apipath,
        ':bankcertprefix'   => $bankcertprefix,
        ':defslipprefix'   => $defslipprefix,
        ':user'          => $offuser, 
        ':nowday'        => $nowday, 
        ':nowtime'       => $nowtime, 
        ':provinceno'    => $provinceno
    ];
} else {
    // INSERT Query
    $sqlEditLandReg = "INSERT INTO PCName (
        PCID, PCCode, PCNameS, PCNameT, PCNameE, PCWebSiteName, 		
        APIPath, BankCertPrefix, DefSlipPrefix, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :provinceno, :provincecode, :provincenames, :provincenamet, :provincenamee, :provinceweb, 
        :apipath, :bankcertprefix, :defslipprefix, 
        :user, :nowday, :nowtime 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':provinceno'    => $provinceno, 
        ':provincecode'  => $provincecode,
        ':provincenames' => $provincenames, 
        ':provincenamet' => $provincenamet, 
        ':provincenamee' => $provincenamee, 
        ':provinceweb'   => $provinceweb,
        ':apipath'   => $apipath,
        ':bankcertprefix'   => $bankcertprefix,
        ':defslipprefix'   => $defslipprefix,
        ':user'          => $offuser, 
        ':nowday'        => $nowday, 
        ':nowtime'       => $nowtime
    ];
}

// **ලිපිය/දත්ත Database එකට Save වන ප්‍රධාන කොටස**
$stmtLandReg->execute($params);

$_SESSION['RefToolPC'] = 'ref';
header("Location: /Tools/Add/Province_Details.php"); 
exit();
?>