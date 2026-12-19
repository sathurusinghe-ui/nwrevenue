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
        
    if(isset($_GET["deptno"])) {$deptno = test_input($_GET["deptno"]); }
    $deptno = preg_replace('/\s/', '',$deptno);

    if ($deptno == '00') { echo "Pl. Insert Correct Office"; exit;}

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
    $titlehead = "Setting - Comman - Province And Department Details";
    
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
    
    
	if ($deptno =='AA' ) {

		echo "<table style='width: 100% ';>";			
			
			echo "<tr><td title='$LineP[33] . -> .$titlehead. - Line 33'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[33] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"deptno\" id=\"deptno\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[34] . -> .$titlehead. - Line 34'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[34] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptnames\" id=\"deptnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptnamet\" id=\"deptnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptnamee\" id=\"deptnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineS[35] . -> .$titlehead. - Line 35'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[35] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd1s\" id=\"deptadd1s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";     
			echo"<td> <input type=\"text\" name=\"deptadd2s\" id=\"deptadd2s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>"; 
			echo"<td> <input type=\"text\" name=\"deptadd3s\" id=\"deptadd3s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			    	
			echo "<tr><td title='$LineT[35] . -> .$titlehead. - Line 35'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[35] </span> </label></td>"; 
			echo"<td> <input type=\"text\" name=\"deptadd1t\" id=\"deptadd1t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd2t\" id=\"deptadd2t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";  	      
			echo"<td> <input type=\"text\" name=\"deptadd3t\" id=\"deptadd3t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineE[35] . -> .$titlehead. - Line 35'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[35] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd1e\" id=\"deptadd1e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd2e\" id=\"deptadd2e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd3e\" id=\"deptadd3e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
					
			echo "<tr><td title='$LineP[36] . -> .$titlehead. - Line 36'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[36] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"depttelno1\" id=\"depttelno1\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"depttelno2\" id=\"depttelno2\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"depttelno3\" id=\"depttelno3\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
								
			echo "<tr><td title='$LineP[37] . -> .$titlehead. - Line 37'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[37] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptfaxno\" id=\"deptfaxno\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[38] . -> .$titlehead. - Line 38'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[38] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptsmsno\" id=\"deptsmsno\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[39] . -> .$titlehead. - Line 39'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[39] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptemailadd\" id=\"deptemailadd\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineP[40] . -> .$titlehead. - Line 40'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[40] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptweb\" id=\"deptweb\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[41] . -> .$titlehead. - Line 41'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[41] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadnames\" id=\"deptheadnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadnamet\" id=\"deptheadnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadnamee\" id=\"deptheadnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[42] . -> .$titlehead. - Line 42'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[42] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadposts\" id=\"deptheadposts\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadnamet\" id=\"deptheadnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadposte\" id=\"deptheadposte\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[43] . -> .$titlehead. - Line 43'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[43] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadtelno\" id=\"deptheadtelno\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineP[44] . -> .$titlehead. - Line 44'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[44] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadfaxno\" id=\"deptheadfaxno\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineP[45] . -> .$titlehead. - Line 45'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[45] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheademailadd\" id=\"deptheademailadd\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
										
			echo "<tr><td title='$LineP[46] . -> .$titlehead. - Line 46'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[46] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheadnames\" id=\"offheadnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"offheadnamet\" id=\"offheadnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"offheadnamee\" id=\"offheadnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[47] . -> .$titlehead. - Line 47'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[47] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheadposts\" id=\"offheadposts\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"offheadpostt\" id=\"offheadpostt\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"offheadposte\" id=\"offheadposte\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[48] . -> .$titlehead. - Line 48'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[48] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheadtelno\" id=\"offheadtelno\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineP[49] . -> .$titlehead. - Line 49'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[49] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheadfaxno\" id=\"offheadfaxno\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineP[50] . -> .$titlehead. - Line 50'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[50] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheademailadd\" id=\"offheademailadd\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
										
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Save'> </td> </tr>";
		echo "</table>";
	}
	else {
    
		$sqldept = "SELECT * FROM dep_details WHERE OffNo = :deptno";
		$stmtdept = $pdo_notsl->prepare($sqldept);
		$stmtdept->execute([':deptno' => $deptno]);

		$rowdept = $stmtdept->fetch(PDO::FETCH_ASSOC);

		if ($rowdept) {
			$deptno  = $rowdept['OffNo'] ?? '';	
			$deptnames  = $rowdept['OffNameS'] ?? '';
			$deptnamet  = $rowdept['OffNameT'] ?? '';
			$deptnamee  = $rowdept['OffNameE'] ?? '';
			$deptadd1s  = $rowdept['OffAdd1S'] ?? '';
			$deptadd1t  = $rowdept['OffAdd1T'] ?? '';
			$deptadd1e  = $rowdept['OffAdd1E'] ?? '';
			$deptadd2s  = $rowdept['OffAdd2S'] ?? '';
			$deptadd2t  = $rowdept['OffAdd2T'] ?? '';
			$deptadd2e  = $rowdept['OffAdd2E'] ?? '';
			$deptadd3s  = $rowdept['OffAdd3S'] ?? '';
			$deptadd3t  = $rowdept['OffAdd3T'] ?? '';
			$deptadd3e  = $rowdept['OffAdd3E'] ?? '';
			$depttelno1  = $rowdept['OffTelNo1'] ?? '';
			$depttelno2  = $rowdept['OffTelNo2'] ?? '';
			$depttelno3  = $rowdept['OffTelNo3'] ?? '';
			$deptfaxno  = $rowdept['OffFaxNo'] ?? '';
			$deptsmsno  = $rowdept['OffSMSNo'] ?? '';
			$deptemailadd = $rowdept['OffEmailAdd'] ?? '';
			$deptweb= $rowdept['OffWeb'] ?? '';
			$deptheadnames  = $rowdept['DeptHeadNameS'] ?? '';
			$deptheadnamet  = $rowdept['DeptHeadNameT'] ?? '';
			$deptheadnamee  = $rowdept['DeptHeadNameE'] ?? '';
			$deptheadposts  = $rowdept['DeptHeadPostS'] ?? '';
			$deptheadpostt  = $rowdept['DeptHeadPostT'] ?? '';
			$deptheadposte  = $rowdept['DeptHeadPostE'] ?? '';
			$deptheadtelno  = $rowdept['DeptHeadTelNo'] ?? '';
			$deptheadfaxno  = $rowdept['DeptHeadFaxNo'] ?? '';
			$deptheademailadd  = $rowdept['DeptHeadEmailAdd'] ?? '';
			$offheadnames  = $rowdept['OffHeadNameS'] ?? '';
			$offheadnamet  = $rowdept['OffHeadNameT'] ?? '';
			$offheadnamee  = $rowdept['OffHeadNameE'] ?? '';
			$offheadposts  = $rowdept['OffHeadPostS'] ?? '';
			$offheadpostt  = $rowdept['OffHeadPostT'] ?? '';
			$offheadposte  = $rowdept['OffHeadPostE'] ?? '';
			$offheadtelno  = $rowdept['OffHeadTelNo'] ?? '';
			$offheadfaxno  = $rowdept['OffHeadFaxNo'] ?? '';
			$offheademailadd  = $rowdept['OffHeadEmailAdd'] ?? '';
		}
		

		echo "<table style='width: 100% ';>";					
			
			echo "<tr><td title='$LineP[33] . -> .$titlehead. - Line 33'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[33] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"deptno\" id=\"deptno\" value = '$deptno' STYLE = \"font-size: 18px; width: 97%;\" /> <input type=\"hidden\" name=\"deptnoa\" id=\"deptnoa\" value = '$deptno' /> </td></tr> ";
						
			echo "<tr><td title='$LineP[34] . -> .$titlehead. - Line 34'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[34] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptnames\" id=\"deptnames\" value = '$deptnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptnamet\" id=\"deptnamet\" value = '$deptnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptnamee\" id=\"deptnamee\" value = '$deptnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
					
			echo "<tr><td title='$LineS[35] . -> .$titlehead. - Line 35'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[35] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd1s\" id=\"deptadd1s\" value = '$deptadd1s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";     
			echo"<td> <input type=\"text\" name=\"deptadd2s\" id=\"deptadd2s\" value = '$deptadd2s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>"; 
			echo"<td> <input type=\"text\" name=\"deptadd3s\" id=\"deptadd3s\" value = '$deptadd3s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			    	
			echo "<tr><td title='$LineT[35] . -> .$titlehead. - Line 35'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[35] </span> </label></td>"; 
			echo"<td> <input type=\"text\" name=\"deptadd1t\" id=\"deptadd1t\" value = '$deptadd1t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd2t\" id=\"deptadd2t\" value = '$deptadd2t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";  	      
			echo"<td> <input type=\"text\" name=\"deptadd3t\" id=\"deptadd3t\" value = '$deptadd3t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineE[35] . -> .$titlehead. - Line 35'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[35] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd1e\" id=\"deptadd1e\" value = '$deptadd1e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd2e\" id=\"deptadd2e\" value = '$deptadd2e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptadd3e\" id=\"deptadd3e\" value = '$deptadd3e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
					
			echo "<tr><td title='$LineP[36] . -> .$titlehead. - Line 36'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[36] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"depttelno1\" id=\"depttelno1\" value = '$depttelno1' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"depttelno2\" id=\"depttelno2\" value = '$depttelno2' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"depttelno3\" id=\"depttelno3\" value = '$depttelno3' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
								
			echo "<tr><td title='$LineP[37] . -> .$titlehead. - Line 37'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[37] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptfaxno\" id=\"deptfaxno\" value = '$deptfaxno' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[38] . -> .$titlehead. - Line 38'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[38] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptsmsno\" id=\"deptsmsno\" value = '$deptsmsno' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[39] . -> .$titlehead. - Line 39'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[39] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptemailadd\" id=\"deptemailadd\" value = '$deptemailadd' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineP[40] . -> .$titlehead. - Line 40'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[40] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptweb\" id=\"deptweb\" value = '$deptweb' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[41] . -> .$titlehead. - Line 41'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[41] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadnames\" id=\"deptheadnames\" value = '$deptheadnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadnamet\" id=\"deptheadnamet\" value = '$deptheadnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadnamee\" id=\"deptheadnamee\" value = '$deptheadnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[42] . -> .$titlehead. - Line 42'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[42] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadposts\" id=\"deptheadposts\" value = '$deptheadposts' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadnamet\" id=\"deptheadnamet\" value = '$deptheadpostt' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadposte\" id=\"deptheadposte\" value = '$deptheadposte' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[43] . -> .$titlehead. - Line 43'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[43] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadtelno\" id=\"deptheadtelno\" value = '$deptheadtelno' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineP[44] . -> .$titlehead. - Line 44'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[44] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheadfaxno\" id=\"deptheadfaxno\" value = '$deptheadfaxno' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineP[45] . -> .$titlehead. - Line 45'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[45] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"deptheademailadd\" id=\"deptheademailadd\" value = '$deptheademailadd' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
										
			echo "<tr><td title='$LineP[46] . -> .$titlehead. - Line 46'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[46] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheadnames\" id=\"offheadnames\" value = '$offheadnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"offheadnamet\" id=\"offheadnamet\" value = '$offheadnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"offheadnamee\" id=\"offheadnamee\" value = '$offheadnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[47] . -> .$titlehead. - Line 47'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[47] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheadposts\" id=\"offheadposts\" value = '$offheadposts' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"offheadpostt\" id=\"offheadpostt\" value = '$offheadpostt' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"offheadposte\" id=\"offheadposte\" value = '$offheadposte' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[48] . -> .$titlehead. - Line 48'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[48] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheadtelno\" id=\"offheadtelno\" value = '$offheadtelno' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineP[49] . -> .$titlehead. - Line 49'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[49] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheadfaxno\" id=\"offheadfaxno\" value = '$offheadfaxno' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineP[50] . -> .$titlehead. - Line 50'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[50] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"offheademailadd\" id=\"offheademailadd\" value = '$offheademailadd' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
										
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Replace'> </td> </tr>";
		echo "</table>";
	} 


?>