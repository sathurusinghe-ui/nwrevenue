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
        
    if(isset($_GET["provinceno"])) {$provinceno = test_input($_GET["provinceno"]); }
    $provinceno = preg_replace('/\s/', '',$provinceno);

    if ($provinceno == '00') { echo "Pl. Insert Correct Province"; exit;}

    // File No then Search Charge No /////////////////////////
            
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $_SESSION['totime'] = $nowtime;
    $_SESSION['today'] = $nowday;

    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."" ;
    $add_time="".date("H:i:s")."" ;
    /*
     // Write Page History
    $PSNyear = "20".substr($bcserial,4,2);
    $payslipprepixA = substr($bcserial,0,4);
	
    $target_dir = ROOT_PATH_NOT . "History/PaySlip/" . $PSNyear . "/".$payslipprepixA."/".$bcserial."/";
	
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "history.txt";
    
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Bank Certificate Details Checked 1st Copy: " . ($offuser ?? 'Unknown') . " " . ($offlang ?? '') . 
				" Bank Certificate No : " . ($bcserial ?? 'No Certificate') .
				" by :  - IP: " . ($ipadd ?? 'No IP') . 
				" - CN - " . ($clientna ?? '') . 
				" - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
				" - DT: " . $nowday . " - " . $nowtime;
            
        fwrite($myfile, $txt);
        fclose($myfile);
    }
      */
    
    // Get Line
    $titlehead = "Setting - Comman - Province Details";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH FROM Province_Details_Dept_Prog ORDER BY No";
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
        echo "0 results - Province Details";
    }
    
    
	if ($provinceno =='AA' ) {

			echo "<table style='width: 100% ';>";
			echo "<tr><td title='$LineP[5] . -> .$titlehead. - Line 5'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[5] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"provinceno\" id=\"provinceno\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[6] . -> .$titlehead. - Line 6'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[6] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"provincecode\" id=\"provincecode\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[7] . -> .$titlehead. - Line 7'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[7] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"provincenames\" id=\"provincenames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"provincenamet\" id=\"provincenamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"provincenamee\" id=\"provincenamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
					
			echo "<tr><td title='$LineP[8] . -> .$titlehead. - Line 8'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[8] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"provinceweb\" id=\"provinceweb\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
		
			echo "<tr><td title='$LineP[51] . -> .$titlehead. - Line 51'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[51] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"bankcertprefix\" id=\"bankcertprefix\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
		
			echo "<tr><td title='$LineP[52] . -> .$titlehead. - Line 52'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[52] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"defslipprefix\" id=\"defslipprefix\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
		
			echo "<tr><td title='$LineP[53] . -> .$titlehead. - Line 53'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[53] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"apipath\" id=\"apipath\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
		
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Save'> </td> </tr>";
		echo "</table>";
	}
	else {
    
		$sqlpc = "SELECT * FROM PCName WHERE PCID = :provinceno";
		$stmtpc = $pdo_notsl->prepare($sqlpc);
		$stmtpc->execute([':provinceno' => $provinceno]);

		$rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC);

		if ($rowpc) {
			$provinceno  = $rowpc['PCID'] ?? '';
			$provincecode  = $rowpc['PCCode'] ?? '';
			$provincenames  = $rowpc['PCNameS'] ?? '';
			$provincenamet  = $rowpc['PCNameT'] ?? '';
			$provincenamee  = $rowpc['PCNameE'] ?? '';
			$provinceweb  = $rowpc['PCWebSiteName'] ?? '';
			$apipath  = $rowpc['APIPath'] ?? '';
			$bankcertprefix  = $rowpc['BankCertPrefix'] ?? '';
			$defslipprefix  = $rowpc['DefSlipPrefix'] ?? '';
		}
		

			echo "<table style='width: 100% ';>";
			echo "<tr><td title='$LineP[5] . -> .$titlehead. - Line 5'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[5] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"provincenoa\" id=\"provincenoa\" value = '$provinceno' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"provinceno\" id=\"provinceno\" value = '$provinceno' /> </td></tr> ";
			
			echo "<tr><td title='$LineP[6] . -> .$titlehead. - Line 6'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[6] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"provincecode\" id=\"provincecode\" value = '$provincecode' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[7] . -> .$titlehead. - Line 7'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[7] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"provincenames\" id=\"provincenames\" value = '$provincenames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"provincenamet\" id=\"provincenamet\" value = '$provincenamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"provincenamee\" id=\"provincenamee\" value = '$provincenamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
					
			echo "<tr><td title='$LineP[8] . -> .$titlehead. - Line 8'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[8] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"provinceweb\" id=\"provinceweb\" value = '$provinceweb' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
		
			echo "<tr><td title='$LineP[51] . -> .$titlehead. - Line 51'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[51] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"bankcertprefix\" id=\"bankcertprefix\" value = '$bankcertprefix' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
		
			echo "<tr><td title='$LineP[52] . -> .$titlehead. - Line 52'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[52] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"defslipprefix\" id=\"defslipprefix\" value = '$defslipprefix' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
		
			echo "<tr><td title='$LineP[53] . -> .$titlehead. - Line 53'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[53] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"apipath\" id=\"apipath\" value = '$apipath' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
		
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Replace'> </td> </tr>";
		echo "</table>";
	} 


?>