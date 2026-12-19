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
	if (strlen($bcserial) == 12) { 
		$PSNyear = "20".substr($bcserial,0,2);
		$payslipprepixA = substr($bcserial,2,1); }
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




if ((($enterbankcertprefix != $payslipprepix) AND ($enterbankcertprefix != $payslipprepixop) AND $enterbankcertlen == 16 ) OR $enterbankcertlen == 12 ) {
    if ($enterbankcertlen == 12) { $enterbankcertprefix = '3001'; }
    
    $sqlpc = "SELECT * 
              FROM PCName 
              WHERE (BankCertPrefix = :enterbankcertprefix OR DefSlipPrefix = :enterbankcertprefix) Limit 1";
                
    $stmtpc = $pdo_notsl->prepare($sqlpc);
    $stmtpc->execute([':enterbankcertprefix' => $enterbankcertprefix]);

    $rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC);
    
    if ($rowpc) {
        $pcapipath = $rowpc['APIPath'] ?? '';
          
		$data = array(
			'bankcertno'       => $bcserial,
			'reverssite' => $provwebhttp
		);

		$url = $pcapipath."/Listen_Bank_Certificate.php"; 
		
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

			if (isset($result['status']) && $result['status'] === 'success' && !empty($result['data'])) {
				$res = $result['data'];
			/*	
				echo "<pre>";
			print_r($res);
			echo "</pre>"; exit;*/
/*
				$fetched_id   = $res['id'] ?? $id;
				$pay_slip_no = $res['payslipno'] ?? '';
				$copydate     = $res['copydate'] ?? $precopydate;*/
				
				$payslipserial  = $res['payslipserial'] ?? '';
				$bcserialyear   = $res['payslipsyear'] ?? '';
				$bcserialtype   = $res['payslipstype'] ?? '';
				$bcserialserial = $res['payslipsserial'] ?? '';
				$fno            = $res['fileno'] ?? '';
							
				$gtornic  = $res['gtornic'] ?? '';
				$gtorname = $res['gtorname'] ?? '';
				$gtoradd1 = $res['gtoradd1'] ?? '';
				$gtoradd2 = $res['gtoradd2'] ?? '';
				$gtoradd3 = $res['gtoradd3'] ?? '';
				
				$gteenic  = $res['gteenic'] ?? '';
				$gteename = $res['gteename'] ?? '';
				$gteeadd1 = $res['gteeadd1'] ?? '';
				$gteeadd2 = $res['gteeadd2'] ?? '';
				$gteeadd3 = $res['gteeadd3'] ?? '';
				
				$dist      = $res['dist'] ?? '';
				$gsdiv     = $res['gsdiv'] ?? '';
				$llga      = $res['lga'] ?? '';
				$village   = $res['village'] ?? '';
				$landname  = $res['landname'] ?? '';
				$landsizea = $res['landsizea'] ?? '';
				$landsizer = $res['landsizer'] ?? '';
				$landsizep = $res['landsizep'] ?? '';
				$landsizeh = $res['landsizeh'] ?? '';
				$landsizeo = $res['landsizeo'] ?? '';
				$landsizeu = $res['landsizeu'] ?? '';
				$landdet   = $res['landdet'] ?? '';
				
				$deedtype = $res['deedtype'] ?? '';
				$deedno   = $res['deedno'] ?? '';
				$deeddate = $res['deeddate'] ?? '';
				$notno    = $res['notarycode'] ?? '';
				$landval  = $res['landvalue'] ?? 0;
				$sd       = $res['stampduty'] ?? 0;
				
				
				$deptpayslipno = $res['payslipno_dept'] ?? '';
				
				$paidsd     = $res['paidsd'] ?? 0;
				$paiddate   = $res['paiddate'] ?? '';
				$paidbank   = $res['paidbank'] ?? '';
				$paidbranch = $res['paidbranch'] ?? '';
				
				$deptpayslipno_1 = ''; $paidsd_1 = 0; 
				$deptpayslipno_2 = ''; $paidsd_2 = 0; 
				$deptpayslipno_3 = ''; $paidsd_3 = 0;
				
				
				$noday=0;
				$date1 = strtotime("$deeddate");
				$date2 = strtotime("$paiddate");
				$diff = ($date2 - $date1);
					
				$noday = floor($diff /86400);
			
				/// Get Notary Details 
				$notna = '';
				if (!empty($notno)) {
    
					$data = array(
						'notno' => $notno
					);

					$url = $pcapipath . "/Listen_Notary_Details.php"; 
					
					// --- 1. cURL Request ---
					$ch = curl_init($url);
					curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
					curl_setopt($ch, CURLOPT_POST, true);
					curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
					curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
					curl_setopt($ch, CURLOPT_TIMEOUT, 10); // API delay නිසා page lock වීම වැළැක්වීමට Timeout එකක් එක් කරන ලදී

					$response = curl_exec($ch);
					$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
					
					$resnot = []; // Undefined variable warning එක වැළැක්වීමට Default Array එකක් ලෙස initialize කිරීම

					if (curl_errno($ch)) {
						// cURL Error එකක් ආවොත් log කිරීම හෝ handle කිරීම
						error_log('cURL Error: ' . curl_error($ch));
					} else {
						$result = json_decode($response, true);

						if ($http_code === 200 && isset($result['status']) && $result['status'] === 'success' && !empty($result['data'])) {
							$resnot = $result['data'];
						}
					}
					curl_close($ch);

					// --- 2. Extract Notary Code / Number ---
					// API එකෙන් array_change_key_case() භාවිත කළ නිසා keys සියල්ල lowercase වේ
					$notno = $resnot['notarycode'] ?? ($resnot['notaryno'] ?? ($resnot['notaryno1'] ?? ''));

					// --- 3. Language Fallback Logic ---
					$currentLang = $lang ?? 'si'; // Default language එක 'si' (Sinhala) ලෙස ගනිමු
					
					if ($currentLang === 'ta') {
						$notna = !empty($resnot['notarynamet']) ? $resnot['notarynamet'] : (!empty($resnot['notarynamee']) ? $resnot['notarynamee'] : ($resnot['notarynames'] ?? ''));
					} else if ($currentLang === 'en') {
						$notna = !empty($resnot['notarynamee']) ? $resnot['notarynamee'] : (!empty($resnot['notarynames']) ? $resnot['notarynames'] : ($resnot['notarynamet'] ?? ''));
					} else { // Sinhala or Default
						$notna = !empty($resnot['notarynames']) ? $resnot['notarynames'] : (!empty($resnot['notarynamee']) ? $resnot['notarynamee'] : ($resnot['notarynamet'] ?? ''));
					}
				}
				
				/// Get GS Details ///////
				$gscode = ''; $pcno = ''; $distno = ''; $distname = ''; $lgano = ''; $lganame = ''; $gsname = '';
				if (!empty($gsdiv)) {
    
					$data = array(
						'gsdiv' => $gsdiv
					);

					$url = $pcapipath . "/Listen_GSDiv_Details.php"; 
					
					// --- 1. cURL Request ---
					$ch = curl_init($url);
					curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
					curl_setopt($ch, CURLOPT_POST, true);
					curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
					curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
					curl_setopt($ch, CURLOPT_TIMEOUT, 10); // API delay නිසා page lock වීම වැළැක්වීමට Timeout එකක් එක් කරන ලදී

					$response = curl_exec($ch);
					$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
					
					$resnot = []; // Undefined variable warning එක වැළැක්වීමට Default Array එකක් ලෙස initialize කිරීම

					if (curl_errno($ch)) {
						// cURL Error එකක් ආවොත් log කිරීම හෝ handle කිරීම
						error_log('cURL Error: ' . curl_error($ch));
					} else {
						$result = json_decode($response, true);

						if ($http_code === 200 && isset($result['status']) && $result['status'] === 'success' && !empty($result['data'])) {
							$resgs = $result['data'];
						}
					}
					curl_close($ch);
	/**
				echo "<pre>";
			print_r($resgs);
			echo "</pre>"; exit;*/
					// --- 2. Extract Notary Code / Number ---
					// API එකෙන් array_change_key_case() භාවිත කළ නිසා keys සියල්ල lowercase වේ
					$gscode = $resgs['gscode'] ?? ($resgs['gn_life_code'] ?? ($resgs['gsdivno'] ?? ''));
					$pcno = $resgs['pc'] ?? '';
					$distno = $resgs['distno'] ?? '';
					$distname = $resgs['distname'] ?? '';
					$lgano = $resgs['lgcno'] ?? '';
					$lganame = $resgs['lgcname'] ?? '';
					$gsname = $resgs['gsdivnoname'] ?? '';
					
					
				}
				
				
			   
				if ( $sd > ($paidsd + $paidsd_1 + $paidsd_2 + $paidsd_3)) { 
					$sddiff = $sd - ($paidsd + $paidsd_1 + $paidsd_2 + $paidsd_3);
					echo "<div  id='RedLine' class ='containerGreen'>"; 
					echo "<table style='width: 100% ';>";
					echo "<tr><td style='width: 20% '; title='$LineP[227] . -> .$titlehead. - Line 227'> <label id=\"DDateL\"> <span class=\"style3\">$LineP[227] </span> </label></td> <td style='width: 65% ';> <label id=\"DDateDL\"> <span class=\"style3\">$sd </span> </label> </td> </tr>";
					echo "<tr><td style='width: 20% '; title='$LineP[228] . -> .$titlehead. - Line 228'> <label id=\"PDateL\"> <span class=\"style3\">$LineP[228] </span> </label></td> <td style='width: 65% ';> <label id=\"PDateDL\"> <span class=\"style3\">$paidsd </span> </label> </td> </tr>";
					echo "<tr><td style='width: 20% '; title='$LineP[229] . -> .$titlehead. - Line 229'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[229] </span> </label></td> <td style='width: 65% ';> <label id=\"LDateDL\"> <span class=\"style3\">$sddiff  </span> </label> </td> </tr>";
					echo "<tr><td colspan ='2'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[231] </span> </label></td> </tr>";
					echo "</table> </br>";
				}
				else if ( $paidsd == 0) { 
					echo "<div  id='RedLine' class ='containerGreen'>";
					$sddiff = $sd - $paidsd;
					echo "<table style='width: 100% ';>";
					echo "<tr><td style='width: 20% '; title='$LineP[227] . -> .$titlehead. - Line 227'> <label id=\"DDateL\"> <span class=\"style3\">$LineP[227] </span> </label></td> <td style='width: 65% ';> <label id=\"DDateDL\"> <span class=\"style3\">$sd </span> </label> </td> </tr>";
					echo "<tr><td style='width: 20% '; title='$LineP[228] . -> .$titlehead. - Line 228'> <label id=\"PDateL\"> <span class=\"style3\">$LineP[228] </span> </label></td> <td style='width: 65% ';> <label id=\"PDateDL\"> <span class=\"style3\">$paidsd </span> </label> </td> </tr>";
					echo "<tr><td style='width: 20% '; title='$LineP[229] . -> .$titlehead. - Line 229'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[229] </span> </label></td> <td style='width: 65% ';> <label id=\"LDateDL\"> <span class=\"style3\">$sddiff  </span> </label> </td> </tr>";
					echo "<tr><td colspan ='2'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[231] </span> </label></td> </tr>";
					echo "</table> </br>";
				}
				else if ( $noday >= 14) { 
					echo "<div  id='YellowLine' class ='containerGreen'>";
					echo "<table style='width: 100% ';>";
					echo "<tr><td style='width: 20% '; title='$LineP[224] . -> .$titlehead. - Line 224'> <label id=\"DDateL\"> <span class=\"style3\">$LineP[224] </span> </label></td> <td style='width: 65% ';> <label id=\"DDateDL\"> <span class=\"style3\">$deeddate </span> </label> </td> </tr>";
					echo "<tr><td style='width: 20% '; title='$LineP[225] . -> .$titlehead. - Line 225'> <label id=\"PDateL\"> <span class=\"style3\">$LineP[225] </span> </label></td> <td style='width: 65% ';> <label id=\"PDateDL\"> <span class=\"style3\">$paiddate </span> </label> </td> </tr>";
					echo "<tr><td style='width: 20% '; title='$LineP[226] . -> .$titlehead. - Line 226'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[226] </span> </label></td> <td style='width: 65% ';> <label id=\"LDateDL\"> <span class=\"style3\">$noday days </span> </label> </td> </tr>";
					echo "<tr><td colspan ='2'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[231] </span> </label></td> </tr>";
					echo "</table> </br>";
				}
				else { echo "<div  id='GreenLine' class ='containerGreen'>";}

				echo "<table style='width: 100% ';><tr>";
				echo "<td style='width: 20% '; title='$LineP[200] . -> .$titlehead. - Line 200'> <label id=\"DeedNotL\"> <span class=\"style4\">$LineP[200] </span> </label></td> <td style='width: 65% ';> <input type=\"text\" name=\"nota\" id=\"nota\" value = '$notna' STYLE = \"font-size: 18px; width: 97%;\" disabled /> <input type=\"hidden\" name=\"not\" id=\"not\" value = '$notna' /> </td> </tr>";
				echo "<tr><td title='$LineP[201] . -> .$titlehead. - Line 201'><label id=\"DeedNoL\"> <span class=\"style4\">$LineP[201] </span> </label></td>";
				echo"<td> <input type=\"number\" name=\"deednoa\" id=\"deednoa\" value = '$deedno' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deedno\" id=\"deedno\" value = '$deedno' /> </td></tr> ";
				echo "<tr><td title='$LineP[202] . -> .$titlehead. - Line 202'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[202] </span> </label></td>";
				echo"<td> <input type=\"date\" name=\"deeddatea\" id=\"deeddatea\" value = '$deeddate' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deeddate\" id=\"deeddate\" value = '$deeddate' /> </td></tr> ";
				
				// Deed Type /////////////////
				echo"<tr> <td title='$LineP[203] . -> .$titlehead. - Line 203'> <label  id=\"DeedTypeL\"> <span class=\"style4\"> $LineP[203] </span> </label> </td>";
				echo"<td > <select name=\"deedtype1\" id=\"deedtype1\" onClick=\"showDeedTypetoDeedType(this.value)\" STYLE = \"color: $LineS[100]; font-size: 18px; width: 97%;\" disabled >";
					
			   $sql = "SELECT Code, NatureE, NatureS, NatureT FROM deed_type ORDER BY (Code = :deedtype) DESC, NatureE ASC";
				$stmt = $pdo_notsl->prepare($sql);
				$stmt->execute([':deedtype' => $deedtype]);

				while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
					$dtcode = htmlspecialchars($row['Code'], ENT_QUOTES, 'UTF-8');
					$dtnae  = htmlspecialchars($row['NatureE'] ?? '', ENT_QUOTES, 'UTF-8');
					$dtnas  = htmlspecialchars($row['NatureS'] ?? '', ENT_QUOTES, 'UTF-8');
					$dtnat  = htmlspecialchars($row['NatureT'] ?? '', ENT_QUOTES, 'UTF-8');
					
					$selected = ($row['Code'] == $deedtype) ? ' selected' : '';
					
					echo "<option value='{$dtcode}'{$selected}>{$dtnae} {$dtnas} {$dtnat}</option>";
				}
				echo "</select>";
				echo"<input type=\"hidden\" name=\"deedtype\" id=\"deedtype\"  value='$deedtype' /> </td>";
				
				echo"<td> <label  id=\"deedtypeRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"deedtypeR\" value=\"W1\" onclick=\"showDeedTypeE()\" > X <input type=\"radio\" name=\"deedtypeR\" value=\"C1\" onclick=\"showDeedTypeD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
				// Consideration
				echo"<tr> <td title='$LineP[204] . -> .$titlehead. - Line 204'> <label  id=\"LandValueL\"> <span class=\"style4\"> $LineP[204] </span> </label> </td>";
				echo"<td><input type=\"number\" step='0.01'name=\"landvalue1\" id=\"landvalue1\" maxlength=\"15\" value='$landval' onKeyup=\"showLandValuetoLandValue(this.value)\" STYLE = \"font-size: 18px;  width: 97%;\" disabled/> <input type=\"hidden\" name=\"landvalue\" id=\"landvalue\"  value='$landval' /></td>";
				echo"<td> <label  id=\"landvalueRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"landvalueR\" value=\"W1\" onclick=\"showLandValueE()\" > X <input type=\"radio\" name=\"landvalueR\" value=\"C1\" onclick=\"showLandValueD()\" CHECKED >&#x2713;  </span> </label></td> </tr>";
				
				// Stamp Duty
				echo"<tr> <td title='$LineP[205] . -> .$titlehead. - Line 205'> <label  id=\"SDL\"> <span class=\"style4\"> $LineP[205] </span> </label> </td>";
				echo"<td><input type=\"number\" step='1' name=\"sd1\" id=\"sd1\" maxlength=\"15\" value='$sd' onKeyup=\"showSDtoSD(this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"sd\" id=\"sd\"  value='$sd' /></td>";
				echo"<td> <label  id=\"sdRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"sdR\" value=\"W1\" onclick=\"showSDE()\" > X <input type=\"radio\" name=\"sdR\" value=\"C1\" onclick=\"showSDD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
				
				// 1stParty
				echo"<tr> <td colspan = '2' title='$LineP[206] . -> .$titlehead. - Line 206'> <label  id=\"GtorNICL\"> <span class=\"style4M\"> $LineP[206] </span> </label> </td> </tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gtornic1\" id=\"gtornic1\" maxlength=\"20\" value='$gtornic' onkeyup = \"CheckDataPreReg(this.value,'gtornic1'), showGtortoGtor(this.value, gtorname1.value, gtoradd11.value, gtoradd21.value, gtoradd31.value )\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtornic\" id=\"gtornic\"  value='$gtornic' /></td>";
				echo"<td> <label  id=\"gtornicRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"gtornicR\" value=\"W1\" onclick=\"showGtorE()\" > X <input type=\"radio\" name=\"gtornicR\" value=\"C1\" onclick=\"showGtorD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gtorname1\" id=\"gtorname1\" maxlength=\"250\" value='$gtorname' onkeyup = \"CheckDataPreReg(this.value,'gtorname1'), showGtortoGtor(gtornic.value, this.value, gtoradd11.value, gtoradd21.value, gtoradd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtorname\" id=\"gtorname\"  value='$gtorname' /></td> </tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gtoradd11\" id=\"gtoradd11\" maxlength=\"250\" value='$gtoradd1' onkeyup = \"CheckDataPreReg(this.value,'gtoradd11'), showGtortoGtor(gtornic.value, gtorname1.value, this.value, gtoradd21.value, gtoradd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtoradd1\" id=\"gtoradd1\"  value='$gtoradd1' /></td></tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gtoradd21\" id=\"gtoradd21\" maxlength=\"250\" value='$gtoradd2' onkeyup = \"CheckDataPreReg(this.value,'gtoradd21'), showGtortoGtor(gtornic.value, gtorname1.value, gtoradd11.value, this.value, gtoradd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtoradd2\" id=\"gtoradd2\"  value='$gtoradd2' /></td></tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gtoradd31\" id=\"gtoradd31\" maxlength=\"250\" value='$gtoradd3' onkeyup = \"CheckDataPreReg(this.value,'gtoradd31'), showGtortoGtor(gtornic.value, gtorname1.value, gtoradd11.value, gtoradd21.value, this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtoradd3\" id=\"gtoradd3\"  value='$gtoradd3' /></td> </tr>";
						
				// 2nd Party
				echo"<tr> <td colspan ='2' title='$LineP[207] . -> .$titlehead. - Line 207'> <label  id=\"GteeNICL\"> <span class=\"style4M\"> $LineP[207] </span> </label> </td> </tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gteenic1\" id=\"gteenic1\" maxlength=\"20\" value='$gteenic' onkeyup = \"CheckDataPreReg(this.value,'gteenic1'), showGteeCtoGtee(this.value, gteename1.value, gteeadd11.value, gteeadd21.value, gteeadd31.value )\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteenic\" id=\"gteenic\"  value='$gteenic' /></td>";
				echo"<td> <label  id=\"gteenicRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"gteenicR\" value=\"W1\" onclick=\"showGteeE()\" > X <input type=\"radio\" name=\"gteenicR\" value=\"C1\" onclick=\"showGteeD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gteename1\" id=\"gteename1\" maxlength=\"250\" value='$gteename' onkeyup = \"CheckDataPreReg(this.value,'gteename1'), showGteetoGtee(gteenic.value, this.value, gteeadd11.value, gteeadd21.value, gteeadd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteename\" id=\"gteename\"  value='$gteename' /></td> </tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gteeadd11\" id=\"gteeadd11\" maxlength=\"250\" value='$gteeadd1' onkeyup = \"CheckDataPreReg(this.value,'gteeadd11'), showGteetoGtee(gteenic.value, gteename1.value, this.value, gteeadd21.value, gteeadd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteeadd1\" id=\"gteeadd1\"  value='$gteeadd1' /></td></tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gteeadd21\" id=\"gteeadd21\" maxlength=\"250\" value='$gteeadd2' onkeyup = \"CheckDataPreReg(this.value,'gteeadd21'), showGteetoGtee(gteenic.value, gteename1.value, gteeadd11.value, this.value, gteeadd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteeadd2\" id=\"gteeadd2\"  value='$gteeadd2' /></td></tr>";
				echo"<tr> <td> </td> <td><input type=\"text\" name=\"gteeadd31\" id=\"gteeadd31\" maxlength=\"250\" value='$gteeadd3' onkeyup = \"CheckDataPreReg(this.value,'gteeadd31'), showGteetoGtee(gteenic.value, gteename1.value, gteeadd11.value, gteeadd21.value, this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteeadd3\" id=\"gteeadd3\"  value='$gteeadd3' /></td> </tr>";
				   
				// Land Situated
				 echo"<tr> <td colspan ='2' title='$LineP[208] . -> .$titlehead. - Line 208'> <label  id=\"LandL\"> <span class=\"style4M\"> $LineP[208] </span> </label> </td> </tr>";
				

				// Dist
				echo"<tr> <td title='$LineP[209] . -> .$titlehead. - Line 209'> <label  id=\"DistL\"> <span class=\"style4\"> $LineP[209] </span> </label> </td>  <td > <select name=\"dist1\" id=\"dist1\" onClick=\"showLandtoLand(this.value, lga.value, gsdiv.value, village.value, landname.value )\" STYLE = \" font-size: 18px; width: 97%;\" disabled >";
				echo "<option value ='".$distno."'>".$distname."</option>";
				
				$sql2 = "SELECT DistNo, DistName, DistNameE FROM GS_Div WHERE DistNo <> :distno AND DistNo <> '' AND PC = :pcno GROUP BY DistName, DistNo, DistNameE ORDER BY DistNameE";
				$stmt2 = $pdo_notsl->prepare($sql2);
				$stmt2->execute([
					':distno' => $distno,
					':pcno'   => $pcno
				]);

				while ($row2 = $stmt2->fetch(PDO::FETCH_ASSOC)) {
					
					$dist_no   = htmlspecialchars($row2['DistNo'] ?? '', ENT_QUOTES, 'UTF-8');
					$dist_name = htmlspecialchars($row2['DistName'] ?? '', ENT_QUOTES, 'UTF-8');

					echo "<option value='{$dist_no}'>{$dist_name}</option>";
				}
				echo "</select>";
				echo "<input type=\"hidden\" name=\"dist\" id=\"dist\"  value='$dist' /> </td>";
				echo"<td> <label  id=\"distRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"distR\" value=\"W1\" onclick=\"showLandE()\" > X <input type=\"radio\" name=\"distR\" value=\"C1\" onclick=\"showLandD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
				 
				 // LGA
				echo"<tr> <td title='$LineP[210] . -> .$titlehead. - Line 210'> <label  id=\"LGAL\"> <span class=\"style4\"> $LineP[210] </span> </label> </td>  <td > <select name=\"lga1\" id=\"lga1\" onClick=\"showLandtoLand(dist.value, this.value, gsdiv.value, village.value, landname.value )\" STYLE = \" font-size: 18px; width: 97%;\" disabled >";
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
				echo "<input type ='hidden' name = 'lga' id ='lga' value =\"$lgano\" /> </td> </tr>";
				
				//echo $sql2."-".$lgano; exit;
				 // GS Div
				echo"<tr> <td title='$LineP[211] . -> .$titlehead. - Line 211'> <label  id=\"GSDivL\"> <span class=\"style4\"> $LineP[211] </span> </label> </td>  <td > <select name=\"gsdiv1\" id=\"gsdiv1\" onClick=\"showLandtoLand(dist.value, lga.value, this.value, village.value, landname.value )\" STYLE = \" font-size: 18px; width: 97%;\" disabled >";
				echo "<option value ='".$gscode."'>".$gsname."</option>";
				
				$sql2 = "SELECT GSCode, GSDivNoName FROM GS_Div WHERE GSCode <> :gscode AND PC = :pcno ORDER BY GSDivNoName";
				$stmt2 = $pdo_notsl->prepare($sql2);
				$stmt2->execute([
					':gscode' => $gscode,
					':pcno'   => $pcno
				]);

				while ($row2 = $stmt2->fetch(PDO::FETCH_ASSOC)) {
					$gs_no   = $row2['GSCode'] ?? '';
					$gs_name = $row2['GSDivNoName'] ?? '';

					if (!empty($gs_no) && !empty($gs_name)) {
						$gs_no_safe   = htmlspecialchars($gs_no, ENT_QUOTES, 'UTF-8');
						$gs_name_safe = htmlspecialchars($gs_name, ENT_QUOTES, 'UTF-8');
						
						echo "<option value='{$gs_no_safe}'>{$gs_name_safe}</option>";
					}
				}
				echo "</select>";
				echo"<input type=\"hidden\" name=\"gsdiv\" id=\"gsdiv\"  value='$gscode' /> </td> </tr>";
				
				// Village
				
				echo"<tr> <td title='$LineP[212] . -> .$titlehead. - Line 212'> <label  id=\"VillageL\"> <span class=\"style4\"> $LineP[212] </span> </label> </td> <td><input type=\"text\" name=\"village1\" id=\"village1\" maxlength=\"250\" value='$village' onkeyup = \"CheckDataPreReg(this.value,'village1'), showLandtoLand(dist.value, lga.value, gsdiv.value, this.value, landname.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"village\" id=\"village\"  value='$village' /></td> </tr>";
				// Land Name
				echo"<tr> <td title='$LineP[213] . -> .$titlehead. - Line 213'> <label  id=\"LandNameL\"> <span class=\"style4\"> $LineP[213] </span> </label> </td> <td><input type=\"text\" name=\"landname1\" id=\"landname1\" maxlength=\"250\" value='$landname' onkeyup = \"CheckDataPreReg(this.value,'landname1'), onKeyup=\"showLandtoLand(dist.value, lga.value, gsdiv.value, village.value, this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"landname\" id=\"landname\"  value='$landname' /></td> </tr>";
				 
				// Land Extent
				$landsize ='';
				if ($landsizea > 0 || $landsizer >0 || $landsizep >0) {
					$landsize = $LineP[68]."".$landsizea." ". $LineP[69]."".$landsizer." ". $LineP[70]."".$landsizep." ".$landdet; }
				if ($landsizeh >0) {
					$landsize = $LineP[71]."".$landsizeh." ".$landdet; }
				if ($landsizeo >0) {
					$sqldt = "SELECT No, UnitE, UnitS, UnitT FROM unit WHERE No = :landsizeu";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':landsizeu' => $landsizeu]);

					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

					if ($rowdt) {
						if ($lang == 'ta') { 
							$landsizeunit = $rowdt['UnitT'] ?? ''; 
						} else if ($lang == 'en') { 
							$landsizeunit = $rowdt['UnitE'] ?? ''; 
						} else { 
							$landsizeunit = $rowdt['UnitS'] ?? ''; 
						}
					} else {
						$landsizeunit = '';
					}
				
					$landsize = $landsizeunit." ".$landsizeo." ".$landdet; }
				echo"<tr> <td title='$LineP[214] . -> .$titlehead. - Line 214'> <label  id=\"LandSizeL\"> <span class=\"style4\"> $LineP[214] </span> </label> </td> <td><input type=\"text\" name=\"landsize1\" id=\"landsize1\" maxlength=\"250\" value='$landsize' onkeyup = \"CheckDataPreReg(this.value,'landsize1')\" onKeyup=\"showLandtoLand(dist.value, lga.value, gsdiv.value, village.value, this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"landsize\" id=\"landsize\"  value='$landsize' /></td> </tr>";
				
				// Payment Details//////////////////
				echo"<tr> <td colspan ='2'> </td> </tr>";
				echo"<tr> <td colspan ='2' title='$LineP[215] . -> .$titlehead. - Line 215'> <label  id=\"PaymentDetailsL\"> <span class=\"style4M\"> $LineP[215] </span> </label> </td> </tr>";
				
				echo"<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label  id=\"PaidSDL\"> <span class=\"style4\"> $LineP[216] </span> </label> </td> <td><input type=\"number\" name=\"paidsd1\" id=\"paidsd1\"  value='$paidsd' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidsd\" id=\"paidsd\"  value='$paidsd' /></td> </tr>";
				echo"<tr> <td title='$LineP[217] . -> .$titlehead. - Line 217'> <label  id=\"PaidDateL\"> <span class=\"style4\"> $LineP[217] </span> </label> </td> <td><input type=\"date\" name=\"paiddate1\" id=\"paiddate1\"  value='$paiddate' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paiddate\" id=\"paiddate\"  value='$paiddate' /></td> </tr>";
				 
				if ($paidbank <> '') {
					$sqldt = "SELECT BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankCode = :paidbank OR ID = :paidbank";
						$stmt = $pdo_notsl->prepare($sqldt);
						$stmt->execute([':paidbank' => $paidbank]);

						$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

						if ($rowdt) {
							if ($lang == 'ta') { 
								$bankname = $rowdt['BankNameT'] ?? ''; 
							} else if ($lang == 'en') { 
								$bankname = $rowdt['BankNameE'] ?? ''; 
							} else { 
								$bankname = $rowdt['BankNameS'] ?? ''; 
							}
						} else {
							$bankname = '';
						}
				}
				echo"<tr> <td title='$LineP[218] . -> .$titlehead. - Line 218'> <label  id=\"PaidBankL\"> <span class=\"style4\"> $LineP[218] </span> </label> </td> <td><input type=\"text\" name=\"paidbank1\" id=\"paidbank1\" value='$bankname' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbank\" id=\"paidbank\" value='$bankname' /></td> </tr>";
				
				if ($paidbranch <> '' && $paidbranch <> 'Online' && $paidbranch <> 'Card'  ) {
					 $sqldt = "SELECT BranchAll FROM bank_branch_name WHERE BranchCode = :paidbranch";
						$stmt = $pdo_notsl->prepare($sqldt);
						$stmt->execute([':paidbranch' => $paidbranch]);
						
						$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);
						$branchname = $rowdt['BranchAll'] ?? '';
				}
				else if ( $paidbranch == 'Online' ) {
					$branchname = $paidbranch." Payment";
				}
				else if ( $paidbranch == 'Card' ) {
					$branchname = $paidbranch." Payment";
				}
				else {
					$branchname = "";
				}
				echo"<tr> <td title='$LineP[219] . -> .$titlehead. - Line 219'> <label  id=\"PaidBranchL\"> <span class=\"style4\"> $LineP[219] </span> </label> </td> <td><input type=\"text\" name=\"paidbranch1\" id=\"paidbranch1\" value='$branchname' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbranch\" id=\"paidbranch\" value='$branchname' /></td> </tr>";
				
				echo"<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label  id=\"DeptSlipNoL\"> <span class=\"style4\"> $LineP[242] </span> </label> </td> <td><input type=\"text\" name=\"deptpayslipno1\" id=\"deptpayslipno1\" value='$deptpayslipno' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deptpayslipno\" id=\"deptpayslipno\" value='$deptpayslipno' /></td> </tr>";
				
				// Second Payment
				if ($deptpayslipno_1 <> '') {
					echo"<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label  id=\"PaidSD_1L\"> <span class=\"style4\"> $LineP[216] </span> </label> </td> <td><input type=\"number\" name=\"paidsd1_1\" id=\"paidsd1_1\"  value='$paidsd_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidsd_1\" id=\"paidsd_1\"  value='$paidsd_1' /></td> </tr>";
					echo"<tr> <td title='$LineP[217] . -> .$titlehead. - Line 217'> <label  id=\"PaidDate_1L\"> <span class=\"style4\"> $LineP[217] </span> </label> </td> <td><input type=\"date\" name=\"paiddate1_1\" id=\"paiddate1_1\"  value='$paiddate_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paiddate_1\" id=\"paiddate_1\"  value='$paiddate_1' /></td> </tr>";
					 
					if ($paidbank_1 <> '') {
						$sqldt = "SELECT BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankCode = :paidbank OR ID = :paidbank";
						$stmt = $pdo_notsl->prepare($sqldt);
						$stmt->execute([':paidbank' => $paidbank_1]);

						$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

						if ($rowdt) {
							if ($lang == 'ta') { 
								$bankname_1 = $rowdt['BankNameT'] ?? ''; 
							} else if ($lang == 'en') { 
								$bankname_1 = $rowdt['BankNameE'] ?? ''; 
							} else { 
								$bankname_1 = $rowdt['BankNameS'] ?? ''; 
							}
						} else {
							$bankname_1 = '';
						}
					}
					echo"<tr> <td title='$LineP[218] . -> .$titlehead. - Line 218'> <label  id=\"PaidBank_1L\"> <span class=\"style4\"> $LineP[218] </span> </label> </td> <td><input type=\"text\" name=\"paidbank1_1\" id=\"paidbank1_1\" value='$bankname_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbank_1\" id=\"paidbank_1\" value='$bankname_1' /></td> </tr>";
					
					if ($paidbranch_1 <> '' && $paidbranch_1 <> 'Online' && $paidbranch_1 <> 'Card'  ) {
						$sqldt = "SELECT BranchAll FROM bank_branch_name WHERE BranchCode = :paidbranch";
						$stmt = $pdo_notsl->prepare($sqldt);
						$stmt->execute([':paidbranch' => $paidbranch_1]);
						
						$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);
						$branchname_1 = $rowdt['BranchAll'] ?? '';
					}
					else if ( $paidbranch_1 == 'Online' ) {
						$branchname_1 = $paidbranch_1." Payment";
					}
					else if ( $paidbranch_1 == 'Card' ) {
						$branchname_1 = $paidbranch_1." Payment";
					}
					else {
						$branchname_1 = "";
					}
					echo"<tr> <td title='$LineP[219] . -> .$titlehead. - Line 219'> <label  id=\"PaidBranch_1L\"> <span class=\"style4\"> $LineP[219] </span> </label> </td> <td><input type=\"text\" name=\"paidbranch1_1\" id=\"paidbranch1_1\" value='$branchname_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbranch_1\" id=\"paidbranch_1\" value='$branchname_1' /></td> </tr>";
					
					echo"<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label  id=\"DeptSlipNo_1L\"> <span class=\"style4\"> $LineP[242] </span> </label> </td> <td><input type=\"text\" name=\"deptpayslipno1_1\" id=\"deptpayslipno1_1\" value='$deptpayslipno_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deptpayslipno_1\" id=\"deptpayslipno_1\" value='$deptpayslipno_1' /></td> </tr>";
				}
				
				// Third Payment
				if ($deptpayslipno_2 <> '') {
					echo"<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label  id=\"PaidSD_2L\"> <span class=\"style4\"> $LineP[216] </span> </label> </td> <td><input type=\"number\" name=\"paidsd1_2\" id=\"paidsd1_2\"  value='$paidsd_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidsd_2\" id=\"paidsd_2\"  value='$paidsd_2' /></td> </tr>";
					echo"<tr> <td title='$LineP[217] . -> .$titlehead. - Line 217'> <label  id=\"PaidDate_2L\"> <span class=\"style4\"> $LineP[217] </span> </label> </td> <td><input type=\"date\" name=\"paiddate1_2\" id=\"paiddate1_2\"  value='$paiddate_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paiddate_2\" id=\"paiddate_2\"  value='$paiddate_2' /></td> </tr>";
					 
					if ($paidbank_2 <> '') {
						$sqldt = "SELECT BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankCode = :paidbank OR ID = :paidbank";
						$stmt = $pdo_notsl->prepare($sqldt);
						$stmt->execute([':paidbank' => $paidbank_2]);

						$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

						if ($rowdt) {
							if ($lang == 'ta') { 
								$bankname_2 = $rowdt['BankNameT'] ?? ''; 
							} else if ($lang == 'en') { 
								$bankname_2 = $rowdt['BankNameE'] ?? ''; 
							} else { 
								$bankname_2 = $rowdt['BankNameS'] ?? ''; 
							}
						} else {
							$bankname_2 = '';
						}
					}
					echo"<tr> <td title='$LineP[218] . -> .$titlehead. - Line 218'> <label  id=\"PaidBank_2L\"> <span class=\"style4\"> $LineP[218] </span> </label> </td> <td><input type=\"text\" name=\"paidbank1_2\" id=\"paidbank1_2\" value='$bankname_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbank_2\" id=\"paidbank_2\" value='$bankname_2' /></td> </tr>";
					
					if ($paidbranch_2 <> '' && $paidbranch_2 <> 'Online' && $paidbranch_2 <> 'Card'  ) {
						$sqldt = "SELECT BranchAll FROM bank_branch_name WHERE BranchCode = :paidbranch";
						$stmt = $pdo_notsl->prepare($sqldt);
						$stmt->execute([':paidbranch' => $paidbranch_2]);
						
						$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);
						$branchname_2 = $rowdt['BranchAll'] ?? '';
					}
					else if ( $paidbranch_2 == 'Online' ) {
						$branchname_2 = $paidbranch_2." Payment";
					}
					else if ( $paidbranch_2 == 'Card' ) {
						$branchname_2 = $paidbranch_2." Payment";
					}
					else {
						$branchname_2 = "";
					}
					echo"<tr> <td title='$LineP[219] . -> .$titlehead. - Line 219'> <label  id=\"PaidBranch_2L\"> <span class=\"style4\"> $LineP[219] </span> </label> </td> <td><input type=\"text\" name=\"paidbranch1_2\" id=\"paidbranch1_2\" value='$branchname_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbranch_2\" id=\"paidbranch_2\" value='$branchname_2' /></td> </tr>";
					
					echo"<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label  id=\"DeptSlipNo_2L\"> <span class=\"style4\"> $LineP[242] </span> </label> </td> <td><input type=\"text\" name=\"deptpayslipno1_2\" id=\"deptpayslipno1_2\" value='$deptpayslipno_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deptpayslipno_2\" id=\"deptpayslipno_2\" value='$deptpayslipno_2' /></td> </tr>";
				}
				
				// Forth Payment
				if ($deptpayslipno_3 <> '') {
					echo"<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label  id=\"PaidSD_3L\"> <span class=\"style4\"> $LineP[216] </span> </label> </td> <td><input type=\"number\" name=\"paidsd1_3\" id=\"paidsd1_3\"  value='$paidsd_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidsd_3\" id=\"paidsd_3\"  value='$paidsd_3' /></td> </tr>";
					echo"<tr> <td title='$LineP[217] . -> .$titlehead. - Line 217'> <label  id=\"PaidDate_3L\"> <span class=\"style4\"> $LineP[217] </span> </label> </td> <td><input type=\"date\" name=\"paiddate1_3\" id=\"paiddate1_3\"  value='$paiddate_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paiddate_3\" id=\"paiddate_3\"  value='$paiddate_3' /></td> </tr>";
					 
					if ($paidbank_3 <> '') {
						$sqldt = "SELECT BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankCode = :paidbank OR ID = :paidbank";
						$stmt = $pdo_notsl->prepare($sqldt);
						$stmt->execute([':paidbank' => $paidbank_3]);

						$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

						if ($rowdt) {
							if ($lang == 'ta') { 
								$bankname_3 = $rowdt['BankNameT'] ?? ''; 
							} else if ($lang == 'en') { 
								$bankname_3 = $rowdt['BankNameE'] ?? ''; 
							} else { 
								$bankname_3 = $rowdt['BankNameS'] ?? ''; 
							}
						} else {
							$bankname_3 = '';
						}
					}
					echo"<tr> <td title='$LineP[218] . -> .$titlehead. - Line 218'> <label  id=\"PaidBank_3L\"> <span class=\"style4\"> $LineP[218] </span> </label> </td> <td><input type=\"text\" name=\"paidbank1_3\" id=\"paidbank1_3\" value='$bankname_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbank_3\" id=\"paidbank_3\" value='$bankname_3' /></td> </tr>";
					
					if ($paidbranch_3 <> '' && $paidbranch_3 <> 'Online' && $paidbranch_3 <> 'Card') {
						$sqldt = "SELECT BranchAll FROM bank_branch_name WHERE BranchCode = :paidbranch";
						$stmt = $pdo_notsl->prepare($sqldt);
						$stmt->execute([':paidbranch' => $paidbranch_3]);
						
						$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);
						$branchname_3 = $rowdt['BranchAll'] ?? '';
					}
					else if ( $paidbranch_3 == 'Online' ) {
						$branchname_3 = $paidbranch_3." Payment";
					}
					else if ( $paidbranch_3 == 'Card' ) {
						$branchname_3 = $paidbranch_3." Payment";
					}
					else {
						$branchname_3 = "";
					}
					echo"<tr> <td title='$LineP[219] . -> .$titlehead. - Line 219'> <label  id=\"PaidBranch_3L\"> <span class=\"style4\"> $LineP[219] </span> </label> </td> <td><input type=\"text\" name=\"paidbranch1_3\" id=\"paidbranch1_3\" value='$branchname_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbranch_3\" id=\"paidbranch_3\" value='$branchname_3' /></td> </tr>";
					
					echo"<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label  id=\"DeptSlipNo_3L\"> <span class=\"style4\"> $LineP[242] </span> </label> </td> <td><input type=\"text\" name=\"deptpayslipno1_3\" id=\"deptpayslipno1_3\" value='$deptpayslipno_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deptpayslipno_3\" id=\"deptpayslipno_3\" value='$deptpayslipno_3' /></td> </tr>";
				}
				
				echo "</table>";
				
				echo "</br> <table style='width: 100% ';>";
				echo"<tr> <td colspan ='2' title='$LineP[220] . -> .$titlehead. - Line 220'> <label  id=\"LandRegRemarks1L\"> <span class=\"style4M\"> $LineP[220] </span> </label> </td>  </tr>";
				echo"<tr> <td style='width: 20% '; title='$LineP[221] . -> .$titlehead. - Line 221'> <label  id=\"LandRegRemarks1L\"> <span class=\"style4\"> $LineP[221] </span> </label> </td> <td style='width: 65% ';><input type=\"text\" name=\"landregremarks1\" id=\"landregremarks1\" value=''  STYLE = \"font-size: 18px; width: 97%;\" /> </td> </tr>";
				echo"<tr> <td title='$LineP[222] . -> .$titlehead. - Line 222'> <label  id=\"LandRegRemarks2L\"> <span class=\"style4\"> $LineP[222] </span> </label> </td> <td><input type=\"text\" name=\"landregremarks2\" id=\"landregremarks2\" value='' onkeyup = \"CheckDataPreReg(this.value,'landregremarks2')\" STYLE = \"font-size: 18px; width: 97%;\" /> </td> </tr>";
				echo"<tr> <td title='$LineP[223] . -> .$titlehead. - Line 223'> <label  id=\"LandRegRemarks3L\"> <span class=\"style4\"> $LineP[223] </span> </label> </td> <td><input type=\"text\" name=\"landregremarks3\" id=\"landregremarks3\" value='' onkeyup = \"CheckDataPreReg(this.value,'landregremarks3')\" STYLE = \"font-size: 18px; width: 97%;\" /> </td> </tr>";
				
				if ( $sd > ($paidsd + $paidsd_1 + $paidsd_2 + $paidsd_3) && $paidsd <> 0) { 
					if ( $noday > 14) {
						echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Underpaid and Late Payment'> </td> </tr>"; }
					else {
						echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Underpaid'> </td> </tr>"; }
				}
				else if ( $paidsd == 0) { 
					echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Nopaid'> </td> </tr>";
				}
				
				else if ( $noday > 14 && $paidsd <> 0 ) { 
					echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Late Payment'> </td> </tr>";
				}
				else {
					echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='All Correct'> </td> </tr>";
				}
				
				echo "<tr> <td> </td> <td> </td> <td>";
				echo "<form action='/Online/Tracker/Insert/Close_01.php' method='post' name='Land_Reg_Checked1'>";
				echo "<input type='submit' value='Close'> </td> </tr>";
				echo "</form>";
			   
				
				echo "</table>";	
				
			}
		}
			
