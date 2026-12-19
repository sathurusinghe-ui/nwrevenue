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
$seldsno = isset($_POST["seldsno"]) ? test_input($_POST["seldsno"]) : '';
$province  = isset($_POST["province"]) ? test_input($_POST["province"]) : '';
$dist    = isset($_POST["dist"]) ? test_input($_POST["dist"]) : '';
$dsnoa   = isset($_POST["seldsno"]) ? test_input($_POST["seldsno"]) : '';
$dsno   = isset($_POST["dsno"]) ? test_input($_POST["dsno"]) : '';
$dsnames = isset($_POST["dsnames"]) ? test_input($_POST["dsnames"]) : '';
$dsnamet = isset($_POST["dsnamet"]) ? test_input($_POST["dsnamet"]) : '';
$dsnamee = isset($_POST["dsnamee"]) ? test_input($_POST["dsnamee"]) : '';
$dsname  = trim($dsnamee . " " . $dsnames . " " . $dsnamet);

if ($seldsno === '00' || empty($dsno)) { 
    echo "Pl. Insert Correct DS Division"; 
    exit; 
}


// Get Province Details with Fallbacks
$provinceno = $province;
$provincename = ''; $provincenames = ''; $provincenamet = ''; $provincenamee = '';
$sqlpc = "SELECT PC, PCName, PCNameS, PCNameT, PCNameE FROM GS_Div WHERE PC = ? LIMIT 1";
$stmtpc = $pdo_notsl->prepare($sqlpc);
$stmtpc->execute([$province]);

if ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
    $provinceno   = $rowpc['PC'] ?? $province;
    $provincename = $rowpc['PCName'] ?? '';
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
    $distno   = $rowdist['DistNo'] ?? $dist;
    $distname = $rowdist['DistName'] ?? '';
    $distnames = $rowdist['DistNameS'] ?? '';
    $distnamet = $rowdist['DistNameT'] ?? '';
    $distnamee = $rowdist['DistNameE'] ?? '';
}

// History Text Log Preparation
$txt1  = "\nProvince  : " . $provincename;
$txt1 .= "\nDistrict  : " . $distname;
$txt1 .= "\nDS Div No   : " . $dsno;
$txt1 .= "\nDS Div Name : " . $dsname;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Divisional_Secretariat_Division.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Divisional Secretariat Division Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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
$sqlLandRegAve = "SELECT COUNT(*) FROM GS_Div WHERE DSDivCode = :dsnoa";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':dsnoa' => $dsnoa]);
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
        DSDivNo = :dsno, 
        DSDivName = :dsname,
        DSDivNameS = :dsnames, 
        DSDivNameT = :dsnamet, 
        DSDivNameE = :dsnamee, 		
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE DSDivCode = :dsnoa";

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
        ':dsno'        => $dsno,
        ':dsname'      => $dsname,
        ':dsnames'     => $dsnames, 
        ':dsnamet'     => $dsnamet, 
        ':dsnamee'     => $dsnamee, 
		
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time, 
        ':dsnoa'       => $dsnoa
    ];
} else {
	$dscode = $distno.''.$dsno;
    $sqlEditLandReg = "INSERT INTO GS_Div (
        PC, PCName, PCNameS, PCNameT, PCNameE, 
        DistNo, DistName, DistNameS, DistNameT, DistNameE, 
        DSDivCode, DSDivNo,DSDivName, DSDivNameS, DSDivNameT, DSDivNameE, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :provinceno, :provincename, :provincenames, :provincenamet, :provincenamee, 
        :distno, :distname, :distnames, :distnamet, :distnamee, 
        :dscode, :dsno, :dsname, :dsnames, :dsnamet, :dsnamee, 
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
        ':dscode'        => $dscode, 
        ':dsno'        => $dsno, 
        ':dsname'      => $dsname,
        ':dsnames'     => $dsnames, 
        ':dsnamet'     => $dsnamet, 
        ':dsnamee'     => $dsnamee,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolDS'] = 'ref';
header("Location: /Tools/Add/Divisional_Secretariat_Division.php"); 
exit();
?>