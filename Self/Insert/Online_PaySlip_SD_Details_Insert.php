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

// Auto Log Off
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
    $my_id = $_SESSION['my_id'] ?? '';
    
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $PaySlipYear = date("Y");
    
    include_once ROOT_PATH_NOT ."DBPath/Conn_notspprd.php";
     if (isset($_POST['deedvalue'])) {
    
        
        $sqlUpdate = "UPDATE Pay_Slip_Temp SET 
                        LandValue = :deedvalue, StampDuty = :sd, StampDutyLetter = :sdword, PaidDate = :paydate, PaidBank = :paybank, PaidBranch = :paybranch, PaidMethod = :paymethord, AddDate = :nowday, AddTime = :nowtime 
                      WHERE ID = :my_id";
    
        $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);

        // 2. Foreach 
	    $deedvalue  = test_input($_POST['deedvalue'] ?? ''); $deedvalue = !empty($deedvalue) ? $deedvalue : null;
            $sd  = test_input($_POST['sd'] ?? '');$sd = !empty($sd) ? $sd : null;
            $sdword  = test_input($_POST['sdword'] ?? '');$sdword = !empty($sdword) ? $sdword : null;
            $paydate  = test_input($_POST['paydate'] ?? ''); $paydate = !empty($paydate) ? $paydate : null;
            $paybank  = test_input($_POST['paybank'] ?? ''); $paybank = !empty($paybank) ? $paybank : null;
            $paybranch  = test_input($_POST['paybranch'] ?? ''); $paybranch = !empty($paybranch) ? $paybranch : null;
            $paymethord  = test_input($_POST['paymethord'] ?? ''); $paymethord = !empty($paymethord) ? $paymethord : null;
            $nowday  = date("Y-m-d");
            $nowtime = date("H:i:s");
            
            $dataParams = [
                ':my_id'   => $my_id,
                ':deedvalue'     => $deedvalue,
                ':sd'    => $sd,
                ':sdword'    => $sdword,
                ':paydate'    => $paydate,
                ':paybank'    => $paybank,
                ':paybranch'    => $paybranch,
                ':paymethord'    => $paymethord,
                ':nowday'  => $nowday,
                ':nowtime' => $nowtime
            ];
    
            try {
                $stmtUpdate->execute($dataParams);
            } catch (PDOException $e) {
                die("Database Error: " . $e->getMessage());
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
            // Fix: file_exists 
            $myfile = fopen($target_dir . "history.txt", "a") or die("Unable to open Page History File!");
             
            $txt = "\n\nPay-in-Certificate ID : " . ($my_id ?? '');
            $txt .= "\nCreate Pay-in-Slip by : " . ($notuser ?? '') . " - IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
            if (!empty($deedvalue)) { $txt = $txt."\nConsideration : ".$deedvalue;}
            if (!empty($sd)) { $txt = $txt."\nSD : ".$sd;}
            if (!empty($sdword)) { $txt = $txt."\nSD Letter: ".$sdword;}
            if (!empty($paydate)) { $txt = $txt."\nPay Date : ".$paydate;}
            if (!empty($paybank)) { $txt = $txt."\nPay Bank : ".$paybank;}
            if (!empty($paybranch)) { $txt = $txt."\nPay Branch : ".$paybranch;}
            if (!empty($paymethord)) { $txt = $txt."\nPay Methord : ".$paymethord;}
                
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
    
    // Copy Data to PaySlip_Year
    $sql_ND = "SELECT * FROM Pay_Slip_Temp WHERE ID = :id AND AddLoger = :logger LIMIT 1";
    
    if ($stmt_ND = $pdo_notsl->prepare($sql_ND)) {
        
        $stmt_ND->bindParam(':id', $my_id, PDO::PARAM_INT);
        $stmt_ND->bindParam(':logger', $notuser, PDO::PARAM_STR);
        
        if ($stmt_ND->execute()) {
            $row_ND = $stmt_ND->fetch(PDO::FETCH_ASSOC);
            
            if ($row_ND) {
                $prereg_ND = $row_ND["PreReg"] ?? ''; $prereg_ND  = !empty($prereg_ND) ? $prereg_ND : null;
                $deed_ND = $row_ND["Written"] ?? ''; $deed_ND  = !empty($deed_ND) ? $deed_ND : null;
                $appstatus_ND = $row_ND["TaxPayerShortName"] ?? ''; $appstatus_ND  = !empty($appstatus_ND) ? $appstatus_ND : null;
                $appnic_ND = $row_ND["TaxPayerNIC"] ?? ''; $appnic_ND  = !empty($appnic_ND) ? $appnic_ND : null;
                $appname_ND = $row_ND["TaxPayerName"] ?? ''; $appname_ND  = !empty($appname_ND) ? $appname_ND : null;
                $appadd1_ND = $row_ND["TaxPayerAdd1"] ?? ''; $appadd1_ND  = !empty($appadd1_ND) ? $appadd1_ND : null;
                $appadd2_ND = $row_ND["TaxPayerAdd2"] ?? ''; $appadd2_ND  = !empty($appadd2_ND) ? $appadd2_ND : null;
                $appadd3_ND = $row_ND["TaxPayerAdd3"] ?? ''; $appadd3_ND  = !empty($appadd3_ND) ? $appadd3_ND : null;
                $apptel_ND = $row_ND["TaxPayerTelNo"] ?? ''; $apptel_ND  = !empty($apptel_ND) ? $apptel_ND : null;
                $appmob_ND = $row_ND["TaxPayerMobNo"] ?? ''; $appmob_ND  = !empty($appmob_ND) ? $appmob_ND : null;
                $appemail_ND = $row_ND["TaxPayerEmail"] ?? ''; $appemail_ND  = !empty($appemail_ND) ? $appemail_ND : null;
                
                $gtor_nic_ND = $row_ND["GtorNIC"] ?? ''; $gtor_nic_ND  = !empty($gtor_nic_ND) ? $gtor_nic_ND : null;
                $gtor_name_ND = $row_ND["GtorName"] ?? ''; $gtor_name_ND  = !empty($gtor_name_ND) ? $gtor_name_ND : null;
                $gtor_add1_ND = $row_ND["GtorAdd1"] ?? ''; $gtor_add1_ND  = !empty($gtor_add1_ND) ? $gtor_add1_ND : null;
                $gtor_add2_ND = $row_ND["GtorAdd2"] ?? ''; $gtor_add2_ND  = !empty($gtor_add2_ND) ? $gtor_add2_ND : null;
                $gtor_add3_ND = $row_ND["GtorAdd3"] ?? ''; $gtor_add3_ND  = !empty($gtor_add3_ND) ? $gtor_add3_ND : null;
                $gtor_tel_ND = $row_ND["GtorTel"] ?? ''; $gtor_tel_ND  = !empty($gtor_tel_ND) ? $gtor_tel_ND : null;
                $gtor_email_ND = $row_ND["GtorEmail"] ?? ''; $gtor_email_ND  = !empty($gtor_email_ND) ? $gtor_email_ND : null;
                $gtor_mob_ND = $row_ND["GtorMob"] ?? ''; $gtor_mob_ND  = !empty($gtor_mob_ND) ? $gtor_mob_ND : null;
                
                $gtee_nic_ND = $row_ND["GteeNIC"] ?? ''; $gtee_ND  = !empty($gtee_ND) ? $gtee_ND : null;
                $gtee_name_ND = $row_ND["GteeName"] ?? ''; $gtee_name_ND  = !empty($gtee_name_ND) ? $gtee_name_ND : null;
                $gtee_add1_ND = $row_ND["GteeAdd1"] ?? ''; $gtee_add1_ND  = !empty($gtee_add1_ND) ? $gtee_add1_ND : null;
                $gtee_add2_ND = $row_ND["GteeAdd2"] ?? ''; $gtee_add2_ND  = !empty($gtee_add2_ND) ? $gtee_add2_ND : null;
                $gtee_add3_ND = $row_ND["GteeAdd3"] ?? ''; $gtee_add3_ND  = !empty($gtee_add3_ND) ? $gtee_add3_ND : null;
                $gtee_tel_ND = $row_ND["GteeTel"] ?? ''; $gtee_tel_ND  = !empty($gtee_tel_ND) ? $gtee_tel_ND : null;
                $gtee_email_ND = $row_ND["GteeEmail"] ?? ''; $gtee_email_ND  = !empty($gtee_email_ND) ? $gtee_email_ND : null;
                $gtee_mob_ND = $row_ND["GteeMob"] ?? ''; $gtee_mob_ND  = !empty($gtee_mob_ND) ? $gtee_mob_ND : null;
                
                $PriorRegLandReg_ND = $row_ND["PriorRegLandReg"] ?? ''; $PriorRegLandReg_ND  = !empty($PriorRegLandReg_ND) ? $PriorRegLandReg_ND : null;
                $PriorRegTitle_ND = $row_ND["PriorRegTitle"] ?? ''; $PriorRegTitle_ND  = !empty($PriorRegTitle_ND) ? $PriorRegTitle_ND : null;
                $PriorRegNotName1_ND = $row_ND["PriorRegNotName1"] ?? ''; $PriorRegNotName1_ND  = !empty($PriorRegNotName1_ND) ? $PriorRegNotName1_ND : null;
                $PriorRegDeedNo1_ND = $row_ND["PriorRegDeedNo1"] ?? ''; $PriorRegDeedNo1_ND  = !empty($PriorRegDeedNo1_ND) ? $PriorRegDeedNo1_ND : null;
                $PriorRegDeedDate1_ND = $row_ND["PriorRegDeedDate1"] ?? ''; $PriorRegDeedDate1_ND = !empty($PriorRegDeedDate1_ND) ? $PriorRegDeedDate1_ND : null;
                $PriorRegTitleCerNo_ND = $row_ND["PriorRegTitleCerNo"] ?? ''; $PriorRegTitleCerNo_ND  = !empty($PriorRegTitleCerNo_ND) ? $PriorRegTitleCerNo_ND : null;
                
                $notcode_ND = $row_ND["NotaryCode"] ?? ''; $notcode_ND  = !empty($notcode_ND) ? $notcode_ND : null;
                $notname_ND = $row_ND["DeedNotary"] ?? ''; $notname_ND  = !empty($notname_ND) ? $notname_ND : null;
                $notadd_ND = $row_ND["DeedNotaryAddress"] ?? ''; $notadd_ND  = !empty($notadd_ND) ? $notadd_ND : null;
                $notmob_ND = $row_ND["DeedNotaryMob"] ?? ''; $notmob_ND  = !empty($notmob_ND) ? $notmob_ND : null;
                $notemail_ND = $row_ND["DeedNotaryEmail"] ?? ''; $notemail_ND  = !empty($notemail_ND) ? $notemail_ND : null;
                $deedno_ND = $row_ND["DeedNo"] ?? ''; $deedno_ND  = !empty($deedno_ND) ? $deedno_ND : null;
                $deeddate_ND = $row_ND["DeedDate"] ?? ''; $deeddate_ND  = !empty($deeddate_ND) ? $deeddate_ND : null;
                
                $TitleCerNo = $row_ND["TitleCerNo"] ?? ''; $TitleCerNo_ND  = !empty($TitleCerNo_ND) ? $TitleCerNo_ND : null;
                $TitleMapNo_ND = $row_ND["TitleMapNo"] ?? ''; $TitleMapNo_ND  = !empty($TitleMapNo_ND) ? $TitleMapNo_ND : null;
                $TitleZoneNo_ND = $row_ND["TitleZoneNo"] ?? ''; $TitleZoneNo_ND  = !empty($TitleZoneNo_ND) ? $TitleZoneNo_ND : null;
                $TitleLotNo_ND = $row_ND["TitleLotNo"] ?? '';  $TitleLotNo_ND  = !empty($TitleLotNo_ND) ? $TitleLotNo_ND : null;
                
                $pc_ND = $row_ND["PC"] ?? ''; $pc_ND  = !empty($pc_ND) ? $pc_ND : null;
                $dist_ND = $row_ND["Dist"] ?? ''; $dist_ND  = !empty($dist_ND) ? $dist_ND : null;
                $Paththu_ND = $row_ND["Paththu"] ?? ''; $Paththu_ND  = !empty($Paththu_ND) ? $Paththu_ND : null;
                $DSDiv_ND = $row_ND["DSDiv"] ?? ''; $DSDiv_ND  = !empty($DSDiv_ND) ? $DSDiv_ND : null;
                $LGA_ND = $row_ND["LGA"] ?? ''; $LGA_ND  = !empty($LGA_ND) ? $LGA_ND : null;
                $gscode_ND = $row_ND["GSDiv"] ?? ''; $gscode_ND  = !empty($gscode_ND) ? $gscode_ND : null;
                $Village_ND = $row_ND["Village"] ?? ''; $Village_ND  = !empty($Village_ND) ? $Village_ND : null;
                $LandName_ND = $row_ND["LandName"] ?? '';  $LandName_ND  = !empty($LandName_ND) ? $LandName_ND : null;
                
                $LandSizeA_ND = $row_ND["LandSizeA"] ?? ''; $LandSizeA_ND  = !empty($LandSizeA_ND) ? $LandSizeA_ND : null;
                $LandSizeR_ND = $row_ND["LandSizeR"] ?? ''; $LandSizeR_ND  = !empty($LandSizeR_ND) ? $LandSizeR_ND : null;
                $LandSizeP_ND = $row_ND["LandSizeP"] ?? ''; $LandSizeP_ND  = !empty($LandSizeP_ND) ? $LandSizeP_ND : null;
                $LandSizeH_ND = $row_ND["LandSizeH"] ?? ''; $LandSizeH_ND  = !empty($LandSizeH_ND) ? $LandSizeH_ND : null;
                $LandSizeO_ND = $row_ND["LandSizeO"] ?? ''; $LandSizeO_ND  = !empty($LandSizeO_ND) ? $LandSizeO_ND : null;
                $LandSizeU_ND = $row_ND["LandSizeU"] ?? ''; $LandSizeU_ND  = !empty($LandSizeU_ND) ? $LandSizeU_ND : null;
                $LandDet_ND = $row_ND["LandDet"] ?? ''; $LandDet_ND  = !empty($LandDet_ND) ? $LandDet_ND : null;
                $SurCode_ND = $row_ND["SurCode"] ?? ''; $SurCode_ND  = !empty($SurCode_ND) ? $SurCode_ND : null;
                $SurName_ND = $row_ND["SurName"] ?? ''; $SurName_ND  = !empty($SurName_ND) ? $SurName_ND : null;
                $SurDate_ND = $row_ND["SurDate"] ?? ''; $SurDate_ND  = !empty($SurDate_ND) ? $SurDate_ND : null;
                $SurPlanNo_ND = $row_ND["SurPlanNo"] ?? ''; $SurPlanNo_ND  = !empty($SurPlanNo_ND) ? $SurPlanNo_ND : null;
                $MapNo_ND = $row_ND["MapNo"] ?? ''; $MapNo_ND  = !empty($MapNo_ND) ? $MapNo_ND : null;
                $ParcelNo_ND = $row_ND["ParcelNo"] ?? ''; $ParcelNo_ND  = !empty($ParcelNo_ND) ? $ParcelNo_ND : null;
                $ZoneNo_ND = $row_ND["ZoneNo"] ?? ''; $ZoneNo_ND  = !empty($ZoneNo_ND) ? $ZoneNo_ND : null;
                $LotNo_ND = $row_ND["LotNo"] ?? ''; $LotNo_ND  = !empty($LotNo_ND) ? $LotNo_ND : null;
                $North_ND = $row_ND["North"] ?? ''; $North_ND  = !empty($North_ND) ? $North_ND : null;
                $East_ND = $row_ND["East"] ?? ''; $East_ND  = !empty($East_ND) ? $East_ND : null;
                $South_ND = $row_ND["South"] ?? ''; $South_ND  = !empty($South_ND) ? $South_ND : null;
                $West_ND = $row_ND["West"] ?? ''; $West_ND  = !empty($West_ND) ? $West_ND : null;
                $Zenith_ND = $row_ND["Zenith"] ?? ''; $Zenith_ND  = !empty($Zenith_ND) ? $Zenith_ND : null;
                $Nadir_ND = $row_ND["Nadir"] ?? ''; $Nadir_ND  = !empty($Nadir_ND) ? $Nadir_ND : null;

                
                $deedtype_ND = $row_ND["DeedType"] ?? ''; $deedtype_ND  = !empty($deedtype_ND) ? $deedtype_ND : null;
                $LandValue_ND = $row_ND["LandValue"] ?? ''; $LandValue_ND  = !empty($LandValue_ND) ? $LandValue_ND : null;
                $Tax_ND = $row_ND["Tax"] ?? ''; $Tax_ND  = !empty($Tax_ND) ? $Tax_ND : null;
                $Pen_ND = $row_ND["Pen"] ?? ''; $Pen_ND  = !empty($Pen_ND) ? $Pen_ND : null;
                $StampDuty_ND = $row_ND["StampDuty"] ?? ''; $StampDuty_ND  = !empty($StampDuty_ND) ? $StampDuty_ND : null;
                $StampDutyLetter_ND = $row_ND["StampDutyLetter"] ?? ''; $StampDutyLetter_ND  = !empty($StampDutyLetter_ND) ? $StampDutyLetter_ND : null;
                
                $PaidDate_ND = $row_ND["PaidDate"] ?? ''; $PaidDate_ND  = !empty($PaidDate_ND) ? $PaidDate_ND : null;
                $PaidBank_ND = $row_ND["PaidBank"] ?? ''; $PaidBank_ND  = !empty($PaidBank_ND) ? $PaidBank_ND : null;
                $PaidBranch_ND = $row_ND["PaidBranch"] ?? ''; $PaidBranch_ND  = !empty($PaidBranch_ND) ? $PaidBranch_ND : null;
                $PaidMethod_ND = $row_ND["PaidMethod"] ?? ''; $PaidMethod_ND  = !empty($PaidMethod_ND) ? $PaidMethod_ND : null;
            } else {
                $prereg_ND = $deed_ND = $appstatus_ND = $appnic_ND = $appname_ND = $appadd1_ND = $appadd2_ND =  $appadd3_ND = $apptel_ND = $appmob_ND = $appemail_ND = ""; 
                $gtor_nic_ND = $gtor_name_ND =  $gtor_add1_ND = $gtor_add2_ND = $gtor_add3_ND = $gtor_tel_ND = $gtor_email_ND = $gtor_mob_ND = "";
                $gtee_nic_ND = $gtee_name_ND = $gtee_add1_ND = $gtee_add2_ND = $gtee_add3_ND = $gtee_tel_ND = $gtee_email_ND = $gtee_mob_ND = "";
                $notcode_ND = $notname_ND = $notadd_ND = $notmob_ND = $notemail_ND = $deedno_ND = $deeddate_ND = "";
                $TitleCerNo = $TitleMapNo_ND = $TitleZoneNo_ND = $TitleLotNo_ND = "";
                $pc_ND = $dist_ND = $Paththu_ND = $DSDiv_ND = $LGA_ND = $gscode_ND = $Village_ND = $LandName_ND = "";
                $LandSizeA_ND = $LandSizeR_ND =  $LandSizeP_ND = $LandSizeH_ND = $LandSizeO_ND = $LandSizeU_ND = $LandDet_ND = $SurCode_ND = $SurName_ND = $SurDate_ND = "";
                $SurPlanNo_ND = $MapNo_ND = $ParcelNo_ND = $ZoneNo_ND = $LotNo_ND = "";
                $North_ND = $East_ND = $South_ND = $West_ND = $Zenith_ND = $Nadir_ND = "";
                $deedtype_ND = $LandValue_ND = $Tax_ND = $Pen_ND = $StampDuty_ND = $StampDutyLetter_ND = "";
                $PaidDate_ND = $PaidBank_ND = $PaidBranch_ND = $PaidMethod_ND = "";
            }
        }
    }

    // Add Data To PaySlip Year Table
    $tempno = $notcode_ND . "_" . $deedno_ND;
    $sql_Add_PaySlip = "INSERT INTO Pay_Slip_" . $PaySlipYear . " (
        PaySlip_SerialNo, PaySlipSerial, PreReg, Written, TaxPayerShortName, TaxPayerNIC, TaxPayerName, 
        TaxPayerAdd1, TaxPayerAdd2, TaxPayerAdd3, TaxPayerTelNo, TaxPayerMobNo, TaxPayerEmail, 
        GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, GtorTel, GtorMob, GtorEmail, 
        GteeNIC, GteeName, GteeAdd1, GteeAdd2, GteeAdd3, GteeTel, GteeMob, GteeEmail, 
        PriorRegLandReg, PriorRegTitle, PriorRegNotName1, PriorRegDeedNo1, PriorRegDeedDate1, PriorRegTitleCerNo, 
        NotaryCode, DeedNotary, DeedNotaryAddress, DeedNotaryMob, DeedNotaryEmail, DeedNo, DeedDate, 
        TitleCerNo, TitleMapNo, TitleZoneNo, TitleLotNo, PC, Dist, Paththu, DSDiv, LGA, GSDiv, Village, LandName, 
        LandSizeA, LandSizeR, LandSizeP, LandSizeH, LandSizeO, LandSizeU, LandDet, 
        SurCode, SurName, SurDate, SurPlanNo, MapNo, ParcelNo, ZoneNo, LotNo,  
        North, East, South, West, Zenith, Nadir, DeedType, LandValue, Tax, Pen, StampDuty, StampDutyLetter, 
        PaidDate, PaidBank, PaidBranch, PaidMethod, AddLoger, AddDate, AddTime
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, ?, ?, 
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?, ?
    )";
    
    try {
        $stmt_Add = $pdo_notsl->prepare($sql_Add_PaySlip);
        
        $data_parameters = [
            $tempno, $tempno, $prereg_ND, $deed_ND, $appstatus_ND, $appnic_ND, $appname_ND,
            $appadd1_ND, $appadd2_ND, $appadd3_ND, $apptel_ND, $appmob_ND, $appemail_ND,
            $gtor_nic_ND, $gtor_name_ND, $gtor_add1_ND, $gtor_add2_ND, $gtor_add3_ND, $gtor_tel_ND, $gtor_mob_ND, $gtor_email_ND,
            $gtee_nic_ND, $gtee_name_ND, $gtee_add1_ND, $gtee_add2_ND, $gtee_add3_ND, $gtee_tel_ND, $gtee_mob_ND, $gtee_email_ND,
            $PriorRegLandReg_ND, $PriorRegTitle_ND, $PriorRegNotName1_ND, $PriorRegDeedNo1_ND, $PriorRegDeedDate1_ND, $PriorRegTitleCerNo_ND,
            $notcode_ND, $notname_ND, $notadd_ND, $notmob_ND, $notemail_ND, $deedno_ND, $deeddate_ND,
            $TitleCerNo, $TitleMapNo_ND, $TitleZoneNo_ND, $TitleLotNo_ND, $pc_ND, $dist_ND, $Paththu_ND, $DSDiv_ND, $LGA_ND, $gscode_ND, $Village_ND, $LandName_ND,
            $LandSizeA_ND, $LandSizeR_ND, $LandSizeP_ND, $LandSizeH_ND, $LandSizeO_ND, $LandSizeU_ND, $LandDet_ND,
            $SurCode_ND, $SurName_ND, $SurDate_ND, $SurPlanNo_ND, $MapNo_ND, $ParcelNo_ND, $ZoneNo_ND, $LotNo_ND,
            $North_ND, $East_ND, $South_ND, $West_ND, $Zenith_ND, $Nadir_ND, $deedtype_ND, $LandValue_ND, $Tax_ND, $Pen_ND, $StampDuty_ND, $StampDutyLetter_ND,
            $PaidDate_ND, $PaidBank_ND, $PaidBranch_ND, $PaidMethod_ND, $notuser, $nowday, $nowtime
        ];
    
        if ($stmt_Add->execute($data_parameters)) {
            // 
        }
    
    } catch (PDOException $e) {
         die("Error inserting record: " . $e->getMessage());
    }
    
    $myfile = fopen($target_dir . "history.txt", "a") or die("Unable to open Page History File!");
    $txt = "\n\nPay-in-Certificate ID : " . ($my_id ?? '');
    $txt .= "\nCreate Pay-in-Slip by : " . ($notuser ?? '') . " - IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
    if (!empty($sql_Add_PaySlip)) { 
    $txt .= "\nSQL : " . $sql_Add_PaySlip;
    
    if (isset($data_parameters) && is_array($data_parameters)) {
        $txt .= "\nParameters : " . print_r($data_parameters, true);
    }
}
    
    fwrite($myfile, $txt);
    fclose($myfile);
    
    // Get ID
    $sql_FPS = "SELECT ID FROM Pay_Slip_" . $PaySlipYear . " WHERE PaySlip_SerialNo = :serial LIMIT 1";

    try {
        $stmt_FPS = $pdo_notsl->prepare($sql_FPS);
        $stmt_FPS->execute([':serial' => $tempno]);
        $fetched_id = $stmt_FPS->fetchColumn();
        $NoOfPaySlip = $fetched_id ? $fetched_id : null;
    
    } catch (PDOException $e) {
        // die("Error: " . $e->getMessage());
        $NoOfPaySlip = null;
    }
    
    // Get SD Type No of Slips and Create Pay Slip No
    $sqlNoOfPay = "SELECT ID FROM Pay_Slip_" . $PaySlipYear . " 
               WHERE PaySlipSType = :prefix 
                 AND ID < :no_of_pay_slip";

    try {
        $stmtNoOfPay = $pdo_notsl->prepare($sqlNoOfPay);
        
        $stmtNoOfPay->execute([
            ':prefix'          => trim($payslipprepix), 
            ':no_of_pay_slip'  => $NoOfPaySlip
        ]);
        
        $rowCount = $stmtNoOfPay->rowCount();
        $NoOfPaySlip_A = $rowCount + 1;
        
    } catch (PDOException $e) {
        $NoOfPaySlip_A = 1; 
    }

    // Create New Slip No
    
    $PSSS = str_pad($NoOfPaySlip_A, 9, "0", STR_PAD_LEFT);
    
    $PSY = substr($PaySlipYear, 2, 2);
    
    $PaySlipSerial = $payslipprepix . $PSY  . $PSSS;
                   
    $value = (string) $PaySlipSerial;
    $length = strlen($value);
    $parity = $length % 2;
    $sum = 0;
    
    for ($i = $length - 1; $i >= 0; --$i) {
        $char = $value[$i];
        if ($i % 2 != $parity) {
            $char *= 2;
            if ($char > 9) {
                $char -= 9;
            }
        }
        $sum += $char;
    }
    
    $checksum = ($sum * 9) % 10;
            
    $PaySlipSerialCheck = $PaySlipSerial . $checksum;
    	
    $PaySlipSerial = trim(chunk_split($PaySlipSerialCheck, 4, ' '));
    
    // Add Slip No to Payslip Year
    $sql_Update_Bank_Cert_Serial = "UPDATE Pay_Slip_" . $PaySlipYear . " 
        SET PaySlip_SerialNo = :serial_check, 
            PaySlipSYear = :psy, 
            PaySlipSType = :pst, 
            PaySlipSSerial = :psss, 
            PaySlipSerial = :serial 
        WHERE ID = :id AND AddLoger = :logger";
    
    try {
        $stmt_Update = $pdo_notsl->prepare($sql_Update_Bank_Cert_Serial);
        $execution_result = $stmt_Update->execute([
            ':serial_check' => $PaySlipSerialCheck,
            ':psy'          => $PSY,
            ':pst'          => $payslipprepix,
            ':psss'         => $PSSS,
            ':serial'       => $PaySlipSerial,
            ':id'           => $NoOfPaySlip,
            ':logger'       => $notuser
        ]);
        
        if ($execution_result) {
        }
    
    } catch (PDOException $e) {
         die("Update Error: " . $e->getMessage());
    }
    
    // Add Slip No to Temp Payslip
    $sql_Update_PaySlip_Temp = "UPDATE Pay_Slip_Temp 
        SET PaySlip_SerialNo = :serial_check, 
            PaySlipSYear = :psy, 
            PaySlipSType = :pst, 
            PaySlipSSerial = :psss, 
            FileNo_ID = :serial 
        WHERE (ID = :id OR PaySlipSerial = :id ) AND AddLoger = :logger";
    
    try {
        $stmt_Update_PaySlip_Temp = $pdo_notsl->prepare($sql_Update_PaySlip_Temp);
        $execution_result_PaySlip_Temp = $stmt_Update_PaySlip_Temp->execute([
            ':serial_check' => $PaySlipSerialCheck,
            ':psy'          => $PSY,
            ':pst'          => $payslipprepix,
            ':psss'         => $PSSS,
            ':serial'       => $PaySlipSerial,
            ':id'           => $my_id,
            ':logger'       => $notuser
        ]);
        
        if ($execution_result_PaySlip_Temp) {
        }
    
    } catch (PDOException $e) {
        // die("Update Error: " . $e->getMessage());
    }
    
    // Make Directory and Set
    $fnodir = str_replace("/","_", $PaySlipSerialCheck);
    $fnodir = str_replace(" ","_", $fnodir);
        
    $filenoyear = substr($fnodir,4,2);
    $target_dir = ROOT_PATH_NOT . "History/PaySlip/20" . $filenoyear ."/".$payslipprepix."/".$fnodir."/";
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true); 
    }
    
    // Save TrackerSite
    $siteid = $PaySlipSerialCheck."-".$notuser."-".$nowday."-".$nowtime;
    $sql_Add_Tracker = "INSERT INTO TrackerSite ( SiteID, Site, FileID, AddLoger, AddDate, AddTime
    ) VALUES (
        ?, ?, ?, ?, ?, ?
    )";
    
    try {
        $stmt_Add_Tracker = $pdo_notsl->prepare($sql_Add_Tracker);
        
        $data_parameters = [
           $siteid, $trackersite, $PaySlipSerialCheck, $notuser, $nowday, $nowtime
        ];
    
        if ($stmt_Add_Tracker->execute($data_parameters)) {  }
    
    } catch (PDOException $e) {
         die("Error inserting record: " . $e->getMessage());
    }
    
    // Get Tracker ID
    $sql_Track_ID = "SELECT ID FROM TrackerSite 
                 WHERE FileID = :serial 
                   AND AddLoger = :logger 
                 ORDER BY ID DESC 
                 LIMIT 1";

    try {
        $stmt_Track_ID = $pdo_notsl->prepare($sql_Track_ID);
        
        $stmt_Track_ID->execute([
            ':serial' => $PaySlipSerialCheck,
            ':logger' => $notuser
        ]);
        
        $track_id = $stmt_Track_ID->fetchColumn();
        $trackidno = $track_id ? $track_id : null;
    
    } catch (PDOException $e) {
        // die("Error: " . $e->getMessage());
        $trackidno = null;
    }
    
    // Create Site ID
    $random = rand(1, 10);
    $trackidno = (string)$trackidno;
    $trackidno .= $random; 
    
    $replacements = [
        "00" => "D", "01" => "x", "02" => "H", "03" => "y", "04" => "n", 
        "05" => "r", "06" => "w", "07" => "S", "08" => "q", "09" => "m", 
        "10" => "K", "11" => "z", "12" => "E", "13" => "B", "14" => "C", 
        "15" => "T", "16" => "k", "17" => "g", "18" => "R", "19" => "F", 
        "20" => "G", "21" => "X", "22" => "p", "23" => "u", "24" => "a", 
        "25" => "W", "26" => "Z", "27" => "Y",
        
        "1"  => "z", "2"  => "o", "3"  => "A", "4"  => "e", "5"  => "Q", 
        "6"  => "t", "7"  => "v", "8"  => "J", "9"  => "I", "0"  => "i"
    ];
    
    $trackidno = str_replace(array_keys($replacements), array_values($replacements), $trackidno);
    
    
    // Add SiteID to Tracker Site
    $sql_Update_Tracker_Site_ID = "UPDATE TrackerSite
        SET SiteID = :siteid WHERE FileID = :serial AND AddLoger = :logger";
    
    try {
        $stmt_Update_Tracker_Site_ID = $pdo_notsl->prepare($sql_Update_Tracker_Site_ID);
        $execution_result_Tracker_Site_ID = $stmt_Update_Tracker_Site_ID->execute([
            ':siteid' => $trackidno,
            ':serial'       => $PaySlipSerialCheck,
            ':logger'       => $notuser
        ]);
        
        if ($execution_result_Tracker_Site_ID) {
        }
    
    } catch (PDOException $e) {
        // die("Update Error: " . $e->getMessage());
    }
    
    // Create QR Code ///////////////////////
    $target_dirbar = $target_dir;
    $line  = $trakersorturl . "/" . $trackidno;
    $line1 = $target_dirbar . $fnodir . ".png";
    include_once ROOT_PATH_NOT . "QRCode/phpqrcode/qrlib.php";
    QRcode::png($line, $line1, "L", 5, 5);
        
    
    // Barcode Generation ///////////////////////////
    if (!empty($fnodir)) {
        $code_type    = 'code128';     // code128, code39, codabar
        $orientation  = 'horizontal';  // vertical, horizontal
        $size         = 30;            // String to Integer
        $text         = $fnodir;
        $sizefactor   = 1;
        $print        = false;         // 'false' string 
        $filepath     = $target_dir . "BC_" . $fnodir . ".png";
        
        include_once ROOT_PATH_NOT . "QRBarCode/barcode.php";
        //echo "AA"; exit;
        barcode($filepath, $text, $size, $orientation, $code_type, $print, $sizefactor);
    
    } else {
        echo '<div class="alert alert-danger">Enter dynamic reference number to generate barcode!</div>';
    }
    
    //?lang=$lang&tempno=$fnodir&appstatus=$appstatus&deed=$deed
    //echo $trackidno."-".$PaySlipSerial; 
    $_SESSION['mybankcertificateno'] = $PaySlipSerialCheck;
   // header("location:/Self/Print/SD_Self_Pay_in_Slip.php"); 
    header("location:/Print/Form/Bank_Certificate.php"); 
    exit;
?>