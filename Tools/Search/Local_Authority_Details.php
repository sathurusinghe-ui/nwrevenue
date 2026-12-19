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
        
    if(isset($_GET["lgano"])) {$lgano = test_input($_GET["lgano"]); }
    $lgano = preg_replace('/\s/', '',$lgano);

    if ($lgano == '00') { echo "Pl. Insert Correct LGA"; exit;}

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
    
    
	if ($lgano =='AA' ) {

		echo "<table style='width: 100% ';>";			
			
			echo "<tr><td title='$LineP[2] . -> .$titlehead. - Line 2'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[2] </span> </label></td>";        
			echo"<td>";

				echo "<select name='province' id='province' style='font-size: 18px; width: 95%;'>"; 
				
    			echo "<option value='00'>" . htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8') . "</option>";
			
				$sqlpc = "SELECT PC, PCName, PCNameS, PCNameE, PCNameT 
						FROM GS_Div 
						WHERE ((PCName <> '' OR PCNameS <> '' OR PCNameE <> '' OR PCNameT <> '' ) && PC = :provinceno )
						GROUP BY PC, PCName, PCNameS, PCNameE, PCNameT 
						ORDER BY PC";

				$stmtpc = $pdo_notsl->prepare($sqlpc);
				$stmtpc->execute([':provinceno' => $provinceno]);

				while ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
					$pcnoA = $rowpc['PC'];
					$pcnameA = $rowpc['PCName'];					

					if (!empty($pcnameA)) {
						echo "<option value='" . htmlspecialchars($pcnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($pcnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[11] . -> .$titlehead. - Line 11'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[11] </span> </label></td>";        
			echo"<td>";

				echo "<select name='dist' id='dist' style='font-size: 18px; width: 95%;'>"; 
				
    			echo "<option value='00'>" . htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8') . "</option>";
			
				$sqldist = "SELECT DistNo, DistName, DistNameS, DistNameE, DistNameT 
						FROM GS_Div 
						WHERE ((DistName <> '' OR DistNameS <> '' OR DistNameE <> '' OR DistNameT <> '' ) && PC = :provinceno )
						GROUP BY DistNo, DistName, DistNameS, DistNameE, DistNameT 
						ORDER BY DistNo";

				$stmtdist = $pdo_notsl->prepare($sqldist);
				$stmtdist->execute([':provinceno' => $provinceno]);

				while ($rowdist = $stmtdist->fetch(PDO::FETCH_ASSOC)) {
					$distnoA = $rowdist['DistNo'];
					$distnameA = $rowdist['DistName'];					

					if (!empty($distnameA)) {
						echo "<option value='" . htmlspecialchars($distnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($distnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			
			
			echo "<tr><td title='$LineP[21] . -> .$titlehead. - Line 21'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[21] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"lgano\" id=\"lgano\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[19] . -> .$titlehead. - Line 19'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[19] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"lganames\" id=\"lganames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"lganamet\" id=\"lganamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"lganamee\" id=\"lganamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Save'> </td> </tr>";
		echo "</table>";
	}
	else {
    
		$sqllga = "SELECT * FROM GS_Div WHERE LGCCode = :lgano OR LGCNo = :lganoa ";
		$stmtlga = $pdo_notsl->prepare($sqllga);
		$stmtlga->execute([':lgano' => $lgano, ':lganoa' => $lgano]);

		$rowlga = $stmtlga->fetch(PDO::FETCH_ASSOC);

		if ($rowlga) {
			$provinceno  = $rowlga['PC'] ?? '';
			$provincename  = $rowlga['PCName'] ?? '';	
			$distno  = $rowlga['DistNo'] ?? '';
			$distname  = $rowlga['DistName'] ?? '';
			$lgacode  = $rowlga['DSDivCode'] ?? '';
			$lgano  = $rowlga['LGCNo'] ?? '';
			$lganame  = $rowlga['LGCName'] ?? '';	
			$lganames  = $rowlga['LGCNameS'] ?? '';
			$lganamet  = $rowlga['LGCNameT'] ?? '';
			$lganamee  = $rowlga['LGCNameE'] ?? '';
		}
		

		echo "<table style='width: 100% ';>";			
			
			echo "<tr><td title='$LineP[2] . -> .$titlehead. - Line 2'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[2] </span> </label></td>";        
			echo"<td>";

				echo "<select name='province' id='province' style='font-size: 18px; width: 95%;'>"; 
				
					echo "<option value='" . htmlspecialchars($provinceno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($provincename, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqlpc = "SELECT PC, PCName, PCNameS, PCNameE, PCNameT 
						FROM GS_Div 
						WHERE ((PCName <> '' OR PCNameS <> '' OR PCNameE <> '' OR PCNameT <> '' ) && PC =:provinceno)
						GROUP BY PC, PCName, PCNameS, PCNameE, PCNameT 
						ORDER BY PC";
				
				$stmtpc = $pdo_notsl->prepare($sqlpc);
				$stmtpc->execute([':provinceno' => $provinceno]);

				while ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
					$pcnoA = $rowpc['PC'];
					$pcnameA = $rowpc['PCName'];					

					if (!empty($pcnameA)) {
						echo "<option value='" . htmlspecialchars($pcnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($pcnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[11] . -> .$titlehead. - Line 11'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[11] </span> </label></td>";        
			echo"<td>";

				echo "<select name='dist' id='dist' style='font-size: 18px; width: 95%;'>"; 
				
					echo "<option value='" . htmlspecialchars($distno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($distname, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqldist = "SELECT DistNo, DistName, DistNameS, DistNameE, DistNameT 
						FROM GS_Div 
						WHERE ((DistName <> '' OR DistNameS <> '' OR DistNameE <> '' OR DistNameT <> '' ) && PC =:provinceno)
						GROUP BY DistNo, DistName, DistNameS, DistNameE, DistNameT 
						ORDER BY DistNo";

				
				$stmtdist = $pdo_notsl->prepare($sqldist);
				$stmtdist->execute([':provinceno' => $provinceno]);

				while ($rowdist = $stmtdist->fetch(PDO::FETCH_ASSOC)) {
					$distnoA = $rowdist['DistNo'];
					$distnameA = $rowdist['DistName'];
					

					if (!empty($distnameA)) {
						echo "<option value='" . htmlspecialchars($distnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($distnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[21] . -> .$titlehead. - Line 21'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[21] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"lgano\" id=\"lgano\" value = '$lgano' STYLE = \"font-size: 18px; width: 97%;\" /> <input type=\"hidden\" name=\"distnoa\" id=\"distnoa\" value = '$distno' /> </td></tr> ";
						
			echo "<tr><td title='$LineP[19] . -> .$titlehead. - Line 19'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[19] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"lganames\" id=\"lganames\" value = '$lganames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"lganamet\" id=\"lganamet\" value = '$lganamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"lganamee\" id=\"lganamee\" value = '$lganamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Replace'> </td> </tr>";
		echo "</table>";
	} 


?>