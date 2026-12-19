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
        
    if(isset($_GET["notno"])) {$notno = test_input($_GET["notno"]); }
	//$surno = preg_replace('/\s/', '',$surno);

    if ($notno == '00') { echo "Pl. Insert Correct Notary"; exit;}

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
	


	if ($notno ==$LineP[16] OR $notno ==$LineS[16]  OR $notno ==$LineT[16] OR $notno ==$LineE[16]) {

		echo "<table style='width: 100% ';>";				
			echo "<tr><td title='$LineP[17] . -> .$titlehead. - Line 17'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[17] *</span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"notcode\" id=\"notcode\" value = '' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineP[18] . -> .$titlehead. - Line 18'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[18] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notfnames\" id=\"notfnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notfnamet\" id=\"notfnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td>*</td>";        
			echo"<td> <input type=\"text\" name=\"notfnamee\" id=\"notfnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineP[19] . -> .$titlehead. - Line 19'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[19] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notsnames\" id=\"notsnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notsnamet\" id=\"notsnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td>*</td>";        
			echo"<td> <input type=\"text\" name=\"notsnamee\" id=\"notsnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineS[20] . -> .$titlehead. - Line 20'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[20] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notadd1s\" id=\"notadd1s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd2s\" id=\"notadd2s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd3s\" id=\"notadd3s\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineT[20] . -> .$titlehead. - Line 20'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[20] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notadd1t\" id=\"notadd1t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd2t\" id=\"notadd2t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd3t\" id=\"notadd3t\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineE[20] . -> .$titlehead. - Line 20'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[20] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notadd1e\" id=\"notadd1e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd2e\" id=\"notadd2e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd3e\" id=\"notadd3e\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[21] . -> .$titlehead. - Line 21'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[21] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"nottel\" id=\"nottel\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[22] . -> .$titlehead. - Line 22'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[22] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notmob\" id=\"notmob\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[23] . -> .$titlehead. - Line 23'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[23] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notemail\" id=\"notemail\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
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
		$notcode = ''; $notname  = ''; $notfnames  = ''; $notfnamet  = '';	$notfnamee  = '';  $notsnames  = ''; $notsnamet  = '';	$notsnamee  = ''; 
		$notadd1s  = ''; $notadd1t  = ''; $notadd1e  = '';
		$notadd2s  = ''; $notadd2t  = ''; $notadd2e  = '';
		$notadd3s  = ''; $notadd3t  = ''; $notadd3e  = '';
		$nottel  = ''; $notmob  = ''; $notemail  = ''; $active  =  '';
			
		$sqlds = "SELECT * FROM Notary_Details WHERE NotaryCode = :notno OR NotaryName = :notname OR NotaryNameE = :notnamee";
		$stmtds = $pdo_notsl->prepare($sqlds);
		$stmtds->execute([':notno' => $notno, ':notname' => $notno, ':notnamee' => $notno]);

		$rowds = $stmtds->fetch(PDO::FETCH_ASSOC);

		if ($rowds) {
			$notcode  = $rowds['NotaryCode'] ?? '';
			$notname  = $rowds['NotaryName'] ?? '';	
			$notfnames  = $rowds['NotaryFullNameS'] ?? '';
			$notfnamet  = $rowds['NotaryFullNameT'] ?? '';
			$notfnamee  = $rowds['NotaryFullNameE'] ?? '';
			$notsnames  = $rowds['NotaryNameS'] ?? '';
			$notsnamet  = $rowds['NotaryNameT'] ?? '';
			$notsnamee  = $rowds['NotaryNameE'] ?? '';
			$notadd1s  = $rowds['NotaryAdd1S'] ?? '';
			$notadd1t  = $rowds['NotaryAdd1T'] ?? '';
			$notadd1e  = $rowds['NotaryAdd1E'] ?? '';
			$notadd2s  = $rowds['NotaryAdd2S'] ?? '';
			$notadd2t  = $rowds['NotaryAdd2T'] ?? '';
			$notadd2e  = $rowds['NotaryAdd2E'] ?? '';
			$notadd3s  = $rowds['NotaryAdd3S'] ?? '';
			$notadd3t  = $rowds['NotaryAdd3T'] ?? '';
			$notadd3e  = $rowds['NotaryAdd3E'] ?? '';
			$nottel  = $rowds['TelNo'] ?? '';
			$notmob  = $rowds['MobNo'] ?? '';
			$notemail  = $rowds['EmailAdd'] ?? '';
			$active  = $rowds['Active'] ?? '';
			
		}
			
		echo "<table style='width: 100% ';>";		
			echo "<tr><td title='$LineP[17] . -> .$titlehead. - Line 17'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[17] *</span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"notcode\" id=\"notcode\" value = '$notcode' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
					
			echo "<tr><td title='$LineP[18] . -> .$titlehead. - Line 18'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[18] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notfnames\" id=\"notfnames\" value = '$notfnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notfnamet\" id=\"notfnamet\" value = '$notfnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td>*</td>";        
			echo"<td> <input type=\"text\" name=\"notfnamee\" id=\"notfnamee\" value = '$notfnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineP[19] . -> .$titlehead. - Line 19'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[19] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notsnames\" id=\"notsnames\" value = '$notsnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notsnamet\" id=\"notsnamet\" value = '$notsnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td>*</td>";        
			echo"<td> <input type=\"text\" name=\"notsnamee\" id=\"notsnamee\" value = '$notsnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" required/> </td></tr> ";
				
			echo "<tr><td title='$LineS[20] . -> .$titlehead. - Line 20'><label id=\"DeedDateL\"> <span class=\"style4\">$LineS[20] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notadd1s\" id=\"notadd1s\" value = '$notadd1s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd2s\" id=\"notadd2s\" value = '$notadd2s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd3s\" id=\"notadd3s\" value = '$notadd3s' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineT[20] . -> .$titlehead. - Line 20'><label id=\"DeedDateL\"> <span class=\"style4\">$LineT[20] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notadd1t\" id=\"notadd1t\" value = '$notadd1t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd2t\" id=\"notadd2t\" value = '$notadd2t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd3t\" id=\"notadd3t\" value = '$notadd3t' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineE[20] . -> .$titlehead. - Line 20'><label id=\"DeedDateL\"> <span class=\"style4\">$LineE[20] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notadd1e\" id=\"notadd1e\" value = '$notadd1e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd2e\" id=\"notadd2e\" value = '$notadd2e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"notadd3e\" id=\"notadd3e\" value = '$notadd3e' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr><td title='$LineP[21] . -> .$titlehead. - Line 21'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[21] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"nottel\" id=\"nottel\" value = '$nottel' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[22] . -> .$titlehead. - Line 22'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[22] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"notmob\" id=\"notmob\" value = '$notmob' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td title='$LineP[23] . -> .$titlehead. - Line 23'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[23] </span> </label></td>";        
			echo"<td> <input type=\"email\" name=\"notemail\" id=\"notemail\" value = '$notemail' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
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



