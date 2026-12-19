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
$selsurno = isset($_POST["selsurno"]) ? test_input($_POST["selsurno"]) : '';
$surcode    = isset($_POST["surcode"]) ? test_input($_POST["surcode"]) : '';

$surfnames   = isset($_POST["surfnames"]) ? test_input($_POST["surfnames"]) : '';
$surfnamet   = isset($_POST["surfnamet"]) ? test_input($_POST["surfnamet"]) : '';
$surfnamee   = isset($_POST["surfnamee"]) ? test_input($_POST["surfnamee"]) : '';
$sursnames   = isset($_POST["sursnames"]) ? test_input($_POST["sursnames"]) : '';
$sursnamet   = isset($_POST["sursnamet"]) ? test_input($_POST["sursnamet"]) : '';
$sursnamee   = isset($_POST["sursnamee"]) ? test_input($_POST["sursnamee"]) : '';
$suradd1s   = isset($_POST["suradd1s"]) ? test_input($_POST["suradd1s"]) : '';
$suradd1t   = isset($_POST["suradd1t"]) ? test_input($_POST["suradd1t"]) : '';
$suradd1e   = isset($_POST["suradd1e"]) ? test_input($_POST["suradd1e"]) : '';
$suradd2s   = isset($_POST["suradd2s"]) ? test_input($_POST["suradd2s"]) : '';
$suradd2t   = isset($_POST["suradd2t"]) ? test_input($_POST["suradd2t"]) : '';
$suradd2e   = isset($_POST["suradd2e"]) ? test_input($_POST["suradd2e"]) : '';
$suradd3s   = isset($_POST["suradd3s"]) ? test_input($_POST["suradd3s"]) : '';
$suradd3t   = isset($_POST["suradd3t"]) ? test_input($_POST["suradd3t"]) : '';
$suradd3e   = isset($_POST["suradd3e"]) ? test_input($_POST["suradd3e"]) : '';
$surtel = isset($_POST["surtel"]) ? test_input($_POST["surtel"]) : '';
$surmob = isset($_POST["surmob"]) ? test_input($_POST["surmob"]) : '';
$suremail = isset($_POST["suremail"]) ? test_input($_POST["suremail"]) : '';
$actinact = isset($_POST["actinact"]) ? test_input($_POST["actinact"]) : '';
$surname  = trim($surfnamee . " " . $surfnames . " " . $surfnamet);

if ($selsurno === '00' || empty($surcode)) { 
    echo "Pl. Insert Correct Surveyors"; 
    exit; 
}

