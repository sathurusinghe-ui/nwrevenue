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
$sellandregno = isset($_POST["selqlandregno"]) ? test_input($_POST["selqlandregno"]) : '';
$province     = isset($_POST["province"]) ? test_input($_POST["province"]) : '';
$dist         = isset($_POST["dist"]) ? test_input($_POST["dist"]) : '';
$landregnoa   = isset($_POST["sellandregno"]) ? test_input($_POST["sellandregno"]) : '';
$landregno    = isset($_POST["landregno"]) ? test_input($_POST["landregno"]) : '';
$landregnames = isset($_POST["landregnames"]) ? test_input($_POST["landregnames"]) : '';
$landregnamet = isset($_POST["landregnamet"]) ? test_input($_POST["landregnamet"]) : '';
$landregnamee = isset($_POST["landregnamee"]) ? test_input($_POST["landregnamee"]) : '';
$landregname  = trim($landregnamee . " " . $landregnames . " " . $landregnamet);

if ($sellandregno === '00' || empty($landregno)) { 
    echo "Pl. Insert Correct Land Reg"; 
    exit; 
}

// Dynamic Code Generation
$landregcode = $province . '' . $dist . '' . $landregno;

// Get Province Details with Fallbacks
$provinceno = $province;
$provincename = ''; $provincenames = ''; $provincenamet = ''; $provincenamee = '';
$sqlpc = "SELECT PC, PCName, PCNameS, PCNameT, PCNameE FROM GS_Div WHERE PC = ? LIMIT 1";
$stmtpc = $pdo_notsl->prepare($sqlpc);
$stmtpc->execute([$province]);

if ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
    $provinceno    = $rowpc['PC'] ?? $province;
    $provincename  = $rowpc['PCName'] ?? '';
    $provincenames = $rowpc['PCNameS'] ?? '';
    $provincenamet = $rowpc['PCNameT'] ?? '';
    $provincenamee = $rowpc['PCNameE'] ?? '';
}

// Get Dist Details with Fallbacks
$distno = $dist;
$distname = ''; $distnames = ''; $distnamet = ''; $distnamee = '';
$sqldist = "SELECT DistNo, DistName, DistNameS, DistNameT, DistNameE FROM GS_Div WHERE DistNo = ? LIMIT 1";
$stmtdist = $pdo_notsl->prepare($sqldist);
$stmtdist->execute([$dist]);

if ($rowdist = $stmtdist->fetch(PDO::FETCH_ASSOC)) {
    $distno    = $rowdist['DistNo'] ?? $dist;
    $distname  = $rowdist['DistName'] ?? '';
    $distnames = $rowdist['DistNameS'] ?? '';
    $distnamet = $rowdist['DistNameT'] ?? '';
    $distnamee = $rowdist['DistNameE'] ?? '';
}

// History Text Log Preparation
$txt1  = "\nProvince     : " . $provincename;
$txt1 .= "\nDistrict     : " . $distname;
$txt1 .= "\nLand Reg No  : " . $landregno;
$txt1 .= "\nLand Reg Name: " . $landregname;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Land_Registry.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Land Reg Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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

// -----------------------------------------------------------------
// 1. PROCESS LAND_REG TABLE
// -----------------------------------------------------------------
$sqlLandRegAve = "SELECT COUNT(*) FROM Land_Reg WHERE LandRegNo = :landregcode OR LandRegE = :landregnamee OR LandRegNo = :landregnoa";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([
    ':landregcode'  => $landregcode, 
    ':landregnamee' => $landregnamee,
    ':landregnoa'   => $landregnoa
]);

$existsLandReg = $stmtCheck->fetchColumn() > 0;

