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

$offper = $_SESSION['offper_sd'] ?? '';
// Permission Check
if ($offper !== 'DeptSup' && $offper !== 'DeptAdm') { 
    header("Location: " . $provwebhttp);  
    exit(); 
}   

$offid    = $_SESSION['offuseid_sd'] ?? '';
$offoffno = $_SESSION['offoffno_sd'] ?? ''; 
$lang     = $_SESSION['offlang_sd'] ?? 'en';

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';
$writehistory = $_SESSION['writehistory'] ?? '';
    
date_default_timezone_set("Asia/Colombo");
$add_date = date("Y-m-d");
$add_time = date("H:i:s");

// POST Variables Safe Initialization
$seldeptno   = isset($_POST["seldeptno"]) ? test_input($_POST["seldeptno"]) : '';
$deptno      = isset($_POST["deptno"]) ? test_input($_POST["deptno"]) : '';
$deptnames   = isset($_POST["deptnames"]) ? test_input($_POST["deptnames"]) : '';
$deptnamet   = isset($_POST["deptnamet"]) ? test_input($_POST["deptnamet"]) : '';
$deptnamee   = isset($_POST["deptnamee"]) ? test_input($_POST["deptnamee"]) : '';
$deptname    = trim($deptnamee . " " . $deptnames . " " . $deptnamet);
$deptadd1s   = isset($_POST["deptadd1s"]) ? test_input($_POST["deptadd1s"]) : '';
$deptadd1t   = isset($_POST["deptadd1t"]) ? test_input($_POST["deptadd1t"]) : '';
$deptadd1e   = isset($_POST["deptadd1e"]) ? test_input($_POST["deptadd1e"]) : '';
$deptadd2s   = isset($_POST["deptadd2s"]) ? test_input($_POST["deptadd2s"]) : '';
$deptadd2t   = isset($_POST["deptadd2t"]) ? test_input($_POST["deptadd2t"]) : '';
$deptadd2e   = isset($_POST["deptadd2e"]) ? test_input($_POST["deptadd2e"]) : '';
$deptadd3s   = isset($_POST["deptadd3s"]) ? test_input($_POST["deptadd3s"]) : '';
$deptadd3t   = isset($_POST["deptadd3t"]) ? test_input($_POST["deptadd3t"]) : '';
$deptadd3e   = isset($_POST["deptadd3e"]) ? test_input($_POST["deptadd3e"]) : '';
$depttelno1  = isset($_POST["depttelno1"]) ? test_input($_POST["depttelno1"]) : '';
$depttelno2  = isset($_POST["depttelno2"]) ? test_input($_POST["depttelno2"]) : '';
$depttelno3  = isset($_POST["depttelno3"]) ? test_input($_POST["depttelno3"]) : '';
$deptfaxno   = isset($_POST["deptfaxno"]) ? test_input($_POST["deptfaxno"]) : '';
$deptsmsno   = isset($_POST["deptsmsno"]) ? test_input($_POST["deptsmsno"]) : '';
$deptemailadd= isset($_POST["deptemailadd"]) ? test_input($_POST["deptemailadd"]) : '';
$deptweb     = isset($_POST["deptweb"]) ? test_input($_POST["deptweb"]) : '';

