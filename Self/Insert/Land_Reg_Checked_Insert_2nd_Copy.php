<?php  
ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";
include_once ROOT_PATH_NOT . "DBPath/Conn_LandReg.php";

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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /Self/Add/Bank_Certificate_Check_For_First_Copy.php");
    exit();
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '',$_POST['csrf_token'])) {
    die("Security Error: Invalid CSRF Token.");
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
    
$offid     = $_SESSION['offuseid_sd'] ?? '';
$offper    = $_SESSION['offper_sd'] ?? '';
$offoffno  = $_SESSION['offoffno_sd'] ?? ''; 
$lang      = $_SESSION['offlang_sd'] ?? 'en';

date_default_timezone_set("Asia/Colombo");
$nowday   = date("Y-m-d");
$nowtime  = date("H:i:s");

// POST Variables Safe Initialization
$bcserial          = isset($_POST["bcserial"]) ? test_input($_POST["bcserial"]) : '';
$lang              = isset($_POST["lang"]) ? test_input($_POST["lang"]) : $lang;
$not               = isset($_POST["not"]) ? test_input($_POST["not"]) : '';
$deedno            = isset($_POST["deedno"]) ? test_input($_POST["deedno"]) : '';
$deeddate_raw      = isset($_POST["deeddate"]) ? test_input($_POST["deeddate"]) : '';

$deedtype          = isset($_POST["deedtype"]) ? test_input($_POST["deedtype"]) : '';
$landvalue_raw     = isset($_POST["landvalue"]) ? test_input($_POST["landvalue"]) : '';
$sd_raw            = isset($_POST["sd"]) ? test_input($_POST["sd"]) : '';
    
$gtornic           = isset($_POST["gtornic"]) ? test_input($_POST["gtornic"]) : '';
$gtorname          = isset($_POST["gtorname"]) ? test_input($_POST["gtorname"]) : '';
$gtoradd1          = isset($_POST["gtoradd1"]) ? test_input($_POST["gtoradd1"]) : '';
$gtoradd2          = isset($_POST["gtoradd2"]) ? test_input($_POST["gtoradd2"]) : '';
$gtoradd3          = isset($_POST["gtoradd3"]) ? test_input($_POST["gtoradd3"]) : '';

$gteenic           = isset($_POST["gteenic"]) ? test_input($_POST["gteenic"]) : '';
$gteename          = isset($_POST["gteename"]) ? test_input($_POST["gteename"]) : '';
$gteeadd1          = isset($_POST["gteeadd1"]) ? test_input($_POST["gteeadd1"]) : '';
$gteeadd2          = isset($_POST["gteeadd2"]) ? test_input($_POST["gteeadd2"]) : '';
$gteeadd3          = isset($_POST["gteeadd3"]) ? test_input($_POST["gteeadd3"]) : '';
    
$dist              = isset($_POST["dist"]) ? test_input($_POST["dist"]) : '';
$lga               = isset($_POST["lga"]) ? test_input($_POST["lga"]) : '';
$gsdiv             = isset($_POST["gsdiv"]) ? test_input($_POST["gsdiv"]) : '';
$village           = isset($_POST["village"]) ? test_input($_POST["village"]) : '';
$landname          = isset($_POST["landname"]) ? test_input($_POST["landname"]) : '';
$landsize          = isset($_POST["landsize"]) ? test_input($_POST["landsize"]) : '';

$paidsd_raw        = isset($_POST["paidsd"]) ? test_input($_POST["paidsd"]) : '';
$paiddate_raw      = isset($_POST["paiddate"]) ? test_input($_POST["paiddate"]) : '';
$paidbank          = isset($_POST["paidbank"]) ? test_input($_POST["paidbank"]) : '';
$paidbranch        = isset($_POST["paidbranch"]) ? test_input($_POST["paidbranch"]) : '';
$deptpayslipno     = isset($_POST["deptpayslipno"]) ? test_input($_POST["deptpayslipno"]) : '';

$landregremarks1   = isset($_POST["landregremarks1"]) ? test_input($_POST["landregremarks1"]) : '';
$landregremarks2   = isset($_POST["landregremarks2"]) ? test_input($_POST["landregremarks2"]) : '';
$landregremarks3   = isset($_POST["landregremarks3"]) ? test_input($_POST["landregremarks3"]) : '';

    
if (strlen($bcserial) !== 16 && strlen($bcserial) !== 12) { 
    echo "Pl. Insert Correct No :- " . htmlspecialchars($bcserial, ENT_QUOTES, 'UTF-8'); 
    exit(); 
}

if (strlen($bcserial) == 12) { 
    $bcserialyear   = strtoupper(substr($bcserial, 0, 2));
    $bcserialtype   = substr($bcserial, 3, 1);
    $bcserialserial = substr($bcserial, 4, 9);
} else {
	if (((substr($bcserial, 0, 4) == $payslipprepix) || (substr($bcserial, 0, 4) == $payslipprepixop))) {
		$bcserialyear   = strtoupper(substr($bcserial, 4, 2));
		$bcserialtype   = substr($bcserial, 0, 4);
		$bcserialserial = substr($bcserial, 6, 9);
	} else {
		
		$enterbankcertprefix = substr($bcserial, 0, 4);
		$enterbankcertlen = strlen($bcserial);
		if (($enterbankcertprefix != $payslipprepix) AND ($enterbankcertprefix != $payslipprepixop) AND $enterbankcertlen == 16 ) {
		
			$sqlpc = "SELECT * 
					  FROM PCName 
					  WHERE (BankCertPrefix = :enterbankcertprefix OR DefSlipPrefix = :enterbankcertprefix) Limit 1";
						
			$stmtpc = $pdo_notsl->prepare($sqlpc);
			$stmtpc->execute([':enterbankcertprefix' => $enterbankcertprefix]);

			$rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC);
			
			if ($rowpc) {
				$bcserialyear   = strtoupper(substr($bcserial, 4, 2));
				$bcserialtype   = substr($bcserial, 0, 4);
				$bcserialserial = substr($bcserial, 6, 9);
			}
			else {	
				echo "Pl. Insert Correct Pay-in-Slip No :- " . htmlspecialchars($bcserial, ENT_QUOTES, 'UTF-8'); 
				exit; 
			}
		}
		else {	
			echo "Pl. Insert Correct Pay-in-Slip No :- " . htmlspecialchars($bcserial, ENT_QUOTES, 'UTF-8'); 
			exit; 
		}
	}
}

