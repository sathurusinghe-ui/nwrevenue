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
        
    if(isset($_GET["gsno"])) {$gsno = test_input($_GET["gsno"]); }
   // $gsno = preg_replace('/\s/', '',$gsno);

    if ($gsno == '00') { echo "Pl. Insert Correct GS Division"; exit;}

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
    
   // echo $gsno."--".$LineP[16];
	if ($gsno ==$LineP[29] OR $gsno ==$LineS[29]  OR $gsno ==$LineT[29] OR $gsno ==$LineE[29]) {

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
			
			// DS Div
			echo "<tr><td title='$LineP[15] . -> .$titlehead. - Line 15'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[15] </span> </label></td>";        
			echo"<td>";

				echo "<select name='ds' id='ds' style='font-size: 18px; width: 95%;'>"; 
				
    			echo "<option value='00'>" . htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8') . "</option>";
			
				$sqlds = "SELECT DSDivCode, DSDivName, DSDivNameS, DSDivNameE, DSDivNameT 
						FROM GS_Div 
						WHERE ((DSDivName <> '' OR DSDivNameS <> '' OR DSDivNameE <> '' OR DSDivNameT <> '' ) && PC = :provinceno )
						GROUP BY DSDivCode, DSDivName, DSDivNameS, DSDivNameE, DSDivNameT 
						ORDER BY DSDivCode";

				$stmtds = $pdo_notsl->prepare($sqlds);
				$stmtds->execute([':provinceno' => $provinceno]);

				while ($rowds = $stmtds->fetch(PDO::FETCH_ASSOC)) {
					$dsnoA = $rowds['DSDivCode'];
					$dsnameA = $rowds['DSDivName'];					

					if (!empty($dsnameA)) {
						echo "<option value='" . htmlspecialchars($dsnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($dsnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			//LGC
			echo "<tr><td title='$LineP[19] . -> .$titlehead. - Line 19'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[19] </span> </label></td>";        
			echo"<td>";

				echo "<select name='lgc' id='lgc' style='font-size: 18px; width: 95%;'  >"; 
				
    			echo "<option value='00'>" . htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8') . "</option>";
			
				$sqllgc = "SELECT LGCCode, LGCName, LGCNameS, LGCNameE, LGCNameT 
						FROM GS_Div 
						WHERE ((LGCName <> '' OR LGCNameS <> '' OR LGCNameE <> '' OR LGCNameT <> '' ) && PC = :provinceno )
						GROUP BY LGCCode, LGCName, LGCNameS, LGCNameE, LGCNameT 
						ORDER BY LGCCode";

				$stmtlgc = $pdo_notsl->prepare($sqllgc);
				$stmtlgc->execute([':provinceno' => $provinceno]);

				while ($rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC)) {
					$lgcnoA = $rowlgc['LGCCode'];
					$lgcnameA = $rowlgc['LGCName'];					

					if (!empty($lgcnameA)) {
						echo "<option value='" . htmlspecialchars($lgcnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($lgcnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			// Land Registory
			echo "<tr><td title='$LineP[24] . -> .$titlehead. - Line 24'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[24] </span> </label></td>";        
			echo"<td>";

				echo "<select name='landreg' id='landreg' style='font-size: 18px; width: 95%;'  >"; 
				
    			echo "<option value='00'>" . htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8') . "</option>";
			
				$sqllandreg = "SELECT LandRegNo, LandRegName, LandRegNameS, LandRegNameE, LandRegNameT 
						FROM GS_Div 
						WHERE ((LandRegName <> '' OR LandRegNameS <> '' OR LandRegNameE <> '' OR LandRegNameT <> '' ) && PC = :provinceno )
						GROUP BY LandRegNo, LandRegName, LandRegNameS, LandRegNameE, LandRegNameT 
						ORDER BY LandRegNo";

				$stmtlandreg = $pdo_notsl->prepare($sqllandreg);
				$stmtlandreg->execute([':provinceno' => $provinceno]);

				while ($rowlandreg = $stmtlandreg->fetch(PDO::FETCH_ASSOC)) {
					$landregnoA = $rowlandreg['LandRegNo'];
					$landregnameA = $rowlandreg['LandRegName'];					

					if (!empty($landregnameA)) {
						echo "<option value='" . htmlspecialchars($landregnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($landregnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[25] . -> .$titlehead. - Line 25'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[25] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"gsnewno\" id=\"gsnewno\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[26] . -> .$titlehead. - Line 26'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[26] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"gsoldno\" id=\"gsoldno\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[28] . -> .$titlehead. - Line 28'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[28] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"gsnames\" id=\"gsnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"gsnamet\" id=\"gsnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"gsnamee\" id=\"gsnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Save'> </td> </tr>";
		echo "</table>";
	}
	else {
    
		$sqlds = "SELECT * FROM GS_Div WHERE GSDivNoName = :gsno OR GSDivNameE = :gsno OR GSDivNameS = :gsno  OR GSDivNameT = :gsno OR GN_Code = :gsno";
		$stmtds = $pdo_notsl->prepare($sqlds);
		$stmtds->execute([':gsno' => $gsno]);

		$rowds = $stmtds->fetch(PDO::FETCH_ASSOC);

		if ($rowds) {
			$provinceno  = $rowds['PC'] ?? '';
			$provincename  = $rowds['PCName'] ?? '';	
			$distno  = $rowds['DistNo'] ?? '';
			$distname  = $rowds['DistName'] ?? '';
			$dscode  = $rowds['DSDivCode'] ?? '';
			$dsname  = $rowds['DSDivName'] ?? '';			
			$lgccode  = $rowds['LGCCode'] ?? '';
			$lgcname  = $rowds['LGCName'] ?? '';
			$landregno  = $rowds['LandRegNo'] ?? '';
			$landregname  = $rowds['LandRegName'] ?? '';
			$gslifecode  = $rowds['GN_Life_Code'] ?? '';
			$gsnewno  = $rowds['GN_Code'] ?? '';
			$gsname  = $rowds['GSDivNoName'] ?? '';	
			$gsnames  = $rowds['GSDivNameS'] ?? '';
			$gsnamet  = $rowds['GSDivNameT'] ?? '';
			$gsnamee  = $rowds['GSDivNameE'] ?? '';
			$gsoldno  = $rowds['GSDivNo'] ?? '';
		}
		
		//echo "GS-".$landregno."--".$gsno;

		echo "<table style='width: 100% ';>";			
			
			echo "<tr><td title='$LineP[2] . -> .$titlehead. - Line 2'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[2] </span> </label></td>";        
			echo"<td>";

				echo "<select name='province' id='province' style='font-size: 18px; width: 95%;'>"; 
				
					echo "<option value='" . htmlspecialchars($provinceno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($provincename, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqlpc = "SELECT PC, PCName
						FROM GS_Div 
						WHERE ((PCName <> '' ) AND PC =:provinceno)
						GROUP BY PC, PCName 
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

				$sqldist = "SELECT DistNo, DistName 
						FROM GS_Div 
						WHERE ((DistName <> '' ) AND PC =:provinceno)
						GROUP BY DistNo, DistName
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
			
			//DS Div
			echo "<tr><td title='$LineP[15] . -> .$titlehead. - Line 15'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[15] </span> </label></td>";        
			echo"<td>";

				echo "<select name='ds' id='ds' style='font-size: 18px; width: 95%;'>"; 
				
					echo "<option value='" . htmlspecialchars($dscode, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($dsname, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqlds = "SELECT DSDivCode, DSDivName 
						FROM GS_Div 
						WHERE ((DSDivName <> '' ) AND PC =:provinceno)
						GROUP BY DSDivCode, DSDivName
						ORDER BY DSDivName";

				
				$stmtds = $pdo_notsl->prepare($sqlds);
				$stmtds->execute([':provinceno' => $provinceno]);

				while ($rowds = $stmtds->fetch(PDO::FETCH_ASSOC)) {
					$dsnoA = $rowds['DSDivCode'];
					$dsnameA = $rowds['DSDivName'];
					

					if (!empty($dsnameA)) {
						echo "<option value='" . htmlspecialchars($dsnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($dsnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			//LGC Div
			echo "<tr><td title='$LineP[19] . -> .$titlehead. - Line 19'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[19] </span> </label></td>";        
			echo"<td>";

				echo "<select name='lgc' id='lgc' style='font-size: 18px; width: 95%;'>"; 
				
				echo "<option value='" . htmlspecialchars($lgccode, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($lgcname, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqllgc = "SELECT LGCCode, LGCName 
						FROM GS_Div 
						WHERE ((LGCName <> '' ) AND PC =:provinceno)
						GROUP BY LGCCode, LGCName
						ORDER BY LGCName";
				
				$stmtlgc = $pdo_notsl->prepare($sqllgc);
				$stmtlgc->execute([':provinceno' => $provinceno]);

				while ($rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC)) {
					$lgcnoA = $rowlgc['LGCCode'];
					$lgcnameA = $rowlgc['LGCName'];
					

					if (!empty($lgcnameA)) {
						echo "<option value='" . htmlspecialchars($lgcnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($lgcnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			//Land Reg
			$title_attr = htmlspecialchars($LineP[24] . " . -> ." . $titlehead . " - Line 24", ENT_QUOTES, 'UTF-8');
			$label_text = htmlspecialchars($LineP[24], ENT_QUOTES, 'UTF-8');

			echo "<tr>";
			echo "<td title='{$title_attr}'><label id='DeedDateL'><span class='style4'>{$label_text}</span></label></td>";
			echo "<td>";

				echo "<select name='landreg' id='landreg' style='font-size: 18px; width: 95%;'>"; 
				
				echo "<option value='" . htmlspecialchars($landregno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($landregname, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqllandreg = "SELECT LandRegNo, LandRegName 
						FROM GS_Div 
						WHERE ((LandRegName <> '' ) And PC =:provinceno)
						GROUP BY LandRegNo, LandRegName
						ORDER BY LandRegName";
				
				$stmtlandreg = $pdo_notsl->prepare($sqllandreg);
				$stmtlandreg->execute([':provinceno' => $provinceno]);

				while ($rowlandreg = $stmtlandreg->fetch(PDO::FETCH_ASSOC)) {
					$landregnoA = $rowlandreg['LandRegNo'];
					$landregnameA = $rowlandreg['LandRegName'];
					

					if (!empty($landregnameA)) {
						echo "<option value='" . htmlspecialchars($landregnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($landregnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[25] . -> .$titlehead. - Line 25'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[25] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"gsnewno\" id=\"gsnewno\" value = '$gsnewno' STYLE = \"font-size: 18px; width: 97%;\" /> </br> $gslifecode </td></tr> ";
			
			echo "<tr><td title='$LineP[26] . -> .$titlehead. - Line 26'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[26] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"gsoldno\" id=\"gsoldno\" value = '$gsoldno' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[28] . -> .$titlehead. - Line 28'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[28] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"gsnames\" id=\"gsnames\" value = '$gsnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"gsnamet\" id=\"gsnamet\" value = '$gsnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"gsnamee\" id=\"gsnamee\" value = '$gsnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Replace'> </td> </tr>";
		echo "</table>";
		
	} 


?>