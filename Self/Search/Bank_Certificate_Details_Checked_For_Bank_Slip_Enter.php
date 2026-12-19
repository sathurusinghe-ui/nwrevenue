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

    //if (strlen($bcserial) <> 16) { exit;}

    if ($bcserial == '' )  { echo "Pl. Insert Correct No :- ".$bcserial; exit; }
	if (strlen($bcserial) == 16) { }
	else { echo "Pl. Insert Correct No :- ".$bcserial; exit; }
		 
    // File No then Search Charge No /////////////////////////
   /* if (((substr($bcserial,0,4)== $payslipprepix) || (substr($bcserial,0,4)== $payslipprepixop) ) ){}
    else if ((substr($bcserial,0,1)== "8") || (substr($bcserial,0,1)== "9") ){
    }
    else {echo "Pl. Insert Correct Pay-in-Slip No :- ".$bcserial; exit; }
            */
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $_SESSION['totime'] = $nowtime;
    $_SESSION['today'] = $nowday;

    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."" ;
    $add_time="".date("H:i:s")."" ;
    
     // Write Page History
	/*if (strlen($bcserial) == 12) { 
		$PSNyear = "20".substr($bcserial,0,2);
		$payslipprepixA = substr($bcserial,2,1); }*/
	if (strlen($bcserial) == 16) { 
		$PSNyear = "20".substr($bcserial,4,2);
		$payslipprepixA = substr($bcserial,0,4); }
	
    $target_dir = ROOT_PATH_NOT . "History/PaySlip/" . $PSNyear . "/".$payslipprepixA."/".$bcserial."/";
	
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "history.txt";
    
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Bank Certificate Details Checked 2nd Copy: " . ($offuser ?? 'Unknown') . " " . ($offlang ?? '') . 
				" Bank Certificate No : " . ($bcserial ?? 'No Certificate') .
				" by :  - IP: " . ($ipadd ?? 'No IP') . 
				" - CN - " . ($clientna ?? '') . 
				" - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
				" - DT: " . $nowday . " - " . $nowtime;
            
        fwrite($myfile, $txt);
        fclose($myfile);
    }
    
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
    
    

?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN" "http://www.w3.org/TR/html4/strict.dtd">

<html>
<head>
	<meta http-equiv='Content-Type' content='text/html; charset=UTF-8' />
    <title><?php echo $LineP[2]; ?></title>
    
</head>
<body>


<?php