// History Text Log Preparation
$txt1  = "\nSur Code  : " . $surcode;
$txt1 .= "\nSur Full Name : " . $surfnamee." " . $surfnames." " . $surfnamet;
$txt1 .= "\nSur Name With Initial: " . $sursnamee." " . $sursnames." " . $sursnamet;
$txt1 .= "\nSur Address : " . $suradd1e ." " . $suradd2e ." " . $suradd3e ." " . $suradd1s ." " . $suradd2s ." " . $suradd3s ." " . $suradd1t ." " . $suradd2t ." " . $suradd3t;
$txt1 .= "\nSur Tel : " . $surtel;
$txt1 .= "\nSur Mob : " . $surmob;
$txt1 .= "\nSur Email : " . $suremail;
$txt1 .= "\nActive : " . $actinact;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Surveyors.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Surveyors Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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
//OR GSDivNameE = :gsselnoa OR GSDivNameS = :gsselnoa OR GSDivNameT = :gsselnoa
//OR GSDivNameE = :gsnoa2 OR GSDivNameS = :gsnoa3 OR GSDivNameT = :gsnoa4
$sqlLandRegAve = "SELECT COUNT(*) FROM sur_details WHERE SurNo = :selsurno OR SurNo = :surcode OR SurName = :surname ";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':selsurno' => $selsurno, ':surcode' => $surcode, ':surname' => $surname]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    $sqlEditLandReg = "UPDATE sur_details SET 
        SurNo = :surcode, 
        SurName = :surname,
        SurFulNameS = :surfnames, 
        SurFulNameT = :surfnamet, 
        SurFulNameE = :surfnamee,         
        SurNameS = :sursnames, 
        SurNameT = :sursnamet, 
        SurNameE = :sursnamee, 
        SurAdd1S = :suradd1s, 
        SurAdd1E = :suradd1e, 
        SurAdd1T = :suradd1t,
        SurAdd2S = :suradd2s, 
        SurAdd2E = :suradd2e, 
        SurAdd2T = :suradd2t, 		
        SurAdd3S = :suradd3s, 
        SurAdd3E = :suradd3e, 
        SurAdd3T = :suradd3t,
        TelNo = :surtel, 
        SMSNo = :surmob, 
        EmailAdd = :suremail, 	
        Active = :actinact, 	
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE SurName = :surnamea OR SurNo = :selsurnoa OR SurNo = :surcodea";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':surcode'   => $surcode,
        ':surname'  => $surname,
        ':surfnames' => $surfnames, 
        ':surfnamet' => $surfnamet, 
        ':surfnamee' => $surfnamee,
        ':sursnames' => $sursnames, 
        ':sursnamet' => $sursnamet, 
        ':sursnamee' => $sursnamee, 
        ':suradd1s'        => $suradd1s,
        ':suradd1e'        => $suradd1e,
        ':suradd1t'      => $suradd1t,
        ':suradd2s'        => $suradd2s,
        ':suradd2e'        => $suradd2e,
        ':suradd2t'      => $suradd2t,
        ':suradd3s'        => $suradd3s,
        ':suradd3e'        => $suradd3e,
        ':suradd3t'      => $suradd3t,
        ':surtel'        => $surtel,
        ':surmob'        => $surmob,
        ':suremail'      => $suremail,
        ':actinact'      => $actinact,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time, 
        ':surnamea'       => $surname,
        ':selsurnoa'       => $selsurno,
        ':surcodea'       => $surcode
    ];
} else {
	$dscode = $distno.''.$dsno;
    $sqlEditLandReg = "INSERT INTO sur_details (
        SurNo, SurName, SurFulNameS, SurFulNameT, SurFulNameE, 
        SurNameS, SurNameT, SurNameE,         
        SurAdd1S, SurAdd1E, SurAdd1T, SurAdd2S, SurAdd2E, SurAdd2T, SurAdd3S, SurAdd3E, SurAdd3T,
        TelNo, SMSNo, EmailAdd, Active,	
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :surcode, :surname, :surfnames, :surfnamet, :surfnamee, 
        :sursnames, :sursnamet, :sursnamee,         
        :suradd1s, :suradd1e, :suradd1t, :suradd2s, :suradd2e, :suradd2t, :suradd3s, :suradd3e, :suradd3t,
        :surtel, :surmob, :suremail, :actinact,	
		:user, :add_date, :add_time 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':surcode'    => $surcode, 
        ':surname'  => $surname,
        ':surfnames' => $surfnames, 
        ':surfnamet' => $surfnamet, 
        ':surfnamee' => $surfnamee,
        ':sursnames' => $sursnames, 
        ':sursnamet' => $sursnamet, 
        ':sursnamee' => $sursnamee,
        ':suradd1s'        => $suradd1s,
        ':suradd1e'        => $suradd1e,
        ':suradd1t'      => $suradd1t,
        ':suradd2s'        => $suradd2s,
        ':suradd2e'        => $suradd2e,
        ':suradd2t'      => $suradd2t,
        ':suradd3s'        => $suradd3s,
        ':suradd3e'        => $suradd3e,
        ':suradd3t'      => $suradd3t,
        ':surtel'        => $surtel,
        ':surmob'        => $surmob,
        ':suremail'      => $suremail,
        ':actinact'      => $actinact,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolSurveyors'] = 'ref';
header("Location: /Tools/Add/Surveyors.php"); 
exit();
?>