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
	
	$offoffno = $_SESSION['offoffno_sd'] ?? '';
	$offper = $_SESSION['offper_sd'] ?? '';
	
	$not = $_GET['q'] ?? '';

	$titlehead = "Setting - Notary - New User";
	
	$DeptWebRaw = 0;
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $sql = "SELECT * FROM New_User_Dept_Prog ORDER BY No";

    $result = $pdo_notsl->query($sql);
    
    if ($result) {
        $DeptWebRaw = $result->rowCount();
        
        $lang = isset($_GET['lang']) ? $_GET['lang'] : '';  
        
        if ($DeptWebRaw > 0) {
            while($row = $result->fetch(PDO::FETCH_ASSOC)) {
                array_push($LineNo, $row["No"]);
                array_push($LineE, $row["WordE"]);
                array_push($LineS, $row["WordS"]);
                array_push($LineT, $row["WordT"]);
                array_push($LineH, $row["WordH"]);
                array_push($LineA, $row["LinkA"]);
                
                if ($lang == 'si') {  
                    array_push($LineP, $row["WordS"]);
                } else if ($lang == 'ta') {  
                    array_push($LineP, $row["WordT"]);
                } else {  
                    array_push($LineP, $row["WordE"]);
                }
            }
        } else { 
            echo "0 results - New User Dept Prog"; 
        }
    } else {
        echo "Query Execution Failed.";
    }
	
	if ($not == 'LAW') {
?>

<style>
.label {
  color: white;
  padding: 6px 15px; 
  font-family: Arial, sans-serif;
  display: inline-block;
  border-radius: 20px;
  font-size: 14px;
}
.danger { background-color: #f44336; } 
</style>

		<!-- Land Reg No -->
		<div class="form-group">
			<div class="label-cell" title="<?php echo $LineP[2] ." -> ".$titlehead." - Line 2"; ?>"> <?php echo $LineP[2] ?? 'Notary Code'; ?> <span class='error'>*</span> :</div>
				
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="lrnotno" id="lrnotno"  onKeyup="showLandRegCode(this.value)" placeholder="<?php echo $LineP[2] ?>" autocomplete="off"  required>
					<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>"> ⚠️ <?php echo $LineP[6] ?? 'Required'; ?>  </span>
				</div>
				<div id="LandRegCodeCheck" style="margin-top: 1px; margin-left: 1px;"></div>
			</div>
		</div>
				
		<div class="form-group">
			<div class="label-cell" title="<?php echo $LineP[3] ." -> ".$titlehead." - Line 3"; ?>"> <?php echo $LineP[3] ?? 'Notary Code'; ?>  :</div>
			<div class="input-cell">
				<input type="text" name="notregnoe" placeholder= "<?php echo $LineE[3] ?> ">
			</div>
			<div class="input-cell">
				<input type="text" name="notregnos" placeholder= "<?php echo $LineS[3] ?> ">
			</div>
			<div class="input-cell">
				<input type="text" name="notregnot" placeholder= "<?php echo $LineT[3] ?> ">
			</div>
		</div>
		
		<div class="form-group">
			<div class="label-cell" title="<?php echo $LineP[4] ." -> ".$titlehead." - Line 4"; ?>"> <?php echo $LineP[4] ?? 'Notary Code'; ?>  <span class='error'>*</span>  :</div>
			<div class="input-container">
				<div class="input-cell">
					<select name="seccopy" id="seccopy" required>
					<?php 
						echo "<option value='".$LinkA[5]."'>-- " . $LineP[5] . " --</option>";
						$sqldt = "SELECT LandReg_No, LandRegName, LandRegE, LandRegS, LandRegT FROM Land_Reg Where NonLandReg <>'Y' Order by LandRegName";
						$resultdt = $pdo_notsl->query($sqldt);
						while($rowdt = $resultdt->fetch(PDO::FETCH_ASSOC)) {
							echo "<option value='".htmlspecialchars($rowdt['LandReg_No'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($rowdt['LandRegName'], ENT_QUOTES, 'UTF-8')."</option>";
						} 
					?>
					</select>
					<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
				</div>
			</div>
		</div>
    
	
	<?php
}
else if ($not == 'DeptOff' || $not == 'DeptAdm' || $not == 'DeptSup' ) {
?>
	<div class="form-group">
		<div class="label-cell" title="<?php echo $LineP[23] ." -> ".$titlehead." - Line 23"; ?>"> <?php echo $LineP[23] ?? 'Notary Code'; ?>  <span class='error'>*</span>  :</div>
		<div class="input-container">
			<div class="input-cell">
				<select name="seccopy" id="seccopy" required>
				<?php 
					echo "<option value='".$LinkA[5]."'>-- " . $LineP[5] . " --</option>";
					$sqldt = "SELECT OffNo, OffNameE, OffNameS, OffNameT FROM dep_details Where OffNo <>'' Order by OffNameE";
					$resultdt = $pdo_notsl->query($sqldt);
					while($rowdt = $resultdt->fetch(PDO::FETCH_ASSOC)) {
						if ($lang == 'si' ) { echo "<option value='".htmlspecialchars($rowdt['OffNo'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($rowdt['OffNo']. ' ' .$rowdt['OffNameS'], ENT_QUOTES, 'UTF-8')."</option>"; }
						elseif ($lang == 'ta' ) { echo "<option value='".htmlspecialchars($rowdt['OffNo'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($rowdt['OffNo']. ' ' .$rowdt['OffNameT'], ENT_QUOTES, 'UTF-8')."</option>"; }
						else { echo "<option value='".htmlspecialchars($rowdt['OffNo'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($rowdt['OffNo']. ' ' .$rowdt['OffNameE'], ENT_QUOTES, 'UTF-8')."</option>"; }
						
					} 
				?>
				</select>
				<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
			</div>
		</div>
	</div>
<?php
}
else if ($not == 'LandOff' || $not == 'LandAdm') {
?>
	<div class="form-group">
		<div class="label-cell" title="<?php echo $LineP[22] ." -> ".$titlehead." - Line 22"; ?>"> <?php echo $LineP[22] ?? 'Notary Code'; ?>  <span class='error'>*</span>  :</div>
		<div class="input-container">
			<div class="input-cell">
				<select name="seccopy" id="seccopy" required>
				<?php 
					if ($offper == 'LandAdm') {
						$sqldt = "SELECT LandReg_No, LandRegName, LandRegE, LandRegS, LandRegT FROM Land_Reg Where LandReg_No = '$offoffno' Order by LandRegName"; }
					else {
						echo "<option value='".$LinkA[5]."'>-- " . $LineP[5] . " --</option>";					
						$sqldt = "SELECT LandReg_No, LandRegName, LandRegE, LandRegS, LandRegT FROM Land_Reg Where NonLandReg <>'Y' Order by LandRegName"; }
					$resultdt = $pdo_notsl->query($sqldt);
					while($rowdt = $resultdt->fetch(PDO::FETCH_ASSOC)) {
						echo "<option value='".htmlspecialchars($rowdt['LandReg_No'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($rowdt['LandRegName'], ENT_QUOTES, 'UTF-8')."</option>";
					} 
				?>
				</select>
				<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
			</div>
		</div>
	</div>
<?php
}

else if ($not == 'LGAOff') {
?>
	<div class="form-group">
		<div class="label-cell" title="<?php echo $LineP[20] ." -> ".$titlehead." - Line 20"; ?>"> <?php echo $LineP[20] ?? 'Notary Code'; ?>  <span class='error'>*</span>  :</div>
		<div class="input-container">
			<div class="input-cell">
				<select name="seccopy" id="seccopy" required>
				<?php 
					echo "<option value='".$LinkA[5]."'>-- " . $LineP[5] . " --</option>";
					$sqldt = "SELECT LGCNo, LGCName, LGCNameE FROM GS_Div Where PC ='$provinceno' AND LGCName <> '' Group by LGCNo, LGCName, LGCNameE Order by LGCNameE";
					$resultdt = $pdo_notsl->query($sqldt);
					while($rowdt = $resultdt->fetch(PDO::FETCH_ASSOC)) {
						echo "<option value='".htmlspecialchars($rowdt['LGCNo'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($rowdt['LGCName'], ENT_QUOTES, 'UTF-8')."</option>";
					} 
				?>
				</select>
				<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
			</div>
		</div>
	</div>
<?php
}

else if ($not == 'CSOff') {
?>
	<div class="form-group">
		<div class="label-cell" title="<?php echo $LineP[21] ." -> ".$titlehead." - Line 21"; ?>"> <?php echo $LineP[21] ?? 'Notary Code'; ?>  <span class='error'>*</span>  :</div>
		<div class="input-container">
			<div class="input-cell">
				<select name="seccopy" id="seccopy" required>
				<?php 
					echo "<option value='".$LinkA[5]."'>-- " . $LineP[5] . " --</option>";
					$sqldt = "SELECT PC, PCName, PCNameE FROM GS_Div Where PC ='$provinceno' limit 1";
					$resultdt = $pdo_notsl->query($sqldt);
					while($rowdt = $resultdt->fetch(PDO::FETCH_ASSOC)) {
						echo "<option value='".htmlspecialchars($rowdt['PC'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($rowdt['PCName'], ENT_QUOTES, 'UTF-8')."</option>";
					} 
				?>
				</select>
				<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
			</div>
		</div>
	</div>
<?php
}
?>