// Data Type Handling (Strict Types for Numbers and Dates)SDP/01/02/125
$deptpayslipnodist   = ''; 
$deptpayslipnoyear   = ''; 
$deptpayslipnoserial = '';

if (strlen($deptpayslipno) > 4) {
    if (strtoupper(substr($deptpayslipno, 3, 1)) == "/") {
        $deptpayslipnodist   = '6';
        $deptpayslipnoyear   = substr($deptpayslipno, 0, 2);
        $deptpayslipnoserial = substr($deptpayslipno, 3); 
    } 
	else if (strtoupper(substr($deptpayslipno, 0, 4)) == "SDP/" OR strtoupper(substr($deptpayslipno, 0, 4)) == "SDC/" ) {
        $deptpayslipnodist   = substr($deptpayslipno, 0, 6);
        $deptpayslipnoyear   = substr($deptpayslipno, 7, 2);
        $deptpayslipnoserial = substr($deptpayslipno, 10); 
    } 
	else {
		$deptpayslipnodist   = '';
        $deptpayslipnoyear   = '';
        $deptpayslipnoserial = ''; 
	}
	
}
    
$deptpayslipnoyear_val   = (!empty($deptpayslipnoyear) && is_numeric($deptpayslipnoyear)) ? (int)$deptpayslipnoyear : null;
$deptpayslipnoserial_val = (!empty($deptpayslipnoserial) && is_numeric($deptpayslipnoserial)) ? (int)$deptpayslipnoserial : null;
$landvalue               = (is_numeric($landvalue_raw)) ? $landvalue_raw : null;
$sd                      = (is_numeric($sd_raw)) ? $sd_raw : null;
$paidsd                  = (is_numeric($paidsd_raw)) ? $paidsd_raw : null;
$deeddate                = (!empty($deeddate_raw)) ? $deeddate_raw : null;
$paiddate                = (!empty($paiddate_raw)) ? $paiddate_raw : null;

if (strlen($bcserial) == 12) { $PaySlipYear = !empty($bcserial) ? substr($bcserial, 0, 2) : date('y');}
if (strlen($bcserial) == 16) { $PaySlipYear = !empty($bcserial) ? substr($bcserial, 4, 2) : date('y'); }
   
// 1. Notary Details Retrieval
$sql1 = "SELECT NotaryCode, NotaryNameE, NotaryNameS, NotaryNameT 
        FROM Notary_Details 
        WHERE NotaryName = :not 
           OR NotaryNameE = :not 
           OR NotaryNameS = :not 
           OR NotaryNameT = :not 
           OR NotaryCode = :not"; 

$stmt1 = $pdo_notsl->prepare($sql1);
$stmt1->execute([':not' => $not]);
$row1 = $stmt1->fetch(PDO::FETCH_ASSOC);

$notcode = '';
$notna   = '';

