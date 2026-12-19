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
        
    if(isset($_GET["unitno"])) {$unitno = test_input($_GET["unitno"]); }
    $unitno = preg_replace('/\s/', '',$unitno);

    if ($unitno == '00') { echo "Pl. Insert Correct Unit"; exit;}

    // File No then Search Charge No /////////////////////////
            
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $_SESSION['totime'] = $nowtime;
    $_SESSION['today'] = $nowday;

    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."" ;
    $add_time="".date("H:i:s")."" ;
    
    // Get Line
    $titlehead = "Setting - Comman - Province Details";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH FROM Unit_And_Other_Dept_Prog ORDER BY No";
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
        echo "0 results - Unit And Other";
    }
    
    
	if ($unitno =='AA' ) {

			echo "<table style='width: 100% ';>";
			echo "<tr><td title='$LineP[5] . -> .$titlehead. - Line 5'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[5] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"unitno\" id=\"unitno\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[6] . -> .$titlehead. - Line 6'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[6] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"unitnames\" id=\"unitnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"unitnamet\" id=\"unitnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"unitnamee\" id=\"unitnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Save'> </td> </tr>";
		echo "</table>";
	}
	else {
    
		$sqlpc = "SELECT * FROM unit WHERE No = :unitno";
		$stmtpc = $pdo_notsl->prepare($sqlpc);
		$stmtpc->execute([':unitno' => $unitno]);

		$rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC);

		if ($rowpc) {
			$unitno  = $rowpc['No'] ?? '';
			$unitnames  = $rowpc['UnitS'] ?? '';
			$unitnamet  = $rowpc['UnitT'] ?? '';
			$unitnamee  = $rowpc['UnitE'] ?? '';
		}
		

			echo "<table style='width: 100% ';>";
			echo "<tr><td title='$LineP[5] . -> .$titlehead. - Line 5'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[5] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"unitnoa\" id=\"unitnoa\" value = '$unitno' STYLE = \"font-size: 18px; width: 97%;\" disabled/> <input type=\"hidden\" name=\"unitno\" id=\"unitno\" value = '$unitno' /> </td></tr> ";
			
			echo "<tr><td title='$LineP[6] . -> .$titlehead. - Line 6'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[6] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"unitnames\" id=\"unitnames\" value = '$unitnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"unitnamet\" id=\"unitnamet\" value = '$unitnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"unitnamee\" id=\"unitnamee\" value = '$unitnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Replace'> </td> </tr>";
		echo "</table>";
	} 


?>