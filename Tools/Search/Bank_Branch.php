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
        
    if(isset($_GET["bankbranchno"])) {$branchno = test_input($_GET["bankbranchno"]); }
    $branchno = preg_replace('/\s/', '',$branchno);

    if ($branchno == '00') { echo "Pl. Insert Correct Branch"; exit;}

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
    $titlehead = "Setting - Comman - Bank Branch";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH FROM Bank_And_Branch_Dept_Prog ORDER BY No";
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
        echo "0 results - Bank And Branch";
    }
    
    
	if ($branchno =='AA' ) {

		echo "<table style='width: 100% ';>";			
			
			echo "<tr><td title='$LineP[2] . -> .$titlehead. - Line 2'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[2] </span> </label></td>";        
			echo"<td>";

				echo "<select name='bank' id='bank' style='font-size: 18px; width: 95%;'>"; 
				
    			echo "<option value='00'>" . htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8') . "</option>";
			
				$sqlpc = "SELECT BankCode, BankNameS, BankNameE, BankNameT 
						FROM bank_name 
						WHERE ((BankNameS <> '' OR BankNameE <> '' OR BankNameT <> '' ) )
						GROUP BY BankCode, BankNameS, BankNameE, BankNameT 
						ORDER BY BankNameE";

				$stmtpc = $pdo_notsl->prepare($sqlpc);
				$stmtpc->execute();

				while ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
					$pcnoA = $rowpc['BankCode'];
					$pcnameA = $rowpc['BankNameE']." ".$rowpc['BankNameS']." ".$rowpc['BankNameT'];					

					if (!empty($pcnameA)) {
						echo "<option value='" . htmlspecialchars($pcnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($pcnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";				
			
			
			echo "<tr><td title='$LineP[9] . -> .$titlehead. - Line 9'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[9] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"branchcode\" id=\"branchcode\" value = '' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[7] . -> .$titlehead. - Line 7'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[7] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"branchnames\" id=\"branchnames\" value = '' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"branchnamet\" id=\"branchnamet\" value = '' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"branchnamee\" id=\"branchnamee\" value = '' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Save'> </td> </tr>";
		echo "</table>";
	}
	else {
    
		$sqlds = "SELECT * FROM bank_branch_name WHERE BranchCode = :branchno";
		$stmtds = $pdo_notsl->prepare($sqlds);

		$stmtds->execute([':branchno' => $branchno]);

		$rowds = $stmtds->fetch(PDO::FETCH_ASSOC);

		$bankcode    = '';
		$branchcode  = '';
		$branchname  = '';    
		$branchnames = '';
		$branchnamet = '';
		$branchnamee = '';

		if ($rowds) {
			$bankcode    = $rowds['Bank'] ?? '';
			$branchcode  = $rowds['BankBranchCode'] ?? '';
			$branchname  = $rowds['BranchAll'] ?? '';    
			$branchnames = $rowds['BranchNameS'] ?? '';
			$branchnamet = $rowds['BranchNameT'] ?? '';
			$branchnamee = $rowds['BranchNameE'] ?? '';
		}

		// 2. Fetch Bank Details
		$bankname = '';

		if (!empty($bankcode)) {
			$sqlbank = "SELECT BankCode, BankNameS, BankNameE, BankNameT 
						FROM bank_name 
						WHERE BankCode = :bankcode 
						  AND (BankNameS <> '' OR BankNameE <> '' OR BankNameT <> '')
						GROUP BY BankCode, BankNameS, BankNameE, BankNameT 
						ORDER BY BankNameE";

			$stmtbank = $pdo_notsl->prepare($sqlbank);
			$stmtbank->execute([':bankcode' => $bankcode]);

			$rowbank = $stmtbank->fetch(PDO::FETCH_ASSOC);

			if ($rowbank) {
				$bankcode = $rowbank['BankCode'];
				
				$bankname = trim(($rowbank['BankNameE'] ?? '') . ' ' . ($rowbank['BankNameS'] ?? '') . ' ' . ($rowbank['BankNameT'] ?? ''));
			}
		}
					
		echo "<table style='width: 100% ';>";			
			
			echo "<tr><td title='$LineP[2] . -> .$titlehead. - Line 2'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[2] </span> </label></td>";        
			echo"<td>";

				echo "<select name='bank' id='bank' style='font-size: 18px; width: 95%;'>"; 
				
					echo "<option value='" . htmlspecialchars($bankcode, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($bankname, ENT_QUOTES, 'UTF-8') . "</option>\n";

				$sqldist = "SELECT BankCode, BankNameS, BankNameE, BankNameT 
						FROM bank_name 
						WHERE ((BankNameS <> '' OR BankNameE <> '' OR BankNameT <> '' ) )
						GROUP BY BankCode, BankNameS, BankNameE, BankNameT 
						ORDER BY BankNameE";

				
				$stmtdist = $pdo_notsl->prepare($sqldist);
				$stmtdist->execute();

				while ($rowdist = $stmtdist->fetch(PDO::FETCH_ASSOC)) {
					$distnoA = $rowdist['BankCode'];
					$distnameA = $rowdist['BankNameE']." ".$rowdist['BankNameS']." ".$rowdist['BankNameT'];
					

					if (!empty($distnameA)) {
						echo "<option value='" . htmlspecialchars($distnoA, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($distnameA, ENT_QUOTES, 'UTF-8') . "</option>\n";
					}
				}

				echo "</select>";
			echo "</td></tr> ";
			
			echo "<tr><td title='$LineP[9] . -> .$titlehead. - Line 9'><label id=\"DeedNoL\" style='width: 25% '; > <span class=\"style4\">$LineP[9] </span> </label></td>";
			echo"<td style='width: 75% ';> <input type=\"text\" name=\"branchcode\" id=\"branchcode\" value = '$branchcode' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
						
			echo "<tr><td title='$LineP[7] . -> .$titlehead. - Line 7'><label id=\"DeedDateL\"> <span class=\"style4\">$LineP[7] </span> </label></td>";        
			echo"<td> <input type=\"text\" name=\"branchnames\" id=\"branchnames\" value = '$branchnames' placeholder='" . htmlspecialchars($langs) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"branchnamet\" id=\"branchnamet\" value = '$branchnamet' placeholder='" . htmlspecialchars($langt) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
			
			echo "<tr><td></td>";        
			echo"<td> <input type=\"text\" name=\"branchnamee\" id=\"branchnamee\" value = '$branchnamee' placeholder='" . htmlspecialchars($lange) . "' STYLE = \"font-size: 18px; width: 97%;\" /> </td></tr> ";
				
			echo "<tr> <td> </td> <td> </td> <td> <input type='submit' value='Replace'> </td> </tr>";
		echo "</table>";
	} 


?>