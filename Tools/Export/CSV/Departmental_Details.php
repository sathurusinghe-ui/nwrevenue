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
    
    // Log History only when export button is clicked
    $addyear = date("Y");
    $target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
        
    $file_path = $target_dir . "Tools_Department_Details.txt";
        
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Export Department Details CSV File: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
            " by : - IP: " . ($ipadd ?? 'No IP') . 
            " - CN - " . ($clientna ?? '') . 
            " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
            " - DT: " . $nowday . " - " . $nowtime;
                
        fwrite($myfile, $txt);
        fclose($myfile);
    }
        
    $filename = "Department_Details_" . date('Y-m-d') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '";');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // UTF-8 BOM for Sinhala/Tamil character rendering in MS Excel
    fputs($output, "\xEF\xBB\xBF");

    // CSV Header with all table columns
    fputcsv($output, [
        'OffNo', 
        'OffNameS', 
        'OffNameT', 
        'OffNameE', 
        'OffAdd1S', 
        'OffAdd1T', 
        'OffAdd1E', 
        'OffAdd2S', 
        'OffAdd2T', 
        'OffAdd2E', 
        'OffAdd3S', 
        'OffAdd3T', 
        'OffAdd3E', 
        'OffTelNo1', 
        'OffTelNo2', 
        'OffTelNo3', 
        'OffFaxNo', 
        'OffEmailAdd', 
        'OffWeb', 
        'OffSMSNo', 
        'DeptHeadNameS', 
        'DeptHeadNameT', 
        'DeptHeadNameE', 
        'DeptHeadPostS', 
        'DeptHeadPostT', 
        'DeptHeadPostE', 
        'DeptHeadTelNo', 
        'DeptHeadFaxNo', 
        'DeptHeadEmailAdd', 
        'OffHeadNameS', 
        'OffHeadNameT', 
        'OffHeadNameE', 
        'OffHeadPostS', 
        'OffHeadPostT', 
        'OffHeadPostE', 
        'OffHeadTelNo', 
        'OffHeadFaxNo', 
        'OffHeadEmailAdd', 
        'AddLoger', 
        'AddDate', 
        'AddTime'
    ]);

    $sql = "SELECT * FROM dep_details ORDER BY OffNo";
    
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['OffNo'] ?? '',
            $row['OffNameS'] ?? '',
            $row['OffNameT'] ?? '',
            $row['OffNameE'] ?? '',
            $row['OffAdd1S'] ?? '',
            $row['OffAdd1T'] ?? '',
            $row['OffAdd1E'] ?? '',
            $row['OffAdd2S'] ?? '',
            $row['OffAdd2T'] ?? '',
            $row['OffAdd2E'] ?? '',
            $row['OffAdd3S'] ?? '',
            $row['OffAdd3T'] ?? '',
            $row['OffAdd3E'] ?? '',
            $row['OffTelNo1'] ?? '',
            $row['OffTelNo2'] ?? '',
            $row['OffTelNo3'] ?? '',
            $row['OffFaxNo'] ?? '',
            $row['OffEmailAdd'] ?? '',
            $row['OffWeb'] ?? '',
            $row['OffSMSNo'] ?? '',
            $row['DeptHeadNameS'] ?? '',
            $row['DeptHeadNameT'] ?? '',
            $row['DeptHeadNameE'] ?? '',
            $row['DeptHeadPostS'] ?? '',
            $row['DeptHeadPostT'] ?? '',
            $row['DeptHeadPostE'] ?? '',
            $row['DeptHeadTelNo'] ?? '',
            $row['DeptHeadFaxNo'] ?? '',
            $row['DeptHeadEmailAdd'] ?? '',
            $row['OffHeadNameS'] ?? '',
            $row['OffHeadNameT'] ?? '',
            $row['OffHeadNameE'] ?? '',
            $row['OffHeadPostS'] ?? '',
            $row['OffHeadPostT'] ?? '',
            $row['OffHeadPostE'] ?? '',
            $row['OffHeadTelNo'] ?? '',
            $row['OffHeadFaxNo'] ?? '',
            $row['OffHeadEmailAdd'] ?? '',
            $row['AddLoger'] ?? '',
            $row['AddDate'] ?? '',
            $row['AddTime'] ?? ''
        ]);
    }

    fclose($output);
    exit();
}
?>