// Start Search Bank_Certificate_Details //////
$enterbankcertprefix = substr($bcserial, 0, 4);
$enterbankcertlen = strlen($bcserial);


	if (((substr($bcserial,0,4)== $payslipprepix) || (substr($bcserial,0,4)== $payslipprepixop)  || (substr($bcserial,0,4)== $payslipprepixdef) ) ){
	   
		$deptpayslipno = ''; $paidsd = 0; 
		$PaySlipYear = substr($bcserial, 4, 2);
		
		if (is_numeric($PaySlipYear)) {
			$tableName = "Pay_Slip_20" . $PaySlipYear;
														
			$sqlCheckTable = "SHOW TABLES LIKE :tablename";
			$stmtCheck = $pdo_notsl->prepare($sqlCheckTable);
			$stmtCheck->execute([':tablename' =>$tableName]);

			if ($stmtCheck->rowCount() > 0) {
				
		// Start Print Slip //////
		//$tableName = "Pay_Slip_20" . preg_replace('/[^0-9]/', '', $PaySlipYear);

				$sql = "SELECT * FROM `$tableName` WHERE PaySlip_SerialNo = :bcserial";
				$stmt = $pdo_notsl->prepare($sql);
				$stmt->execute([':bcserial' => $bcserial]);

				$row = $stmt->fetch(PDO::FETCH_ASSOC);

				if ($row) {
					$payslipserial  = $row['PaySlipSerial'] ?? '';
					$bcserialyear   = $row['PaySlipSYear'] ?? '';
					$bcserialtype   = $row['PaySlipSType'] ?? '';
					$bcserialserial = $row['PaySlipSSerial'] ?? '';
					$fno            = $row['FileNo'] ?? '';
					$chno            = $row['ChargeNo'] ?? '';
					
					$gtornic  = $row['GtorNIC'] ?? '';
					$gtorname = $row['GtorName'] ?? '';
					$gtoradd1 = $row['GtorAdd1'] ?? '';
					$gtoradd2 = $row['GtorAdd2'] ?? '';
					$gtoradd3 = $row['GtorAdd3'] ?? '';
					
					$gteenic  = $row['GteeNIC'] ?? '';
					$gteename = $row['GteeName'] ?? '';
					$gteeadd1 = $row['GteeAdd1'] ?? '';
					$gteeadd2 = $row['GteeAdd2'] ?? '';
					$gteeadd3 = $row['GteeAdd3'] ?? '';
							
					$dist      = $row['Dist'] ?? '';
					$gsdiv     = $row['GSDiv'] ?? '';
					$lgano      = $row['LGA'] ?? '';
					
					$deedtype = $row['DeedType'] ?? '';
					$deedno   = $row['DeedNo'] ?? '';
					$deeddate = $row['DeedDate'] ?? '';
					$notno    = $row['NotaryCode'] ?? '';
					$landval  = $row['LandValue'] ?? 0;
					$tax       = $row['Tax'] ?? 0;
					$pen       = $row['Pen'] ?? 0;
					$sd       = $row['StampDuty'] ?? 0;
			
					$deptpayslipno = $row['PaySlipNo_Dept'] ?? '';
					
					$paidsd     = $row['PaidSD'] ?? 0;
					$paiddate   = $row['PaidDate'] ?? '';
					$paidbank   = $row['PaidBank'] ?? '';
					$paidbranch = $row['PaidBranch'] ?? '';
			
			
					if ((float)$sd > (float)$paidsd) { 
					
						$sqlpay = "SELECT * FROM payment WHERE PaySlipSerialNo = :bcserial AND PaySlipNo <> :deptpayslipno";
						$stmtpay = $pdo_department->prepare($sqlpay);
						$stmtpay->execute([
							':bcserial'      => $bcserial,
							':deptpayslipno' => $deptpayslipno
						]);
						
						$rowpay = $stmtpay->fetch(PDO::FETCH_ASSOC);
						
						if ($rowpay) {
							$paiddate      = $rowpay['BankDate'] ?? '';
							$deptpayslipno = $rowpay['PaySlipNo'] ?? '';
							$paidsd        = $rowpay['SAAmount'] ?? 0;
							$paidbank      = $rowpay['Bank'] ?? '';
							$paidbranch    = $rowpay['Branch'] ?? '';
						}
					}
			
					if (empty($paidsd)) {
						$sqlpay = "SELECT * FROM bank_statement_transactions WHERE descriptionA = :bcserial OR descriptionA = :deptpayslipno ";
						$stmtpay = $pdo_department->prepare($sqlpay);
						$stmtpay->execute([
							':bcserial'      => $bcserial,
							':deptpayslipno' => ' Like %$bcserial%'
						]);
						
						$rowpay = $stmtpay->fetch(PDO::FETCH_ASSOC);
						
						if ($rowpay) {
							$paiddate      = $rowpay['trans_date'] ?? '';
							$deptpayslipno = $rowpay['Dept_PaySlipNo'] ?? '';
							$paidsd        = $rowpay['credits'] ?? 0;
							$paidbank      = $rowpay['acc_no'] ?? '';
							$paidbranch    = $rowpay['branch_code'] ?? '';
						}
					}
					if ($deptpayslipno == '00/0000000') { $deptpayslipno =''; }
					
					if (empty($deptpayslipno) ) { 
						if (empty($bankdate)) { $bankdate = date("Y-m-d");}
						$psnoyear = substr($bankdate,2,2);
						$sqlDeptPayNo = "SELECT PaySlipNoSerial
							FROM payment 
							WHERE Bank = :bankaccno AND PaySlipSerialNo > '0' AND PaySlipNoYear = :psnoyear Order By ID DESC Limit 1"; 
															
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
					}
			
					$notna = '';
					if ($notno <> '') {
						$sqlnot = "SELECT NotaryName, NotaryNameE, NotaryNameS, NotaryNameT FROM Notary_Details WHERE NotaryCode = :notno";
						$stmtnot = $pdo_notsl->prepare($sqlnot);
						$stmtnot->execute([':notno' => $notno]);

						$rownot = $stmtnot->fetch(PDO::FETCH_ASSOC);
						
						if ($rownot) {
							if ($lang == 'ta') {
								$notna = $rownot['NotaryName'] ?: $rownot['NotaryNameT'] ?: ($rownot['NotaryNameE'] ?: $rownot['NotaryNameS']);
							} else if ($lang == 'en') {
								$notna = $rownot['NotaryName'] ?: $rownot['NotaryNameE'] ?: ($rownot['NotaryNameS'] ?: $rownot['NotaryNameT']);
							} else {
								$notna = $rownot['NotaryName'] ?: $rownot['NotaryNameS'] ?: ($rownot['NotaryNameE'] ?: $rownot['NotaryNameT']);
							}
						}        
					}
			
					// Get GS Details
					$sqldt = "SELECT PC, DistNo, DistName, LGCNo, LGCName, GSCode, GSDivNoName FROM GS_Div WHERE GSCode = :gsdiv";
					$stmtdt = $pdo_notsl->prepare($sqldt);
					$stmtdt->execute([':gsdiv' => $gsdiv]);

					$rowdt = $stmtdt->fetch(PDO::FETCH_ASSOC);

					if ($rowdt) {
						$gscode   = $rowdt['GSCode'] ?? '';
						$pcno     = $rowdt['PC'] ?? '';
						$distno   = $rowdt['DistNo'] ?? '';
						$distname = $rowdt['DistName'] ?? '';
						$lgano    = htmlspecialchars($rowdt['LGCNo'] ?? '', ENT_QUOTES, 'UTF-8'); //$rowdt['LGCNo'] ?? '';
						$lganame  = $rowdt['LGCName'] ?? '';
						$gsname   = $rowdt['GSDivNoName'] ?? '';
					} else {
						$gscode = $pcno = $distno = $distname = $lgano = $lganame = $gsname = '';
					}
					
					// Check Firs Copy Recived to Land Reg		
					//include_once ROOT_PATH_NOT . "DBPath/Conn_LandReg.php";


					$noday=0;
					$date1 = strtotime("$deeddate");
					$date2 = strtotime("$paiddate");
					$diff = ($date2 - $date1);
						
					$noday = floor($diff /86400);
					
					 if ( $sd > $paidsd ) { 
						$sddiff = $sd - ($paidsd );
						echo "<div  id='RedLine' class ='containerGreen'>"; 				
					}
					else if ( $paidsd == 0) { 
						echo "<div  id='RedLine' class ='containerGreen'>";
						$sddiff = $sd - $paidsd;				
					}
					else if ( $noday >= 14) { 
						echo "<div  id='YellowLine' class ='containerGreen'>";				
					}
					else { echo "<div  id='GreenLine' class ='containerGreen'>";}


					echo "<table style='width: 100% ';>";
					// Gtor Details /////////////////
					if (!empty($gtornic) OR !empty($gtorname) OR !empty($gtoradd1) OR !empty($gtoradd2) OR !empty($gtoradd3) ) {
						echo"<tr> <td style='width: 20% '; title='$LineP[32] . -> .$titlehead. - Line 32'> <label  id=\"GtorDetL\"> <span class=\"style4\"> $LineP[32] </span> </label> </td>";
						echo "<td>  <label  id=\"GTorDet1L\"> <span class=\"style4\"> ($gtornic) $gtorname, $gtoradd1, $gtoradd2, $gtoradd3 </span> </label>";
					}
					// Gtee Details /////////////////
					if (!empty($gteenic) OR !empty($gteename) OR !empty($gteeadd1) OR !empty($gteeadd2) OR !empty($gteeadd3) ) {
						echo"<tr> <td style='width: 20% '; title='$LineP[37] . -> .$titlehead. - Line 37'> <label  id=\"GteeDetL\"> <span class=\"style4\"> $LineP[37] </span> </label> </td>";
						echo "<td>  <label  id=\"GTeeDet1L\"> <span class=\"style4\"> ($gteenic) $gteename, $gteeadd1, $gteeadd2, $gteeadd3 </span> </label>";
					}
					
					if (!empty($fno) AND !empty($chno)) {
						// Notary /////////////////
						echo"<tr> <td style='width: 20% '; title='$LineP[200] . -> .$titlehead. - Line 200'> <label  id=\"NotaryL\"> <span class=\"style4\"> $LineP[200] </span> </label> </td>";
						echo "<td>  <label  id=\"Notary1L\"> <span class=\"style4\"> $notna </span> </label>";
						
						echo "<tr><td title='$LineP[201] . -> .$titlehead. - Line 201'><label id=\"DeedNoL\"> <span class=\"style4\">$LineP[201] </span> </label></td>";
						echo "<td>  <label  id=\"DeedNo1L\"> <span class=\"style4\"> $deedno </span> </label>";
						
						echo "<tr><td title='$LineP[202] . -> .$titlehead. - Line 202'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[202] </span> </label></td>";
						echo "<td>  <label  id=\"DeedDate1L\"> <span class=\"style4\"> $deeddate </span> </label>";
						
						echo "<tr><td title='$LineP[193] . -> .$titlehead. - Line 193'><label id=\"BankCertNoL\"> <span class=\"style4\">$LineP[193] </span> </label></td>";
						echo"<td> <input type=\"text\" name=\"bankcertno\" id=\"bankcertno\" value = '$bcserial' maxlength ='16' STYLE = \"font-size: 18px; width: 50%;\" /> </td></tr> ";
						
						echo "<tr><td title='$LineP[233] . -> .$titlehead. - Line 233'><label id=\"FileNoL\"> <span class=\"style4\">$LineP[233] </span> </label></td>";
						echo"<td> <input type=\"text\" name=\"fno\" id=\"fno\" value = '$fno' maxlength ='16' STYLE = \"font-size: 18px; width: 50%;\" /> </td></tr> ";
						
						echo "<tr><td title='$LineP[8] . -> .$titlehead. - Line 8'><label id=\"ChargeNoL\"> <span class=\"style4\">$LineP[8] </span> </label></td>";
						echo"<td> <input type=\"text\" name=\"chno\" id=\"chno\" value = '$chno' maxlength ='16' STYLE = \"font-size: 18px; width: 50%;\" /> </td></tr> ";
						
					}
					else {
						// Notary /////////////////
						echo"<tr> <td style='width: 20% '; title='$LineP[200] . -> .$titlehead. - Line 200'> <label  id=\"NotaryL\"> <span class=\"style4\"> $LineP[200] </span> </label> </td>";
						echo "<td> <input list='notary' name='notary' class='form-control' id='notarys' value = '$notna'  STYLE='font-size: 17px; width: 97%;' autocomplete='Off'>";

						echo "<datalist id='notary'>";
					   $sql = "SELECT NotaryCode, NotaryName, NotaryNameE, NotaryNameS, NotaryNameT FROM Notary_Details ORDER BY (NotaryCode = :notno) ASC, NotaryNameE ASC";
						$stmt = $pdo_notsl->prepare($sql);
						$stmt->execute([':notno' => $notno]);

						while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
							$dtcode = htmlspecialchars($row['NotaryName'], ENT_QUOTES, 'UTF-8');		
							
							echo "<option value='{$dtcode}'{$selected}>{$dtcode}</option>";
						}
						
						echo "</datalist>";
						
						echo" </td> </tr>";
						
						
						echo "<tr><td title='$LineP[201] . -> .$titlehead. - Line 201'><label id=\"DeedNoL\"> <span class=\"style4\">$LineP[201] </span> </label></td>";
						echo"<td> <input type=\"text\" name=\"deedno\" id=\"deedno\" value = '$deedno' STYLE = \"font-size: 18px; width: 50%;\"/>  </td></tr> ";
						echo "<tr><td title='$LineP[202] . -> .$titlehead. - Line 202'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[202] </span> </label></td>";
						echo"<td> <input type=\"date\" name=\"deeddate\" id=\"deeddate\" value = '$deeddate' STYLE = \"font-size: 18px; width: 50%;\" /> </td></tr> ";
						
						echo "<tr><td title='$LineP[193] . -> .$titlehead. - Line 193'><label id=\"BankCertNoiL\"> <span class=\"style4\">$LineP[193] </span> </label></td>";
						echo"<td> <input type=\"text\" name=\"bankcertno\" id=\"bankcertno\" value = '$bcserial' maxlength ='16' STYLE = \"font-size: 18px; width: 50%;\" /> </td></tr> ";
						
						 // LGA
						echo"<tr> <td title='$LineP[210] . -> .$titlehead. - Line 210'> <label  id=\"LGAL\"> <span class=\"style4\"> $LineP[210] </span> </label> </td>";  
						echo "<td > <select name=\"lga\" id=\"lga\" STYLE = \" font-size: 18px; width: 97%;\" >";
						echo "<option value ='".$lgano."'>".$lganame."</option>";
						
						$sql2 = "SELECT LGCNo, LGCName FROM GS_Div WHERE LGCNo <> :lgano AND LGCNo <> '' AND PC = :pcno GROUP BY LGCName, LGCNo, LGCNameE ORDER BY LGCNameE";
						$stmt2 = $pdo_notsl->prepare($sql2);
						$stmt2->execute([
							':lgano' => $lgano,
							':pcno'  => $pcno
						]);

						while ($row2 = $stmt2->fetch(PDO::FETCH_ASSOC)) {
							$lga_no   = htmlspecialchars($row2['LGCNo'] ?? '', ENT_QUOTES, 'UTF-8');
							$lga_name = htmlspecialchars($row2['LGCName'] ?? '', ENT_QUOTES, 'UTF-8');

							echo "<option value='{$lga_no}'>{$lga_name}</option>";
						}
						echo "</select>";
						echo "</td> </tr>";
					}
					// Paid Date
					echo "<tr><td title='$LineP[217] . -> .$titlehead. - Line 217'><label id=\"PaidDateL\"> <span class=\"style4\">$LineP[217] </span> </label></td>";
					echo"<td> <input type=\"Date\" name=\"paiddate\" id=\"paiddate\" value = '$paiddate' STYLE = \"font-size: 18px; width: 50%;\" /> </td></tr> ";
					
					// Paid Bank /////////////////
					echo "<tr> <td title='" . htmlspecialchars($LineP[218] ?? '', ENT_QUOTES, 'UTF-8') . " . -> ." . htmlspecialchars($titlehead, ENT_QUOTES, 'UTF-8') . " - Line 218'> <label id='PaidBankL'> <span class='style4'>" . htmlspecialchars($LineP[218] ?? '', ENT_QUOTES, 'UTF-8') . "</span> </label> </td>";
					echo "<td> <select name='paidbank' id='paidbank' STYLE='color: " . htmlspecialchars($LineS[100] ?? '#000', ENT_QUOTES, 'UTF-8') . "; font-size: 18px; width: 97%;'>";
					echo "<option value='00'> Pl Select Bank </option>";
					$sql = "SELECT BankCode, BankNameE, BankNameS, BankNameT FROM bank_name ORDER BY (BankCode = :paidbank OR ID = :paidbankid) DESC, BankNameE ASC";
					$stmt = $pdo_notsl->prepare($sql);

					$stmt->execute([
						':paidbank' => $paidbank,
						':paidbankid' => $paidbank
					]);

					while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
						$dtcode = htmlspecialchars($row['BankCode'], ENT_QUOTES, 'UTF-8');
						$dtnae  = htmlspecialchars($row['BankNameE'] ?? '', ENT_QUOTES, 'UTF-8');
						$dtnas  = htmlspecialchars($row['BankNameS'] ?? '', ENT_QUOTES, 'UTF-8');
						$dtnat  = htmlspecialchars($row['BankNameT'] ?? '', ENT_QUOTES, 'UTF-8');
						
						if (!empty($paidbank)) { $selected = ($row['BankCode'] == $paidbank OR $row['ID'] == $paidbank) ? ' selected' : ''; }
						
						echo "<option value='{$dtcode}'{$selected}>{$dtnae} {$dtnas} {$dtnat}</option>";
					}
					echo "</select>";
					echo "</td></tr>";
			
					// Paid Bank Branch/////////////////
					echo "<tr> <td title='" . htmlspecialchars($LineP[219] ?? '', ENT_QUOTES, 'UTF-8') . " . -> ." . htmlspecialchars($titlehead, ENT_QUOTES, 'UTF-8') . " - Line 219'> <label id='PaidBankL'> <span class='style4'>" . htmlspecialchars($LineP[219] ?? '', ENT_QUOTES, 'UTF-8') . "</span> </label> </td>";
					echo "<td> <select name='paidbankbranch' id='paidbankbranch' STYLE='color: " . htmlspecialchars($LineS[100] ?? '#000', ENT_QUOTES, 'UTF-8') . "; font-size: 18px; width: 97%;'>";
					echo "<option value='00'> Pl Select Bank Branch</option>";
					$sql = "SELECT BranchCode, BankBranchCode, BranchNameE, BranchNameS, BranchNameT FROM bank_branch_name ORDER BY (BankBranchCode = :paidbankbranch OR BranchCode = :paidbankbranchid) DESC, BranchNameE ASC";
					$stmt = $pdo_notsl->prepare($sql);

					$stmt->execute([
						':paidbankbranch' => $paidbankbranch,
						':paidbankbranchid' => $paidbankbranch
					]);

					while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
						$dtcode = htmlspecialchars($row['BankBranchCode'], ENT_QUOTES, 'UTF-8');
						$dtnae  = htmlspecialchars($row['BranchNameE'] ?? '', ENT_QUOTES, 'UTF-8');
						$dtnas  = htmlspecialchars($row['BranchNameS'] ?? '', ENT_QUOTES, 'UTF-8');
						$dtnat  = htmlspecialchars($row['BranchNameT'] ?? '', ENT_QUOTES, 'UTF-8');
						
						if (!empty ($paidbankbranch)) { $selected = ($row['BankBranchCode'] == $paidbankbranch OR $row['BranchCode'] == $paidbankbranch) ? ' selected' : '';}
						
						echo "<option value='{$dtcode}'{$selected}>{$dtnae} {$dtnas} {$dtnat}</option>";
					}
					echo "</select>";
					echo "</td></tr>";
			
					if (!empty($fno) AND !empty($chno)) {
						// Tax
						echo "<tr> <td title='$LineP[96] . -> .$titlehead. - Line 96'> <label id=\"TaxL\"> <span class=\"style4\"> $LineP[96] </span> </label> </td>";
						echo "<td><input type=\"number\" step='0.01' name=\"deftax\" id=\"deftax\" value='$tax' STYLE = \"font-size: 18px; width: 50%;\" /> </td> </tr>";
						// Pen
						echo "<tr> <td title='$LineP[97] . -> .$titlehead. - Line 97'> <label id=\"PenL\"> <span class=\"style4\"> $LineP[97] </span> </label> </td>";
						echo "<td><input type=\"number\" step='0.01' name=\"defpen\" id=\"defpen\" value='$pen' STYLE = \"font-size: 18px; width: 50%;\" /> </td> </tr>";
						// Tot
						echo "<tr> <td title='$LineP[98] . -> .$titlehead. - Line 98'> <label id=\"TotL\"> <span class=\"style4\"> $LineP[98] </span> </label> </td>";
						echo "<td><input type=\"number\" step='0.01' name=\"defamt\" id=\"defamt\" value='$sd' STYLE = \"font-size: 18px; width: 50%;\" /> </td> </tr>";
					
					}
					else {
						// Stamp Duty Amount
						echo "<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label id=\"SDL\"> <span class=\"style4\"> $LineP[216] </span> </label> </td>";
						echo "<td><input type=\"number\" step='1' name=\"sdamt\" id=\"sdamt\" value='$sd' STYLE = \"font-size: 18px; width: 50%;\" /> </td> </tr>";
					}
					// Dept Pay Slip No
					echo "<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label id=\"SDL\"> <span class=\"style4\"> $LineP[242] </span> </label> </td>";
					
					echo "<td> <div id=\"txtpayslipno\">";
					echo "<input type=\"text\" name=\"deptpsno\" id=\"deptpsno\" maxlength=\"25\" value='$deptpayslipno' onClick='ShowPaySlipNoDisplay(this.value, paiddate.value, paidbank.value)' STYLE = \"font-size: 18px; width: 50%;\" />";
					echo "</div>  </td> </tr>";
					// Save Button 
					echo "<tr> <td> </td> <td> <input type='submit' value='Save' class='btn btn-success'> </td> </tr>";
					
					echo "</table>";
					
					// Close Form
					echo "<form action='/Online/Tracker/Insert/Close_01.php' method='post' name='Land_Reg_Checked1' style='margin-top: 10px;'>";
					echo "<input type='submit' value='Close' class='btn btn-default'>";
					echo "</form>";				
					
					
					echo "<div>";
				}
			}
		}
		
	}

?>