curl_close($ch);
		

    } else {
        // දත්ත හමු නොවූයේ නම් Handling කිරීම (Optional)
        echo "No matching PC record found.";
    }
}


else {				







	if (((substr($bcserial,0,4)== $payslipprepix) || (substr($bcserial,0,4)== $payslipprepixop) ) ){
	   
		$PaySlipYear = substr($bcserial, 4, 2);
		
		// Start Print Slip //////
		$tableName = "Pay_Slip_20" . preg_replace('/[^0-9]/', '', $PaySlipYear);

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
			$llga      = $row['LGA'] ?? '';
			$village   = $row['Village'] ?? '';
			$landname  = $row['LandName'] ?? '';
			$landsizea = $row['LandSizeA'] ?? '';
			$landsizer = $row['LandSizeR'] ?? '';
			$landsizep = $row['LandSizeP'] ?? '';
			$landsizeh = $row['LandSizeH'] ?? '';
			$landsizeo = $row['LandSizeO'] ?? '';
			$landsizeu = $row['LandSizeU'] ?? '';
			$landdet   = $row['LandDet'] ?? '';
			
			$deedtype = $row['DeedType'] ?? '';
			$deedno   = $row['DeedNo'] ?? '';
			$deeddate = $row['DeedDate'] ?? '';
			$notno    = $row['NotaryCode'] ?? '';
			$landval  = $row['LandValue'] ?? 0;
			$sd       = $row['StampDuty'] ?? 0;
			
			$deptpayslipno = $row['PaySlipNo_Dept'] ?? '';
			
			$paidsd     = $row['PaidSD'] ?? 0;
			$paiddate   = $row['PaidDate'] ?? '';
			$paidbank   = $row['PaidBank'] ?? '';
			$paidbranch = $row['PaidBranch'] ?? '';
			
			$deptpayslipno_1 = ''; $paidsd_1 = 0; 
			$deptpayslipno_2 = ''; $paidsd_2 = 0; 
			$deptpayslipno_3 = ''; $paidsd_3 = 0;
						
			
			if ((float)$sd > (float)$paidsd) { 
			
				$sqlpay = "SELECT * FROM payment WHERE PaySlipSerialNo = :bcserial AND PaySlipNo <> :deptpayslipno";
				$stmtpay = $pdo_department->prepare($sqlpay);
				$stmtpay->execute([
					':bcserial'      => $bcserial,
					':deptpayslipno' => $deptpayslipno
				]);
				
				$rowpay = $stmtpay->fetch(PDO::FETCH_ASSOC);
				
				if ($rowpay) {
					$paiddate_1      = $rowpay['BankDate'] ?? '';
					$deptpayslipno_1 = $rowpay['PaySlipNo'] ?? '';
					$paidsd_1        = $rowpay['SAAmount'] ?? 0;
					$paidbank_1      = $rowpay['Bank'] ?? '';
					$paidbranch_1    = $rowpay['Branch'] ?? '';
				}
			}
			
			if ((float)$sd > ((float)$paidsd + (float)$paidsd_1)) { 
				$sqlpay_2 = "SELECT * FROM payment WHERE PaySlipSerialNo = :bcserial AND PaySlipNo <> :deptpayslipno AND PaySlipNo <> :deptpayslipno_1";
				$stmtpay_2 = $pdo_department->prepare($sqlpay_2);
				$stmtpay_2->execute([
					':bcserial'        => $bcserial,
					':deptpayslipno'   => $deptpayslipno,
					':deptpayslipno_1' => $deptpayslipno_1
				]);
				
				$rowpay_2 = $stmtpay_2->fetch(PDO::FETCH_ASSOC);
				
				if ($rowpay_2) {
					$paiddate_2      = $rowpay_2['BankDate'] ?? '';
					$deptpayslipno_2 = $rowpay_2['PaySlipNo'] ?? '';
					$paidsd_2        = $rowpay_2['SAAmount'] ?? 0;
					$paidbank_2      = $rowpay_2['Bank'] ?? '';
					$paidbranch_2    = $rowpay_2['Branch'] ?? '';
				}
			}
			
			if ((float)$sd > ((float)$paidsd + (float)$paidsd_1 + (float)$paidsd_2)) { 
				$sqlpay_3 = "SELECT * FROM payment WHERE PaySlipSerialNo = :bcserial AND PaySlipNo <> :deptpayslipno AND PaySlipNo <> :deptpayslipno_1 AND PaySlipNo <> :deptpayslipno_2";
				$stmtpay_3 = $pdo_department->prepare($sqlpay_3);
				$stmtpay_3->execute([
					':bcserial'        => $bcserial,
					':deptpayslipno'   => $deptpayslipno,
					':deptpayslipno_1' => $deptpayslipno_1,
					':deptpayslipno_2' => $deptpayslipno_2
				]);
				
				$rowpay_3 = $stmtpay_3->fetch(PDO::FETCH_ASSOC);
				
				if ($rowpay_3) {
					$paiddate_3      = $rowpay_3['BankDate'] ?? '';
					$deptpayslipno_3 = $rowpay_3['PaySlipNo'] ?? '';
					$paidsd_3        = $rowpay_3['SAAmount'] ?? 0;
					$paidbank_3      = $rowpay_3['Bank'] ?? '';
					$paidbranch_3    = $rowpay_3['Branch'] ?? '';
				}
			}
			
			if ($notno <> '') {
				$sqlnot = "SELECT NotaryNameE, NotaryNameS, NotaryNameT FROM Notary_Details WHERE NotaryCode = :notno";
				$stmtnot = $pdo_notsl->prepare($sqlnot);
				$stmtnot->execute([':notno' => $notno]);

				$rownot = $stmtnot->fetch(PDO::FETCH_ASSOC);

				$notna = '';
				if ($rownot) {
					if ($lang == 'ta') {
						$notna = $rownot['NotaryNameT'] ?: ($rownot['NotaryNameE'] ?: $rownot['NotaryNameS']);
					} else if ($lang == 'en') {
						$notna = $rownot['NotaryNameE'] ?: ($rownot['NotaryNameS'] ?: $rownot['NotaryNameT']);
					} else {
						$notna = $rownot['NotaryNameS'] ?: ($rownot['NotaryNameE'] ?: $rownot['NotaryNameT']);
					}
				}        
			}
			

			// Check Firs Copy Recived to Land Reg		
			include_once ROOT_PATH_NOT . "DBPath/Conn_LandReg.php";

			$sql_1st_copy = "SELECT LandReg, AddLoger, AddDate, AddTime FROM Land_Reg WHERE PaySlip_SerialNo = :bcserial";
			$stmt_1st_copy = $pdo_landreg->prepare($sql_1st_copy);
			$stmt_1st_copy->execute([':bcserial' => $bcserial]);
			$row_1st_copy = $stmt_1st_copy->fetch(PDO::FETCH_ASSOC);

			if ($row_1st_copy) {
				$landreg_1st_copy = $row_1st_copy['LandReg'] ?? '';
				$addloger_1st_copy = $row_1st_copy['AddLoger'] ?? '';
				$adddate_1st_copy  = $row_1st_copy['AddDate'] ?? '';
				$addtime_1st_copy  = $row_1st_copy['AddTime'] ?? '';
				
				$landregna = '';

				if (!empty($landreg_1st_copy)) {
					$sql_LandReg = "SELECT LandRegE, LandRegS, LandRegT FROM Land_Reg WHERE LandRegNo = :landreg OR LandReg_No = :landreg";
					$stmt_LandReg = $pdo_notsl->prepare($sql_LandReg);
					$stmt_LandReg->execute([':landreg' => $landreg_1st_copy]);
					$row_LandReg = $stmt_LandReg->fetch(PDO::FETCH_ASSOC);

					if ($row_LandReg) {
						$landE = $row_LandReg['LandRegE'] ?? '';
						$landS = $row_LandReg['LandRegS'] ?? '';
						$landT = $row_LandReg['LandRegT'] ?? '';

						if ($lang === 'en') {
							$landregna = !empty($landE) ? $landE : (!empty($landS) ? $landS : $landT);
						} elseif ($lang === 'ta') {
							$landregna = !empty($landT) ? $landT : (!empty($landE) ? $landE : $landS);
						} else {
							$landregna = !empty($landS) ? $landS : (!empty($landE) ? $landE : $landT);
						}
					}
				}

				echo "<table style='width: 100%;'>";
				echo "<tr><td colspan='2' title='$LineP[239] . -> .$titlehead. - Line 239'><label id=\"1stCopyL\"><span class=\"style4\">" . htmlspecialchars($LineP[239] ?? '', ENT_QUOTES, 'UTF-8') . "</span></label></td></tr>";
				echo "<tr><td style='width: 20%;' title='$LineP[240] . -> .$titlehead. - Line 240'><label id=\"1stCopyLandRegL\"><span class=\"style4\">" . htmlspecialchars($LineP[240] ?? '', ENT_QUOTES, 'UTF-8') . "</span></label></td><td style='width: 80%;'><label id=\"1stCopyLandReg1L\"><span class=\"style4\">" . htmlspecialchars($landregna, ENT_QUOTES, 'UTF-8') . "</span></label></td></tr>";
				echo "<tr><td style='width: 20%;' title='$LineP[241] . -> .$titlehead. - Line 241'><label id=\"1stCopyCheckedL\"><span class=\"style4\">" . htmlspecialchars($LineP[241] ?? '', ENT_QUOTES, 'UTF-8') . "</span></label></td><td style='width: 80%;'><label id=\"1stCopyChecked1L\"><span class=\"style4\">" . htmlspecialchars($addloger_1st_copy, ENT_QUOTES, 'UTF-8') . " (" . htmlspecialchars($adddate_1st_copy, ENT_QUOTES, 'UTF-8') . " @ " . htmlspecialchars($addtime_1st_copy, ENT_QUOTES, 'UTF-8') . ")</span></label></td></tr>";
				echo "</table>";
			}


			$noday=0;
			$date1 = strtotime("$deeddate");
			$date2 = strtotime("$paiddate");
			$diff = ($date2 - $date1);
				
			$noday = floor($diff /86400);
			
			 if ( $sd > ($paidsd + $paidsd_1 + $paidsd_2 + $paidsd_3)) { 
				$sddiff = $sd - ($paidsd + $paidsd_1 + $paidsd_2 + $paidsd_3);
				echo "<div  id='RedLine' class ='containerGreen'>"; 
				echo "<table style='width: 100% ';>";
				echo "<tr><td style='width: 20% '; title='$LineP[227] . -> .$titlehead. - Line 227'> <label id=\"DDateL\"> <span class=\"style3\">$LineP[227] </span> </label></td> <td style='width: 65% ';> <label id=\"DDateDL\"> <span class=\"style3\">$sd </span> </label> </td> </tr>";
				echo "<tr><td style='width: 20% '; title='$LineP[228] . -> .$titlehead. - Line 228'> <label id=\"PDateL\"> <span class=\"style3\">$LineP[228] </span> </label></td> <td style='width: 65% ';> <label id=\"PDateDL\"> <span class=\"style3\">$paidsd </span> </label> </td> </tr>";
				echo "<tr><td style='width: 20% '; title='$LineP[229] . -> .$titlehead. - Line 229'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[229] </span> </label></td> <td style='width: 65% ';> <label id=\"LDateDL\"> <span class=\"style3\">$sddiff  </span> </label> </td> </tr>";
				echo "<tr><td colspan ='2'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[231] </span> </label></td> </tr>";
				echo "</table> </br>";
			}
			else if ( $paidsd == 0) { 
				echo "<div  id='RedLine' class ='containerGreen'>";
				$sddiff = $sd - $paidsd;
				echo "<table style='width: 100% ';>";
				echo "<tr><td style='width: 20% '; title='$LineP[227] . -> .$titlehead. - Line 227'> <label id=\"DDateL\"> <span class=\"style3\">$LineP[227] </span> </label></td> <td style='width: 65% ';> <label id=\"DDateDL\"> <span class=\"style3\">$sd </span> </label> </td> </tr>";
				echo "<tr><td style='width: 20% '; title='$LineP[228] . -> .$titlehead. - Line 228'> <label id=\"PDateL\"> <span class=\"style3\">$LineP[228] </span> </label></td> <td style='width: 65% ';> <label id=\"PDateDL\"> <span class=\"style3\">$paidsd </span> </label> </td> </tr>";
				echo "<tr><td style='width: 20% '; title='$LineP[229] . -> .$titlehead. - Line 229'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[229] </span> </label></td> <td style='width: 65% ';> <label id=\"LDateDL\"> <span class=\"style3\">$sddiff  </span> </label> </td> </tr>";
				echo "<tr><td colspan ='2'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[231] </span> </label></td> </tr>";
				echo "</table> </br>";
			}
			else if ( $noday >= 14) { 
				echo "<div  id='YellowLine' class ='containerGreen'>";
				echo "<table style='width: 100% ';>";
				echo "<tr><td style='width: 20% '; title='$LineP[224] . -> .$titlehead. - Line 224'> <label id=\"DDateL\"> <span class=\"style3\">$LineP[224] </span> </label></td> <td style='width: 65% ';> <label id=\"DDateDL\"> <span class=\"style3\">$deeddate </span> </label> </td> </tr>";
				echo "<tr><td style='width: 20% '; title='$LineP[225] . -> .$titlehead. - Line 225'> <label id=\"PDateL\"> <span class=\"style3\">$LineP[225] </span> </label></td> <td style='width: 65% ';> <label id=\"PDateDL\"> <span class=\"style3\">$paiddate </span> </label> </td> </tr>";
				echo "<tr><td style='width: 20% '; title='$LineP[226] . -> .$titlehead. - Line 226'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[226] </span> </label></td> <td style='width: 65% ';> <label id=\"LDateDL\"> <span class=\"style3\">$noday days </span> </label> </td> </tr>";
				echo "<tr><td colspan ='2'> <label id=\"LDateL\"> <span class=\"style3\">$LineP[231] </span> </label></td> </tr>";
				echo "</table> </br>";
			}
			else { echo "<div  id='GreenLine' class ='containerGreen'>";}


			echo "<table style='width: 100% ';><tr>";
			echo "<td style='width: 20% '; title='$LineP[200] . -> .$titlehead. - Line 200'> <label id=\"DeedNotL\"> <span class=\"style4\">$LineP[200] </span> </label></td> <td style='width: 65% ';> <input type=\"text\" name=\"nota\" id=\"nota\" value = '$notna' STYLE = \"font-size: 18px; width: 97%;\" disabled /> <input type=\"hidden\" name=\"not\" id=\"not\" value = '$notna' /> </td> </tr>";
			echo "<tr><td title='$LineP[201] . -> .$titlehead. - Line 201'><label id=\"DeedNoL\"> <span class=\"style4\">$LineP[201] </span> </label></td>";
			echo "<td> <input type=\"number\" name=\"deednoa\" id=\"deednoa\" value = '$deedno' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deedno\" id=\"deedno\" value = '$deedno' /> </td></tr> ";
			echo "<tr><td title='$LineP[202] . -> .$titlehead. - Line 202'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[202] </span> </label></td>";
			echo "<td> <input type=\"date\" name=\"deeddatea\" id=\"deeddatea\" value = '$deeddate' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deeddate\" id=\"deeddate\" value = '$deeddate' /> </td></tr> ";
			
			// Deed Type /////////////////
			echo"<tr> <td title='$LineP[203] . -> .$titlehead. - Line 203'> <label  id=\"DeedTypeL\"> <span class=\"style4\"> $LineP[203] </span> </label> </td>";
			echo "<td > <select name=\"deedtype1\" id=\"deedtype1\" onClick=\"showDeedTypetoDeedType(this.value)\" STYLE = \"color: $LineS[100]; font-size: 18px; width: 97%;\" disabled >";
				
		   $sql = "SELECT Code, NatureE, NatureS, NatureT FROM deed_type ORDER BY (Code = :deedtype) DESC, NatureE ASC";
			$stmt = $pdo_notsl->prepare($sql);
			$stmt->execute([':deedtype' => $deedtype]);

			while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
				$dtcode = htmlspecialchars($row['Code'], ENT_QUOTES, 'UTF-8');
				$dtnae  = htmlspecialchars($row['NatureE'] ?? '', ENT_QUOTES, 'UTF-8');
				$dtnas  = htmlspecialchars($row['NatureS'] ?? '', ENT_QUOTES, 'UTF-8');
				$dtnat  = htmlspecialchars($row['NatureT'] ?? '', ENT_QUOTES, 'UTF-8');
				
				$selected = ($row['Code'] == $deedtype) ? ' selected' : '';
				
				echo "<option value='{$dtcode}'{$selected}>{$dtnae} {$dtnas} {$dtnat}</option>";
			}
			echo "</select>";
			echo "<input type=\"hidden\" name=\"deedtype\" id=\"deedtype\"  value='$deedtype' /> </td>";
			
			echo "<td> <label  id=\"deedtypeRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"deedtypeR\" value=\"W1\" onclick=\"showDeedTypeE()\" > X <input type=\"radio\" name=\"deedtypeR\" value=\"C1\" onclick=\"showDeedTypeD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
			// Consideration
			echo "<tr> <td title='$LineP[204] . -> .$titlehead. - Line 204'> <label  id=\"LandValueL\"> <span class=\"style4\"> $LineP[204] </span> </label> </td>";
			echo "<td><input type=\"number\" step='0.01'name=\"landvalue1\" id=\"landvalue1\" maxlength=\"15\" value='$landval' onKeyup=\"showLandValuetoLandValue(this.value)\" STYLE = \"font-size: 18px;  width: 97%;\" disabled/> <input type=\"hidden\" name=\"landvalue\" id=\"landvalue\"  value='$landval' /></td>";
			echo "<td> <label  id=\"landvalueRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"landvalueR\" value=\"W1\" onclick=\"showLandValueE()\" > X <input type=\"radio\" name=\"landvalueR\" value=\"C1\" onclick=\"showLandValueD()\" CHECKED >&#x2713;  </span> </label></td> </tr>";
			 // Stamp Duty
			echo "<tr> <td title='$LineP[205] . -> .$titlehead. - Line 205'> <label  id=\"SDL\"> <span class=\"style4\"> $LineP[205] </span> </label> </td>";
			echo "<td><input type=\"number\" step='1' name=\"sd1\" id=\"sd1\" maxlength=\"15\" value='$sd' onKeyup=\"showSDtoSD(this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"sd\" id=\"sd\"  value='$sd' /></td>";
			echo "<td> <label  id=\"sdRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"sdR\" value=\"W1\" onclick=\"showSDE()\" > X <input type=\"radio\" name=\"sdR\" value=\"C1\" onclick=\"showSDD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
			
			// 1stParty
			echo "<tr> <td colspan = '2' title='$LineP[206] . -> .$titlehead. - Line 206'> <label  id=\"GtorNICL\"> <span class=\"style4M\"> $LineP[206] </span> </label> </td> </tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gtornic1\" id=\"gtornic1\" maxlength=\"20\" value='$gtornic' onkeyup = \"CheckDataPreReg(this.value,'gtornic1'), showGtortoGtor(this.value, gtorname1.value, gtoradd11.value, gtoradd21.value, gtoradd31.value )\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtornic\" id=\"gtornic\"  value='$gtornic' /></td>";
			echo "<td> <label  id=\"gtornicRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"gtornicR\" value=\"W1\" onclick=\"showGtorE()\" > X <input type=\"radio\" name=\"gtornicR\" value=\"C1\" onclick=\"showGtorD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gtorname1\" id=\"gtorname1\" maxlength=\"250\" value='$gtorname' onkeyup = \"CheckDataPreReg(this.value,'gtorname1'), showGtortoGtor(gtornic.value, this.value, gtoradd11.value, gtoradd21.value, gtoradd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtorname\" id=\"gtorname\"  value='$gtorname' /></td> </tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gtoradd11\" id=\"gtoradd11\" maxlength=\"250\" value='$gtoradd1' onkeyup = \"CheckDataPreReg(this.value,'gtoradd11'), showGtortoGtor(gtornic.value, gtorname1.value, this.value, gtoradd21.value, gtoradd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtoradd1\" id=\"gtoradd1\"  value='$gtoradd1' /></td></tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gtoradd21\" id=\"gtoradd21\" maxlength=\"250\" value='$gtoradd2' onkeyup = \"CheckDataPreReg(this.value,'gtoradd21'), showGtortoGtor(gtornic.value, gtorname1.value, gtoradd11.value, this.value, gtoradd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtoradd2\" id=\"gtoradd2\"  value='$gtoradd2' /></td></tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gtoradd31\" id=\"gtoradd31\" maxlength=\"250\" value='$gtoradd3' onkeyup = \"CheckDataPreReg(this.value,'gtoradd31'), showGtortoGtor(gtornic.value, gtorname1.value, gtoradd11.value, gtoradd21.value, this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gtoradd3\" id=\"gtoradd3\"  value='$gtoradd3' /></td> </tr>";
					
			// 2nd Party
			echo "<tr> <td colspan ='2' title='$LineP[207] . -> .$titlehead. - Line 207'> <label  id=\"GteeNICL\"> <span class=\"style4M\"> $LineP[207] </span> </label> </td> </tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gteenic1\" id=\"gteenic1\" maxlength=\"20\" value='$gteenic' onkeyup = \"CheckDataPreReg(this.value,'gteenic1'), showGteeCtoGtee(this.value, gteename1.value, gteeadd11.value, gteeadd21.value, gteeadd31.value )\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteenic\" id=\"gteenic\"  value='$gteenic' /></td>";
			echo "<td> <label  id=\"gteenicRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"gteenicR\" value=\"W1\" onclick=\"showGteeE()\" > X <input type=\"radio\" name=\"gteenicR\" value=\"C1\" onclick=\"showGteeD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gteename1\" id=\"gteename1\" maxlength=\"250\" value='$gteename' onkeyup = \"CheckDataPreReg(this.value,'gteename1'), showGteetoGtee(gteenic.value, this.value, gteeadd11.value, gteeadd21.value, gteeadd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteename\" id=\"gteename\"  value='$gteename' /></td> </tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gteeadd11\" id=\"gteeadd11\" maxlength=\"250\" value='$gteeadd1' onkeyup = \"CheckDataPreReg(this.value,'gteeadd11'), showGteetoGtee(gteenic.value, gteename1.value, this.value, gteeadd21.value, gteeadd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteeadd1\" id=\"gteeadd1\"  value='$gteeadd1' /></td></tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gteeadd21\" id=\"gteeadd21\" maxlength=\"250\" value='$gteeadd2' onkeyup = \"CheckDataPreReg(this.value,'gteeadd21'), showGteetoGtee(gteenic.value, gteename1.value, gteeadd11.value, this.value, gteeadd31.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteeadd2\" id=\"gteeadd2\"  value='$gteeadd2' /></td></tr>";
			echo "<tr> <td> </td> <td><input type=\"text\" name=\"gteeadd31\" id=\"gteeadd31\" maxlength=\"250\" value='$gteeadd3' onkeyup = \"CheckDataPreReg(this.value,'gteeadd31'), showGteetoGtee(gteenic.value, gteename1.value, gteeadd11.value, gteeadd21.value, this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"gteeadd3\" id=\"gteeadd3\"  value='$gteeadd3' /></td> </tr>";
			   // Land Situated
			 echo "<tr> <td colspan ='2' title='$LineP[208] . -> .$titlehead. - Line 208'> <label  id=\"LandL\"> <span class=\"style4M\"> $LineP[208] </span> </label> </td> </tr>";
			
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

			// Dist
			echo"<tr> <td title='$LineP[209] . -> .$titlehead. - Line 209'> <label  id=\"DistL\"> <span class=\"style4\"> $LineP[209] </span> </label> </td>  <td > <select name=\"dist1\" id=\"dist1\" onClick=\"showLandtoLand(this.value, lga.value, gsdiv.value, village.value, landname.value )\" STYLE = \" font-size: 18px; width: 97%;\" disabled >";
			echo "<option value ='".$distno."'>".$distname."</option>";
			
			$sql2 = "SELECT DistNo, DistName, DistNameE FROM GS_Div WHERE DistNo <> :distno AND DistNo <> '' AND PC = :pcno GROUP BY DistName, DistNo, DistNameE ORDER BY DistNameE";
			$stmt2 = $pdo_notsl->prepare($sql2);
			$stmt2->execute([
				':distno' => $distno,
				':pcno'   => $pcno
			]);

			while ($row2 = $stmt2->fetch(PDO::FETCH_ASSOC)) {
				
				$dist_no   = htmlspecialchars($row2['DistNo'] ?? '', ENT_QUOTES, 'UTF-8');
				$dist_name = htmlspecialchars($row2['DistName'] ?? '', ENT_QUOTES, 'UTF-8');

				echo "<option value='{$dist_no}'>{$dist_name}</option>";
			}
			echo "</select>";
			echo "<input type=\"hidden\" name=\"dist\" id=\"dist\"  value='$dist' /> </td>";
			echo"<td> <label  id=\"distRL\"> <span class=\"style4\"> <input type=\"radio\" name=\"distR\" value=\"W1\" onclick=\"showLandE()\" > X <input type=\"radio\" name=\"distR\" value=\"C1\" onclick=\"showLandD()\" CHECKED >&#x2713; </span> </label></td> </tr>";
			 
			 // LGA
			echo"<tr> <td title='$LineP[210] . -> .$titlehead. - Line 210'> <label  id=\"LGAL\"> <span class=\"style4\"> $LineP[210] </span> </label> </td>  <td > <select name=\"lga1\" id=\"lga1\" onClick=\"showLandtoLand(dist.value, this.value, gsdiv.value, village.value, landname.value )\" STYLE = \" font-size: 18px; width: 97%;\" disabled >";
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
			echo "<input type ='hidden' name = 'lga' id ='lga' value =\"$lgano\" /> </td> </tr>";
			
			//echo $sql2."-".$lgano; exit;
			 // GS Div
			echo"<tr> <td title='$LineP[211] . -> .$titlehead. - Line 211'> <label  id=\"GSDivL\"> <span class=\"style4\"> $LineP[211] </span> </label> </td>  <td > <select name=\"gsdiv1\" id=\"gsdiv1\" onClick=\"showLandtoLand(dist.value, lga.value, this.value, village.value, landname.value )\" STYLE = \" font-size: 18px; width: 97%;\" disabled >";
			echo "<option value ='".$gscode."'>".$gsname."</option>";
			
			$sql2 = "SELECT GSCode, GSDivNoName FROM GS_Div WHERE GSCode <> :gscode AND PC = :pcno ORDER BY GSDivNameE";
			$stmt2 = $pdo_notsl->prepare($sql2);
			$stmt2->execute([
				':gscode' => $gscode,
				':pcno'   => $pcno
			]);

			while ($row2 = $stmt2->fetch(PDO::FETCH_ASSOC)) {
				$gs_no   = $row2['GSCode'] ?? '';
				$gs_name = $row2['GSDivNoName'] ?? '';

				if (!empty($gs_no) && !empty($gs_name)) {
					$gs_no_safe   = htmlspecialchars($gs_no, ENT_QUOTES, 'UTF-8');
					$gs_name_safe = htmlspecialchars($gs_name, ENT_QUOTES, 'UTF-8');
					
					echo "<option value='{$gs_no_safe}'>{$gs_name_safe}</option>";
				}
			}
			echo "</select>";
			echo"<input type=\"hidden\" name=\"gsdiv\" id=\"gsdiv\"  value='$gscode' /> </td> </tr>";
			
			// Village
			
			echo"<tr> <td title='$LineP[212] . -> .$titlehead. - Line 212'> <label  id=\"VillageL\"> <span class=\"style4\"> $LineP[212] </span> </label> </td> <td><input type=\"text\" name=\"village1\" id=\"village1\" maxlength=\"250\" value='$village' onkeyup = \"CheckDataPreReg(this.value,'village1'), showLandtoLand(dist.value, lga.value, gsdiv.value, this.value, landname.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"village\" id=\"village\"  value='$village' /></td> </tr>";
			// Land Name
			echo"<tr> <td title='$LineP[213] . -> .$titlehead. - Line 213'> <label  id=\"LandNameL\"> <span class=\"style4\"> $LineP[213] </span> </label> </td> <td><input type=\"text\" name=\"landname1\" id=\"landname1\" maxlength=\"250\" value='$landname' onkeyup = \"CheckDataPreReg(this.value,'landname1'), onKeyup=\"showLandtoLand(dist.value, lga.value, gsdiv.value, village.value, this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"landname\" id=\"landname\"  value='$landname' /></td> </tr>";
			 
			// Land Extent
			$landsize ='';
			if ($landsizea > 0 || $landsizer >0 || $landsizep >0) {
				$landsize = $LineP[68]."".$landsizea." ". $LineP[69]."".$landsizer." ". $LineP[70]."".$landsizep." ".$landdet; }
			if ($landsizeh >0) {
				$landsize = $LineP[71]."".$landsizeh." ".$landdet; }
			if ($landsizeo >0) {
				$sqldt = "SELECT No, UnitE, UnitS, UnitT FROM unit WHERE No = :landsizeu";
				$stmt = $pdo_notsl->prepare($sqldt);
				$stmt->execute([':landsizeu' => $landsizeu]);

				$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

				if ($rowdt) {
					if ($lang == 'ta') { 
						$landsizeunit = $rowdt['UnitT'] ?? ''; 
					} else if ($lang == 'en') { 
						$landsizeunit = $rowdt['UnitE'] ?? ''; 
					} else { 
						$landsizeunit = $rowdt['UnitS'] ?? ''; 
					}
				} else {
					$landsizeunit = '';
				}
			
				$landsize = $landsizeunit." ".$landsizeo." ".$landdet; }
			echo"<tr> <td title='$LineP[214] . -> .$titlehead. - Line 214'> <label  id=\"LandSizeL\"> <span class=\"style4\"> $LineP[214] </span> </label> </td> <td><input type=\"text\" name=\"landsize1\" id=\"landsize1\" maxlength=\"250\" value='$landsize' onkeyup = \"CheckDataPreReg(this.value,'landsize1')\" onKeyup=\"showLandtoLand(dist.value, lga.value, gsdiv.value, village.value, this.value)\" STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"landsize\" id=\"landsize\"  value='$landsize' /></td> </tr>";
			 // Payment Details//////////////////
			echo"<tr> <td colspan ='2'> </td> </tr>";
			echo"<tr> <td colspan ='2' title='$LineP[215] . -> .$titlehead. - Line 215'> <label  id=\"PaymentDetailsL\"> <span class=\"style4M\"> $LineP[215] </span> </label> </td> </tr>";
			
			echo"<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label  id=\"PaidSDL\"> <span class=\"style4\"> $LineP[216] </span> </label> </td> <td><input type=\"number\" name=\"paidsd1\" id=\"paidsd1\"  value='$paidsd' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidsd\" id=\"paidsd\"  value='$paidsd' /></td> </tr>";
			echo"<tr> <td title='$LineP[217] . -> .$titlehead. - Line 217'> <label  id=\"PaidDateL\"> <span class=\"style4\"> $LineP[217] </span> </label> </td> <td><input type=\"date\" name=\"paiddate1\" id=\"paiddate1\"  value='$paiddate' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paiddate\" id=\"paiddate\"  value='$paiddate' /></td> </tr>";
			 
			if ($paidbank <> '') {
				$sqldt = "SELECT BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankCode = :paidbank OR ID = :paidbank";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':paidbank' => $paidbank]);

					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

					if ($rowdt) {
						if ($lang == 'ta') { 
							$bankname = $rowdt['BankNameT'] ?? ''; 
						} else if ($lang == 'en') { 
							$bankname = $rowdt['BankNameE'] ?? ''; 
						} else { 
							$bankname = $rowdt['BankNameS'] ?? ''; 
						}
					} else {
						$bankname = '';
					}
			}
			echo"<tr> <td title='$LineP[218] . -> .$titlehead. - Line 218'> <label  id=\"PaidBankL\"> <span class=\"style4\"> $LineP[218] </span> </label> </td> <td><input type=\"text\" name=\"paidbank1\" id=\"paidbank1\" value='$bankname' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbank\" id=\"paidbank\" value='$bankname' /></td> </tr>";
			
			if ($paidbranch <> '' && $paidbranch <> 'Online' && $paidbranch <> 'Card'  ) {
				 $sqldt = "SELECT BranchAll FROM bank_branch_name WHERE BranchCode = :paidbranch";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':paidbranch' => $paidbranch]);
					
					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);
					$branchname = $rowdt['BranchAll'] ?? '';
			}
			else if ( $paidbranch == 'Online' ) {
				$branchname = $paidbranch." Payment";
			}
			else if ( $paidbranch == 'Card' ) {
				$branchname = $paidbranch." Payment";
			}
			else {
				$branchname = "";
			}
			echo"<tr> <td title='$LineP[219] . -> .$titlehead. - Line 219'> <label  id=\"PaidBranchL\"> <span class=\"style4\"> $LineP[219] </span> </label> </td> <td><input type=\"text\" name=\"paidbranch1\" id=\"paidbranch1\" value='$branchname' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbranch\" id=\"paidbranch\" value='$branchname' /></td> </tr>";
			
			echo"<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label  id=\"DeptSlipNoL\"> <span class=\"style4\"> $LineP[242] </span> </label> </td> <td><input type=\"text\" name=\"deptpayslipno1\" id=\"deptpayslipno1\" value='$deptpayslipno' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deptpayslipno\" id=\"deptpayslipno\" value='$deptpayslipno' /></td> </tr>";
			
			// Second Payment
			if ($deptpayslipno_1 <> '') {
				echo"<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label  id=\"PaidSD_1L\"> <span class=\"style4\"> $LineP[216] </span> </label> </td> <td><input type=\"number\" name=\"paidsd1_1\" id=\"paidsd1_1\"  value='$paidsd_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidsd_1\" id=\"paidsd_1\"  value='$paidsd_1' /></td> </tr>";
				echo"<tr> <td title='$LineP[217] . -> .$titlehead. - Line 217'> <label  id=\"PaidDate_1L\"> <span class=\"style4\"> $LineP[217] </span> </label> </td> <td><input type=\"date\" name=\"paiddate1_1\" id=\"paiddate1_1\"  value='$paiddate_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paiddate_1\" id=\"paiddate_1\"  value='$paiddate_1' /></td> </tr>";
				 
				if ($paidbank_1 <> '') {
					$sqldt = "SELECT BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankCode = :paidbank OR ID = :paidbank";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':paidbank' => $paidbank_1]);

					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

					if ($rowdt) {
						if ($lang == 'ta') { 
							$bankname_1 = $rowdt['BankNameT'] ?? ''; 
						} else if ($lang == 'en') { 
							$bankname_1 = $rowdt['BankNameE'] ?? ''; 
						} else { 
							$bankname_1 = $rowdt['BankNameS'] ?? ''; 
						}
					} else {
						$bankname_1 = '';
					}
				}
				echo"<tr> <td title='$LineP[218] . -> .$titlehead. - Line 218'> <label  id=\"PaidBank_1L\"> <span class=\"style4\"> $LineP[218] </span> </label> </td> <td><input type=\"text\" name=\"paidbank1_1\" id=\"paidbank1_1\" value='$bankname_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbank_1\" id=\"paidbank_1\" value='$bankname_1' /></td> </tr>";
				
				if ($paidbranch_1 <> '' && $paidbranch_1 <> 'Online' && $paidbranch_1 <> 'Card'  ) {
					$sqldt = "SELECT BranchAll FROM bank_branch_name WHERE BranchCode = :paidbranch";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':paidbranch' => $paidbranch_1]);
					
					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);
					$branchname_1 = $rowdt['BranchAll'] ?? '';
				}
				else if ( $paidbranch_1 == 'Online' ) {
					$branchname_1 = $paidbranch_1." Payment";
				}
				else if ( $paidbranch_1 == 'Card' ) {
					$branchname_1 = $paidbranch_1." Payment";
				}
				else {
					$branchname_1 = "";
				}
				echo"<tr> <td title='$LineP[219] . -> .$titlehead. - Line 219'> <label  id=\"PaidBranch_1L\"> <span class=\"style4\"> $LineP[219] </span> </label> </td> <td><input type=\"text\" name=\"paidbranch1_1\" id=\"paidbranch1_1\" value='$branchname_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbranch_1\" id=\"paidbranch_1\" value='$branchname_1' /></td> </tr>";
				
				echo"<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label  id=\"DeptSlipNo_1L\"> <span class=\"style4\"> $LineP[242] </span> </label> </td> <td><input type=\"text\" name=\"deptpayslipno1_1\" id=\"deptpayslipno1_1\" value='$deptpayslipno_1' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deptpayslipno_1\" id=\"deptpayslipno_1\" value='$deptpayslipno_1' /></td> </tr>";
			}
			
			// Third Payment
			if ($deptpayslipno_2 <> '') {
				echo"<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label  id=\"PaidSD_2L\"> <span class=\"style4\"> $LineP[216] </span> </label> </td> <td><input type=\"number\" name=\"paidsd1_2\" id=\"paidsd1_2\"  value='$paidsd_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidsd_2\" id=\"paidsd_2\"  value='$paidsd_2' /></td> </tr>";
				echo"<tr> <td title='$LineP[217] . -> .$titlehead. - Line 217'> <label  id=\"PaidDate_2L\"> <span class=\"style4\"> $LineP[217] </span> </label> </td> <td><input type=\"date\" name=\"paiddate1_2\" id=\"paiddate1_2\"  value='$paiddate_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paiddate_2\" id=\"paiddate_2\"  value='$paiddate_2' /></td> </tr>";
				 
				if ($paidbank_2 <> '') {
					$sqldt = "SELECT BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankCode = :paidbank OR ID = :paidbank";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':paidbank' => $paidbank_2]);

					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

					if ($rowdt) {
						if ($lang == 'ta') { 
							$bankname_2 = $rowdt['BankNameT'] ?? ''; 
						} else if ($lang == 'en') { 
							$bankname_2 = $rowdt['BankNameE'] ?? ''; 
						} else { 
							$bankname_2 = $rowdt['BankNameS'] ?? ''; 
						}
					} else {
						$bankname_2 = '';
					}
				}
				echo"<tr> <td title='$LineP[218] . -> .$titlehead. - Line 218'> <label  id=\"PaidBank_2L\"> <span class=\"style4\"> $LineP[218] </span> </label> </td> <td><input type=\"text\" name=\"paidbank1_2\" id=\"paidbank1_2\" value='$bankname_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbank_2\" id=\"paidbank_2\" value='$bankname_2' /></td> </tr>";
				
				if ($paidbranch_2 <> '' && $paidbranch_2 <> 'Online' && $paidbranch_2 <> 'Card'  ) {
					$sqldt = "SELECT BranchAll FROM bank_branch_name WHERE BranchCode = :paidbranch";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':paidbranch' => $paidbranch_2]);
					
					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);
					$branchname_2 = $rowdt['BranchAll'] ?? '';
				}
				else if ( $paidbranch_2 == 'Online' ) {
					$branchname_2 = $paidbranch_2." Payment";
				}
				else if ( $paidbranch_2 == 'Card' ) {
					$branchname_2 = $paidbranch_2." Payment";
				}
				else {
					$branchname_2 = "";
				}
				echo"<tr> <td title='$LineP[219] . -> .$titlehead. - Line 219'> <label  id=\"PaidBranch_2L\"> <span class=\"style4\"> $LineP[219] </span> </label> </td> <td><input type=\"text\" name=\"paidbranch1_2\" id=\"paidbranch1_2\" value='$branchname_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbranch_2\" id=\"paidbranch_2\" value='$branchname_2' /></td> </tr>";
				
				echo"<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label  id=\"DeptSlipNo_2L\"> <span class=\"style4\"> $LineP[242] </span> </label> </td> <td><input type=\"text\" name=\"deptpayslipno1_2\" id=\"deptpayslipno1_2\" value='$deptpayslipno_2' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deptpayslipno_2\" id=\"deptpayslipno_2\" value='$deptpayslipno_2' /></td> </tr>";
			}
			
			// Forth Payment
			if ($deptpayslipno_3 <> '') {
				echo"<tr> <td title='$LineP[216] . -> .$titlehead. - Line 216'> <label  id=\"PaidSD_3L\"> <span class=\"style4\"> $LineP[216] </span> </label> </td> <td><input type=\"number\" name=\"paidsd1_3\" id=\"paidsd1_3\"  value='$paidsd_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidsd_3\" id=\"paidsd_3\"  value='$paidsd_3' /></td> </tr>";
				echo"<tr> <td title='$LineP[217] . -> .$titlehead. - Line 217'> <label  id=\"PaidDate_3L\"> <span class=\"style4\"> $LineP[217] </span> </label> </td> <td><input type=\"date\" name=\"paiddate1_3\" id=\"paiddate1_3\"  value='$paiddate_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paiddate_3\" id=\"paiddate_3\"  value='$paiddate_3' /></td> </tr>";
				 
				if ($paidbank_3 <> '') {
					$sqldt = "SELECT BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankCode = :paidbank OR ID = :paidbank";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':paidbank' => $paidbank_3]);

					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);

					if ($rowdt) {
						if ($lang == 'ta') { 
							$bankname_3 = $rowdt['BankNameT'] ?? ''; 
						} else if ($lang == 'en') { 
							$bankname_3 = $rowdt['BankNameE'] ?? ''; 
						} else { 
							$bankname_3 = $rowdt['BankNameS'] ?? ''; 
						}
					} else {
						$bankname_3 = '';
					}
				}
				echo"<tr> <td title='$LineP[218] . -> .$titlehead. - Line 218'> <label  id=\"PaidBank_3L\"> <span class=\"style4\"> $LineP[218] </span> </label> </td> <td><input type=\"text\" name=\"paidbank1_3\" id=\"paidbank1_3\" value='$bankname_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbank_3\" id=\"paidbank_3\" value='$bankname_3' /></td> </tr>";
				
				if ($paidbranch_3 <> '' && $paidbranch_3 <> 'Online' && $paidbranch_3 <> 'Card') {
					$sqldt = "SELECT BranchAll FROM bank_branch_name WHERE BranchCode = :paidbranch";
					$stmt = $pdo_notsl->prepare($sqldt);
					$stmt->execute([':paidbranch' => $paidbranch_3]);
					
					$rowdt = $stmt->fetch(PDO::FETCH_ASSOC);
					$branchname_3 = $rowdt['BranchAll'] ?? '';
				}
				else if ( $paidbranch_3 == 'Online' ) {
					$branchname_3 = $paidbranch_3." Payment";
				}
				else if ( $paidbranch_3 == 'Card' ) {
					$branchname_3 = $paidbranch_3." Payment";
				}
				else {
					$branchname_3 = "";
				}
				echo"<tr> <td title='$LineP[219] . -> .$titlehead. - Line 219'> <label  id=\"PaidBranch_3L\"> <span class=\"style4\"> $LineP[219] </span> </label> </td> <td><input type=\"text\" name=\"paidbranch1_3\" id=\"paidbranch1_3\" value='$branchname_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"paidbranch_3\" id=\"paidbranch_3\" value='$branchname_3' /></td> </tr>";
				
				echo"<tr> <td title='$LineP[242] . -> .$titlehead. - Line 242'> <label  id=\"DeptSlipNo_3L\"> <span class=\"style4\"> $LineP[242] </span> </label> </td> <td><input type=\"text\" name=\"deptpayslipno1_3\" id=\"deptpayslipno1_3\" value='$deptpayslipno_3' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"deptpayslipno_3\" id=\"deptpayslipno_3\" value='$deptpayslipno_3' /></td> </tr>";
			}
			
			echo "</table>";
			
			
			echo "</br> <table style='width: 100% ';>";
			echo"<tr> <td colspan ='2' title='$LineP[220] . -> .$titlehead. - Line 220'> <label  id=\"LandRegRemarks1L\"> <span class=\"style4M\"> $LineP[220] </span> </label> </td>  </tr>";
			echo"<tr> <td style='width: 20% '; title='$LineP[221] . -> .$titlehead. - Line 221'> <label  id=\"LandRegRemarks1L\"> <span class=\"style4\"> $LineP[221] </span> </label> </td> <td style='width: 65% ';><input type=\"text\" name=\"landregremarks1\" id=\"landregremarks1\" value=''  STYLE = \"font-size: 18px; width: 97%;\" /> </td> </tr>";
			echo"<tr> <td title='$LineP[222] . -> .$titlehead. - Line 222'> <label  id=\"LandRegRemarks2L\"> <span class=\"style4\"> $LineP[222] </span> </label> </td> <td><input type=\"text\" name=\"landregremarks2\" id=\"landregremarks2\" value='' onkeyup = \"CheckDataPreReg(this.value,'landregremarks2')\" STYLE = \"font-size: 18px; width: 97%;\" /> </td> </tr>";
			echo"<tr> <td title='$LineP[223] . -> .$titlehead. - Line 223'> <label  id=\"LandRegRemarks3L\"> <span class=\"style4\"> $LineP[223] </span> </label> </td> <td><input type=\"text\" name=\"landregremarks3\" id=\"landregremarks3\" value='' onkeyup = \"CheckDataPreReg(this.value,'landregremarks3')\" STYLE = \"font-size: 18px; width: 97%;\" /> </td> </tr>";
			
			if ( $sd > ($paidsd + $paidsd_1 + $paidsd_2 + $paidsd_3) && $paidsd <> 0) { 
				if ( $noday > 14) {
					echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Underpaid and Late Payment'> </td> </tr>"; }
				else {
					echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Underpaid'> </td> </tr>"; }
			}
			else if ( $paidsd == 0) { 
				echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Nopaid'> </td> </tr>";
			}
			
			else if ( $noday > 14 && $paidsd <> 0 ) { 
				echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Late Payment'> </td> </tr>";
			}
			else {
				echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='All Correct'> </td> </tr>";
			}
			
			echo "<tr> <td> </td> <td> </td> <td>";
			echo "<form action='/Online/Tracker/Insert/Close_01.php' method='post' name='Land_Reg_Checked1'>";
			echo "<input type='submit' value='Close'> </td> </tr>";
			echo "</form>";
		   
			
			echo "</table>";
				
			include_once ROOT_PATH_NOT . "DBPath/Conn_LandReg.php";
			
			$sqlEditLandReg = "INSERT INTO Land_Reg_Only_Type 
				(PaySlip_SerialNo, PaySlipSYear, PaySlipSType, PaySlipSSerial, LandReg, AddLoger, AddDate, AddTime) 
				VALUES (:bcserial, :bcserialyear, :bcserialtype, :bcserialserial, :Llandreg, :offuser, :nowday, :nowtime)";  

			$stmt = $pdo_landreg->prepare($sqlEditLandReg);
			$stmt->execute([
				':bcserial'       => $bcserial,
				':bcserialyear'   => $bcserialyear,
				':bcserialtype'   => $bcserialtype,
				':bcserialserial' => $bcserialserial,
				':Llandreg'       => $offoffno,
				':offuser'           => $offuser,
				':nowday'         => $nowday,
				':nowtime'        => $nowtime
			]);

			$pdo_landreg = null;
			
			echo "<div>";
		}
		else {
			
			include_once ROOT_PATH_NOT . "DBPath/Conn_LandReg.php";
			$sqlEditLandReg = "INSERT INTO Land_Reg_Only_Type 
				(PaySlip_SerialNo, PaySlipSYear, PaySlipSType, PaySlipSSerial, LandReg, AddLoger, AddDate, AddTime) 
				VALUES (:bcserial, :bcserialyear, :bcserialtype, :bcserialserial, :Llandreg, :offuser, :nowday, :nowtime)";  

			$stmt = $pdo_landreg->prepare($sqlEditLandReg);
			$stmt->execute([
				':bcserial'       => $bcserial,
				':bcserialyear'   => $bcserialyear,
				':bcserialtype'   => $bcserialtype,
				':bcserialserial' => $bcserialserial,
				':Llandreg'       => $offoffno,
				':offuser'           => $offuser,
				':nowday'         => $nowday,
				':nowtime'        => $nowtime
			]);

			$pdo_landreg = null;
			
			echo "Pl. Check Bank Certificate No/ Serial No";    }
	}
}

?>