$deptheadnames   = isset($_POST["deptheadnames"]) ? test_input($_POST["deptheadnames"]) : '';
$deptheadnamet   = isset($_POST["deptheadnamet"]) ? test_input($_POST["deptheadnamet"]) : '';
$deptheadnamee   = isset($_POST["deptheadnamee"]) ? test_input($_POST["deptheadnamee"]) : '';
$deptheadposts   = isset($_POST["deptheadposts"]) ? test_input($_POST["deptheadposts"]) : '';
$deptheadpostt   = isset($_POST["deptheadpostt"]) ? test_input($_POST["deptheadpostt"]) : '';
$deptheadposte   = isset($_POST["deptheadposte"]) ? test_input($_POST["deptheadposte"]) : '';
$deptheadtelno   = isset($_POST["deptheadtelno"]) ? test_input($_POST["deptheadtelno"]) : '';
$deptheadfaxno   = isset($_POST["deptheadfaxno"]) ? test_input($_POST["deptheadfaxno"]) : '';
$deptheademailadd   = isset($_POST["deptheademailadd"]) ? test_input($_POST["deptheademailadd"]) : '';
$offheadnames   = isset($_POST["offheadnames"]) ? test_input($_POST["offheadnames"]) : '';
$offheadnamet   = isset($_POST["offheadnamet"]) ? test_input($_POST["offheadnamet"]) : '';
$offheadnamee   = isset($_POST["offheadnamee"]) ? test_input($_POST["offheadnamee"]) : '';
$offheadposts   = isset($_POST["offheadposts"]) ? test_input($_POST["offheadposts"]) : '';
$offheadpostt   = isset($_POST["offheadpostt"]) ? test_input($_POST["offheadpostt"]) : '';
$offheadposte   = isset($_POST["offheadposte"]) ? test_input($_POST["offheadposte"]) : '';
$offheadtelno   = isset($_POST["offheadtelno"]) ? test_input($_POST["offheadtelno"]) : '';
$offheadfaxno   = isset($_POST["offheadfaxno"]) ? test_input($_POST["offheadfaxno"]) : '';
$offheademailadd   = isset($_POST["offheademailadd"]) ? test_input($_POST["offheademailadd"]) : '';

if ($seldeptno === '00' || empty($deptno)) { 
    echo "Pl. Insert Correct Office"; 
    exit; 
}

// History Text Log Preparation
$txt1  = "\nOff No     : " . $deptno;
$txt1 .= "\nOff Name   : " . $deptname;
$txt1 .= "\nOff Add    : " . $deptadd1s . " " . $deptadd2s . " " . $deptadd3s . " " . $deptadd1t . " " . $deptadd2t . " " . $deptadd3t . " " . $deptadd1e . " " . $deptadd2e . " " . $deptadd3e;
$txt1 .= "\nOff Tel No : " . $depttelno1 . " " . $depttelno2 . " " . $depttelno3;
$txt1 .= "\nOff Fax No : " . $deptfaxno;
$txt1 .= "\nOff SMS No : " . $deptsmsno;
$txt1 .= "\nOff Email  : " . $deptemailadd;
$txt1 .= "\nOff Web    : " . $deptweb;
$txt1 .= "\nDept Head Name : " . $deptheadnames . " " . $deptheadnamet . " " . $deptheadnamee;
$txt1 .= "\nDept Head Post : " . $deptheadposts . " " . $deptheadpostt . " " . $deptheadposte;
$txt1 .= "\nDept Head Tel No : " . $deptheadtelno;
$txt1 .= "\nDept Head Fax No : " . $deptheadfaxno;
$txt1 .= "\nDept Head Email : " . $deptheademailadd;
$txt1 .= "\nOff Head Name : " . $offheadnames . " " . $offheadnamet . " " . $offheadnamee;
$txt1 .= "\nOff Head Post : " . $offheadposts . " " . $offheadpostt . " " . $offheadposte;
$txt1 .= "\nOff Head Tel No : " . $offheadtelno;
$txt1 .= "\nOff Head Fax No : " . $offheadfaxno;
$txt1 .= "\nOff Head Email : " . $offheademailadd;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Department_Details.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Department Details Save/Update: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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

