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
        
    if(isset($_GET["landregno"])) {$landregno = test_input($_GET["landregno"]); }
    $landregno = preg_replace('/\s/', '',$landregno);

    if ($landregno == '00') { echo "Pl. Insert Correct Land_Reg"; exit;}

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
    $titlehead = "Setting - Comman - Land_Reg Details";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH FROM Land_Reg_Dept_Prog ORDER BY No";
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
        echo "0 results - Land Reg";
    }
    
    
	if ($landregno =='AA' ) {

		echo "<table style='width: 100% ';>";			
			
			echo "<tr><td title='$LineP[6] . -> .$titlehead. - Line 6'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[6] </span> </label></td>";        
			echo"<td>";

				echo "<select name='province' id='province' style='font-size: 18px; width: 95%;'>"; 
				
    			echo "<option value='00'>" . htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8') . "</option>";
			
				$sqlpc = "SELECT PC, PCName, PCNameS, PCNameE, PCNameT 
						FROM GS_Div 
						WHERE ((PCName <> '' OR PCNameS <> '' OR PCNameE <> '' OR PCNameT <> '' )  )
						GROUP BY PC, PCName, PCNameS, PCNameE, PCNameT 
						ORDER BY PC";

				$stmtpc = $pdo_notsl->prepare($sqlpc);
				$stmtpc->execute();

				while ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
					$pcnoA = $rowpc['PC'];
					$pcnameA = $rowpc['PCName'];					

					if (!empty($pcnameA)) {
						echo "<option value='" . htmlspecialchars($pcnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($pcnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[7] . -> .$titlehead. - Line 7'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[7] </span> </label></td>";        
			echo"<td>";

				echo "<select name='dist' id='dist' style='font-size: 18px; width: 95%;'>"; 
				
    			echo "<option value='00'>" . htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8') . "</option>";
			
				$sqldist = "SELECT DistNo, DistName, DistNameS, DistNameE, DistNameT 
						FROM GS_Div 
						WHERE ((DistName <> '' OR DistNameS <> '' OR DistNameE <> '' OR DistNameT <> '' ) )
						GROUP BY DistNo, DistName, DistNameS, DistNameE, DistNameT 
						ORDER BY DistNo";

				$stmtdist = $pdo_notsl->prepare($sqldist);
				$stmtdist->execute();

				while ($rowdist = $stmtdist->fetch(PDO::FETCH_ASSOC)) {
					$distnoA = $rowdist['DistNo'];
					$distnameA = $rowdist['DistName'];					

					if (!empty($distnameA)) {
						echo "<option value='" . htmlspecialchars($distnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($distnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			
			
			echo "<tr><td title='$LineP[8] . -> .$titlehead. - Line 8'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[8] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"landregno\" id=\"landregno\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineS[9] . -> .$titlehead. - Line 9'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[9] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregnames\" id=\"landregnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineT[9] . -> .$titlehead. - Line 9'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[9] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregnamet\" id=\"landregnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineE[9] . -> .$titlehead. - Line 9'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[9] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregnamee\" id=\"landregnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
					
			echo "<tr><td title='$LineS[10] . -> .$titlehead. - Line 10'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[10] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd1s\" id=\"landregadd1s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd2s\" id=\"landregadd2s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd3s\" id=\"landregadd3s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
							
			echo "<tr><td title='$LineT[10] . -> .$titlehead. - Line 10'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[10] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd1t\" id=\"landregadd1t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd2t\" id=\"landregadd2t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd3t\" id=\"landregadd3t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
							
			echo "<tr><td title='$LineE[10] . -> .$titlehead. - Line 10'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[10] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd1s\" id=\"landregadd1e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd2s\" id=\"landregadd2e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd3s\" id=\"landregadd3e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineP[11] . -> .$titlehead. - Line 11'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[11] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"landregtelno\" id=\"landregtelno\" value = '' STYLE = \"font-size: 18px; width: 97%;\" />  </td></tr> ";
			
			echo "<tr><td title='$LineP[12] . -> .$titlehead. - Line 12'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[12] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"landregemail\" id=\"landregemail\" value = '' STYLE = \"font-size: 18px; width: 97%;\" />  </td></tr> ";
			
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Save'> </td> </tr>";
		echo "</table>";
	}
	else {
    
		$sqlds = "SELECT * FROM Land_Reg WHERE LandRegNo = :landregno";
		$stmtds = $pdo_notsl->prepare($sqlds);
		$stmtds->execute([':landregno' => $landregno]);

		$rowds = $stmtds->fetch(PDO::FETCH_ASSOC);

		if ($rowds) {
			$landregprovinceno  = $rowds['LandReg_PC'] ?? '';
			$landregdistno  = $rowds['LandReg_Dist'] ?? '';
			$landregno  = $rowds['LandRegNo'] ?? '';
			$landreg_no  = $rowds['LandReg_No'] ?? '';
			$landregname  = $rowds['LandRegName'] ?? '';	
			$landregnames  = $rowds['LandRegS'] ?? '';
			$landregnamet  = $rowds['LandRegT'] ?? '';
			$landregnamee  = $rowds['LandRegE'] ?? '';
				
			$landregadd1s  = $rowds['LandRegAdd1S'] ?? '';
			$landregadd1t  = $rowds['LandRegAdd1T'] ?? '';
			$landregadd1e  = $rowds['LandRegAdd1E'] ?? '';
			$landregadd2s  = $rowds['LandRegAdd2S'] ?? '';
			$landregadd2t  = $rowds['LandRegAdd2T'] ?? '';
			$landregadd2e  = $rowds['LandRegAdd2E'] ?? '';
			$landregadd3s  = $rowds['LandRegAdd3S'] ?? '';
			$landregadd3t  = $rowds['LandRegAdd3T'] ?? '';
			$landregadd3e  = $rowds['LandRegAdd3E'] ?? '';
				
			$landregtelno  = $rowds['LandRegTelNo'] ?? '';
			$landregemail  = $rowds['LandRegEmail'] ?? '';
		}
		
		// Get Province and dist
		$sqllandgs = "SELECT * FROM GS_Div WHERE PC = :landprovince AND DistNo = :landdistno";
		$stmtlandgs = $pdo_notsl->prepare($sqllandgs);
		$stmtlandgs->execute([':landprovince' => $landregprovinceno, ':landdistno' => $landregdistno,]);

		$rowlandgs = $stmtlandgs->fetch(PDO::FETCH_ASSOC);

		if ($rowds) {
			$landprovinceno  = $rowlandgs['PC'] ?? '';
			$landprovincename = $rowlandgs['PCName'] ?? '';
			$landdistno  = $rowlandgs['DistNo'] ?? '';
			$landdistname  = $rowlandgs['DistName'] ?? '';
		}
		

		echo "<table style='width: 100% ';>";			
			
			echo "<tr><td title='$LineP[6] . -> .$titlehead. - Line 6'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[6] </span> </label></td>";        
			echo"<td>";

				echo "<select name='province' id='province' style='font-size: 18px; width: 95%;'>"; 
				
					echo "<option value='" . htmlspecialchars($landprovinceno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($landprovincename, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqlpc = "SELECT PC, PCName, PCNameS, PCNameE, PCNameT 
						FROM GS_Div 
						WHERE ((PCName <> '' OR PCNameS <> '' OR PCNameE <> '' OR PCNameT <> '' ) )
						GROUP BY PC, PCName, PCNameS, PCNameE, PCNameT 
						ORDER BY PC";
				
				$stmtpc = $pdo_notsl->prepare($sqlpc);
				$stmtpc->execute();

				while ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
					$pcnoA = $rowpc['PC'];
					$pcnameA = $rowpc['PCName'];					

					if (!empty($pcnameA)) {
						echo "<option value='" . htmlspecialchars($pcnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($pcnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[7] . -> .$titlehead. - Line 7'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[7] </span> </label></td>";        
			echo"<td>";

				echo "<select name='dist' id='dist' style='font-size: 18px; width: 95%;'>"; 
				
					echo "<option value='" . htmlspecialchars($landdistno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($landdistname, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqldist = "SELECT DistNo, DistName, DistNameS, DistNameE, DistNameT 
						FROM GS_Div 
						WHERE ((DistName <> '' OR DistNameS <> '' OR DistNameE <> '' OR DistNameT <> '' ) )
						GROUP BY DistNo, DistName, DistNameS, DistNameE, DistNameT 
						ORDER BY DistNo";

				
				$stmtdist = $pdo_notsl->prepare($sqldist);
				$stmtdist->execute();

				while ($rowdist = $stmtdist->fetch(PDO::FETCH_ASSOC)) {
					$distnoA = $rowdist['DistNo'];
					$distnameA = $rowdist['DistName'];
					

					if (!empty($distnameA)) {
						echo "<option value='" . htmlspecialchars($distnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($distnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[8] . -> .$titlehead. - Line 8'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[8] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"landregno\" id=\"landregno\" value = '$landreg_no' STYLE = \"font-size: 18px; width: 97%;\" /> <input type=\"hidden\" name=\"landregnoa\" id=\"landregnoa\" value = '$landregno' /> </td></tr> ";
						
			echo "<tr><td title='$LineS[9] . -> .$titlehead. - Line 9'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[9] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregnames\" id=\"landregnames\" value = '$landregnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineT[9] . -> .$titlehead. - Line 9'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[9] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregnamet\" id=\"landregnamet\" value = '$landregnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td title='$LineE[9] . -> .$titlehead. - Line 9'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[9] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregnamee\" id=\"landregnamee\" value = '$landregnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
								
			echo "<tr><td title='$LineS[10] . -> .$titlehead. - Line 10'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[10] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd1s\" id=\"landregadd1s\" value = '$landregadd1s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd2s\" id=\"landregadd2s\" value = '$landregadd2s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd3s\" id=\"landregadd3s\" value = '$landregadd3s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
							
			echo "<tr><td title='$LineT[10] . -> .$titlehead. - Line 10'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[10] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd1t\" id=\"landregadd1t\" value = '$landregadd1t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd2t\" id=\"landregadd2t\" value = '$landregadd2t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd3t\" id=\"landregadd3t\" value = '$landregadd3t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
							
			echo "<tr><td title='$LineE[10] . -> .$titlehead. - Line 10'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[10] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd1s\" id=\"landregadd1e\" value = '$landregadd1e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd2s\" id=\"landregadd2e\" value = '$landregadd2e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"landregadd3s\" id=\"landregadd3e\" value = '$landregadd3e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineP[11] . -> .$titlehead. - Line 11'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[11] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"landregtelno\" id=\"landregtelno\" value = '$landregtelno' STYLE = \"font-size: 18px; width: 97%;\" />  </td></tr> ";
			
			echo "<tr><td title='$LineP[12] . -> .$titlehead. - Line 12'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[12] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"landregemail\" id=\"landregemail\" value = '$landregemail' STYLE = \"font-size: 18px; width: 97%;\" />  </td></tr> ";
			
				
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Replace'> </td> </tr>";
		echo "</table>";
	} 


?>