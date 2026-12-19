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

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';

date_default_timezone_set("Asia/Colombo");
$add_date   = date("Y-m-d");
$add_time  = date("H:i:s");

function clean_description($text) {
    if (empty($text)) {
        return '';
    }

    $allowed_tokens = [
        'NW/SD/A/', 'NW/SD/B/', 'NW/SD/C/', 'NW/SD/D/', 'NW/SD/E/',
        'NW/SD/F/', 'NW/SD/G/', 'NW/SD/H/', 'NW/SD/I/', 'NW/SD/J/',
        'NW/SD/K/', 'NW/SD/L/', 'NW/SD/M/', 'NW/SD/N/', 'NW/SD/O/',
        'NW/SD/P/', 'NW/SD/Q/', 'NW/SD/R/', 'NW/SD/S/', 'NW/SD/T/',
        'NW/SD/U/', 'NW/SD/V/', 'NW/SD/W/', 'NW/SD/X/', 'NW/SD/Y/',
        'BC', 'SE', 'SD', 'SP', 'PB',
        'NW/SD/Z/', 'SDD/', 'CA Transfer To CA', '/CN/'
    ];

    $placeholders = [];
    foreach ($allowed_tokens as $index => $token) {
        $placeholder = "___9999_{$index}___";
        $placeholders[$placeholder] = $token;
        $text = str_replace($token, $placeholder, $text);
    }

    $text = preg_replace('/[a-zA-Z]/', '', $text);
    $text = preg_replace('/[^0-9\/_]/', '', $text);

    foreach ($placeholders as $placeholder => $original_token) {
        $text = str_replace($placeholder, $original_token, $text);
    }

    return trim(preg_replace('/\s+/', ' ', $text));
}

// POST Variables Safe Initialization
$accno          = isset($_POST["accno"]) ? test_input($_POST["accno"]) : '';
$bdate              = isset($_POST["bdate"]) ? test_input($_POST["bdate"]) : '';


