<?php  
ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";
include_once ROOT_PATH_NOT . "DBPath/Conn_department.php";

if (session_status() === PHP_SESSION_NONE) {
    require_once ROOT_PATH_NOT . 'DBPath/SessionHandler.php';
    $handler = new DatabaseSessionHandler($pdo_notsl);
    session_set_save_handler($handler, true);
    session_start();
}

function test_input($data) {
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
    
$offid     = $_SESSION['offuseid_sd'] ?? '';
$offper    = $_SESSION['offper_sd'] ?? '';
$offoffno  = $_SESSION['offoffno_sd'] ?? ''; 
$lang      = $_SESSION['offlang_sd'] ?? 'en';

    
    if(isset($_GET["bcserial"])) {$bcserial = test_input($_GET["bcserial"]); }
    $bcserial = preg_replace('/\s/', '',$bcserial);
    $bcserial = strtoupper($bcserial);
	if(isset($_GET["paiddate"])) {$paiddate = test_input($_GET["paiddate"]); }
	if(isset($_GET["paidbank"])) {$paidbank = test_input($_GET["paidbank"]); }
	
    if (strlen($paiddate) <> 10) {echo "Pl. Enter Correct Paid Date.";  }
	if (strlen($paidbank) < 2) { echo "Pl. Enter Correct Bank.";}
	if ($paidbank == '00') { echo "Pl. Enter Correct Bank."; }
		 
    // Get Line
    $titlehead = "Setting - Notary - Bank Certificate";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH FROM Bank_Certificate_Dept_Prog ORDER BY No";
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();
    
    $DeptWebRaw = $stmt->rowCount();
    
    if ($DeptWebRaw > 0) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $LineNo[] = $row["No"];
            $LineE[]  = $row["WordE"];
            $LineS[]  = $row["WordS"];
            $LineT[]  = $row["WordT"];
            $LineH[]  = $row["WordH"];
            
            if ($lang === 'si') {
                $LineP[] = $row["WordS"];
            } elseif ($lang === 'ta') {
                $LineP[] = $row["WordT"];
            } else {
                $LineP[] = $row["WordE"];
            }
        }
    } else {
        echo "0 results - Bank Certificate";
    }
    
	$deptpayslipno ='';
	if (strlen($paiddate) <> 10 OR (strlen($paidbank) < 2) OR $paidbank == '00' ) {		
		echo "<input type=\"text\" name=\"deptpsno\" id=\"deptpsno\" maxlength=\"25\" value='$deptpayslipno' onClick='ShowPaySlipNoDisplay(bankcertnoa.value, paiddate.value, paidbank.value)' STYLE = \"font-size: 18px; width: 50%;\" />";
	}
	else {
		$psnoyear = substr($paiddate,2,2);
		$sqlDeptPayNo = "SELECT PaySlipNoSerial
			FROM payment 
			WHERE Bank = :bankaccno AND PaySlipSerialNo > '0' AND PaySlipNoYear = :psnoyear Order By PaySlipNoSerial DESC Limit 1"; 
																
			$stmt_DeptPayNo = $pdo_department->prepare($sqlDeptPayNo);
			$stmt_DeptPayNo->execute([
				'bankaccno' => $paidbank,
				'psnoyear' => $psnoyear
			]);
										
			$bank ='';	$payslipnodist = 'NW';								
			if ($row_DeptPayNo = $stmt_DeptPayNo->fetch(PDO::FETCH_ASSOC)) {																
				$payslipnoser = $row_DeptPayNo['PaySlipNoSerial'];
				$payslipnoser= $payslipnoser +1;
			}
			else {
				if ($paidbank == '96425494' OR $paidbank == 'BC' OR  $paidbank =='BOC' ) {
					$payslipnoser = '1000000'; $bank = 'BOC'; $payslipnodist = 'BC';}
				else { 
					$payslipnoser = '500000'; $bank = 'PB'; $payslipnodist = 'PB';}
			}								
										
																			 
			$deptpayslipno = $psnoyear.'/'.$payslipnoser;
					
			
		echo "<input type=\"text\" name=\"deptpsno\" id=\"deptpsno\" maxlength=\"25\" value='$deptpayslipno' onClick='ShowPaySlipNoDisplay(this.value, paiddate.value, paidbank.value)' STYLE = \"font-size: 18px; width: 50%;\" />";
	}				
				

?>