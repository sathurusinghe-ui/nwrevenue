<?php  
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;
	
	require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
    require ROOT_PATH_NOT . 'src/Exception.php';
    require ROOT_PATH_NOT . 'src/PHPMailer.php';
    require ROOT_PATH_NOT . 'src/SMTP.php';
	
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
    if (is_null($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    return $data; 
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /Self/Add/Bank_Slip_Enter.php");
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

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';

date_default_timezone_set("Asia/Colombo");
$add_date   = date("Y-m-d");
$add_time  = date("H:i:s");

// POST Variables Safe Initialization
$bankcertno          = isset($_POST["bankcertno"]) ? test_input($_POST["bankcertno"]) : null;
$fno              = isset($_POST["fno"]) ? test_input($_POST["fno"]) : null;
$chno              = isset($_POST["chno"]) ? test_input($_POST["chno"]) : null;
$notary              = isset($_POST["notary"]) ? test_input($_POST["notary"]) : null;
$deedno              = isset($_POST["deedno"]) ? test_input($_POST["deedno"]) : null;
$deeddate              = isset($_POST["deeddate"]) ? test_input($_POST["deeddate"]) : null;
$lga              = isset($_POST["lga"]) ? test_input($_POST["lga"]) : null;
$paiddate              = isset($_POST["paiddate"]) ? test_input($_POST["paiddate"]) : null;
$paidbank              = isset($_POST["paidbank"]) ? test_input($_POST["paidbank"]) : null;
$paidbankbranch              = isset($_POST["paidbankbranch"]) ? test_input($_POST["paidbankbranch"]) : null;
$deftax              = isset($_POST["deftax"]) ? test_input($_POST["deftax"]) : 0;
$defpen              = isset($_POST["defpen"]) ? test_input($_POST["defpen"]) : 0;
$defamt              = isset($_POST["defamt"]) ? test_input($_POST["defamt"]) : 0;
$sdamt              = isset($_POST["sdamt"]) ? test_input($_POST["sdamt"]) : 0;
$deptpsno              = isset($_POST["deptpsno"]) ? test_input($_POST["deptpsno"]) : null;

if (substr($deptpsno, 2, 1) == '/') {
	$payslipnodist = 'NW';
	$psnoyear = substr($deptpsno, 0, 2);
	$payslipnoser = substr($deptpsno, 3);
}

$bankamt = (float)$defamt + (float)$sdamt;

// Get Notary No//////////////////////
		$notarycode = '';		
	$sql_not = "SELECT NotaryCode
			FROM Notary_Details WHERE NotaryName = :pccode OR NotaryFullNameE = :pcid "; 
	$stmt_not = $pdo_notsl->prepare($sql_not);
	$stmt_not->execute([
		'pccode' => $notary, 
		'pcid'  => $notary
	]);
												
	if ($row_not = $stmt_not->fetch(PDO::FETCH_ASSOC)) {
		$notarycode = $row_not['NotaryCode']; 
					
	} else {
	$notarycode = substr($notary,0,20); }
		
		
// Write Page History
    $filenoyear = substr($deptpsno, 0, 2);
	if ($paidbank =='BOC') { $accno = '96425494'; }
	else { $accno = '012100160415994'; }
                
    $target_dir = ROOT_PATH_NOT . "History/EBank/".$accno."/20" . $filenoyear . "/";
    $target_dir_user = ROOT_PATH_NOT . "History/User/20" . $filenoyear . "/";
            
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true); 
    }
    if (!is_dir($target_dir_user)) {
        mkdir($target_dir_user, 0755, true); 
    }
                
    // Write Page History
    $myfile = fopen($target_dir . "history.txt", "a") or die("Unable to open Page History File!");
             
    $txt = "\n\nBank Slip Enter : " . ($accno ?? '');
    $txt .= "\nUpload by : " . ($notuser ?? '') . " - IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($add_date ?? '') . " - " . ($add_time ?? '');
    if (!empty($bdate)) { $txt = $txt."\nBank Date : ".$paiddate;}
                
    fwrite($myfile, $txt);
    fclose($myfile);
            
    // Write User History
    $offusera = str_replace("/", "_", $offuser);
            
    $myfile_user = fopen($target_dir_user . $offusera . ".txt", "a") or die("Unable to open User History File!");
    $txt_user = "\nBank Slip Enter With : " . ($accno ?? '') . " Bank Date" . ($paiddate ?? '') . "- IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($add_date ?? '') . " - " . ($add_time ?? '');
            
    fwrite($myfile_user, $txt_user);
    fclose($myfile_user);
	// End - Logging Details
	
				
				/////////////////////////////////////////////////////////////////////////////////////////////
				
	// Read Prefix for Tax //////////////////////
				
	$sql_temp_id = "SELECT PCWebSiteName, APIPath, APIPathOld,
			BankCertPrefix, DefSlipPrefix, OpCertPrefix, OpFeePrefix, DCTSAPrefix, DCTDefPrefix, MTSAPrefix, MTDefPrefix, PBFeePrefix, PBDepPrefix,
			PrizeSAPrefix, PrizeDefPrefix, LottSAPrefix, LottDefPrefix
			FROM PCName WHERE PCCode = :pccode OR PCID = :pcid "; 
	$stmt_temp_id = $pdo_notsl->prepare($sql_temp_id);
	$stmt_temp_id->execute([
		'pccode' => $provincecode, 
		'pcid'  => $provinceno
	]);
												
	if ($row_temp_id = $stmt_temp_id->fetch(PDO::FETCH_ASSOC)) {
		$BankCertPrefix = $row_temp_id['BankCertPrefix']; 
		$DefSlipPrefix = $row_temp_id['DefSlipPrefix']; 
		$OpCertPrefix = $row_temp_id['OpCertPrefix']; 
		$OpFeePrefix = $row_temp_id['OpFeePrefix']; 
		$apipath = $row_temp_id['APIPath'];  
		$apipathold = $row_temp_id['APIPathOld']; 
					
	} else {
		$BankCertPrefix = ''; $DefSlipPrefix = ''; $OpCertPrefix = ''; $OpFeePrefix = '';
	}
	
	// Read Pay Slip Table
	if ( substr($bankcertno,0,4) == $BankCertPrefix OR substr($bankcertno,0,4) == $DefSlipPrefix OR substr($bankcertno,0,4) == $OpCertPrefix OR substr($bankcertno,0,4) == $OpFeePrefix) {
		$BankCertYear = substr($bankcertno,4,2);
		if (is_numeric($BankCertYear)) {
			$tableName = "Pay_Slip_20" . $BankCertYear;
											
			$sqlCheckTable = "SHOW TABLES LIKE :tablename";
			$stmtCheck = $pdo_notsl->prepare($sqlCheckTable);
			$stmtCheck->execute([':tablename' =>$tableName]);

			if ($stmtCheck->rowCount() > 0) {
				$sqlBankCert = "SELECT PaySlip_SerialNo, TaxPayerName, TaxPayerAdd1, TaxPayerAdd2, TaxPayerAdd3, TaxPayerMobNo, TaxPayerEmail, 
					NotaryCode, DeedNo, DeedDate, 
					FileNo, FileNoDist, FileNoYear, FileNoSerial, ChargeNo, ChargeNoDist, ChargeNoYear, ChargeNoSerial, 
					LGA, DeedType, LandValue, 
					Tax, Pen, StampDuty, PaySlipNo_Dept 
					FROM `$tableName` 
					WHERE PaySlip_SerialNo = :bankcertno AND StampDuty >= :bankamt AND AddDate <= :bankdate AND (PaySlipNo_Dept = '' OR PaySlipNo_Dept IS NULL)"; 
												
				$stmt_BankCert = $pdo_notsl->prepare($sqlBankCert);
				$stmt_BankCert->execute([
					'bankcertno' => $bankcertno, 
					'bankamt'  => $bankamt, 
					'bankdate'  => $paiddate						
				]);
				
				if ($row_BankCert = $stmt_BankCert->fetch(PDO::FETCH_ASSOC)) {
													
					$PaySlip_SerialNo = $row_BankCert['PaySlip_SerialNo']; 
					$TaxPayerName = $row_BankCert['TaxPayerName']; 
					$TaxPayerAdd1 = $row_BankCert['TaxPayerAdd1'];  
					$TaxPayerAdd2 = $row_BankCert['TaxPayerAdd2']; 
					$TaxPayerAdd3 = $row_BankCert['TaxPayerAdd3']; 
					$TaxPayerMobNo = $row_BankCert['TaxPayerMobNo']; 
					$TaxPayerEmail = $row_BankCert['TaxPayerEmail'];
					$NotaryCode = $row_BankCert['NotaryCode']; 
					$DeedNo = $row_BankCert['DeedNo']; 
					$DeedDate = $row_BankCert['DeedDate']; 
					$FileNo = $row_BankCert['FileNo'];
					$FileNoDist = $row_BankCert['FileNoDist'];
					$FileNoYear = $row_BankCert['FileNoYear'];
					$FileNoSerial = $row_BankCert['FileNoSerial'];
					$ChargeNo = $row_BankCert['ChargeNo'];
					$ChargeNoDist = $row_BankCert['ChargeNoDist'];
					$ChargeNoYear = $row_BankCert['ChargeNoYear'];
					$ChargeNoSerial = $row_BankCert['ChargeNoSerial'];
					$Tax = $row_BankCert['Tax']; 
					$Pen = $row_BankCert['Pen'];
					$StampDuty = $row_BankCert['StampDuty'];
					$LGC = $row_BankCert['LGA'];
					$DeedType = $row_BankCert['DeedType'];
					$DeedValue = $row_BankCert['LandValue'];
					
					if ( $fno <> $FileNo ) { $FileNoDist = ''; $FileNoYear = ''; $FileNoSerial=''; $FileNo = $fno;}
					if ( $chno <> $ChargeNo ) { $ChargeNoDist = ''; $ChargeNoYear = ''; $ChargeNoSerial=''; $ChargeNo = $chno; }
					if ( $notarycode <> $NotaryCode ) { $NotaryCode = $notarycode; }
					if ( $deedno <> $DeedNo ) { $DeedNo = $deedno; }
					if ( $deeddate <> $DeedNo ) { $DeedNo = $deedno; }
					if ( $lga <> $LGC ) { $LGC = $lga; }
					if ( $deftax <> $Tax AND $deftax > 0 ) { $Tax = $deftax; }
					if ( $defpen <> $Pen AND  $defpen > 0 ) { $Pen = $defpen; }
					if ( $defamt <> $StampDuty AND $defamt > 0 ) { $StampDuty = $defamt; }
					if ( $sdamt <> $StampDuty AND $sdamt > 0 ) { $StampDuty = $sdamt; }
					
					$saamt =0; $defamt =0; $penamt = 0; $taxamt =0;
					$SDONo  = ''; $SDODist = ''; $SDOYear = 0;	$SDOSerial = 0;
					if ($ChargeNo <> '' AND $ChargeNo <>'NULL') {
						if ( $bankamt == $StampDuty) {
							$defamt = $StampDuty; $taxamt =$Tax; $penamt = $Pen;
						}
						else { 
							$StampDuty = $bankamt;
							$defamt = $bankamt; 
							if ($bankamt >= $Pen) { $penamt = $Pen; $taxamt = $bankamt - $Pen; }
							else { $penamt = $bankamt; $taxamt = 0; }
											
						//$taxamt =$Tax; $penamt = $Pen;
						}
											
					}
					else { 
						if ( $bankamt == $StampDuty) {
							$saamt = $StampDuty; $taxamt =$Tax; $penamt = $Pen;
						}
						else { 
							$StampDuty = $bankamt;
							$saamt = $bankamt; 
							if ($bankamt >= $Pen) { $penamt = $Pen; $taxamt = $bankamt - $Pen; }
							else { $penamt = $bankamt; $taxamt = 0; }
											
							//$taxamt =$Tax; $penamt = $Pen;
						}
						$SDONo  = $FileNo;
						$SDODist       = $FileNoDist;
						$SDOYear      = $FileNoYear;
						$SDOSerial       = $FileNoSerial; }
										
					//echo $PaySlip_SerialNo;
						
					//echo "</br>LBCL".$provincecode."-".$provinceno."--".$BankCertPrefix."--".$bankcertno."--".$bankamt."--".$bankdate; exit;
				}
				else {
					error_log("Table not found: " . $tableName . " for Certificate No: " . $bankcertno);
				}
				
			}
			
			/// Get PaySlip Department No
			if ($PaySlip_SerialNo <> '' AND $PaySlip_SerialNo <> 'NULL') {
								
				//Make Directory and Set for History File// 
				$fnodir = str_replace(" ","", $PaySlip_SerialNo);
				$fnodir = str_replace("/","", $fnodir);
									
				$filenoyear = substr($fnodir,4,2);
				$payslipprepixA = substr($fnodir,0,4);
				$target_dir = ROOT_PATH_NOT . "History/PaySlip/20" . $filenoyear ."/".$payslipprepixA."/".$fnodir."/";
							
				if (!is_dir($target_dir)) {
					mkdir($target_dir, 0755, true); 
				}
				$file_path = $target_dir . "history.txt";
				//End Make Directory and Set for History File// 
				
				// Save Payslip Data to Payment									
				$add_date   = date("Y-m-d");
				$add_time  = date("H:i:s");
									
				$sql_PaySlip_Save_Payment = "INSERT INTO payment (PaySlipSerialNo, BankDate, PaySlipNo, PaySlipNoDist, PaySlipNoYear, PaySlipNoSerial, 
						AccNo, Bank, Branch, DeedNo, DeedDate, Notary, 
						FileNo, FileNoDist, FileNoYear, FileNoSerial, ChargeNo, ChargeNoDist, ChargeNoYear, ChargeNoSerial,
						SAAmount, DefAmtTax, DefAmtPen, DefAmount, Balance,
						SDOpenionNo, SDOpenionDist, SDOpenionYear, SDOpenionSerial,
						DeedType, DeedValue, Fixed, SlipAddLoger, SlipAddDate, SlipAddTime, LGC
						) 
						VALUES (:payslipserialno, :bankdate, :payslipno, :payslipnodist, :payslipnoyear, :payslipnoserial, 
						:accno, :bank, :branch, :deedno, :deeddate, :notary,
						:FileNo, :FileNoDist, :FileNoYear, :FileNoSerial, :ChargeNo, :ChargeNoDist, :ChargeNoYear, :ChargeNoSerial,
						:saamt, :Tax, :Pen, :defamt, :StampDuty,
						:SDOpenionNo, :SDOpenionDist, :SDOpenionYear, :SDOpenionSerial,
						:DeedType, :DeedValue, :Fixed, :SlipAddLoger, :SlipAddDate, :SlipAddTime, :LGC
						)";
														
				$stmt_PaySlip_Save_Payment = $pdo_department->prepare($sql_PaySlip_Save_Payment);
				$stmt_PaySlip_Save_Payment->execute([
					'payslipserialno'        => $PaySlip_SerialNo,
					'bankdate'       => $paiddate,
					'payslipno'   => $deptpsno ,
					'payslipnodist' => $payslipnodist,
					'payslipnoyear'         => $psnoyear,
					'payslipnoserial'         => $payslipnoser,
					'accno'       => $accno,
					'bank'       => $paidbank,
					'branch'       => $paidbankbranch,
					'deedno'       => $DeedNo,
					'deeddate'       => $DeedDate,
					'notary'       => $NotaryCode,
					'FileNo'       => $FileNo,
					'FileNoDist'       => $FileNoDist,
					'FileNoYear'       => $FileNoYear,
					'FileNoSerial'       => $FileNoSerial,
					'ChargeNo'       => $ChargeNo,
					'ChargeNoDist'       => $ChargeNoDist,
					'ChargeNoYear'       => $ChargeNoYear,
					'ChargeNoSerial'       => $ChargeNoSerial,
					'saamt'       => $saamt,
					'Tax'       => $taxamt,
					'Pen'       => $penamt,
					'defamt'       => $defamt,
					'StampDuty'       => $StampDuty,
					'SDOpenionNo'       => $SDONo,
					'SDOpenionDist'       => $SDODist,
					'SDOpenionYear'       => $SDOYear,
					'SDOpenionSerial'       => $SDOSerial,
					'DeedType'       => $DeedType,
					'DeedValue'       => $DeedValue,
					'Fixed'       => '3',
					'SlipAddLoger'       => $offuser,
					'SlipAddDate'       => $add_date,
					'SlipAddTime'       => $add_time,
					'LGC'       => $LGC
				]);
				// End Save Payslip Data to Payment
									
				// Save History File ////////////////									
				if ($myfile = @fopen($file_path, "a")) {
					$txt = PHP_EOL . "Log to Bank File Upload Insert : " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
						   " by :  - IP: " . ($ipadd ?? 'No IP') . 
						   " - CN - " . ($clientna ?? '') . 
						   " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
						   " - DT: " . $add_date . " - " . $add_time. 
						   " - Bank Cer No OR Pay in Slip No - " . ($PaySlip_SerialNo ?? ''). 
						   " - Dept Pay in Slip No - " . ($deptpsno  ?? ''). 
						   " - Bank Date - " . ($paiddate ?? ''). 
						   " - Bank - " . ($paidbank ?? ''). 
						   " - Bank Branch - " . ($paidbankbranch ?? ''). 
						   " - Amount Rs - " . ($StampDuty ?? '') ;
											
					fwrite($myfile, $txt);
					fclose($myfile);
				}
				// End Save History File 
									
				// Save Dept PaySlip No to Payslip Table
				$BankCertYear = substr($PaySlip_SerialNo,4,2);
				if (is_numeric($BankCertYear)) {
					$tableName = "Pay_Slip_20" . $BankCertYear;
											
					$sqlCheckTable = "SHOW TABLES LIKE :tablename";
					$stmtCheck = $pdo_notsl->prepare($sqlCheckTable);
					$stmtCheck->execute([':tablename' =>$tableName]);

					if ($stmtCheck->rowCount() > 0) {
						$sql_PaySlip_Edit = "UPDATE `$tableName` SET PaySlipNo_Dept= :payslipno, PaySlipDist_Dept= :payslipnodist, 
							PaySlipYear_Dept= :payslipnoyear, PaySlipSerial_Dept= :payslipnoserial, 
							PaidSD = :paidsd, PaidDate = :paiddate, PaidBank = :paidbank, PaidBranch = :paidbranch  WHERE PaySlip_SerialNo = :PaySlip_SerialNo";
										
						$stmt_PaySlip_Edit = $pdo_notsl->prepare($sql_PaySlip_Edit);
						$stmt_PaySlip_Edit->execute([
							'PaySlip_SerialNo'    => $PaySlip_SerialNo,
							'payslipno'   => $deptpsno ,
							'payslipnodist' => $payslipnodist,
							'payslipnoyear'         => $psnoyear,
							'payslipnoserial'         => $payslipnoser,
							'paidsd'         => $StampDuty,
							'paiddate'         => $paiddate,
							'paidbank'         => $paidbank,
							'paidbranch'         => $paidbankbranch
						]);
											
					}
				}
									
				// End Save Dept PaySlip No to Payslip Table
				
			
			}	
			/// End Get PaySlip Department No						
									
			// Send SMS
			$taxpayermobnolen = strlen($TaxPayerMobNo);
			if ($TaxPayerMobNo <> '' AND $TaxPayerMobNo <> 'NULL' AND $taxpayermobnolen == 10 ) {
				$nowdate = strtotime($paiddate);
				$newbankdate = date("Y-m-d", strtotime("+1 month", $nowdate));
						
				$addnowdate = strtotime($add_date);
				$addnowdate = date("Y-m-d", strtotime("+0 month", $addnowdate));
										
				if ($addnowdate <= $newbankdate) {											
											
					$sqlcou = "SELECT COUNT(ID) AS NumberOfID FROM TrackerSite";
					$stmtcou = $pdo_notsl->query($sqlcou);

					$rowcou = $stmtcou->fetch(PDO::FETCH_ASSOC);

					$noofid = $rowcou['NumberOfID'] ?? 0; 
					$noofid = $noofid + 1;
											
					$hashed_id = md5($noofid);
											
					$sqltrack = "SELECT * FROM TrackerSite WHERE SiteID = :noofid";
					$stmt_track = $pdo_notsl->prepare($sqltrack);
					$stmt_track->execute([':noofid' => $hashed_id]);

					if ($stmt_track->rowCount() > 0) {
					} else {							
						$add_date   = date("Y-m-d");
						$add_time  = date("H:i:s");
						$sqltrackadd = "INSERT INTO TrackerSite (SiteID, Site, FileID, AddLoger, AddDate, AddTime) 
								VALUES (:noofid, :site, :bankpayslipserial, :userid, :add_date, :add_time)";
												
						$stmt_add = $pdo_notsl->prepare($sqltrackadd);
						$stmt_add->execute([
							':noofid'            => $hashed_id, 
							':site'              => $trackersite,
							':bankpayslipserial' => $PaySlip_SerialNo,
							':userid'            => $offuser,
							':add_date'          => $add_date,
							':add_time'          => $add_time
						]);
					}
											
					$sms='';
                                        
					//$msgid = $PaySlip_SerialNo.'-PAY-'.$paiddate.'-'.$StampDuty;
					//$tota =number_format($StampDuty,2,".",",");
						
					$msgid = $PaySlip_SerialNo . '-PAY-' . $paiddate . '-' . $StampDuty;
					$tota = number_format($StampDuty, 2, ".", ",");

					$sms = "Dear Sir/Madam,\nCert. No:" . $PaySlip_SerialNo . "\nDeed or Inst. No:" . $DeedNo . "\nAmt.:Rs." . $tota . "\nPaid Date:" . $paiddate . "\nmore ".$trakersorturl."/" . $hashed_id; 
											
					$msg = str_replace($TaxPayerMobNo, "", $sms);
                                
					// Define paths cleanly
					include_once ROOT_PATH_NOT ."DBPath/ESMSWS.php";							
					$add_date   = date("Y-m-d");
					$add_time  = date("H:i:s");
				/*															
					$session = createSession('', $smsusername, $smspassword, '');
					$sendMessages = sendMessages($session, $smsmask, $msg, explode(",", $TaxPayerMobNo), 0);
					closeSession($session);*/
								
					$sqlmsg = "INSERT IGNORE INTO msg (MSGID, FileNo, MSGTo, MSG, MSGGenLoger, MSGGenDate, MSGGenTime, MSGType, Amt,  MSGReadDate, MSGReadTime, Action) 
						   VALUES (:msgid, :fileno, :msgto, :msg, :msggenloger, :msggendate, :msggentime, :msgtype, :amt, :msgreaddate, :msgreadtime, :action)";

					$stmt_msg = $pdo_department->prepare($sqlmsg);
					$stmt_msg->execute([
						':msgid'        => $msgid,
						':fileno'       => $PaySlip_SerialNo,
						':msgto'        => $TaxPayerMobNo,
						':msg'          => $sms,
						':msggenloger'  => $offuser,
						':msggendate'   => $add_date,
						':msggentime'   => $add_time,
						':msgtype'      => 'PAY',
						':amt'          => $StampDuty,
						':msgreaddate'   => $add_date,
						':msgreadtime'   => $add_time,
						':action'       => 'S'
					]);		
											
											
					// Save History File SMS Details ////////////////											
					if ($myfile = @fopen($file_path, "a")) {
						$txt = PHP_EOL . "Send SMS To: " . ($TaxPayerMobNo ?? '') .   
						   " - SMS: " . $sms. 
						   " - DT: " . $add_date . " - " . $add_time;
											
						fwrite($myfile, $txt);
						fclose($myfile);
					}
					// End Save History File SMS Details
				}
			}									
									
			// End Send SMS
									
			// Send Email
			$taxpayeremaillen = strlen($TaxPayerEmail);
			if ($TaxPayerEmail <> '' AND $TaxPayerEmail <> 'NULL' AND $taxpayeremaillen >5 ) {
				$nowdate = strtotime($paiddate);
				$newbankdate = date("Y-m-d", strtotime("+1 month", $nowdate));
					
				$addnowdate = strtotime($add_date);
				$addnowdate = date("Y-m-d", strtotime("+0 month", $addnowdate));
										
				if ($addnowdate <= $newbankdate) {							
				$add_date   = date("Y-m-d");
				$add_time  = date("H:i:s");
				$clean_provweb = trim($provweb);
                                                           
				$subject = "Your Payment Deatils ".$PaySlip_SerialNo;

				$txt = "";
				$provweb1 = "https://{$clean_provweb}/Icon/forgotpassword.jpg";
				
				$tota = number_format($StampDuty, 2, ".", ",");					
					  
				$txt = "
					<html>
					<head>
					<title>HTML email</title>
					</head>
					<body>
					<img src='$provweb1' alt='Avatar' class='avatar'>
					<p>Welcome to North Western Revenue Family</p>
					<p>Your StampDuty Payment Details.</p>
					<br>Bank Certificate or Pay_in_Slip No - " . $PaySlip_SerialNo . "<br>
					<br>Amount-Rs. " . $tota . "
					<br>Paid Date - " . $paiddate . "
					<br>Instrument No.- " . $DeedNo . "
					<br>Instrument Date - " . $DeedDate;

					if ($FileNo <> '') { $txt .= "<br>FileNo - " . $FileNo; }
					if ($ChargeNo <> '') { $txt .= "<br>Charge No - " . $ChargeNo; }
						$txt .= "<br>Dept Slip No - " . $deptpsno . "
						<br><br>Thank You
						<br><br>Provincial Revenue Department
						</body>
						</html>";
											
					if ($provnoreply <> "") {
						$headers = "MIME-Version: 1.0" . "\r\n";
						$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
												
						$headers .= "From: " . trim($provnoreply) . "\r\n";
						$headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
												
						if (mail($TaxPayerEmail, $subject, $txt, $headers)) {
											
					} else {
						error_log("PHP mail() failed to send email to: " . $TaxPayerEmail);
					}
				}
				else {
					if ($gmailusername <> '') {

						$mail = new PHPMailer(true);

						try {
							// --- Server Settings ---
							$mail->isSMTP();
							$mail->Host       = 'smtp.gmail.com';
							$mail->SMTPAuth   = true;
							$mail->Username   = $gmailusername; 
							$mail->Password   = $gmailpassword;
							$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
							$mail->Port       = 587;

							$mail->SMTPOptions = array(
								'ssl' => array(
								'verify_peer'       => false,
								'verify_peer_name'  => false,
								'allow_self_signed' => true
								)
							);
														
							$mail->setFrom($gmailusername, 'System Admin' );
							$mail->addAddress($TaxPayerEmail); 

							$mail->isHTML(true);
							$mail->Subject = $subject;
							$mail->Body    = $txt;

							$mail->send();						
															
							} catch (Exception $e) {
								error_log("Mail Error: " . $mail->ErrorInfo);
								echo "Mail Error: " . $mail->ErrorInfo;
							}
						}                          
					}
											
											
					// Save History File Email Details ////////////////											
					if ($myfile = @fopen($file_path, "a")) {
						$txt = PHP_EOL . "Send Email To : " . ($TaxPayerEmail ?? '') .   
								" - Email: " . $txt. 
								" - DT: " . $add_date . " - " . $add_time;
													
						fwrite($myfile, $txt);
						fclose($myfile);
					}
					// End Save History File Email Details
										
				}
			}								
									
			// End Email
			
			// Save Dept PaySlip No to bank_statement_transactions
			$sql_BankSlip_Edit = "UPDATE bank_statement_transactions SET Dept_PaySlipNo= :payslipno WHERE descriptionA = :bankid";
											
			$stmt_BankSlip_Edit = $pdo_department->prepare($sql_BankSlip_Edit);
			$stmt_BankSlip_Edit->execute([
				'bankid'    => $PaySlip_SerialNo,
				'payslipno'   => $deptpsno
			]);
			// End Save Dep PaySlip No to bank_statement_transactions
									
			// Call API
			if (!empty($apipathold)) {				
          
				$data = array(
					'bankid'    => $PaySlip_SerialNo,
					'payslipserialno'        => $PaySlip_SerialNo,
					'bankdate'       => $paiddate,
					'payslipno'   => $deptpsno,
					'payslipnodist' => $payslipnodist,
					'payslipnoyear'         => $psnoyear,
					'payslipnoserial'         => $payslipnoser,
					'accno'       => $accno,
					'bank'       => $paidbank,
					'branch'       => $paidbankbranch,
					'deedno'       => $DeedNo,
					'deeddate'       => $DeedDate,
					'notary'       => $NotaryCode,
					'FileNo'       => $FileNo,
					'FileNoDist'       => $FileNoDist,
					'FileNoYear'       => $FileNoYear,
					'FileNoSerial'       => $FileNoSerial,
					'ChargeNo'       => $ChargeNo,
					'ChargeNoDist'       => $ChargeNoDist,
					'ChargeNoYear'       => $ChargeNoYear,
					'ChargeNoSerial'       => $ChargeNoSerial,
					'saamt'       => $saamt,
					'Tax'       => $taxamt,
					'Pen'       => $penamt,
					'defamt'       => $defamt,
					'StampDuty'       => $StampDuty,
					'SDOpenionNo'       => $SDONo,
					'SDOpenionDist'       => $SDODist,
					'SDOpenionYear'       => $SDOYear,
					'SDOpenionSerial'       => $SDOSerial,
					'DeedType'       => $DeedType,
					'DeedValue'       => $DeedValue,
					'Fixed'       => '3',
					'SlipAddLoger'       => $offuser,
					'SlipAddDate'       => $add_date,
					'SlipAddTime'       => $add_time,
					'LGC'       => $LGC										
				);
						
						
				$url = $apipathold."/Listen_Bank_Certificate_Details_To_Payment.php"; 
		
				// --- 1. cURL Request  ---
				$ch = curl_init($url);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
				curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

				$response = curl_exec($ch);
				$new_logs_processed = false;
										
						/*echo $apipathold;
						echo "<pre>";
						print_r($data);
						echo "</pre>"; exit;	*/			
												
				if (curl_errno($ch)) {
					echo 'cURL Error: ' . curl_error($ch) . "<br>"; 
				} else {
											
				$result = json_decode($response, true);
												
				if (isset($result['status']) && $result['status'] === 'success' && !empty($result['psn'])) {
					$oldpayslipserial = $result['psn'];																		
												
					$sql_PaySlip_EditA = "UPDATE payment SET Sent_To_Old = :senttoold  WHERE PaySlipNo = :oldpayslipno";
												
					$stmt_PaySlip_EditA = $pdo_department->prepare($sql_PaySlip_EditA);
					$stmt_PaySlip_EditA->execute([
						'senttoold'    => 'S',
						'oldpayslipno'   => $oldpayslipserial
					]);
					
						/*echo "<pre>";
						print_r($result);
						echo "</pre>"; exit;*/
												
					// Save History File API Details ////////////////							
					$add_date   = date("Y-m-d");
					$add_time  = date("H:i:s");											
					if ($myfile = @fopen($file_path, "a")) {
						$txt = PHP_EOL . "Send API To : " . ($apipathold ?? '') .   
							   " - Succss: " . $result['status']. 
							   " - DT: " . $add_date . " - " . $add_time;
														
						fwrite($myfile, $txt);
						fclose($myfile);
					}
				// End Save History File API Details
				}
			}
											
			curl_close($ch);
		

			} else {
				echo "No matching API record found.";
			}
								
			// End Call API
													
								
								
								
								//echo "</br>".$provincecode."-".$provinceno."--".$BankCertPrefix."--".$bankcertno."AA-".$PaySlip_SerialNo."-- ".$Tax;
					
			
			
			
			
			
		}		
		
	}
	
	// End  Read Pay Slip Table
	

	header("Location: /Self/Add/Bank_Slip_Enter.php"); 
	exit;
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
				
	// Read Prefix for Tax //////////////////////
				
				
				
				// Read Temp Bank Payment Database File
				
				$sqlNot1 = "SELECT ID, acc_no, descriptionA, trans_date, branch_code, BranchName, debits, credits 
				FROM bank_statement_transactions 
				WHERE credits > 0 AND (Dept_PaySlipNo = '' OR Dept_PaySlipNo IS NULL )
				ORDER BY trans_date DESC";
							
					$stmtNot1 = $pdo_department->prepare($sqlNot1);
					$stmtNot1->execute();

					while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
							$bankid = $r['ID'] ?? '';
							$bankcertno = $r['descriptionA'] ?? '';
							$bankdate = $r['trans_date'] ?? '';
							$bankamt = $r['credits'] ?? '';
							$bankaccno = $r['acc_no'] ?? '';
							$bankbranch = $r['branch_code'] ?? '';
							$bankbranchname = $r['BranchName'] ?? '';
							$bankdebits = $r['debits'] ?? '';
							
							$PaySlip_SerialNo ='';
							if ( strlen($bankcertno) > '15'){
								if ( strlen($bankcertno) == '16'){
									
					//echo $provincecode."-".$provinceno."--".$BankCertPrefix."--".$bankcertno."--".$bankamt."--".$bankdate; 
									
								
								}
								
							}
							
							// Not Bank Certificate No then Mark  iterator_apply
							if ($PaySlip_SerialNo == '' ) {
								$sql_BankSlip_Edit = "UPDATE bank_statement_transactions SET Dept_PaySlipNo= :payslipno WHERE ID = :bankid";
											
									$stmt_BankSlip_Edit = $pdo_department->prepare($sql_BankSlip_Edit);
									$stmt_BankSlip_Edit->execute([
										'bankid'    => $bankid,
										'payslipno'   => '00/0000000'
									]);
							}
								
							// End Not Bank Certificate No then Mark  iterator_apply
							
							/// Get PaySlip Department No
							if ($PaySlip_SerialNo <> '' AND $PaySlip_SerialNo <> 'NULL') {
								
								//Make Directory and Set for History File// 
								$fnodir = str_replace(" ","", $PaySlip_SerialNo);
								$fnodir = str_replace("/","", $fnodir);
									
								$filenoyear = substr($fnodir,4,2);
								$payslipprepixA = substr($fnodir,0,4);
								$target_dir = ROOT_PATH_NOT . "History/PaySlip/20" . $filenoyear ."/".$payslipprepixA."/".$fnodir."/";
								
								if (!is_dir($target_dir)) {
									mkdir($target_dir, 0755, true); 
								}
								$file_path = $target_dir . "history.txt";
		
								//End Make Directory and Set for History File// 
								
	
								$sqlDeptPay= "SELECT PaySlipSerialNo, PaySlipNo 
									FROM payment 
									WHERE PaySlipSerialNo = :bankcertno OR BankSlipNo = :bankcertno"; 
															
								$stmt_DeptPay = $pdo_department->prepare($sqlDeptPay);
								$stmt_DeptPay->execute([
									'bankcertno' => $PaySlip_SerialNo
								]);
																					
								if ($row_DeptPay = $stmt_DeptPay->fetch(PDO::FETCH_ASSOC)) {																
									$deptpayslipno = $row_DeptPay['PaySlipNo']; 
								}
								else {
									//$addyear=date("Y");
									$psnoyear = substr($bankdate,2,2);
									$sqlDeptPayNo = "SELECT PaySlipNoSerial
									FROM payment 
									WHERE AccNo = :bankaccno AND PaySlipSerialNo > '0' AND PaySlipNoYear = :psnoyear Order By ID DESC Limit 1"; 
															
									$stmt_DeptPayNo = $pdo_department->prepare($sqlDeptPayNo);
									$stmt_DeptPayNo->execute([
										'bankaccno' => $bankaccno,
										'psnoyear' => $psnoyear
									]);
									
									$bank ='';	$payslipnodist = 'NW';								
									if ($row_DeptPayNo = $stmt_DeptPayNo->fetch(PDO::FETCH_ASSOC)) {																
										$payslipnoser = $row_DeptPayNo['PaySlipNoSerial'];
										$payslipnoser= $payslipnoser +1;
									}
									else {
										if ($bankaccno == '96425494') {
										$payslipnoser = '1000000'; $bank = 'BOC'; $payslipnodist = 'BC';}
										else { 
										$payslipnoser = '500000'; $bank = 'PB'; $payslipnodist = 'PB';}
									}								
									
																		 
									$psno = $psnoyear.'/'.$payslipnoser;
									
									$saamt =0; $defamt =0; $penamt = 0; $taxamt =0;
										$SDONo  = ''; $SDODist = ''; $SDOYear = 0;	$SDOSerial = 0;
									if ($ChargeNo <> '' AND $ChargeNo <>'NULL') {
										if ( $bankamt == $StampDuty) {
											$defamt = $StampDuty; $taxamt =$Tax; $penamt = $Pen;
										}
										else { 
											$StampDuty = $bankamt;
											$defamt = $bankamt; 
											if ($bankamt >= $Pen) { $penamt = $Pen; $taxamt = $bankamt - $Pen; }
											else { $penamt = $bankamt; $taxamt = 0; }
											
											//$taxamt =$Tax; $penamt = $Pen;
										}
											
									}
									else { 
										if ( $bankamt == $StampDuty) {
											$saamt = $StampDuty; $taxamt =$Tax; $penamt = $Pen;
										}
										else { 
											$StampDuty = $bankamt;
											$saamt = $bankamt; 
											if ($bankamt >= $Pen) { $penamt = $Pen; $taxamt = $bankamt - $Pen; }
											else { $penamt = $bankamt; $taxamt = 0; }
											
											//$taxamt =$Tax; $penamt = $Pen;
										}
										$SDONo  = $FileNo;
										$SDODist       = $FileNoDist;
										$SDOYear      = $FileNoYear;
										$SDOSerial       = $FileNoSerial; }
										
									// Save Payslip Data to Payment									
									$add_date   = date("Y-m-d");
									$add_time  = date("H:i:s");
									
									$sql_PaySlip_Save_Payment = "INSERT INTO payment (PaySlipSerialNo, BankDate, PaySlipNo, PaySlipNoDist, PaySlipNoYear, PaySlipNoSerial, 
												AccNo, Bank, Branch, DeedNo, DeedDate, Notary, 
												FileNo, FileNoDist, FileNoYear, FileNoSerial, ChargeNo, ChargeNoDist, ChargeNoYear, ChargeNoSerial,
												SAAmount, DefAmtTax, DefAmtPen, DefAmount, Balance,
												SDOpenionNo, SDOpenionDist, SDOpenionYear, SDOpenionSerial,
												DeedType, DeedValue, Fixed, SlipAddLoger, SlipAddDate, SlipAddTime, LGC
												) 
												VALUES (:payslipserialno, :bankdate, :payslipno, :payslipnodist, :payslipnoyear, :payslipnoserial, 
												:accno, :bank, :branch, :deedno, :deeddate, :notary,
												:FileNo, :FileNoDist, :FileNoYear, :FileNoSerial, :ChargeNo, :ChargeNoDist, :ChargeNoYear, :ChargeNoSerial,
												:saamt, :Tax, :Pen, :defamt, :StampDuty,
												:SDOpenionNo, :SDOpenionDist, :SDOpenionYear, :SDOpenionSerial,
												:DeedType, :DeedValue, :Fixed, :SlipAddLoger, :SlipAddDate, :SlipAddTime, :LGC
												)";
														
									$stmt_PaySlip_Save_Payment = $pdo_department->prepare($sql_PaySlip_Save_Payment);
									$stmt_PaySlip_Save_Payment->execute([
										'payslipserialno'        => $PaySlip_SerialNo,
										'bankdate'       => $bankdate,
										'payslipno'   => $psno,
										'payslipnodist' => $payslipnodist,
										'payslipnoyear'         => $psnoyear,
										'payslipnoserial'         => $payslipnoser,
										'accno'       => $accno,
										'bank'       => $bank,
										'branch'       => $bankbranch,
										'deedno'       => $DeedNo,
										'deeddate'       => $DeedDate,
										'notary'       => $NotaryCode,
										'FileNo'       => $FileNo,
										'FileNoDist'       => $FileNoDist,
										'FileNoYear'       => $FileNoYear,
										'FileNoSerial'       => $FileNoSerial,
										'ChargeNo'       => $ChargeNo,
										'ChargeNoDist'       => $ChargeNoDist,
										'ChargeNoYear'       => $ChargeNoYear,
										'ChargeNoSerial'       => $ChargeNoSerial,
										'saamt'       => $saamt,
										'Tax'       => $taxamt,
										'Pen'       => $penamt,
										'defamt'       => $defamt,
										'StampDuty'       => $StampDuty,
										'SDOpenionNo'       => $SDONo,
										'SDOpenionDist'       => $SDODist,
										'SDOpenionYear'       => $SDOYear,
										'SDOpenionSerial'       => $SDOSerial,
										'DeedType'       => $DeedType,
										'DeedValue'       => $DeedValue,
										'Fixed'       => '3',
										'SlipAddLoger'       => $offuser,
										'SlipAddDate'       => $add_date,
										'SlipAddTime'       => $add_time,
										'LGC'       => $LGC
									]);
									// End Save Payslip Data to Payment
									
									// Save History File ////////////////									
									if ($myfile = @fopen($file_path, "a")) {
										$txt = PHP_EOL . "Log to Bank File Upload Insert : " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
											   " by :  - IP: " . ($ipadd ?? 'No IP') . 
											   " - CN - " . ($clientna ?? '') . 
											   " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
											   " - DT: " . $add_date . " - " . $add_time. 
											   " - Bank Cer No OR Pay in Slip No - " . ($PaySlip_SerialNo ?? ''). 
											   " - Dept Pay in Slip No - " . ($psno ?? ''). 
											   " - Bank Date - " . ($bankdate ?? ''). 
											   " - Bank - " . ($bank ?? ''). 
											   " - Bank Branch - " . ($bankbranch ?? ''). 
											   " - Amount Rs - " . ($StampDuty ?? '') ;
											
										fwrite($myfile, $txt);
										fclose($myfile);
									}
									// End Save History File 
									
									// Save Dept PaySlip No to Payslip Table
									$BankCertYear = substr($PaySlip_SerialNo,4,2);
									if (is_numeric($BankCertYear)) {
										$tableName = "Pay_Slip_20" . $BankCertYear;
											
										$sqlCheckTable = "SHOW TABLES LIKE :tablename";
										$stmtCheck = $pdo_notsl->prepare($sqlCheckTable);
										$stmtCheck->execute([':tablename' =>$tableName]);

										if ($stmtCheck->rowCount() > 0) {
											$sql_PaySlip_Edit = "UPDATE `$tableName` SET PaySlipNo_Dept= :payslipno, PaySlipDist_Dept= :payslipnodist, 
												PaySlipYear_Dept= :payslipnoyear, PaySlipSerial_Dept= :payslipnoserial, 
												PaidSD = :paidsd, PaidDate = :paiddate, PaidBank = :paidbank, PaidBranch = :paidbranch  WHERE PaySlip_SerialNo = :PaySlip_SerialNo";
											
											$stmt_PaySlip_Edit = $pdo_notsl->prepare($sql_PaySlip_Edit);
											$stmt_PaySlip_Edit->execute([
												'PaySlip_SerialNo'    => $PaySlip_SerialNo,
												'payslipno'   => $psno,
												'payslipnodist' => $payslipnodist,
												'payslipnoyear'         => $psnoyear,
												'payslipnoserial'         => $payslipnoser,
												'paidsd'         => $StampDuty,
												'paiddate'         => $bankdate,
												'paidbank'         => $bank,
												'paidbranch'         => $bankbranch
											]);
											
										}
									}
									
									// End Save Dept PaySlip No to Payslip Table
									
									// Send SMS
									$taxpayermobnolen = strlen($TaxPayerMobNo);
									if ($TaxPayerMobNo <> '' AND $TaxPayerMobNo <> 'NULL' AND $taxpayermobnolen == 10 ) {
										$nowdate = strtotime($bankdate);
										$newbankdate = date("Y-m-d", strtotime("+1 month", $nowdate));
						
										$addnowdate = strtotime($add_date);
										$addnowdate = date("Y-m-d", strtotime("+0 month", $addnowdate));
										
										if ($addnowdate <= $newbankdate) {											
													
											$sqlcou = "SELECT COUNT(ID) AS NumberOfID FROM TrackerSite";
											$stmtcou = $pdo_notsl->query($sqlcou);

											$rowcou = $stmtcou->fetch(PDO::FETCH_ASSOC);

											$noofid = $rowcou['NumberOfID'] ?? 0; 
											$noofid = $noofid + 1;
											
											$hashed_id = md5($noofid);
											
											$sqltrack = "SELECT * FROM TrackerSite WHERE SiteID = :noofid";
											$stmt_track = $pdo_notsl->prepare($sqltrack);
											$stmt_track->execute([':noofid' => $hashed_id]);

											if ($stmt_track->rowCount() > 0) {
											} else {							
												$add_date   = date("Y-m-d");
												$add_time  = date("H:i:s");
												$sqltrackadd = "INSERT INTO TrackerSite (SiteID, Site, FileID, AddLoger, AddDate, AddTime) 
																VALUES (:noofid, :site, :bankpayslipserial, :userid, :add_date, :add_time)";
												
												$stmt_add = $pdo_notsl->prepare($sqltrackadd);
												$stmt_add->execute([
													':noofid'            => $hashed_id, 
													':site'              => $trackersite,
													':bankpayslipserial' => $PaySlip_SerialNo,
													':userid'            => $offuser,
													':add_date'          => $add_date,
													':add_time'          => $add_time
												]);
											}
											
											 $sms='';
                                        
											$msgid = $PaySlip_SerialNo.'-PAY-'.$bankdate.'-'.$StampDuty;
											$tota =number_format($StampDuty,2,".",",");
						
											$msgid = $PaySlip_SerialNo . '-PAY-' . $bankdate . '-' . $StampDuty;
											$tota = number_format($StampDuty, 2, ".", ",");

											$sms = "Dear Sir/Madam,\nCert. No:" . $PaySlip_SerialNo . "\nDeed or Inst. No:" . $DeedNo . "\nAmt.:Rs." . $tota . "\nPaid Date:" . $bankdate . "\nmore ".$trakersorturl."/" . $hashed_id; 
											
											$msg = str_replace($TaxPayerMobNo, "", $sms);
                                
											// Define paths cleanly
											include_once ROOT_PATH_NOT ."DBPath/ESMSWS.php";							
											$add_date   = date("Y-m-d");
											$add_time  = date("H:i:s");
																			
											$session = createSession('', $smsusername, $smspassword, '');
											$sendMessages = sendMessages($session, $smsmask, $msg, explode(",", $TaxPayerMobNo), 0);
											closeSession($session);
								
											$sqlmsg = "INSERT IGNORE INTO msg (MSGID, FileNo, MSGTo, MSG, MSGGenLoger, MSGGenDate, MSGGenTime, MSGType, Amt,  MSGReadDate, MSGReadTime, Action) 
													   VALUES (:msgid, :fileno, :msgto, :msg, :msggenloger, :msggendate, :msggentime, :msgtype, :amt, :msgreaddate, :msgreadtime, :action)";

											$stmt_msg = $pdo_department->prepare($sqlmsg);
											$stmt_msg->execute([
												':msgid'        => $msgid,
												':fileno'       => $PaySlip_SerialNo,
												':msgto'        => $TaxPayerMobNo,
												':msg'          => $sms,
												':msggenloger'  => $offuser,
												':msggendate'   => $add_date,
												':msggentime'   => $add_time,
												':msgtype'      => 'PAY',
												':amt'          => $StampDuty,
												':msgreaddate'   => $add_date,
												':msgreadtime'   => $add_time,
												':action'       => 'S'
											]);		
											
											
											// Save History File SMS Details ////////////////											
											if ($myfile = @fopen($file_path, "a")) {
												$txt = PHP_EOL . "Send SMS To: " . ($TaxPayerMobNo ?? '') .   
													   " - SMS: " . $sms. 
													   " - DT: " . $add_date . " - " . $add_time;
													
												fwrite($myfile, $txt);
												fclose($myfile);
											}
											// End Save History File SMS Details
										}
									}									
									
									// End Send SMS
									
									// Send Email
									$taxpayeremaillen = strlen($TaxPayerEmail);
									if ($TaxPayerEmail <> '' AND $TaxPayerEmail <> 'NULL' AND $taxpayeremaillen >5 ) {
										$nowdate = strtotime($bankdate);
										$newbankdate = date("Y-m-d", strtotime("+1 month", $nowdate));
						
										$addnowdate = strtotime($add_date);
										$addnowdate = date("Y-m-d", strtotime("+0 month", $addnowdate));
										
										if ($addnowdate <= $newbankdate) {							
											$add_date   = date("Y-m-d");
											$add_time  = date("H:i:s");
											$clean_provweb = trim($provweb);
                                                            
											$subject = "Your Payment Deatils ".$PaySlip_SerialNo;

											$txt = "";
											$provweb1 = "https://{$clean_provweb}/Icon/forgotpassword.jpg";
											
					  
											$txt = "
												<html>
												<head>
												<title>HTML email</title>
												</head>
												<body>
												<img src='$provweb1' alt='Avatar' class='avatar'>
												<p>Welcome to North Western Revenue Family</p>
												<p>Your StampDuty Payment Details.</p>
												<br>Bank Certificate or Pay_in_Slip No - " . $PaySlip_SerialNo . "<br>
												<br>Amount-Rs. " . $StampDuty . "
												<br>Paid Date - " . $bankdate . "
												<br>Instrument No.- " . $DeedNo . "
												<br>Instrument Date - " . $DeedDate;

												if ($FileNo <> '') { $txt .= "<br>FileNo - " . $FileNo; }
												if ($ChargeNo <> '') { $txt .= "<br>Charge No - " . $ChargeNo; }

												$txt .= "<br>Dept Slip No - " . $psno . "
												<br><br>Thank You
												<br><br>Provincial Revenue Department
												</body>
												</html>";
											
											if ($provnoreply <> "") {
												$headers = "MIME-Version: 1.0" . "\r\n";
												$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
												
												$headers .= "From: " . trim($provnoreply) . "\r\n";
												$headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
												
												if (mail($TaxPayerEmail, $subject, $txt, $headers)) {
											
												} else {
													error_log("PHP mail() failed to send email to: " . $TaxPayerEmail);
												}
											}
											else {
												if ($gmailusername <> '') {

													$mail = new PHPMailer(true);

													try {
														// --- Server Settings ---
														$mail->isSMTP();
														$mail->Host       = 'smtp.gmail.com';
														$mail->SMTPAuth   = true;
														$mail->Username   = $gmailusername; 
														$mail->Password   = $gmailpassword;
														$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
														$mail->Port       = 587;

														$mail->SMTPOptions = array(
															'ssl' => array(
																'verify_peer'       => false,
																'verify_peer_name'  => false,
																'allow_self_signed' => true
															)
														);
														
														$mail->setFrom($gmailusername, 'System Admin' );
														$mail->addAddress($TaxPayerEmail); 

														$mail->isHTML(true);
														$mail->Subject = $subject;
														$mail->Body    = $txt;

														$mail->send();						
															
													} catch (Exception $e) {
															error_log("Mail Error: " . $mail->ErrorInfo);
															echo "Mail Error: " . $mail->ErrorInfo;
													}
												}                          
											}
											
											
											// Save History File Email Details ////////////////											
											if ($myfile = @fopen($file_path, "a")) {
												$txt = PHP_EOL . "Send Email To : " . ($TaxPayerEmail ?? '') .   
													   " - Email: " . $txt. 
													   " - DT: " . $add_date . " - " . $add_time;
													
												fwrite($myfile, $txt);
												fclose($myfile);
											}
											// End Save History File Email Details
											
										}
									}								
									
									// End Email
									
									
									
									
									// Save Dept PaySlip No to bank_statement_transactions
										$sql_BankSlip_Edit = "UPDATE bank_statement_transactions SET Dept_PaySlipNo= :payslipno WHERE ID = :bankid";
											
											$stmt_BankSlip_Edit = $pdo_department->prepare($sql_BankSlip_Edit);
											$stmt_BankSlip_Edit->execute([
												'bankid'    => $bankid,
												'payslipno'   => $psno
											]);
									// End Save Dept PaySlip No to bank_statement_transactions
									
									// Call API
									if (!empty($apipathold)) {
										//echo $apipathold; 
          
										$data = array(
											'bankid'    => $bankid,
											'payslipserialno'        => $PaySlip_SerialNo,
											'bankdate'       => $bankdate,
											'payslipno'   => $psno,
											'payslipnodist' => $payslipnodist,
											'payslipnoyear'         => $psnoyear,
											'payslipnoserial'         => $payslipnoser,
											'accno'       => $accno,
											'bank'       => $bank,
											'branch'       => $bankbranch,
											'deedno'       => $DeedNo,
											'deeddate'       => $DeedDate,
											'notary'       => $NotaryCode,
											'FileNo'       => $FileNo,
											'FileNoDist'       => $FileNoDist,
											'FileNoYear'       => $FileNoYear,
											'FileNoSerial'       => $FileNoSerial,
											'ChargeNo'       => $ChargeNo,
											'ChargeNoDist'       => $ChargeNoDist,
											'ChargeNoYear'       => $ChargeNoYear,
											'ChargeNoSerial'       => $ChargeNoSerial,
											'saamt'       => $saamt,
											'Tax'       => $taxamt,
											'Pen'       => $penamt,
											'defamt'       => $defamt,
											'StampDuty'       => $StampDuty,
											'SDOpenionNo'       => $SDONo,
											'SDOpenionDist'       => $SDODist,
											'SDOpenionYear'       => $SDOYear,
											'SDOpenionSerial'       => $SDOSerial,
											'DeedType'       => $DeedType,
											'DeedValue'       => $DeedValue,
											'Fixed'       => '3',
											'SlipAddLoger'       => $offuser,
											'SlipAddDate'       => $add_date,
											'SlipAddTime'       => $add_time,
											'LGC'       => $LGC										
										);

										$url = $apipathold."/Listen_Bank_Certificate_Details_To_Payment.php"; 
		
										// --- 1. cURL Request  ---
										$ch = curl_init($url);
										curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
										curl_setopt($ch, CURLOPT_POST, true);
										curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
										curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

										$response = curl_exec($ch);
										$new_logs_processed = false;
										
										
												
										if (curl_errno($ch)) {
											echo 'cURL Error: ' . curl_error($ch) . "<br>"; 
										} else {
											
											$result = json_decode($response, true);
												
											if (isset($result['status']) && $result['status'] === 'success' && !empty($result['psn'])) {
												$oldpayslipserial = $result['psn'];																		
																
												$sql_PaySlip_EditA = "UPDATE payment SET Sent_To_Old = :senttoold  WHERE PaySlipNo = :oldpayslipno";
												
												$stmt_PaySlip_EditA = $pdo_department->prepare($sql_PaySlip_EditA);
												$stmt_PaySlip_EditA->execute([
													'senttoold'    => 'S',
													'oldpayslipno'   => $oldpayslipserial
												]);
												/*
													echo "<pre>";
												print_r($result);
												echo "</pre>"; exit;*/
												
												// Save History File API Details ////////////////							
												$add_date   = date("Y-m-d");
												$add_time  = date("H:i:s");											
												if ($myfile = @fopen($file_path, "a")) {
													$txt = PHP_EOL . "Send API To : " . ($apipathold ?? '') .   
														   " - Succss: " . $result['status']. 
														   " - DT: " . $add_date . " - " . $add_time;
														
													fwrite($myfile, $txt);
													fclose($myfile);
												}
												// End Save History File API Details
											}
										}
											
										curl_close($ch);
		

									} else {
										echo "No matching API record found.";
									}
								
									// End Call API
									
								//	echo "</br>CC--".$psno."--".$bankaccno; exit;
									
								}
								
								
								
								
								//echo "</br>".$provincecode."-".$provinceno."--".$BankCertPrefix."--".$bankcertno."AA-".$PaySlip_SerialNo."-- ".$Tax;
							}
							
					}
				






header("Location: /Self/Add/Bank_Slip_Enter.php"); 
exit();
?>