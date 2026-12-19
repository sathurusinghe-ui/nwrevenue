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
$selnotno = isset($_POST["selnotno"]) ? test_input($_POST["selnotno"]) : '';
$notcode    = isset($_POST["notcode"]) ? test_input($_POST["notcode"]) : '';

$notfnames   = isset($_POST["notfnames"]) ? test_input($_POST["notfnames"]) : '';
$notfnamet   = isset($_POST["notfnamet"]) ? test_input($_POST["notfnamet"]) : '';
$notfnamee   = isset($_POST["notfnamee"]) ? test_input($_POST["notfnamee"]) : '';
$notsnames   = isset($_POST["notsnames"]) ? test_input($_POST["notsnames"]) : '';
$notsnamet   = isset($_POST["notsnamet"]) ? test_input($_POST["notsnamet"]) : '';
$notsnamee   = isset($_POST["notsnamee"]) ? test_input($_POST["notsnamee"]) : '';
$notadd1s   = isset($_POST["notadd1s"]) ? test_input($_POST["notadd1s"]) : '';
$notadd1t   = isset($_POST["notadd1t"]) ? test_input($_POST["notadd1t"]) : '';
$notadd1e   = isset($_POST["notadd1e"]) ? test_input($_POST["notadd1e"]) : '';
$notadd2s   = isset($_POST["notadd2s"]) ? test_input($_POST["notadd2s"]) : '';
$notadd2t   = isset($_POST["notadd2t"]) ? test_input($_POST["notadd2t"]) : '';
$notadd2e   = isset($_POST["notadd2e"]) ? test_input($_POST["notadd2e"]) : '';
$notadd3s   = isset($_POST["notadd3s"]) ? test_input($_POST["notadd3s"]) : '';
$notadd3t   = isset($_POST["notadd3t"]) ? test_input($_POST["notadd3t"]) : '';
$notadd3e   = isset($_POST["notadd3e"]) ? test_input($_POST["notadd3e"]) : '';
$nottel = isset($_POST["nottel"]) ? test_input($_POST["nottel"]) : '';
$notmob = isset($_POST["notmob"]) ? test_input($_POST["notmob"]) : '';
$notemail = isset($_POST["notemail"]) ? test_input($_POST["notemail"]) : '';
$actinact = isset($_POST["actinact"]) ? test_input($_POST["actinact"]) : '';
$notname  = trim($notfnamee . " " . $notfnames . " " . $notfnamet);

if ($selnotno === '00' || empty($notcode)) { 
    echo "Pl. Insert Correct Notary"; 
    exit; 
}