if ($row1) {
    $notcode = $row1['NotaryCode'] ?? '';

    if ($lang === 'ta') {
        $notna = $row1['NotaryNameT'] ?: ($row1['NotaryNameE'] ?: $row1['NotaryNameS']);
    } elseif ($lang === 'en') {
        $notna = $row1['NotaryNameE'] ?: ($row1['NotaryNameS'] ?: $row1['NotaryNameT']);
    } else {
        $notna = $row1['NotaryNameS'] ?: ($row1['NotaryNameE'] ?: $row1['NotaryNameT']);
    }
}
    
// 2. Check Existence in Land_Reg
$sqlLandRegAve = "SELECT COUNT(*) FROM Land_Reg_2nd_Copy WHERE PaySlip_SerialNo = :bcserial";
$stmtCheck = $pdo_landreg->prepare($sqlLandRegAve);
$stmtCheck->execute([':bcserial' => $bcserial]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
    // UPDATE Query
    $sqlEditLandReg = "UPDATE Land_Reg_2nd_Copy SET 
        LandReg = :Llandreg, GtorNIC = :gtornic, GtorName = :gtorname, GtorAdd1 = :gtoradd1, GtorAdd2 = :gtoradd2, GtorAdd3 = :gtoradd3, 
        GteeNIC = :gteenic, GteeName = :gteename, GteeAdd1 = :gteeadd1, GteeAdd2 = :gteeadd2, GteeAdd3 = :gteeadd3, 
        NotaryCode = :notcode, DeedNotary = :notna, DeedNo = :deedno, DeedNoInt = :deedno_int, DeedDate = :deeddate, 
        Dist = :dist, LGA = :lga, GSDiv = :gsdiv, Village = :village, LandName = :landname, LandDet = :landsize, 
        DeedType = :deedtype, LandValue = :landvalue, StampDuty = :sd, PaySlipNo_Dept = :deptpayslipno, 
        PaySlipDist_Dept = :deptpayslipnodist, PaySlipYear_Dept = :deptpayslipnoyear, PaySlipSerial_Dept = :deptpayslipnoserial, 
        PaidSD = :paidsd, PaidDate = :paiddate, PaidBank = :paidbank, PaidBranch = :paidbranch, 
        LandRegRemarks_1 = :landregremarks1, LandRegRemarks_2 = :landregremarks2, LandRegRemarks_3 = :landregremarks3, 
        EditLoger = :user, EditDate = :nowday, EditTime = :nowtime 
        WHERE PaySlip_SerialNo = :bcserial";

    $stmtLandReg = $pdo_landreg->prepare($sqlEditLandReg);
    $params = [
        ':Llandreg' => $offoffno, ':gtornic' => $gtornic, ':gtorname' => $gtorname, ':gtoradd1' => $gtoradd1, ':gtoradd2' => $gtoradd2, ':gtoradd3' => $gtoradd3,
        ':gteenic' => $gteenic, ':gteename' => $gteename, ':gteeadd1' => $gteeadd1, ':gteeadd2' => $gteeadd2, ':gteeadd3' => $gteeadd3,
        ':notcode' => $notcode, ':notna' => $notna, ':deedno' => $deedno, ':deedno_int' => $deedno, ':deeddate' => $deeddate,
        ':dist' => $dist, ':lga' => $lga, ':gsdiv' => $gsdiv, ':village' => $village, ':landname' => $landname, ':landsize' => $landsize,
        ':deedtype' => $deedtype, ':landvalue' => $landvalue, ':sd' => $sd, ':deptpayslipno' => $deptpayslipno,
        ':deptpayslipnodist' => $deptpayslipnodist, ':deptpayslipnoyear' => $deptpayslipnoyear_val, ':deptpayslipnoserial' => $deptpayslipnoserial_val,
        ':paidsd' => $paidsd, ':paiddate' => $paiddate, ':paidbank' => $paidbank, ':paidbranch' => $paidbranch,
        ':landregremarks1' => $landregremarks1, ':landregremarks2' => $landregremarks2, ':landregremarks3' => $landregremarks3,
        ':user' => $offuser, ':nowday' => $nowday, ':nowtime' => $nowtime, ':bcserial' => $bcserial
    ];
} else {
    // INSERT Query
    $sqlEditLandReg = "INSERT INTO Land_Reg_2nd_Copy (
        PaySlip_SerialNo, PaySlipSYear, PaySlipSType, PaySlipSSerial, LandReg, GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, 
        GteeNIC, GteeName, GteeAdd1, GteeAdd2, GteeAdd3, NotaryCode, DeedNotary, DeedNo, DeedNoInt, DeedDate, 
        Dist, LGA, GSDiv, Village, LandName, LandDet, DeedType, LandValue, StampDuty, PaySlipNo_Dept, 
        PaySlipDist_Dept, PaySlipYear_Dept, PaySlipSerial_Dept, PaidSD, PaidDate, PaidBank, PaidBranch, 
        LandRegRemarks_1, LandRegRemarks_2, LandRegRemarks_3, AddLoger, AddDate, AddTime
    ) VALUES (
        :bcserial, :bcserialyear, :bcserialtype, :bcserialserial, :Llandreg, :gtornic, :gtorname, :gtoradd1, :gtoradd2, :gtoradd3, 
        :gteenic, :gteename, :gteeadd1, :gteeadd2, :gteeadd3, :notcode, :notna, :deedno, :deedno_int, :deeddate, 
        :dist, :lga, :gsdiv, :village, :landname, :landsize, :deedtype, :landvalue, :sd, :deptpayslipno, 
        :deptpayslipnodist, :deptpayslipnoyear, :deptpayslipnoserial, :paidsd, :paiddate, :paidbank, :paidbranch, 
        :landregremarks1, :landregremarks2, :landregremarks3, :user, :nowday, :nowtime
    )";

    $stmtLandReg = $pdo_landreg->prepare($sqlEditLandReg);
    $params = [
        ':bcserial' => $bcserial, ':bcserialyear' => $bcserialyear, ':bcserialtype' => $bcserialtype, ':bcserialserial' => $bcserialserial,
        ':Llandreg' => $offoffno, ':gtornic' => $gtornic, ':gtorname' => $gtorname, ':gtoradd1' => $gtoradd1, ':gtoradd2' => $gtoradd2, ':gtoradd3' => $gtoradd3,
        ':gteenic' => $gteenic, ':gteename' => $gteename, ':gteeadd1' => $gteeadd1, ':gteeadd2' => $gteeadd2, ':gteeadd3' => $gteeadd3,
        ':notcode' => $notcode, ':notna' => $notna, ':deedno' => $deedno, ':deedno_int' => $deedno, ':deeddate' => $deeddate,
        ':dist' => $dist, ':lga' => $lga, ':gsdiv' => $gsdiv, ':village' => $village, ':landname' => $landname, ':landsize' => $landsize,
        ':deedtype' => $deedtype, ':landvalue' => $landvalue, ':sd' => $sd, ':deptpayslipno' => $deptpayslipno,
        ':deptpayslipnodist' => $deptpayslipnodist, ':deptpayslipnoyear' => $deptpayslipnoyear_val, ':deptpayslipnoserial' => $deptpayslipnoserial_val,
        ':paidsd' => $paidsd, ':paiddate' => $paiddate, ':paidbank' => $paidbank, ':paidbranch' => $paidbranch,
        ':landregremarks1' => $landregremarks1, ':landregremarks2' => $landregremarks2, ':landregremarks3' => $landregremarks3,
        ':user' => $offuser, ':nowday' => $nowday, ':nowtime' => $nowtime
    ];
}

