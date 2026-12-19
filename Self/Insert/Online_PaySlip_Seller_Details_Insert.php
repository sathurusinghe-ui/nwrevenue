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
    $ipadd = $_SESSION['ipadd'];
    $clientna = $_SESSION['clientna'];
    $conna = $_SESSION['conna'];
    $cityna = $_SESSION['cityna'];
    $my_id = $_SESSION['my_id'];
    
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $PaySlipYear = date("Y");
    
    include_once ROOT_PATH_NOT ."DBPath/Conn_notspprd.php";
    if (isset($_POST['seller_nic'])) {
    
        $sqlUpdate = "UPDATE Pay_Slip_Temp SET 
                        GtorNIC = :nic, GtorName = :name, GtorAdd1 = :add1, 
                        GtorAdd2 = :add2, GtorAdd3 = :add3, GtorTel = :tel, 
                        GtorMob = :mob, GtorEmail = :email, AddDate = :nowday, AddTime = :nowtime 
                      WHERE ID = :my_id";
    
        $sqlInsert = "INSERT INTO Pay_Slip_Temp (
                        PaySlipSerial, GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, 
                        GtorTel, GtorMob, GtorEmail, AddDate, AddTime
                      ) VALUES (
                        :my_id, :nic, :name, :add1, :add2, :add3, 
                        :tel, :mob, :email, :nowday, :nowtime
                      )";
                      
        $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);
        $stmtInsert = $pdo_notsl->prepare($sqlInsert);

        foreach ($_POST['seller_nic'] as $index => $nic) {
            
            $nic   = test_input($nic);
            $name  = test_input($_POST['seller_name'][$index] ?? '');
            $add1  = test_input($_POST['seller_add1'][$index] ?? '');
            $add2  = test_input($_POST['seller_add2'][$index] ?? '');
            $add3  = test_input($_POST['seller_add3'][$index] ?? '');
            $tel   = test_input($_POST['seller_tel'][$index] ?? '');
            $mob   = test_input($_POST['seller_mob'][$index] ?? '');
            $email = test_input($_POST['seller_email'][$index] ?? '');
    
            $nowday  = date("Y-m-d");
            $nowtime = date("H:i:s");
            
            $dataParams = [
                ':my_id'   => $my_id,
                ':nic'     => $nic,
                ':name'    => $name,
                ':add1'    => $add1,
                ':add2'    => $add2,
                ':add3'    => $add3,
                ':tel'     => $tel,
                ':mob'     => $mob,
                ':email'   => $email,
                ':nowday'  => $nowday,
                ':nowtime' => $nowtime
            ];
    
            try {
                if ($index === 0) {
                    $stmtUpdate->execute($dataParams);
                } else {
                    $stmtInsert->execute($dataParams);
                }
            } catch (PDOException $e) {
                die("Database Error: " . $e->getMessage());
            }
            
            // Get Name Lang and Insert to NIC
            $niclen = strlen($nic);

            if ($niclen == 10 || $niclen == 12) {
                $detected_lang = 'si'; 
                
                if (preg_match('/[\x{0D80}-\x{0DFF}]/u', $name)) {
                    $detected_lang = 'si'; 
                } else if (preg_match('/[\x{0B80}-\x{0BFF}]/u', $name)) {
                    $detected_lang = 'ta'; 
                } else if (preg_match('/^[a-zA-Z\s.]+$/', $name)) {
                    $detected_lang = 'en';
                } else {
                    $detected_lang = ($lang == 'en' || $lang == 'ta') ? $lang : 'si';
                }
            
                try {
                    $sqlNICCh = "SELECT NICReg FROM NICReg WHERE NICReg = :nic";
                    $stmtCh = $pdo_notsl->prepare($sqlNICCh);
                    $stmtCh->execute([':nic' => $nic]);
                    
                    if ($stmtCh->fetch()) {
                        
                        if ($detected_lang == 'en') {
                            $sqlNICEdit = "UPDATE NICReg SET NameE= :name, Add1E= :add1, Add2E= :add2, Add3E= :add3, TelNo= :tel, MobNo= :mob, Email= :email, AddLoger= :notuser, AddDate= :nowday, AddTime= :nowtime WHERE NICReg = :nic";
                        } else if ($detected_lang == 'ta') {
                            $sqlNICEdit = "UPDATE NICReg SET NameT= :name, Add1T= :add1, Add2T= :add2, Add3T= :add3, TelNo= :tel, MobNo= :mob, Email= :email, AddLoger= :notuser, AddDate= :nowday, AddTime= :nowtime WHERE NICReg = :nic";
                        } else {
                            $sqlNICEdit = "UPDATE NICReg SET NameS= :name, Add1S= :add1, Add2S= :add2, Add3S= :add3, TelNo= :tel, MobNo= :mob, Email= :email, AddLoger= :notuser, AddDate= :nowday, AddTime= :nowtime WHERE NICReg = :nic";
                        }
                        
                        $stmtEdit = $pdo_notsl->prepare($sqlNICEdit);
                        $stmtEdit->execute([
                            ':name'    => $name,
                            ':add1'    => $add1,
                            ':add2'    => $add2,
                            ':add3'    => $add3,
                            ':tel'     => $tel,
                            ':mob'     => $mob,
                            ':email'   => $email,
                            ':notuser' => $notuser,
                            ':nowday'  => $nowday,
                            ':nowtime' => $nowtime,
                            ':nic'     => $nic
                        ]);
            
                    } else {
                        
                        if ($detected_lang == 'en') {
                            $sqlNICAdd = "INSERT INTO NICReg (NICReg, NameE, Add1E, Add2E, Add3E, TelNo, MobNo, Email, AddLoger, AddDate, AddTime) VALUES (:nic, :name, :add1, :add2, :add3, :tel, :mob, :email, :notuser, :nowday, :nowtime)";
                        } else if ($detected_lang == 'ta') {
                            $sqlNICAdd = "INSERT INTO NICReg (NICReg, NameT, Add1T, Add2T, Add3T, TelNo, MobNo, Email, AddLoger, AddDate, AddTime) VALUES (:nic, :name, :add1, :add2, :add3, :tel, :mob, :email, :notuser, :nowday, :nowtime)";
                        } else {
                            $sqlNICAdd = "INSERT INTO NICReg (NICReg, NameS, Add1S, Add2S, Add3S, TelNo, MobNo, Email, AddLoger, AddDate, AddTime) VALUES (:nic, :name, :add1, :add2, :add3, :tel, :mob, :email, :notuser, :nowday, :nowtime)";
                        }
                        
                        $stmtAdd = $pdo_notsl->prepare($sqlNICAdd);
                        $stmtAdd->execute([
                            ':nic'     => $nic,
                            ':name'    => $name,
                            ':add1'    => $add1,
                            ':add2'    => $add2,
                            ':add3'    => $add3,
                            ':tel'     => $tel,
                            ':mob'     => $mob,
                            ':email'   => $email,
                            ':notuser' => $notuser,
                            ':nowday'  => $nowday,
                            ':nowtime' => $nowtime
                        ]);
                    }
                    
                } catch (PDOException $e) {
                    die("NIC Setup Database Error: " . $e->getMessage());
                }
            }
            
            
            // Write Page History
            $PaySlipYear = date("Y");
            $PayMonth = date("F");
            $filenoyear = substr($PaySlipYear, 2, 2);
                
            $target_dir = ROOT_PATH_NOT . "History/PaySlip/Temp/20" . $filenoyear . "/".$PayMonth."/";
            $target_dir_user = ROOT_PATH_NOT . "History/User/20" . $filenoyear . "/";
            
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true); 
            }
            if (!is_dir($target_dir_user)) {
                mkdir($target_dir_user, 0755, true); 
            }
                
            // Write Page History
            $myfile = fopen($target_dir . "history.txt", "a") or die("Unable to open Page History File!");
             
            $txt = "\n\nPay-in-Certificate ID : " . ($my_id ?? '');
            $txt .= "\nCreate Pay-in-Slip by : " . ($notuser ?? '') . " - IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
            if (!empty($nic)) { $txt = $txt."\nGtor NIC : ".$nic;}
            if (!empty($name)) { $txt = $txt."\nGtor Name : ".$name;}
            if (!empty($add1) || !empty($add2) || !empty($add3)) { $txt = $txt."\nGtor Add : ".$add1.", ".$add2.", ".$add3;}
            if (!empty($tel)) { $txt = $txt."\nGtor Tel : ".$tel;}
            if (!empty($mob)) { $txt = $txt."\nGtor Mob : ".$mob;}
            if (!empty($email)) { $txt = $txt."\nGtor Email : ".$email;}
                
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
        }
        
        header("Location: /Self/Add/Online_PaySlip_Buyer_Details.php");
        exit;
    }
?>