// History Text Log Preparation
$txt1  = "\nNotary Code  : " . $notcode;
$txt1 .= "\nNotary Full Name : " . $notfnamee." " . $notfnames." " . $notfnamet;
$txt1 .= "\nNotary Name With Initial: " . $notsnamee." " . $notsnames." " . $notsnamet;
$txt1 .= "\nNotary Address : " . $notadd1e ." " . $notadd2e ." " . $notadd3e ." " . $notadd1s ." " . $notadd2s ." " . $notadd3s ." " . $notadd1t ." " . $notadd2t ." " . $notadd3t;
$txt1 .= "\nNotary Tel : " . $nottel;
$txt1 .= "\nNotary Mob : " . $notmob;
$txt1 .= "\nNotary Email : " . $notemail;
$txt1 .= "\nActive : " . $actinact;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Notary.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Notary Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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
$sqlLandRegAve = "SELECT COUNT(*) FROM Notary_Details WHERE NotaryCode = :selnotno OR NotaryNameE = :notcode OR NotaryName = :notname ";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':selnotno' => $selnotno, ':notcode' => $notcode, ':notname' => $notname]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    $sqlEditLandReg = "UPDATE Notary_Details SET 
        NotaryCode = :notcode, 
        NotaryName = :notname,
        NotaryFullNameS = :notfnames, 
        NotaryFullNameT = :notfnamet, 
        NotaryFullNameE = :notfnamee,         
        NotaryNameS = :notsnames, 
        NotaryNameT = :notsnamet, 
        NotaryNameE = :notsnamee, 
        NotaryAdd1S = :notadd1s, 
        NotaryAdd1E = :notadd1e, 
        NotaryAdd1T = :notadd1t,
        NotaryAdd2S = :notadd2s, 
        NotaryAdd2E = :notadd2e, 
        NotaryAdd2T = :notadd2t, 		
        NotaryAdd3S = :notadd3s, 
        NotaryAdd3E = :notadd3e, 
        NotaryAdd3T = :notadd3t,
        TelNo = :nottel, 
        MobNo = :notmob, 
        EmailAdd = :notemail, 	
        Active = :actinact, 	
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE NotaryName = :notnamea OR NotaryCode = :selnotnoa OR NotaryNameE = :notcodea";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':notcode'   => $notcode,
        ':notname'  => $notname,
        ':notfnames' => $notfnames, 
        ':notfnamet' => $notfnamet, 
        ':notfnamee' => $notfnamee,
        ':notsnames' => $notsnames, 
        ':notsnamet' => $notsnamet, 
        ':notsnamee' => $notsnamee, 
        ':notadd1s'        => $notadd1s,
        ':notadd1e'        => $notadd1e,
        ':notadd1t'      => $notadd1t,
        ':notadd2s'        => $notadd2s,
        ':notadd2e'        => $notadd2e,
        ':notadd2t'      => $notadd2t,
        ':notadd3s'        => $notadd3s,
        ':notadd3e'        => $notadd3e,
        ':notadd3t'      => $notadd3t,
        ':nottel'        => $nottel,
        ':notmob'        => $notmob,
        ':notemail'      => $notemail,
        ':actinact'      => $actinact,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time, 
        ':notnamea'       => $notname,
        ':selnotnoa'       => $selnotno,
        ':notcodea'       => $notcode
    ];
} else {
    $sqlEditLandReg = "INSERT INTO Notary_Details (
        NotaryCode, NotaryName, NotaryFullNameS, NotaryFullNameT, NotaryFullNameE, 
        NotaryNameS, NotaryNameT, NotaryNameE,         
        NotaryAdd1S, NotaryAdd1E, NotaryAdd1T, NotaryAdd2S, NotaryAdd2E, NotaryAdd2T, NotaryAdd3S, NotaryAdd3E, NotaryAdd3T,
        TelNo, MobNo, EmailAdd, Active,	
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :notcode, :notname, :notfnames, :notfnamet, :notfnamee, 
        :notsnames, :notsnamet, :notsnamee,         
        :notadd1s, :notadd1e, :notadd1t, :notadd2s, :notadd2e, :notadd2t, :notadd3s, :notadd3e, :notadd3t,
        :nottel, :notmob, :notemail, :actinact,	
		:user, :add_date, :add_time 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':notcode'    => $notcode, 
        ':notname'  => $notname,
        ':notfnames' => $notfnames, 
        ':notfnamet' => $notfnamet, 
        ':notfnamee' => $notfnamee,
        ':notsnames' => $notsnames, 
        ':notsnamet' => $notsnamet, 
        ':notsnamee' => $notsnamee,
        ':notadd1s'        => $notadd1s,
        ':notadd1e'        => $notadd1e,
        ':notadd1t'      => $notadd1t,
        ':notadd2s'        => $notadd2s,
        ':notadd2e'        => $notadd2e,
        ':notadd2t'      => $notadd2t,
        ':notadd3s'        => $notadd3s,
        ':notadd3e'        => $notadd3e,
        ':notadd3t'      => $notadd3t,
        ':nottel'        => $nottel,
        ':notmob'        => $notmob,
        ':notemail'      => $notemail,
        ':actinact'      => $actinact,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolNotary'] = 'ref';
header("Location: /Tools/Add/Notary.php"); 
exit();
?>