// 3. Database Execution
// Start Search Bank_Certificate_Details //////
$enterbankcertprefix = substr($bcserial, 0, 4);
$enterbankcertlen = strlen($bcserial);



if (($enterbankcertprefix != $payslipprepix) AND ($enterbankcertprefix != $payslipprepixop) AND $enterbankcertlen == 16 ) {
    
    $sqlpc = "SELECT * 
              FROM PCName 
              WHERE (BankCertPrefix = :enterbankcertprefix OR DefSlipPrefix = :enterbankcertprefix) Limit 1";
                
    $stmtpc = $pdo_notsl->prepare($sqlpc);
    $stmtpc->execute([':enterbankcertprefix' => $enterbankcertprefix]);

    $rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC);
    
    if ($rowpc) {
        $pcapipath = $rowpc['APIPath'] ?? '';
		
	}
}
else {
	if (((substr($bcserial,0,4)== $payslipprepix) || (substr($bcserial,0,4)== $payslipprepixop) ) ){
		if ($stmtLandReg->execute($params)) {
			$sqlEditPaySlip = "UPDATE Pay_Slip_20" . $PaySlipYear . " SET LandRegSecondCopy = :Llandreg WHERE PaySlip_SerialNo = :bcserial";
			$stmtPaySlip = $pdo_notsl->prepare($sqlEditPaySlip);
			$stmtPaySlip->execute([
				':Llandreg' => $offuser,
				':bcserial' => $bcserial
			]);
		}
	}
}

header("Location: /Self/Add/Bank_Certificate_Check_For_Second_Copy.php"); 
exit();
	
	        
?>
    