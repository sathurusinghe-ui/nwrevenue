<?php
ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";

if (session_status() === PHP_SESSION_NONE) {
    require_once ROOT_PATH_NOT . 'DBPath/SessionHandler.php';
    $handler = new DatabaseSessionHandler($pdo_notsl);
    session_set_save_handler($handler, true); // Syntax error (comment tag) එක ඉවත් කරන ලදී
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

$offid        = $_SESSION['offuseid_sd'] ?? '';
$offper       = $_SESSION['offper_sd'] ?? '';
$offoffno     = $_SESSION['offno_sd'] ?? ''; 
$lang         = $_SESSION['lang_sd'] ?? 'en';
$userdist     = $_SESSION['userdist_sd'] ?? ''; 

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';
$writehistory = $_SESSION['writehistory'] ?? '';

if (isset($_GET['searchby'])) {
    $searchby = test_input($_GET['searchby']);
    if ($searchby === '') { exit(); }
        
    $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; 
    
	$titlehead = "Setting - Comman - New User";
	
	$sql  = "SELECT * FROM New_User_Dept_Prog ORDER BY No";
	$stmt = $pdo_notsl->prepare($sql);
	$stmt->execute();

	if ($stmt->rowCount() > 0) {
		while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
			$LineE[] = $row["WordE"];
			$LineS[] = $row["WordS"];
			$LineT[] = $row["WordT"];
			$LineH[] = $row["WordH"];
			
			if ($lang === 'si') {
				$LineP[] = $row["WordS"];
			} elseif ($lang === 'ta') {
				$LineP[] = $row["WordT"];
			} else {
				$LineP[] = $row["WordE"];
			}
		}
	}

    echo "<table class='table table-borderless'>";
	$validSearches = ['NICNO', 'LANDNOTNO', 'NAME', 'ADDRESS', 'NAMEANDADDRESS', 'TELNO', 'EMAIL', 'USERNAME'];

	if (in_array($searchby, $validSearches, true)) { 
		$titleAttr47 = htmlspecialchars(($LineP[47] ?? '') . " -> " . ($titlehead ?? '') . " - Line 47", ENT_QUOTES, 'UTF-8');
		$cellText47  = htmlspecialchars($LineP[47] ?? 'Keyword', ENT_QUOTES, 'UTF-8');
		
		$titleAttr48 = htmlspecialchars(($LineP[48] ?? '') . " -> " . ($titlehead ?? '') . " - Line 48", ENT_QUOTES, 'UTF-8');
		$cellText48  = htmlspecialchars($LineP[48] ?? '', ENT_QUOTES, 'UTF-8');

		echo "<tr>";
		echo "<td width='20%' title='{$titleAttr47}'>{$cellText47}</td>";
		echo "<td width='80%'><input type='text' name='keyword' value='' id='keyword' class='form-control' autocomplete='off' /></td>"; 
		echo "</tr>";
		
		echo "<tr>";     
		echo "<td width='20%' title='{$titleAttr48}'>{$cellText48}</td>";
		echo "<td width='80%'><input type='number' name='nodisplay' value='1000' id='nodisplay' class='form-control' autocomplete='off' /></td>";
		echo "</tr>";
		
		echo "<tr> <td colspan='2'><br>";
            echo "<input type='button' name='view1' value='Get Result' id='view1' class='btn btn-warning btn-sm view_data1' />";
        echo "</td> </tr>";
	}
	else {
		echo "<tr> <td colspan='2'><br>";
            echo "<input type='button' name='view2' value='Get Result' id='view2' class='btn btn-warning btn-sm view_data2' />";
        echo "</td> </tr>";
	}
    ?>
    
    </table>
    <?php
    if (isset($conn_prd)) {
        mysqli_close($conn_prd);
    }
} else { 
    echo 'Error!'; 
}
?>