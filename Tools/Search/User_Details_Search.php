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

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';

$userna = $_GET['q'] ?? '';


if ($userna !== '') {
    include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php"; 	
	
	$titlehead = "Setting - Comman - New User";
	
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
	

    $sql = "SELECT ID, NotaryCode, NICNo, NotaryName, Activation, Block, InvalidAtt FROM Notary_Details WHERE UserName = ?";
	$stmt = $pdo_notsl->prepare($sql);
	$stmt->execute([$userna]);

	if ($rowdt = $stmt->fetch(PDO::FETCH_ASSOC)) {
		$landregno = $rowdt['NotaryCode'] ?? '';
		$notfullname = $rowdt['NotaryName'] ?? '';
		$notnicno = $rowdt['NICNo'] ?? '';		
		$activation = $rowdt['Activation'] ?? '';
		$block = $rowdt['Block'] ?? '';
		$invalidatt = $rowdt['InvalidAtt'] ?? '';
		
		 echo "<table>";
            echo "<tr> <td> $LineP[15] </td> <td> : </td> <td> $userna </td> </tr> ";
            echo "<tr> <td>  $LineP[2] </td> <td> : </td> <td> $landregno </td> </tr> ";
            echo "<tr> <td>  $LineP[7] </td> <td> : </td> <td> $notnicno </td> </tr> ";
            echo "<tr> <td>  $LineP[9] </td> <td> : </td> <td> $notfullname </td> </tr> ";
            if ($invalidatt >= '4') { echo "<tr> <td>  $LineP[52] </td> <td> : </td> <td> $invalidatt </td> </tr> "; }
		echo "</table>";

		$stmt = null;
		$pdo_notsl = null;
	}
	else {
		$sql = "SELECT ID, NICNo, FullNameE, FullNameS, FullNameT, OfficeNo, Activation, Block, InvalidAtt FROM User_All WHERE UserName = ?";
		$stmt = $pdo_notsl->prepare($sql);
		$stmt->execute([$userna]);

		if ($rowdt = $stmt->fetch(PDO::FETCH_ASSOC)) {
			$landregno = $rowdt['OfficeNo'] ?? '';
			$notfullname = $rowdt['FullNameE'] ?? '';
			$notfullname .= $rowdt['FullNameS'] ?? '';
			$notfullname .= $rowdt['FullNameT'] ?? '';
			$notnicno = $rowdt['NICNo'] ?? '';	
			$activation = $rowdt['Activation'] ?? '';
			$block = $rowdt['Block'] ?? '';
			$invalidatt = $rowdt['InvalidAtt'] ?? '';
		
			 echo "<table>";
				echo "<tr> <td> $LineP[15] </td> <td> : </td> <td> $userna </td> </tr> ";
				echo "<tr> <td>  $LineP[23] </td> <td> : </td> <td> $landregno </td> </tr> ";
				echo "<tr> <td>  $LineP[7] </td> <td> : </td> <td> $notnicno </td> </tr> ";
				echo "<tr> <td>  $LineP[9] </td> <td> : </td> <td> $notfullname </td> </tr> ";
				if ($invalidatt >= '4') { echo "<tr> <td>  $LineP[52] </td> <td> : </td> <td> $invalidatt </td> </tr> "; }
			echo "</table>";

			$stmt = null;
			$pdo_notsl = null;
		}
	}
	?>
	
		<div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[51] ." -> ".$titlehead." - Line 51"; ?>" ><?php echo htmlspecialchars($LineP[51] ?? 'Action', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
            <div style="width: 75%;">
                <select name="actinact" id="actinact" class="province-select" required style="width: 95%; padding: 10px; font-size: 16px;" >
                    <option value="">-- Select Action --</option>
					<?php 
					if (($activation ?? '') == '1' OR ($block ?? '') == '1' OR $invalidatt >= '4' ) {
						echo "<option value='Act'>Active</option>";
					}                       
					if (($activation ?? '') == '2' OR ($block ?? '') == '0') {
						echo "<option value='InAct'>Inactive</option>";
					}
					if (($activation ?? '') == '1' OR ($block ?? '') == '1') {  
						echo "<option value='Rem'>Remove</option>";
					} 
					?>				
                </select>
            </div>
        </div>
		
	<?php
}

?>