if ($existsLandReg) {
    $sqlEditLandReg = "UPDATE Land_Reg SET 
        LandReg_PC = :provinceno, 
        LandReg_Dist = :distno, 
        LandRegNo = :landregcode, 
        LandReg_No = :landregno, 
        LandRegName = :landregname,
        LandRegS = :landregnames, 
        LandRegT = :landregnamet, 
        LandRegE = :landregnamee,       
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE LandRegNo = :landregnoa OR LandRegE = :landregnamee OR LandRegNo = :landregcode";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':provinceno'   => $provinceno,
        ':distno'       => $distno,
        ':landregcode'  => $landregcode, 
        ':landregno'    => $landregno,
        ':landregname'  => $landregname,
        ':landregnames' => $landregnames, 
        ':landregnamet' => $landregnamet, 
        ':landregnamee' => $landregnamee, 
        ':user'         => $offuser, 
        ':add_date'     => $add_date, 
        ':add_time'     => $add_time, 
        ':landregnoa'   => $landregnoa
    ];
} else {
    $sqlEditLandReg = "INSERT INTO Land_Reg (
        LandReg_PC, LandReg_Dist, 
        LandRegNo, LandReg_No, LandRegName, LandRegS, LandRegT, LandRegE, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :provinceno, :distno, 
        :landregcode, :landregno, :landregname, :landregnames, :landregnamet, :landregnamee, 
        :user, :add_date, :add_time 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':provinceno'   => $provinceno, 
        ':distno'       => $distno, 
        ':landregcode'  => $landregcode, 
        ':landregno'    => $landregno, 
        ':landregname'  => $landregname,
        ':landregnames' => $landregnames, 
        ':landregnamet' => $landregnamet, 
        ':landregnamee' => $landregnamee,
        ':user'         => $offuser, 
        ':add_date'     => $add_date, 
        ':add_time'     => $add_time
    ];
}

$stmtLandReg->execute($params);
/*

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
		
		PC, PCName, PCNameS, PCNameT, PCNameE, 
        DistNo, DistName, DistNameS, DistNameT, DistNameE, 
		
        :provinceno, :provincename, :provincenames, :provincenamet, :provincenamee, 
        :distno, :distname, :distnames, :distnamet, :distnamee, 
        
		
		
		
*/
// -----------------------------------------------------------------
// 2. PROCESS GS_DIV TABLE
// -----------------------------------------------------------------
$sqlGSDivAve = "SELECT COUNT(*) FROM GS_Div WHERE LandRegNo = :landregcode OR LandRegNameE = :landregnamee OR LandRegNo = :landregnoa";
$stmtCheckGS = $pdo_notsl->prepare($sqlGSDivAve);
$stmtCheckGS->execute([
    ':landregcode'  => $landregcode, 
    ':landregnamee' => $landregnamee,
    ':landregnoa'   => $landregnoa
]);

$existsGS = $stmtCheckGS->fetchColumn() > 0;

if ($existsGS) {
    $sqlEditGSDiv = "UPDATE GS_Div SET 
        LandRegNo = :landregcode, 
        LandRegName = :landregname,
        LandRegNameS = :landregnames, 
        LandRegNameT = :landregnamet, 
        LandRegNameE = :landregnamee,      
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE LandRegNo = :landregnoa OR LandRegNameE = :landregnamee OR LandRegNo = :landregcode";

    $stmtGSDiv = $pdo_notsl->prepare($sqlEditGSDiv);
    $paramsGS = [       
        ':landregcode'   => $landregcode,
        ':landregname'   => $landregname,
        ':landregnames'  => $landregnames, 
        ':landregnamet'  => $landregnamet, 
        ':landregnamee'  => $landregnamee, 
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time, 
        ':landregnoa'    => $landregnoa
    ];
} else {
    $sqlEditGSDiv = "INSERT INTO GS_Div (	
		PC, PCName, PCNameS, PCNameT, PCNameE, 
        DistNo, DistName, DistNameS, DistNameT, DistNameE, 
        LandRegNo, LandRegName, LandRegNameS, LandRegNameT, LandRegNameE, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
		:provinceno, :provincename, :provincenames, :provincenamet, :provincenamee, 
        :distno, :distname, :distnames, :distnamet, :distnamee, 
        :landregcode, :landregname, :landregnames, :landregnamet, :landregnamee, 
        :user, :add_date, :add_time 
    )";

    $stmtGSDiv = $pdo_notsl->prepare($sqlEditGSDiv);
    $paramsGS = [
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
        ':landregcode'   => $landregcode, 
        ':landregname'   => $landregname,
        ':landregnames'  => $landregnames, 
        ':landregnamet'  => $landregnamet, 
        ':landregnamee'  => $landregnamee,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time
    ];
}

$stmtGSDiv->execute($paramsGS);

$_SESSION['RefToolLandReg'] = 'ref';
header("Location: /Tools/Add/Land_Registry.php"); 
exit();
?>