// Check Existence in dep_details table using seldeptno
$sqlCheck = "SELECT COUNT(*) FROM dep_details WHERE OffNo = :seldeptno";
$stmtCheck = $pdo_notsl->prepare($sqlCheck);
$stmtCheck->execute([':seldeptno' => $seldeptno]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    $sqlEditLandReg = "UPDATE dep_details SET 
        OffNo = :deptno, 
        OffNameS = :deptnames, 
        OffNameT = :deptnamet, 
        OffNameE = :deptnamee,       
        OffAdd1S = :deptadd1s, 
        OffAdd1T = :deptadd1t, 
        OffAdd1E = :deptadd1e,       
        OffAdd2S = :deptadd2s, 
        OffAdd2T = :deptadd2t, 
        OffAdd2E = :deptadd2e,       
        OffAdd3S = :deptadd3s, 
        OffAdd3T = :deptadd3t, 
        OffAdd3E = :deptadd3e,       
        OffTelNo1 = :depttelno1,   
        OffTelNo2 = :depttelno2,   
        OffTelNo3 = :depttelno3, 
        OffFaxNo = :deptfaxno, 
        OffSMSNo = :deptsmsno,
        OffEmailAdd = :deptemailadd,
        OffWeb = :deptweb,
        DeptHeadNameS = :deptheadnames, 
        DeptHeadNameT = :deptheadnamet, 
        DeptHeadNameE = :deptheadnamee, 
        DeptHeadPostS = :deptheadposts, 
        DeptHeadPostT = :deptheadpostt, 
        DeptHeadPostE = :deptheadposte,  
        DeptHeadTelNo = :deptheadtelno, 
        DeptHeadFaxNo = :deptheadfaxno, 
        DeptHeadEmailAdd = :deptheademailadd, 
        OffHeadNameS = :offheadnames, 
        OffHeadNameT = :offheadnamet, 
        OffHeadNameE = :offheadnamee, 
        OffHeadPostS = :offheadposts, 
        OffHeadPostT = :offheadpostt, 
        OffHeadPostE = :offheadposte,  
        OffHeadTelNo = :offheadtelno, 
        OffHeadFaxNo = :offheadfaxno, 
        OffHeadEmailAdd = :offheademailadd, 
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE OffNo = :seldeptno";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':deptno'       => $deptno,
        ':deptnames'    => $deptnames, 
        ':deptnamet'    => $deptnamet, 
        ':deptnamee'    => $deptnamee, 
        ':deptadd1s'    => $deptadd1s, 
        ':deptadd1t'    => $deptadd1t, 
        ':deptadd1e'    => $deptadd1e, 
        ':deptadd2s'    => $deptadd2s, 
        ':deptadd2t'    => $deptadd2t, 
        ':deptadd2e'    => $deptadd2e, 
        ':deptadd3s'    => $deptadd3s, 
        ':deptadd3t'    => $deptadd3t, 
        ':deptadd3e'    => $deptadd3e, 
        ':depttelno1'   => $depttelno1, 
        ':depttelno2'   => $depttelno2, 
        ':depttelno3'   => $depttelno3, 
        ':deptfaxno'    => $deptfaxno, 
        ':deptsmsno'    => $deptsmsno, 
        ':deptemailadd' => $deptemailadd, 
        ':deptweb'      => $deptweb, 
        ':deptheadnames'    => $deptheadnames, 
        ':deptheadnamet'    => $deptheadnamet, 
        ':deptheadnamee'    => $deptheadnamee, 
        ':deptheadposts'    => $deptheadposts, 
        ':deptheadpostt'    => $deptheadpostt, 
        ':deptheadposte'    => $deptheadposte,
        ':deptheadtelno'    => $deptheadtelno, 
        ':deptheadfaxno'    => $deptheadfaxno, 
        ':deptheademailadd'    => $deptheademailadd,
        ':offheadnames'    => $offheadnames, 
        ':offheadnamet'    => $offheadnamet, 
        ':offheadnamee'    => $offheadnamee, 
        ':offheadposts'    => $offheadposts, 
        ':offheadpostt'    => $offheadpostt, 
        ':offheadposte'    => $offheadposte,
        ':offheadtelno'    => $offheadtelno, 
        ':offheadfaxno'    => $offheadfaxno, 
        ':offheademailadd'    => $offheademailadd,
        ':user'         => $offuser, 
        ':add_date'     => $add_date, 
        ':add_time'     => $add_time, 
        ':seldeptno'    => $seldeptno
    ];
} else {
    $sqlEditLandReg = "INSERT INTO dep_details (
        OffNo, OffNameS, OffNameT, OffNameE,                
        OffAdd1S, OffAdd1T, OffAdd1E,       
        OffAdd2S, OffAdd2T, OffAdd2E,       
        OffAdd3S, OffAdd3T, OffAdd3E,       
        OffTelNo1, OffTelNo2, OffTelNo3, OffFaxNo, OffSMSNo, OffEmailAdd, OffWeb,		
        DeptHeadNameS, DeptHeadNameT, DeptHeadNameE, DeptHeadPostS, DeptHeadPostT, DeptHeadPostE, DeptHeadTelNo, DeptHeadFaxNo, DeptHeadEmailAdd, 
        OffHeadNameS, OffHeadNameT, OffHeadNameE, OffHeadPostS, OffHeadPostT, OffHeadPostE, OffHeadTelNo, OffHeadFaxNo, OffHeadEmailAdd, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :deptno, :deptnames, :deptnamet, :deptnamee, 
        :deptadd1s, :deptadd1t, :deptadd1e, 
        :deptadd2s, :deptadd2t, :deptadd2e,         
        :deptadd3s, :deptadd3t, :deptadd3e,         
        :depttelno1, :depttelno2, :depttelno3, :deptfaxno, :deptsmsno, :deptemailadd, :deptweb,
        :deptheadnames, :deptheadnamet, :deptheadnamee, :deptheadposts, :deptheadpostt, :deptheadposte, :deptheadtelno, :deptheadfaxno, :deptheademailadd, 
        :offheadnames, :offheadnamet, :offheadnamee, :offheadposts, :offheadpostt, :offheadposte, :offheadtelno, :offheadfaxno, :offheademailadd, 
        :user, :add_date, :add_time 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':deptno'       => $deptno, 
        ':deptnames'    => $deptnames, 
        ':deptnamet'    => $deptnamet, 
        ':deptnamee'    => $deptnamee,
        ':deptadd1s'    => $deptadd1s, 
        ':deptadd1t'    => $deptadd1t, 
        ':deptadd1e'    => $deptadd1e, 
        ':deptadd2s'    => $deptadd2s, 
        ':deptadd2t'    => $deptadd2t, 
        ':deptadd2e'    => $deptadd2e, 
        ':deptadd3s'    => $deptadd3s, 
        ':deptadd3t'    => $deptadd3t, 
        ':deptadd3e'    => $deptadd3e, 
        ':depttelno1'   => $depttelno1, 
        ':depttelno2'   => $depttelno2, 
        ':depttelno3'   => $depttelno3, 
        ':deptfaxno'    => $deptfaxno, 
        ':deptsmsno'    => $deptsmsno, 
        ':deptemailadd' => $deptemailadd, 
        ':deptweb'      => $deptweb, 
        ':deptheadnames'    => $deptheadnames, 
        ':deptheadnamet'    => $deptheadnamet, 
        ':deptheadnamee'    => $deptheadnamee, 
        ':deptheadposts'    => $deptheadposts, 
        ':deptheadpostt'    => $deptheadpostt, 
        ':deptheadposte'    => $deptheadposte,
        ':deptheadtelno'    => $deptheadtelno, 
        ':deptheadfaxno'    => $deptheadfaxno, 
        ':deptheademailadd'    => $deptheademailadd,
        ':offheadnames'    => $offheadnames, 
        ':offheadnamet'    => $offheadnamet, 
        ':offheadnamee'    => $offheadnamee, 
        ':offheadposts'    => $offheadposts, 
        ':offheadpostt'    => $offheadpostt, 
        ':offheadposte'    => $offheadposte,
        ':offheadtelno'    => $offheadtelno, 
        ':offheadfaxno'    => $offheadfaxno, 
        ':offheademailadd'    => $offheademailadd,
        ':user'         => $offuser, 
        ':add_date'     => $add_date, 
        ':add_time'     => $add_time
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolDepartmentalDetails'] = 'ref';
header("Location: /Tools/Add/Departmental_Details.php"); 
exit();
?>