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
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

// Auto Log Off සැකසුම්
$inactivity_time = $logofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

      
	  if(isset($_GET["deednot"])) { $deednot = $_GET["deednot"] ?? ''; }
	 // echo "ASD".$deednot; exit;
    $lang = $_SESSION['offlang_sd'] ?? '';
   
	$titlehead = "Setting - Notary - Bank Certificate";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH, LinkA FROM Bank_Certificate_Dept_Prog ORDER BY No";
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
            $LineA[]  = $row["LinkA"];
            
            if ($lang === 'si') {
                $LineP[] = $row["WordS"];
            } elseif ($lang === 'ta') {
                $LineP[] = $row["WordT"];
            } else {
                $LineP[] = $row["WordE"];
            }
        }
    } else {
        echo "0 results - Bank Certificate";
    }

    $sqlNot = "SELECT NotaryCode, NotaryName, NotaryNameE, NotaryNameS, NotaryNameT, NotaryAdd1E, NotaryAdd1S, NotaryAdd1T, 
	NotaryAdd2E, NotaryAdd2S, NotaryAdd2T, NotaryAdd3E, NotaryAdd3S, NotaryAdd3T, TelNo, MobNo, EmailAdd
    FROM Notary_Details WHERE NotaryName = :username Limit 1"; 
                                
    $stmtNot = $pdo_notsl->prepare($sqlNot);
    $stmtNot->execute(['username' => $deednot]);
                                
	while ($rowNot = $stmtNot->fetch(PDO::FETCH_ASSOC)) {
        $notna = $rowNot['NotaryName']; 
		if ($lang =='en') { 
			$notadd1 = $rowNot['NotaryAdd1E'];
			$notadd2 = $rowNot['NotaryAdd2E'];
			$notadd3 = $rowNot['NotaryAdd3E']; }
		else if ($lang =='ta') { 
			$notadd1 = $rowNot['NotaryAdd1T'];
			$notadd2 = $rowNot['NotaryAdd2T'];
			$notadd3 = $rowNot['NotaryAdd3T']; }
		else { 
			$notadd1 = $rowNot['NotaryAdd1S'];
			$notadd2 = $rowNot['NotaryAdd2S'];
			$notadd3 = $rowNot['NotaryAdd3S']; }

		$nottelno = $rowNot['TelNo'];
		$notmobno = $rowNot['MobNo'];
		$notemailadd = $rowNot['EmailAdd'];
	}
   ?>
   
   
   <div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[11] ." -> ".$titlehead." - Line 11"; ?>" ><?php echo $LineP[11]; ?> :</div>
                    
        <div class="input-container">
            <div class="input-cell">
                <input type="text" name="notadd1" id="notadd1" value ="<?php echo $notadd1; ?>" placeholder="" onkeyup = "CheckDataPreReg(this.value,'notadd1')" maxlength="250">
            </div>
            <div id="PreRegCheck" style="margin-top: 1px; margin-left: 1px;"></div>
                        
			<div class="input-cell">
                <input type="text" name="notadd2" id="notadd2"  value ="<?php echo $notadd2; ?>" placeholder="" maxlength="250">
            </div>
                    
			<div class="input-cell">
                <input type="text" name="notadd3" id="notadd3"  value ="<?php echo $notadd3; ?>" placeholder=""  maxlength="50">
            </div>
        </div>
	</div>
	<div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[12] ." -> ".$titlehead." - Line 12"; ?>" ><?php echo $LineP[12]; ?> :</div>
                    
        <div class="input-container">
			<div class="input-cell">
                <input type="text" name="nottel" id="nottel" value ="<?php echo $nottelno; ?>" placeholder="" maxlength="10">
            </div>
        </div> 
	</div> 
               
	<div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[13] ." -> ".$titlehead." - Line 13"; ?>" ><?php echo $LineP[13]; ?> :</div>
                    
        <div class="input-container">
            <div class="input-cell">
                <input type="text" name="notmob" id="notmob" value ="<?php echo $notmobno; ?>" placeholder="" maxlength="10">
            </div>
        </div> 
    </div> 
                
    <div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[14] ." -> ".$titlehead." - Line 14"; ?>" ><?php echo $LineP[14]; ?> :</div>
                    
        <div class="input-container">
            <div class="input-cell">
                <input type="text" name="notemail" id="notemail" value ="<?php echo $notemailadd; ?>" placeholder="" maxlength="50">
            </div>
        </div> 
    </div> 
