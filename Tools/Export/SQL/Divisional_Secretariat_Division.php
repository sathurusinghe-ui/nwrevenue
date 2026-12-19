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

$offper = $_SESSION['offper_sd'] ?? '';
// Permission Check
if ($offper !== 'DeptSup' && $offper !== 'DeptAdm') { 
    header("Location: " . $provwebhttp);  
    exit(); 
}   
    
$offid     = $_SESSION['offuseid_sd'] ?? '';
$offoffno  = $_SESSION['offno_sd'] ?? ''; 
$lang      = $_SESSION['offlang_sd'] ?? 'en';

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';
$writehistory = $_SESSION['writehistory'] ?? '';
    
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $PaySlipYear = date("Y");
    
    $_SESSION['totime'] = $nowtime;
    $_SESSION['today'] = $nowday;

	// History
	$addyear = date("Y");
	$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
	if (!is_dir($target_dir)) {
		mkdir($target_dir, 0755, true);
	} 
		
	$file_path = $target_dir . "Tools_Divisional_Secretariat_Division.txt";
		
	if ($myfile = @fopen($file_path, "a")) {
		$txt = PHP_EOL . "Log to Export Divisional Secretariat Division SQL File: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
			" by :  - IP: " . ($ipadd ?? 'No IP') . 
			" - CN - " . ($clientna ?? '') . 
			" - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
			" - DT: " . $nowday . " - " . $nowtime;
				
		fwrite($myfile, $txt);
		fclose($myfile);
	}
	
if (isset($_POST['export_btn'])) {
    	
    $table_name = "GS_Div";
    $filename =$table_name . "_backup_" . date('Y-m-d') . ".sql";

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";

    echo "-- ==============================================\r\n";
    echo "-- Database Table Backup: " . $table_name . "\r\n";
    echo "-- Generated Date: " . date('Y-m-d H:i:s') . "\r\n";
    echo "-- ==============================================\r\n\n";

    $stmtCreate =$pdo_notsl->query("SHOW CREATE TABLE `$table_name`");
    $rowCreate =$stmtCreate->fetch(PDO::FETCH_ASSOC);

    if ($rowCreate) {
        echo "DROP TABLE IF EXISTS `$table_name`;\r\n";
        echo $rowCreate['Create Table'] . ";\r\n\n";
    }
	
    $stmtData =$pdo_notsl->query("SELECT * FROM `$table_name`");
    
    while ($row =$stmtData->fetch(PDO::FETCH_ASSOC)) {        
		
        $escaped_values = array_map(function($value) use ($pdo_notsl) {
            if ($value === null) {
                return 'NULL';
            }
            return $pdo_notsl->quote($value);
        }, array_values($row));

        $columns = "`" . implode("`, `", array_keys($row)) . "`";
        $values  = implode(", ", $escaped_values);

        echo "INSERT INTO `$table_name` ($columns) VALUES ($values);\r\n";
    }

    exit();
}
?>