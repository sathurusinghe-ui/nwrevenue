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
        
    if(isset($_GET["surno"])) {$surno = test_input($_GET["surno"]); }
	//$surno = preg_replace('/\s/', '',$surno);

    if ($surno == '00') { echo "Pl. Insert Correct Surveyors"; exit;}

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
    $titlehead = "Setting - Comman - Notary And Surveyor";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH FROM Notary_And_Surveyor_Dept_Prog ORDER BY No";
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
        echo "0 results - Notary And Surveyor";
    }
	
	if ($surno ==$LineP[3] OR $surno ==$LineS[3]  OR $surno ==$LineT[3] OR $surno ==$LineE[3]) {

		echo "<table style='width: 100% ';>";				
			echo "<tr><td title='$LineP[5] . -> .$titlehead. - Line 5'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[5] *</span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"surcode\" id=\"surcode\" value = '' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineP[6] . -> .$titlehead. - Line 6'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[6] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"surfnames\" id=\"surfnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"surfnamet\" id=\"surfnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td>*</td>";        
			echo"<td> <input type=\"text\" name=\"surfnamee\" id=\"surfnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineP[7] . -> .$titlehead. - Line 7'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[7] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"sursnames\" id=\"sursnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"sursnamet\" id=\"sursnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td>*</td>";        
			echo"<td> <input type=\"text\" name=\"sursnamee\" id=\"sursnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineS[8] . -> .$titlehead. - Line 8'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[8] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"suradd1s\" id=\"suradd1s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd2s\" id=\"suradd2s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd3s\" id=\"suradd3s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineT[8] . -> .$titlehead. - Line 8'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[8] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"suradd1t\" id=\"suradd1t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd2t\" id=\"suradd2t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd3t\" id=\"suradd3t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineE[8] . -> .$titlehead. - Line 8'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[8] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"suradd1e\" id=\"suradd1e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd2e\" id=\"suradd2e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd3e\" id=\"suradd3e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[9] . -> .$titlehead. - Line 9'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[9] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"surtel\" id=\"surtel\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[10] . -> .$titlehead. - Line 10'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[10] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"surmob\" id=\"surmob\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[11] . -> .$titlehead. - Line 11'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[11] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"suremail\" id=\"suremail\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td colspan ='2'>";
			?>
				<div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
					<div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[13] ." -> ".$titlehead." - Line 13"; ?>" ><?php echo htmlspecialchars($LineP[13] ?? 'Action', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
					<div style="width: 75%;">
						<select name="actinact" id="actinact" class="province-select" required style="width: 95%; padding: 10px; font-size: 16px;" >
							
							<?php 
							echo "<option value='A'>Active</option>";
							?>				
						</select>
					</div>
				</div>
			<?php
			echo "<</td> </tr>";
			
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Save'> </td> </tr>";
		echo "</table>";
	}
	else {	
		$surcode = ''; $surname  = ''; $surfnames  = ''; $surfnamet  = '';	$surfnamee  = '';  $sursnames  = ''; $sursnamet  = '';	$sursnamee  = ''; 
		$suradd1s  = ''; $suradd1t  = ''; $suradd1e  = '';
		$suradd2s  = ''; $suradd2t  = ''; $suradd2e  = '';
		$suradd3s  = ''; $suradd3t  = ''; $suradd3e  = '';
		$surtel  = ''; $surmob  = ''; $suremail  = ''; $active  =  '';
			
		$sqlds = "SELECT * FROM sur_details WHERE SurNo = :surno OR SurName = :surname OR SurNameE = :surnamee";
		$stmtds = $pdo_notsl->prepare($sqlds);
		$stmtds->execute([':surno' => $surno, ':surname' => $surno, ':surnamee' => $surno]);

		$rowds = $stmtds->fetch(PDO::FETCH_ASSOC);

		if ($rowds) {
			$surcode  = $rowds['SurNo'] ?? '';
			$surname  = $rowds['SurName'] ?? '';	
			$surfnames  = $rowds['SurFulNameS'] ?? '';
			$surfnamet  = $rowds['SurFulNameT'] ?? '';
			$surfnamee  = $rowds['SurFulNameE'] ?? '';
			$sursnames  = $rowds['SurNameS'] ?? '';
			$sursnamet  = $rowds['SurNameT'] ?? '';
			$sursnamee  = $rowds['SurNameE'] ?? '';
			$suradd1s  = $rowds['SurAdd1S'] ?? '';
			$suradd1t  = $rowds['SurAdd1T'] ?? '';
			$suradd1e  = $rowds['SurAdd1E'] ?? '';
			$suradd2s  = $rowds['SurAdd2S'] ?? '';
			$suradd2t  = $rowds['SurAdd2T'] ?? '';
			$suradd2e  = $rowds['SurAdd2E'] ?? '';
			$suradd3s  = $rowds['SurAdd3S'] ?? '';
			$suradd3t  = $rowds['SurAdd3T'] ?? '';
			$suradd3e  = $rowds['SurAdd3E'] ?? '';
			$surtel  = $rowds['TelNo'] ?? '';
			$surmob  = $rowds['SMSNo'] ?? '';
			$suremail  = $rowds['EmailAdd'] ?? '';
			$active  = $rowds['Active'] ?? '';
			
		}
			
		echo "<table style='width: 100% ';>";		
			echo "<tr><td title='$LineP[5] . -> .$titlehead. - Line 5'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[5] *</span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"surcode\" id=\"surcode\" value = '$surcode' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
					
			echo "<tr><td title='$LineP[6] . -> .$titlehead. - Line 6'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[6] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"surfnames\" id=\"surfnames\" value = '$surfnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"surfnamet\" id=\"surfnamet\" value = '$surfnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td>*</td>";        
			echo"<td> <input type=\"text\" name=\"surfnamee\" id=\"surfnamee\" value = '$surfnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineP[7] . -> .$titlehead. - Line 7'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[7] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"sursnames\" id=\"sursnames\" value = '$sursnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"sursnamet\" id=\"sursnamet\" value = '$sursnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td>*</td>";        
			echo"<td> <input type=\"text\" name=\"sursnamee\" id=\"sursnamee\" value = '$sursnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineS[8] . -> .$titlehead. - Line 8'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[8] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"suradd1s\" id=\"suradd1s\" value = '$suradd1s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd2s\" id=\"suradd2s\" value = '$suradd2s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd3s\" id=\"suradd3s\" value = '$suradd3s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineT[8] . -> .$titlehead. - Line 8'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[8] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"suradd1t\" id=\"suradd1t\" value = '$suradd1t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd2t\" id=\"suradd2t\" value = '$suradd2t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd3t\" id=\"suradd3t\" value = '$suradd3t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineE[8] . -> .$titlehead. - Line 8'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[8] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"suradd1e\" id=\"suradd1e\" value = '$suradd1e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd2e\" id=\"suradd2e\" value = '$suradd2e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"suradd3e\" id=\"suradd3e\" value = '$suradd3e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineP[9] . -> .$titlehead. - Line 9'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[9] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"surtel\" id=\"surtel\" value = '$surtel' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[10] . -> .$titlehead. - Line 10'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[10] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"surmob\" id=\"surmob\" value = '$surmob' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[11] . -> .$titlehead. - Line 11'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[11] </span> </label></td>";        
			echo"<td> <input type=\"email\" name=\"suremail\" id=\"suremail\" value = '$suremail' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td colspan ='2'>";
			?>
			<div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
				<div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[13] ." -> ".$titlehead." - Line 13"; ?>" ><?php echo htmlspecialchars($LineP[13] ?? 'Action', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
				<div style="width: 75%;">
					<select name="actinact" id="actinact" class="province-select" required style="width: 95%; padding: 10px; font-size: 16px;" >
						
						<?php 
						if ($active == 'I' ) {
							echo "<option value='I'>Inactive</option>";
							echo "<option value='A'>Active</option>";
							echo "<option value='C'>Remove</option>";
						}                       
						if ($active == 'A' ) {
							echo "<option value='A'>Active</option>";
							echo "<option value='I'>Inactive</option>";
						}
						?>				
					</select>
				</div>
			</div>
		<?php
		echo "<</td> </tr>";
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Replace'> </td> </tr>";
		echo "</table>";
		
	} 


?>