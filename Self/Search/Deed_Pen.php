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

$inactivity_time = $logofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

if (isset($_GET["deedno"])) { $deedno = $_GET["deedno"]; }
if (isset($_GET["deeddate"])) { $deeddate = $_GET["deeddate"]; }

if (empty($deeddate) || $deeddate == '0000-00-00') { exit; }
    
  
$notuser = isset($_SESSION['offuse_sd']) ? $_SESSION['offuse_sd'] : '';
if ($notuser == '') { header("Location:/index.php"); exit; }

$lang = isset($_SESSION['offlang_sd']) ? $_SESSION['offlang_sd'] : 'en';
if (isset($_GET['lang']) && !empty($_GET['lang'])) {
    $lang = $_GET['lang'];
}

/////////////////////////////////////////////////////////////////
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

date_default_timezone_set("Asia/Colombo");

$todays = date("Y-m-d");

$startTimeStamp = strtotime($deeddate);
$endTimeStamp = strtotime($todays);
$timeDiff = $endTimeStamp - $startTimeStamp;

$interval = $timeDiff / 86400;  
$interval = $interval + 1;

if ($interval > 14) {
    $safe_deeddate = htmlspecialchars($deeddate, ENT_QUOTES, 'UTF-8');
    $safe_todays = htmlspecialchars($todays, ENT_QUOTES, 'UTF-8');
    $safe_interval = htmlspecialchars($interval, ENT_QUOTES, 'UTF-8');

    echo "<table style='width: 100%;'>";
	echo "<tr><td style='width: 60%;' title='" . $LineP[23] . " -> " . $titlehead . " - Line 23'><span class='style3'>" . ($LineP[23] ?? '') . "</span></td><td style='width: 40%;'><span class='style3'>" . $safe_deeddate . "</span></td></tr>";
    echo "<tr><td></td><td title='" . $LineP[24] . " -> " . $titlehead . " - Line 24'><label id='DeedPayDatePenL'><span class='style3'>" . ($LineP[24] ?? '') . "</span></label></td></tr>";
    echo "<tr><td title='" . $LineP[25] . " -> " . $titlehead . " - Line 25'><label id='DeedPayDatePen1L'><span class='style3'>" . ($LineP[25] ?? '') . "</span></label></td> <td><label id='DeedPayableDatePen1L'><span    	class='style3'>$safe_todays</span></label></td></tr>";
    echo "<tr><td title='" . $LineP[26] . " -> " . $titlehead . " - Line 26'><label id='DeedPayableDatePenL'><span class='style3'>" . ($LineP[26] ?? '') . "</span></label></td><td><label id='DeedLatedayPen1L'><span 	class='style3'>$safe_interval</span></label></td></tr>";
    echo "<tr><td colspan='2' title='" . $LineP[27] . " -> " . $titlehead . " - Line 27'><label id='DeedLatedayPenL'><span class='style3'>" . ($LineP[27] ?? '') . "</span></label></td></tr>";
    echo "<tr><td colspan='2' title='" . $LineP[28] . " -> " . $titlehead . " - Line 28'><label id='DeedLatedayPenL2'><span class='style3'>" . ($LineP[28] ?? '') . "</span></label></td></tr>";
    echo "</table>";
}
?>