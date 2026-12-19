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
$seldistno = isset($_POST["seldistno"]) ? test_input($_POST["seldistno"]) : '';
$province  = isset($_POST["province"]) ? test_input($_POST["province"]) : '';
$distnoa   = isset($_POST["distnoa"]) ? test_input($_POST["distnoa"]) : '';
$distno    = isset($_POST["distno"]) ? test_input($_POST["distno"]) : '';
$distnames = isset($_POST["distnames"]) ? test_input($_POST["distnames"]) : '';
$distnamet = isset($_POST["distnamet"]) ? test_input($_POST["distnamet"]) : '';
$distnamee = isset($_POST["distnamee"]) ? test_input($_POST["distnamee"]) : '';
$distname  = trim($distnamee . " " . $distnames . " " . $distnamet);

if ($seldistno === '00' || empty($distno)) { 
    echo "Pl. Insert Correct District"; 
    exit; 
}


// Get Province Details with Fallbacks
$provinceno = $province;
$provincename = ''; $provincenames = ''; $provincenamet = ''; $provincenamee = '';
//echo $provinceno; exit;
$sqlpc = "SELECT PCID,  PCNameS, PCNameT, PCNameE FROM PCName WHERE PCID = ? LIMIT 1";
$stmtpc = $pdo_notsl->prepare($sqlpc);
$stmtpc->execute([$province]);

if ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
    $provinceno   = $rowpc['PCID'] ?? $province;
   // $provincename = $rowpc['PCName'] ?? '';
    $provincenames = $rowpc['PCNameS'] ?? '';
    $provincenamet = $rowpc['PCNameT'] ?? '';
    $provincenamee = $rowpc['PCNameE'] ?? '';
}
$provincename= $provincenamee." ".$provincenames." ".$provincenamet;
//echo $province."--".$provincename."-".$provincenames; exit;
// History Text Log Preparation
$txt1  = "\nProvince  : " . $provincename;
$txt1 .= "\nDist No   : " . $distno;
$txt1 .= "\nDist Name : " . $distname;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_District.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New District Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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
$sqlLandRegAve = "SELECT COUNT(*) FROM GS_Div WHERE DistNo = :distnoa";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':distnoa' => $distnoa]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    $sqlEditLandReg = "UPDATE GS_Div SET 
        PC = :provinceno, 
        PCName = :provincename,
        PCNameS = :provincenames, 
        PCNameT = :provincenamet, 
        PCNameE = :provincenamee, 
        DistNo = :distno, 
        DistName = :distname,
        DistNameS = :distnames, 
        DistNameT = :distnamet, 
        DistNameE = :distnamee, 
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE DistNo = :distnoa";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':provinceno'   => $provinceno,
        ':provincename'  => $provincename,
        ':provincenames' => $provincenames, 
        ':provincenamet' => $provincenamet, 
        ':provincenamee' => $provincenamee,
        ':distno'        => $distno,
        ':distname'      => $distname,
        ':distnames'     => $distnames, 
        ':distnamet'     => $distnamet, 
        ':distnamee'     => $distnamee, 
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time, 
        ':distnoa'       => $distnoa
    ];
} else {
    $sqlEditLandReg = "INSERT INTO GS_Div (
        PC, PCName, PCNameS, PCNameT, PCNameE, 
        DistNo, DistName, DistNameS, DistNameT, DistNameE, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :provinceno, :provincename, :provincenames, :provincenamet, :provincenamee, 
        :distno, :distname, :distnames, :distnamet, :distnamee, 
        :user, :add_date, :add_time 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':provinceno'    => $provinceno, 
        ':provincename'  => $provincename,
        ':provincenames' => $provincenames, 
        ':provincenamet' => $provincenamet, 
        ':provincenamee' => $provincenamee,
        ':distno'        => $distno, 
        ':distname'      => $distname,
        ':distnames'     => $distnames, 
        ':distnamet'     => $distnamet, 
        ':distnamee'     => $distnamee,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolDistrict'] = 'ref';
header("Location: /Tools/Add/District.php"); 
exit();
?>