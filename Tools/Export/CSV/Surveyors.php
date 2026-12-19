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

if (isset($_POST['export_btn'])) {
    
    $addyear = date("Y");
    $target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
        
    $file_path = $target_dir . "Tools_Surveyors.txt";
        
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Export SurveyorsCSV File: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
            " by : - IP: " . ($ipadd ?? 'No IP') . 
            " - CN - " . ($clientna ?? '') . 
            " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
            " - DT: " . $nowday . " - " . $nowtime;
                
        fwrite($myfile, $txt);
        fclose($myfile);
    }
        
    $filename = "Surveyors_" . date('Y-m-d') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '";');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, [ 
		'SurNo', 
        'SurName',
        'SurFulNameS', 
        'SurFulNameT',
        'SurFulNameE',        
        'SurNameS', 
        'SurNameT',
        'SurNameE',
        'SurAdd1S', 
        'SurAdd1E',
        'SurAdd1T',
        'SurAdd2S',
        'SurAdd2E', 
        'SurAdd2T',		
        'SurAdd3S',
        'SurAdd3E',
        'SurAdd3T',
        'TelNo',
        'SMSNo',
        'EmailAdd',
        'Active',	
        'AddLoger', 
        'AddDate', 
        'AddTime' 
    ]);

    $sql = "SELECT * FROM sur_details ORDER BY SurNo";
    
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [	
			$row['SurNo'] ?? '',
			$row['SurName'] ?? '',
			$row['SurFulNameS'] ?? '',
			$row['SurFulNameT'] ?? '',
			$row['SurFulNameE'] ?? '', 
			$row['SurNameS'] ?? '',
			$row['SurNameT'] ?? '',
			$row['SurNameE'] ?? '',
			$row['SurAdd1S'] ?? '',
			$row['SurAdd1E'] ?? '',
			$row['SurAdd1T'] ?? '',
			$row['SurAdd2S'] ?? '',
			$row['SurAdd2E'] ?? '',
			$row['SurAdd2T'] ?? '',	
			$row['SurAdd3S'] ?? '',
			$row['SurAdd3E'] ?? '',
			$row['SurAdd3T'] ?? '',
			$row['TelNo'] ?? '',
			$row['SMSNo'] ?? '',
			$row['EmailAdd'] ?? '',	
			$row['Active'] ?? '',
			$row['AddLoger'] ?? '',
			$row['AddDate'] ?? '',
			$row['AddTime'] ?? '' 	
        ]);
    }

    fclose($output);
    exit();
}
?>