// Write Page History
    $PaySlipYear = date("Y");
    $filenoyear = substr($PaySlipYear, 2, 2);
                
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
             
    $txt = "\n\nBank File Upload : " . ($accno ?? '');
    $txt .= "\nUpload by : " . ($notuser ?? '') . " - IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
    if (!empty($bdate)) { $txt = $txt."\nBank Date : ".$bdate;}
                
    fwrite($myfile, $txt);
    fclose($myfile);
            
    // Write User History
    $offusera = str_replace("/", "_", $offuser);
            
    $myfile_user = fopen($target_dir_user . $offusera . ".txt", "a") or die("Unable to open User History File!");
    $txt_user = "\nBank File Upload With : " . ($accno ?? '') . " Bank Date" . ($bdate ?? '') . "- IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
            
    fwrite($myfile_user, $txt_user);
    fclose($myfile_user);
	// End - Logging Details

 // Insert 1st Image    
    if (isset($_FILES["bank_file"])){ 
	
		$file =$_FILES['bank_file'];

		if ($file['error'] === UPLOAD_ERR_OK) {
			$fileTmpPath   =$file['tmp_name'];
			$fileName      =$file['name'];
			$fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
			
			if ($fileExtension === 'csv' OR $fileExtension === 'txt') {
				if (empty($bank_date)) {$bank_date = date('Y-m-d'); }
				
				$targetDir = ROOT_PATH_NOT . "EFile/Bank/" . $accno . "/";
				if (!file_exists($targetDir)) {
					mkdir($targetDir, 0777, true);
				}

				$saveDateTime    = date('Ymd_His');
				$newFileName     =$bank_date . "_" . $saveDateTime . "." . $fileExtension;
				$destinationPath = $targetDir .$newFileName;

				copy($fileTmpPath,$destinationPath);
				
				// Search Text File
				if ($fileExtension === 'txt') {
					// Search New Serial No ////////////////////////////////////////////
                    $found = false;
                    //$target_dir_again = $destinationPath;   
                    
                    if(!file_exists($destinationPath)){echo "Fail".$target_dir_again;}
                    else {
						
						// Search BOC Account For Text File
						if ($accno =='96425494'){
							
							// Search New Serial No ////////////////////////////////////////////
							$found = false;
							//$target_dir_again = $patha."/images/EFile/Bank/".$accno."/".$addyear1."/".$bdate;   
						
							if(!file_exists($destinationPath)){echo "Fail".$target_dir_again;}
							else {

								$lines = file($destinationPath); 

								$ii =1;
								echo "<table border='1'>";
								echo "<tr><td> Bank Line </td>  <td>Date</td> <td> Bank Day Serial </td> <td> Amount </td> <td colspan ='4'> Remarks</td> <td> Dept Pay Slip No </td> </tr>";
								foreach($lines as $line) {
									$payslipserialno =''; $psno= '';
									$line1 =strtoupper($line);
									echo "<tr> <td> $line1 </td>";
									//if(strpos($line1, $search) !== false) {
									
										$found = true;
										$usages=preg_split("/[\t]/", $line);
						
										$ebdate =substr($usages[0],0,8);
										$ebdatey =substr($ebdate,0,4);
										$ebdatem =substr($ebdate,4,2);
										$ebdated =substr($ebdate,6,2);
										$eebdate = "".$ebdatey."-".$ebdatem."-".$ebdated."  ";
						
										$ebankserial=substr($usages[0],8,strlen($usages[0])-8); 
										
										$amtcr = 0; $amtdr = 0;
										if (substr($usages[1],-1) == '-') {
										$amtdr = str_replace("-","",$usages[1]); $amtcr = 0;}
										
										if (substr($usages[1],-1) == '+') {
										$amtcr = str_replace("+","",$usages[1]); $amtdr = 0;}
										
										// Check New Pay in Slip Data**************************************
										
										$bankpayslipserial = '';
										$bankpayslipserial = str_replace("+","",$usages[2]);
										$bankpayslipserial = str_replace(" ","",$bankpayslipserial);
										$bankpayslipserial = str_replace(".","",$bankpayslipserial);
										$bankpayslipserial =substr($bankpayslipserial,0,16);
										
										if ($accno =='96425494' ) { 
											if ( strlen($bankpayslipserial) == '16'){
												$PaySlipYear =substr($bankpayslipserial,4,2); 
												$lenbankpayslipserial = strlen($bankpayslipserial);
												$PaySlipTax =substr($bankpayslipserial,0,4); }
												
											else {
												$bankpayslipserial = str_replace("+","",$usages[3]);
												$bankpayslipserial = str_replace(" ","",$bankpayslipserial);
												$bankpayslipserial = str_replace(".","",$bankpayslipserial);
												if ( strlen($bankpayslipserial) == '12'){
													$PaySlipYear =substr($bankpayslipserial,4,2); 
													$lenbankpayslipserial = strlen($bankpayslipserial);
													$PaySlipTax =substr($bankpayslipserial,0,4); }
												else {
													$bankpayslipserial = str_replace("+","",$usages[2]);
													$bankpayslipserial = str_replace(" ","",$bankpayslipserial);
													$bankpayslipserial = str_replace(".","",$bankpayslipserial);
												}
											}
										}
										
										$accno_date_description_balance =$accno."".$ebdate."".$ebankserial."".$bankpayslipserial."".$amtdr."".$amtcr;
										
										$sql_PaySlip_Notary_Details = " INSERT IGNORE INTO bank_statement_transactions (accno_date_description_balance, acc_no, trans_date, description,
																	descriptionA, ref, branch_code, debits, credits, FullLine) 
													VALUES (:accno_date_description_balance, :acc_no, :trans_date, :description,
													:descriptionA, :ref, :branch_code, :debits, :credits, :FullLine)";
															
										$stmt_PaySlip_Notary_Details = $pdo_department->prepare($sql_PaySlip_Notary_Details);
										$stmt_PaySlip_Notary_Details->execute([
											'accno_date_description_balance'        => $accno_date_description_balance,
											'acc_no'       => $accno,
											'trans_date'   => $eebdate,
											'description' => $usages[2],
											'descriptionA'         => $bankpayslipserial,
											'ref'         => $ebankserial,
											'branch_code'       => $usages[3],
											'debits'      => $amtdr,
											'credits'      => $amtcr,
											'FullLine'      => $line
										]);
	
		
	
										//echo "</br>". $ebdate."--".$ebdatey."--".$ebdatem ."--".$ebdated ."--".$eebdate ."--".$ebankserial."--".$amtdr."->>-".$bankpayslipserial;
									//	exit;
										
										
									
								}
								echo "</table>";
							}
							
						}
						
						// Search PB Account For Text File
						if ($accno =='012100160415994'){
							
							// Search New Serial No ////////////////////////////////////////////
							$found = false;
						
							if(!file_exists($destinationPath)){echo "Fail".$target_dir_again;}
							else {

								$lines = file($destinationPath); 

								$ii =1;
								echo "<table border='1'>";
								echo "<tr><td> Bank Line </td>  <td>Date</td> <td> Bank Day Serial </td> <td> Amount </td> <td colspan ='4'> Remarks</td> <td> Dept Pay Slip No </td> </tr>";
								foreach($lines as $line) {
									$payslipserialno =''; $psno= '';
									$line1 =strtoupper($line);
									echo "<tr> <td> $line1 </td>";
									//if(strpos($line1, $search) !== false) {
									
										$found = true;
										//$usages=preg_split("/[\t]/", $line);
										// 12, 63, 83, 103, 123, 153, 
										
										$eebdateA =substr($line,0,12); 
										$eebdateA    = clean_description($eebdateA);
										if (substr($eebdateA,6,4)> 2000) {
											$eebdateA = str_replace(" ","",$eebdateA);
											$eebdateA = substr($eebdateA,6,4)."-".substr($eebdateA,3,2)."-".substr($eebdateA,0,2);
											$dateA = date_create($eebdateA);
											$eebdate = date_format($dateA, 'Y-m-d');
											
											$ebankserial=substr($line,83,20); $ebankserial = str_replace(" ","",$ebankserial);
											
											$amtcr =substr($line,161,26);
											$amtcr = str_replace(" ","",$amtcr);
											$amtcr = str_replace(".00","",$amtcr);
											$amtcr = str_replace(",","",$amtcr);
											
											$amtdr =substr($line,135,26);
											//echo "--".$amtdr."--"; exit;
											$amtdr = str_replace(" ","",$amtdr);
											$amtdr = str_replace(".00","",$amtdr);
											$amtdr = str_replace(",","",$amtdr);
											
											
											$balamt =substr($line,187,26);
											$balamt = str_replace(" ","",$balamt);	
											$balamt = str_replace(".00","",$balamt);
											$balamt = str_replace(",","",$balamt);									
											
											$bankbranch = substr($line,103,20); $bankbranch = str_replace(" ","",$bankbranch);
											$bankbranchname = substr($line,123,20); $bankbranch = str_replace(" ","",$bankbranch);
											
											$bankpayslipserialA = substr($line,12,52);
											$bankpayslipserial = substr($line,12,52);
											$bankpayslipserial = str_replace("CA Cash Deposit","",$bankpayslipserial);
											$bankpayslipserial = str_replace("CA Transfer To CA","",$bankpayslipserial);
											$bankpayslipserial = str_replace("Online SA Trf CA 3pt","",$bankpayslipserial);
											$bankpayslipserial = str_replace("Online CA Trf CA 3Pt","",$bankpayslipserial);
											$bankpayslipserial = str_replace("OthBnkhBnk Tfr 2 CA","",$bankpayslipserial);
											$bankpayslipserial = str_replace("RMB CA Trf CA 3rdPty","",$bankpayslipserial);
											$bankpayslipserial = str_replace("Clearance Payment","",$bankpayslipserial);
											$bankpayslipserial = str_replace("OthBnkhBnk Tfr 2 CA FT","",$bankpayslipserial);
											$bankpayslipserial = str_replace("IBMB","",$bankpayslipserial);
											$bankpayslipserial = str_replace("CA HC Deposit","",$bankpayslipserial);
											$bankpayslipserial = str_replace("CASA Cash Dep","",$bankpayslipserial);
											$bankpayslipserial = str_replace("NOV","",$bankpayslipserial);
											$bankpayslipserial = str_replace("RMB SA Trf CA 3rdPty","",$bankpayslipserial);
											$bankpayslipserial = str_replace("-","",$bankpayslipserial);
											$bankpayslipserial = str_replace("(","",$bankpayslipserial);
											$bankpayslipserial = str_replace(")","",$bankpayslipserial);
											$bankpayslipserial = str_replace("OthBnkhBnkTfr2CA","",$bankpayslipserial);
												
											$bankpayslipserial = str_replace(" ","",$bankpayslipserial);
											
											$bankpayslipserial    = clean_description($bankpayslipserial);
											//$bankpayslipserial =substr($bankpayslipserial,0,16); 
											
											//echo "</br>"."--".$bankbranchname."--".$bankpayslipserial; 
											$PaySlipYear =substr($bankpayslipserial,0,2); 
											$lenbankpayslipserial = strlen($bankpayslipserial);
											$PaySlipTax =substr($bankpayslipserial,2,1); 
											
											
											$accno_date_description_balance =$accno."".$eebdate."".$ebankserial."".$bankpayslipserial."".$amtdr."".$amtcr;
											
											$sql_PaySlip_Notary_Details = " INSERT IGNORE INTO bank_statement_transactions (accno_date_description_balance, acc_no, trans_date, description,
																		descriptionA, ref, branch_code, BranchName, debits, credits, account_balance, FullLine) 
														VALUES (:accno_date_description_balance, :acc_no, :trans_date, :description,
														:descriptionA, :ref, :branch_code, :branchname, :debits, :credits, :account_balance, :FullLine)";
																
											$stmt_PaySlip_Notary_Details = $pdo_department->prepare($sql_PaySlip_Notary_Details);
											$stmt_PaySlip_Notary_Details->execute([
												'accno_date_description_balance'        => $accno_date_description_balance,
												'acc_no'       => $accno,
												'trans_date'   => $eebdate,
												'description' => $bankpayslipserialA,
												'descriptionA'         => $bankpayslipserial,
												'ref'         => $ebankserial,
												'branch_code'       => $bankbranch,
												'branchname'       => $bankbranchname,
												'debits'      => $amtdr,
												'credits'      => $amtcr,
												'account_balance' => $balamt,
												'FullLine'      => $line
											]);
										}
									
								}
								echo "</table>";
							}
							
						}
						
						
					}
				}
				
				
				/////////////////////////////////////////////////////////////////////////////////////////////
				
				// Search CSV File
				if ($fileExtension === 'csv') {
					
					$account_number = '';
					$bank_date      = '';$parsed_rows    = []; 

					$fileLines = file($fileTmpPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

					if ($fileLines) {

						$is_no_acc_text_format = false;

						// 1. Account Number එක පරීක්ෂා කිරීම
						foreach ($fileLines as$line) {
							if (strpos($line, 'A/C No.') !== false) {
								$parts = preg_split('/\s+/', trim(str_replace('A/C No.', '',$line)));
								foreach ($parts as$p) {
									$clean_p = preg_replace('/[^0-9]/', '',$p);
									if (strlen($clean_p) >= 10) {
										$account_number =$clean_p;
										break;
									}
								}
							}

							if (empty($bank_date) && strpos($line, 'Period') !== false) {
								preg_match('/\d{2}\/\d{2}\/\d{4}/', $line,$matches);
								if (!empty($matches[0])) {
									$date_parts = explode('/',$matches[0]);
									$bank_date =$date_parts[2] . '-' . $date_parts[1] . '-' .$date_parts[0];
								}
							}

							$csv_row = str_getcsv($line);
							if (count($csv_row) > 1) {
								foreach ($csv_row as$cell) {
									$cell_val = trim($cell);
									if (empty($account_number) && (strpos($cell_val, '0131') !== false || (is_numeric($cell_val) && strlen($cell_val) >= 12))) {
										$account_number = preg_replace('/[^0-9]/', '',$cell_val);
									}
									if (empty($account_number) && (strpos($cell_val, '0121') !== false || (is_numeric($cell_val) && strlen($cell_val) >= 12))) {
										$account_number = preg_replace('/[^0-9]/', '',$cell_val);
									}
								}
								if (empty($bank_date) && isset($csv_row[0])) {
									$date_parts = explode('/', trim($csv_row[0]));
									if (count($date_parts) === 3) {
										$bank_date =$date_parts[2] . '-' . $date_parts[1] . '-' .$date_parts[0];
									}
								}
							}
						}

						// ගිණුම් අංකයක් හමු නොවූයේ නම් 96425494 ලෙස සලකයි
						if (empty($account_number)) {
							$account_number = '96425494';$is_no_acc_text_format = true;
						}

						// 2. Data Rows Process කිරීම
						foreach ($fileLines as$line) {
							$trimmed_line = trim($line);

							// --- ආකෘතිය C: CSV Format එක ---
							
								$csv_row = str_getcsv($trimmed_line);
								if (count($csv_row) >= 7 && trim($csv_row[0]) !== 'Date') {
									$raw_date   = trim($csv_row[0]);
									$date_parts = explode('/', $raw_date);
									$formatted_date = (count($date_parts) === 3) ? ($date_parts[2] . '-' . $date_parts[1] . '-' .$date_parts[0]) : '';

									if (!empty($formatted_date)) {$parsed_rows[] = [
											'formatted_date' => $formatted_date,
											'desc'           => $csv_row[1] ?? '',
											'ref'            => $csv_row[2] ?? '',
											'branch'         => $csv_row[3] ?? '',									
											'branchname'         => '',
											'debit'          => $csv_row[4] ?? '0',
											'credit'         => $csv_row[5] ?? '0',
											'balance'        =>$csv_row[6] ?? '0',
											'fullline'		 => $trimmed_line
										];
									}
								}
							
						}
					}

					if (empty($bank_date)) {$bank_date = date('Y-m-d');
					}

					// 3. Folder එක සාදා File එක Save කිරීම (`EFile/Bank/0000402478/`)
					$targetDir = ROOT_PATH_NOT . "EFile/Bank/" . $account_number . "/";
					if (!file_exists($targetDir)) {
						mkdir($targetDir, 0777, true);
					}

					$saveDateTime    = date('Ymd_His');
					$newFileName     =$bank_date . "_" . $saveDateTime . "." . $fileExtension;
					$destinationPath = $targetDir .$newFileName;

					copy($fileTmpPath,$destinationPath);

					// 4. Database එකට Data Insert කිරීම
					$inserted_rows = 0;
					$skipped_rows  = 0;

					$sql = "INSERT IGNORE INTO bank_statement_transactions (
								accno_date_description_balance, acc_no, trans_date, description, descriptionA, ref, branch_code, BranchName,
								debits, credits, account_balance, FullLine, AddLoger, AddDate, AddTime
							) VALUES (
								:accno_date_description_balance, :acc_no, :trans_date, :description, :descriptionA, :ref, :branch_code, :branchname,
								:debits, :credits, :account_balance, :fullline, :user, :add_date, :add_time
							)";

					$stmt = $pdo_department->prepare($sql);

					foreach ($parsed_rows as $row) {
						
						$formatted_date =$row['formatted_date'];
						if (empty($formatted_date)) {
							continue;
						}

						$description     = trim($row['desc']);
						$descriptionA    = clean_description($description);
						$ref             = trim($row['ref']);
						$branch_code     = trim($row['branch']);
						$branchname     = trim($row['branchname']);

						$debits          = (float) str_replace([',', ' '], '', trim($row['debit'] !== 'NA' ? $row['debit'] : '0'));$credits         = (float) str_replace([',', ' '], '', trim($row['credit'] !== 'NA' ?$row['credit'] : '0'));
						$account_balance = (float) str_replace([',', ' '], '', trim($row['balance'] !== 'NA' ? $row['balance'] : '0'));
						$accno_date_description_balance = $account_number . "" . $formatted_date . "" . $description . "" . $debits. "" . $credits;
//$accno_date_description_balance =$accno."".$eebdate."".$ebankserial."".$bankpayslipserial."".$amtdr."".$amtcr;
						$fullline     = trim($row['fullline']);
						
						$stmt->execute([
							':accno_date_description_balance' => $accno_date_description_balance,
							':acc_no'                         => $account_number,
							':trans_date'                     => $formatted_date,
							':description'                    => $description,
							':descriptionA'                   => $descriptionA,
							':ref'                            => $ref,
							':branch_code'                    => $branch_code,
							':branchname'                    => $branchname,
							':debits'                         => $debits,
							':credits'                        => $credits,
							':account_balance'                => $account_balance,
							':fullline'						  => $fullline,
							':user'                           => $offuser,
							':add_date'                       => $add_date,
							':add_time'                       => $add_time
						]);

						if ($stmt->rowCount() > 0) {$inserted_rows++;
						} else {
							$skipped_rows++;
						}
					}

					
					///echo "ABC";

		//exit;
					$msg = "ගොනුව සාර්ථකව Save කරන ලදී ($destinationPath) \vert{} ගිණුම් අංකය: {$account_number} | නව දත්ත: {$inserted_rows} \vert{} Duplicate නිසා Skip වූ දත්ත: {$skipped_rows}";
					$msg_type = "success";

				} 
				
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
													'bankdate'  => $bankdate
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
											//		echo $PaySlip_SerialNo;
													
										//	echo "</br>LBCL".$provincecode."-".$provinceno."--".$BankCertPrefix."--".$bankcertno."--".$bankamt."--".$bankdate; 
												}
											}
											else {
												error_log("Table not found: " . $tableName . " for Certificate No: " . $bankcertno);
											}
											
										}
										
									}
								
								}
								else {
								//echo "</br>BB--".$provincecode."-".$provinceno."--".$BankCertPrefix."--".$bankcertno."--".$bankamt."--".$bankdate; 
									$bankcertnoAA =$bankcertno;
									for ($xx = 0; $xx <= strlen($bankcertnoAA); $xx++) {
										$PaySlip_SerialNo = '';
										//echo "AA--".substr($bankcertnoAA,$xx,4)."</br>";
										if ( substr($bankcertnoAA,$xx,4) == $BankCertPrefix OR substr($bankcertnoAA,$xx,4) == $DefSlipPrefix OR substr($bankcertnoAA,$xx,4) == $OpCertPrefix OR substr($bankcertnoAA,$xx,4) == $OpFeePrefix) {
											$bankcertno = substr($bankcertnoAA,$xx,16);
											//echo "Dd--".$bankcertno ."</br>";
											if ( strlen($bankcertno) == '16'){
									
							//echo "AA--".$PaySlip_SerialNo."</br>";
								//echo "BB--".$provincecode."-".$provinceno."--".$BankCertPrefix."--".$bankcertno."--".$bankamt."--".$bankdate; 
												if ( substr($bankcertno,0,4) == $BankCertPrefix OR substr($bankcertno,0,4) == $DefSlipPrefix OR substr($bankcertno,0,4) == $OpCertPrefix OR substr($bankcertno,0,4) == $OpFeePrefix ) {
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
																'bankdate'  => $bankdate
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
																//echo $PaySlip_SerialNo;
															}
														}
														else {
															error_log("Table not found: " . $tableName . " for Certificate No: " . $bankcertno);
														}
														
													}
													
												}
											
											}
										}
										if ( $PaySlip_SerialNo <> '' ) { break; }
									 
									}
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
				
				exit;
				// End Read Temp Bank Payment Database File
				
				
				
				
			}
			
			else {
					$msg = "කරුණාකර වලංගු .csv හෝ .txt ගොනුවක් තෝරන්න.";
					$msg_type = "warning";
				}
		}
		
		
		
	}







header("Location: /Self/Add/Bank_File_Upload.php"); 
exit();
?>