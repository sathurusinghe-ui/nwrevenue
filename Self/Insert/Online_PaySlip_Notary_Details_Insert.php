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
	
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /Self/Add/Bank_Certificate_Check_For_First_Copy.php");
    exit();
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '',$_POST['csrf_token'])) {
    die("Security Error: Invalid CSRF Token.");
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

      
    $notuser = $_SESSION['offuse_sd'] ?? '';
    if ($notuser == '') { 
        header("Location: ".$provwebhttp); 
        exit;
    }
    $notper = $_SESSION['offper_sd'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $PaySlipYear = date("Y");
    
    $prereg = ''; $deed = ''; $deedtype = ''; $notna = '';
    $notadd1 = ''; $notadd2 = ''; $notadd3 = '';
    $nottel = ''; $notmob = ''; $notemail = '';
    $deedno = ''; $deeddate = ''; $written_code = '';

    if(isset($_POST["prereg"])) { $prereg = test_input($_POST["prereg"]); }
    if(isset($_POST["deed"])) { $deed = test_input($_POST["deed"]); }
    $prereg = str_replace(" ","",$prereg);
    
    if(isset($_POST["deedtype"])) { $deedtype = test_input($_POST["deedtype"]); }
 
    if(isset($_POST["nottitle"])) { $notna = test_input($_POST["nottitle"]); }
//	echo $deedtype."-".$notna; exit;
    if(isset($_POST["notadd1"])) { $notadd1 = test_input($_POST["notadd1"]); }
    if(isset($_POST["notadd2"])) { $notadd2 = test_input($_POST["notadd2"]); }
    if(isset($_POST["notadd3"])) { $notadd3 = test_input($_POST["notadd3"]); }
    $deednotadd = $notadd1.", ".$notadd2.", ".$notadd3;
    if(isset($_POST["nottel"])) { $nottel = test_input($_POST["nottel"]); }
    if(isset($_POST["notmob"])) { $notmob = test_input($_POST["notmob"]); }
    if(isset($_POST["notemail"])) { $notemail = test_input($_POST["notemail"]); }
    
    if(isset($_POST["deedno"])) { $deedno = test_input($_POST["deedno"]); }
    if(isset($_POST["deeddate"])) { $deeddate = test_input($_POST["deeddate"]); }
  
    if ($deed == 'deed') { 
        $written_code = 'D';
    } elseif ($deed == 'title') { 
        $written_code = 'T';
    }
    
    if (strlen(trim($deedno)) < 1) { echo "Pl. Insert Deed No"; exit; }
    if (strlen(trim($notna)) < 1) { echo "Pl. Insert Notary Name"; exit; }
    if (strlen(trim($deedtype)) < 1) { echo "Pl. Insert Nature of Instrument"; exit; }
    if (strlen(trim($deeddate)) < 1) { echo "Pl. Insert Date of Deed"; exit; }
    
    include_once ROOT_PATH_NOT ."DBPath/Conn_notspprd.php";
    
    $notcode = '';
    if (!empty($notna)) { 
        $sqlNot = "SELECT NotaryCode, NotaryName 
                   FROM Notary_Details 
                   WHERE NotaryNameE LIKE :usernamee 
                      OR NotaryNameS LIKE :usernames 
                      OR NotaryNameT LIKE :usernamet 
                      OR NotaryName  LIKE :username"; 
    
        $stmtNot = $pdo_notsl->prepare($sqlNot);
        
        $searchTerm = "%" . $notna . "%";
        
        $stmtNot->execute([
            'usernamee' => $searchTerm, 
            'usernames' => $searchTerm, 
            'usernamet' => $searchTerm, 
            'username'  => $searchTerm 
        ]);
        
        if ($rowNot = $stmtNot->fetch(PDO::FETCH_ASSOC)) {
            $notcode = $rowNot['NotaryCode']; 
            $notna   = $rowNot['NotaryName']; 
        }
    }
    
    //echo "Ad." . $notcode; 
    //exit;
    
    $sql_PaySlip_Notary_Details = "INSERT INTO Pay_Slip_Temp (PreReg, Written, TaxpayerName, TaxpayerAdd1, TaxpayerMobNo, TaxpayerEmail, NotaryCode, DeedNotary, DeedNotaryAddress, DeedNotaryMob, DeedNotaryEmail, DeedNo, DeedDate, DeedType, AddLoger, AddDate, AddTime) 
                VALUES (:prereg, :written, :taxpayername, :taxpayeradd1, :taxpayermobno, :taxpayeremail, :notarycode, :deednotary, :deednotadd, :deednotmob, :deednotemail, :deedno, :deeddate, :deedtype, :addloger, :adddate, :addtime)";
                        
    $stmt_PaySlip_Notary_Details = $pdo_notsl->prepare($sql_PaySlip_Notary_Details);
    $stmt_PaySlip_Notary_Details->execute([
        'prereg'        => $prereg,
        'written'       => $deed,
        'taxpayername'   => $notna,
        'taxpayeradd1' => $deednotadd,
        'taxpayermobno'         => $notmob,
        'taxpayeremail'         => $notemail,
        'notarycode'       => $notcode,
        'deednotary'      => $notna,
        'deednotadd'      => $deednotadd,
        'deednotmob'      => $notmob,
        'deednotemail'      => $notemail,
        'deedno'      => $deedno,
        'deeddate'      => $deeddate,
        'deedtype'      => $deedtype,
        'addloger'      => $notuser,
        'adddate'      => $nowday,
        'addtime'      => $nowtime
    ]);
     
    // Get Temp ID   
    $sql_temp_id = "SELECT ID FROM Pay_Slip_Temp WHERE AddLoger = :username AND AddDate = :adddate ORDER BY ID DESC LIMIT 1"; 
                                
    $stmt_temp_id = $pdo_notsl->prepare($sql_temp_id);
    $stmt_temp_id->execute([
        'username' => $notuser, 
        'adddate'  => $nowday
    ]);
                                    
    if ($row_temp_id = $stmt_temp_id->fetch(PDO::FETCH_ASSOC)) {
        $my_id = $row_temp_id['ID']; 
    } else {
        $my_id = '';
    }
    
    // Write Page History
    $PaySlipYear = date("Y");
    $PayMonth = date("F");
    $filenoyear = substr($PaySlipYear, 2, 2);
        
    // 1. Fix:
    $target_dir = ROOT_PATH_NOT . "History/PaySlip/Temp/20" . $filenoyear . "/".$PayMonth."/";
    $target_dir_user = ROOT_PATH_NOT . "History/User/20" . $filenoyear . "/";
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true); 
    }
    if (!is_dir($target_dir_user)) {
        mkdir($target_dir_user, 0755, true); 
    }
        
    // Write Page History
    // Fix:
    $myfile = fopen($target_dir . "history.txt", "a") or die("Unable to open Page History File!");
    
    $txt = "\n\nPay-in-Certificate ID : " . ($my_id ?? '');
    $txt .= "\nCreate Pay-in-Slip by : " . ($notuser ?? '') . " - IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
    
    if (!empty($prereg)) { $txt .= "\nPre Reg : " . $prereg; }
    if (!empty($deed)) { $txt .= "\nWritten : " . $deed; }
    if (!empty($notna)) { $txt .= "\nTaxpayer Name : " . $notna; }
    if (!empty($deednotadd)) { $txt .= "\nTaxpayer Add : " . $deednotadd; }
    if (!empty($notmob)) { $txt .= "\nTaxpayer Mob No : " . $notmob; }
    if (!empty($notemail)) { $txt .= "\nTaxpayer Email : " . $notemail; }
    
    if (!empty($notcode) || !empty($notna)) { $txt .= "\nDeed Notary : " . $notna . "(" . $notcode . ")"; }
    if (!empty($deednotadd)) { $txt .= "\nDeed Notary Add : " . $deednotadd; }
    if (!empty($notmob)) { $txt .= "\nDeed Notary Mob : " . $notmob; }
    if (!empty($notemail)) { $txt .= "\nDeed Notary Email : " . $notemail; }
    if (!empty($deedno)) { $txt .= "\nDeed No : " . $deedno; }
    if (!empty($deeddate)) { $txt .= "\nDeed Date : " . $deeddate; }
    if (!empty($deedtype)) { $txt .= "\nDeed Type : " . $deedtype; }
        
    fwrite($myfile, $txt);
    fclose($myfile);
    
    
    // Write User History
    $notusera = str_replace("/", "_", $notuser);
    
    $myfile_user = fopen($target_dir_user . $notusera . ".txt", "a") or die("Unable to open User History File!");
    $txt_user = "\nCreate Bank Certificate With : " . ($my_id ?? '') . "- IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
    
    fwrite($myfile_user, $txt_user);
    fclose($myfile_user);
    // End - Logging Details
        
    $_SESSION['my_id'] = $my_id;
    
    // Fix 2: Redirect
    header("Location: /Self/Add/Online_PaySlip_Seller_Details.php");
    exit;
?>
