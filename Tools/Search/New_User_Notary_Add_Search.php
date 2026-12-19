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

<?php

	$not = $_GET['q'] ?? '';

	require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';

    include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php"; 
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
	<!-- Address English-->
		<div class="form-group">
			<div class="label-cell" title="<?php echo $LineE[11] ." -> ".$titlehead." - Line 11"; ?>"> <?php echo $LineE[11] ?? 'Address'; ?> :<span class='error'>*</span> :</div>
						
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd1e" id="notadd1e" oninput="this.value = this.value.replace(/[^A-Za-z0-9.\/, ]/g, '');" 
					pattern="[A-Za-z0-9./, ]+" placeholder="Only English Letters" required>
					<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
				</div>
			</div>
		</div>
		<div class="form-group">
			<div class="label-cell"></div>
				
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd2e" id="notadd2e" oninput="this.value = this.value.replace(/[^A-Za-z0-9.\/, ]/g, '');" 
					pattern="[A-Za-z0-9./, ]+" placeholder="Only English Letters" >
				</div>
			</div>
		</div>
		<div class="form-group">
			<div class="label-cell"></div>
						
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd3e" id="notadd3e" oninput="this.value = this.value.replace(/[^A-Za-z0-9.\/, ]/g, '');" 
					pattern="[A-Za-z0-9./, ]+" placeholder="Only English Letters" >
				</div>
			</div>
		</div>
					
		<!-- Address Sinhala-->
		<div class="form-group">
			<div class="label-cell" title="<?php echo $LineS[11] ." -> ".$titlehead." - Line 11"; ?>"> <?php echo $LineS[11] ?? 'ලිපිනය'; ?> :<span class='error'>*</span> :</div>
					
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd1s" id="notadd1s" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0D80-\u0DFF.\/,]/g, '');" 
				   pattern="[A-Za-z0-9\u0D80-\u0DFF./, ]+" placeholder="Only Sinhala Letters and dot(.)" required>
					<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
				</div>
			</div>
		</div>
        
		<div class="form-group">
			<div class="label-cell"></div>
					
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd2s" id="notadd2s" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0D80-\u0DFF.\/,]/g, '');" 
				   pattern="[A-Za-z0-9\u0D80-\u0DFF./, ]+" placeholder="Only Sinhala Letters and dot(.)" >
				</div>
			</div>
		</div>
					
		<div class="form-group">
			<div class="label-cell"></div>
					
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd3s" id="notadd3s" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0D80-\u0DFF.\/,]/g, '');" 
				   pattern="[A-Za-z0-9\u0D80-\u0DFF./, ]+" placeholder="Only Sinhala Letters and dot(.)" >
				</div>
			</div>
		</div>
        
		<!-- Address Tamil-->
		<div class="form-group">
			<div class="label-cell" title="<?php echo $LineT[11] ." -> ".$titlehead." - Line 11"; ?>"> <?php echo $LineT[11] ?? 'முகவரி'; ?> :</div>
						
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd1t" id="notadd1t" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0B80-\u0BFF.\/,]/g, '');" 
					pattern="[A-Za-z0-9\u0B80-\u0BFF./, ]+" placeholder="Only Tamil Letters and dot(.)" >
				</div>
			</div>
		</div>
		<div class="form-group">
			<div class="label-cell"></div>
						
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd2t" id="notadd2t" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0B80-\u0BFF.\/,]/g, '');" 
					pattern="[A-Za-z0-9\u0B80-\u0BFF./, ]+" placeholder="Only Tamil Letters and dot(.)" >
				</div>
			</div>
		</div>
															
		<div class="form-group">
			<div class="label-cell"></div>
						
			<div class="input-container">
				<div class="input-cell">
					<input type="text" name="notadd3t" id="notadd3t" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0B80-\u0BFF.\/,]/g, '');" 
					pattern="[A-Za-z0-9\u0B80-\u0BFF./, ]+" placeholder="Only Tamil Letters and dot(.)" >
				</div>
			</div>
		</div>
	
	<?php
}
?>