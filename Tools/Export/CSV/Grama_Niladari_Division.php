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
$nowday  = date("Y-m-d");
$nowtime = date("H:i:s");

$_SESSION['totime'] = $nowtime;
$_SESSION['today']  = $nowday;

if (isset($_POST['export_btn'])) {
    
    $addyear = date("Y");
    $target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
        
    $file_path = $target_dir . "Tools_Grama_Niladhari_Division.txt";
        
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Export Grama Niladhari Division CSV File: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
            " by : - IP: " . ($ipadd ?? 'No IP') . 
            " - CN - " . ($clientna ?? '') . 
            " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
            " - DT: " . $nowday . " - " . $nowtime;
                
        fwrite($myfile, $txt);
        fclose($myfile);
    }
        
    $filename = "Grama_Niladhari_Division_" . date('Y-m-d') . ".csv";


    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '";');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    fputs($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'PC', 
        'PCName',
        'PCNameS', 
        'PCNameT', 
        'PCNameE', 
        'DistNo', 
        'DistName',
        'DistNameS', 
        'DistNameT', 
        'DistNameE',
		'DSDivCode',		
        'DSDivNo', 
        'DSDivName',
        'DSDivNameS', 
        'DSDivNameT', 
        'DSDivNameE', 		
        'LGCNo', 
		'LGCCode',
        'LGCName',
        'LGCNameS', 
        'LGCNameT', 
        'LGCNameE', 		
        'LandRegNo', 
        'LandRegName',
        'LandRegNameS', 
        'LandRegNameT', 
        'LandRegNameE', 	 
        'GN_Code', 	 
        'GN_Life_Code', 
        'GSDivNoName',
        'GSCode', 
        'GSDivNameS', 
        'GSDivNameT', 
        'GSDivNameE', 	
        'GSDivNo',		
        'AddLoger', 
        'AddDate', 
        'AddTime' 		
    ]);

    $sql = "SELECT *	
            FROM GS_Div ORDER BY GSDivNo";
    
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['PC'] ?? '',
            $row['PCName'] ?? '',
            $row['PCNameS'] ?? '',
            $row['PCNameT'] ?? '', 
            $row['PCNameE'] ?? '', 
            $row['DistNo'] ?? '',
            $row['DistName'] ?? '',
            $row['DistNameS'] ?? '',
            $row['DistNameT'] ?? '',
            $row['DistNameE'] ?? '',   
			$row['DSDivCode'] ?? '',    
			$row['DSDivNo'] ?? '',  
			$row['DSDivName'] ?? '',  
			$row['DSDivNameS'] ?? '',   
			$row['DSDivNameT'] ?? '',  
			$row['DSDivNameE'] ?? '', 
			$row['LGCNo'] ?? '',   
			$row['LGCCode'] ?? '',  
			$row['LGCName'] ?? '',  
			$row['LGCNameS'] ?? '',   
			$row['LGCNameT'] ?? '',  
			$row['LGCNameE'] ?? '', 
			$row['LandRegNo'] ?? '',
			$row['LandRegName'] ?? '',
			$row['LandRegNameS'] ?? '',
			$row['LandRegNameT'] ?? '',
			$row['LandRegNameE'] ?? '',	 
			$row['GN_Code'] ?? '', 
			$row['GN_Life_Code'] ?? '',
			$row['GSDivNoName'] ?? '',
			$row['GSCode'] ?? '',
			$row['GSDivNameS'] ?? '',
			$row['GSDivNameT'] ?? '',
			$row['GSDivNameE'] ?? '',	
			$row['GSDivNo'] ?? '',		
			$row['AddLoger'] ?? '',
			$row['AddDate'] ?? '', 
			$row['AddTime'] ?? ''			
        ]);
    }

    fclose($output);
    exit();
}
?>