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
    
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}
    function test_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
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
    $notpro = $_SESSION['notprovince'] ?? '';
     $notpro = '3';
     
    $my_id = $_SESSION['my_id'] ?? '';
    $arrivaltime = $_SESSION['totime'] ?? '';
    $arrivaldate = $_SESSION['today'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    $notlang = $_SESSION['offlang_sd'] ?? 'si';
    $marq = $_SESSION['marq'] ?? '';
    
    $writeHistory=''; $weblang=''; $ipcon ='';
    
    $writeHistory = $_SESSION['writeHistory'] ?? '';
    $weblang = $_SESSION['weblang'] ?? '';

    //$lang='en';
    if (isset($_GET['lang']) ) { $lang= $_GET['lang'];}
    else {$lang = $_SESSION['weblang'];}
    if ($lang == '') { $lang = 'si'; }
    $_SESSION['lang'] = $lang;
    
    $gen ='';
    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."";
    $add_time="".date("H:i:s")."";
    $todays = "".date("Y-m-d")."";
    $add_timeF="".date("H:i:s A");
    $add_timeH="".date("H")."";
    $add_timeM="".date("i")."";
    $add_day="".date("l")."";
    $ampm = substr($add_timeF, -2);
    $add_Year="".date("Y")."";

    
    $NID =''; $mediam='';

    include_once ROOT_PATH_NOT ."DBPath/Conn_notspprd.php";
    
    if ($writeHistory =='0' || $writeHistory =='' || $weblang <> $lang){
         $target_dir = ROOT_PATH_NOT . "History/Web/" . $add_Year . "/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        } 
        
        $file_path = $target_dir . "Online_SD_Pay_in_Slip.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to Online SD Pay in Slip Land Details: " . ($notuser ?? 'Unknown') . " " . ($lang ?? '') . " by :  - IP: " . ($ipadd ?? 'No IP') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . " - DT: " . ($add_date ?? date("Y-m-d")) . " - " . ($add_time ?? date("H:i:s"));
            fwrite($myfile, $txt);
            fclose($myfile);
        } else {
            error_log("Unable to write web history log to: " . $file_path);
        }
        
        $writeHistory = (int)$writeHistory + 1;
        $_SESSION['writeHistory']=$writeHistory;
        $_SESSION['weblang']=$lang;
        
        $formlang = "Online_SD_Pay_in_Slip_Land_Details-".$lang;
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ipdate = $ipadd."-".$add_date."-".$formlang."-".$add_time;
        
        try {
            $sqlBlackList = "INSERT INTO WebSite (IPDateForm, IP, CN, Con, City, LogDate, LogTime, LogPage) VALUES (:ipdateform, :connaip, :cn, :con, :city, :logdate, :logtime, :logpage)";
            $stmtBlackList = $pdo_notsl->prepare($sqlBlackList);
        
            $stmtBlackList->execute([
                'ipdateform' => $ipdate,
                'connaip'    => $ipadd,
                'cn'         => $clientna,
                'con'        => $conna,
                'city'       => $cityna,
                'logdate'    => $add_date,
                'logtime'    => $add_time,
                'logpage'    => $formlang
            ]);
        } catch (PDOException $e) {
            echo "Database Error: " . $e->getMessage();
            exit();
        }
        
    }

    ////////////////////////////////////Views .........................
    
    $formlang = "Online_SD_Pay_in_Slip_Land_Details-".$lang;
    $sqlViewDaily = "SELECT COUNT(*) FROM WebSite WHERE LogPage = :formlang";
    if ($stmtViewDaily = $pdo_notsl->prepare($sqlViewDaily)) {
        $stmtViewDaily->bindParam(':formlang', $formlang, PDO::PARAM_STR);
        if ($stmtViewDaily->execute()) {
            $ViewDaily = $stmtViewDaily->fetchColumn();
        }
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
            
            if ($notlang === 'si') {
                $LineP[] = $row["WordS"];
            } elseif ($notlang === 'ta') {
                $LineP[] = $row["WordT"];
            } else {
                $LineP[] = $row["WordE"];
            }
        }
    } else {
        echo "0 results - Bank Certificate";
    }

?>

<style type="text/css">
.container1 { padding: 1px; width: 80%; max-width: 950px; margin: auto; }
body { background-image: linear-gradient(#d27979, white); background-repeat: no-repeat; background-attachment: fixed; background-size: cover; }
#StafSi { background-image: linear-gradient(#144faa, #ff6006); }
.req_s { color: #FF0000; }
.collapsible { background-color: #cc00cc; color: white; cursor: pointer; padding: 18px; width: 100%; border: none; text-align: left; outline: none; font-size: 20px; }
.active, .collapsible:hover { background-color: #660066; }
.collapsible:after { content: '\002B'; color: white; font-weight: bold; float: right; margin-left: 5px; }
.active:after { content: "\2212"; }
.contentcol { padding: 0 18px; display: none; overflow: hidden; background-color: #f1f1f1; font-size: 18px; }
.buttonnext { display: block; width: 100%; padding: 12px 20px; font-size: 16px; font-weight: bold; border: none; border-radius: 5px; cursor: pointer; box-sizing: border-box; background-color: #007bff; color: white; transition: background 0.3s; margin-top: 15px; }
.buttonnext:hover { background-color: #0056b3; }
.buttonadd { display: inline-block; background-color: #28a745; width: 25%; color: white; padding: 10px 15px; font-size: 15px; font-weight: bold; border: none; border-radius: 4px; cursor: pointer; margin-bottom: 15px; }
.buttonadd:hover { background-color: #218838; }
.buttonremove { background-color: #dc3545; color: white; padding: 5px 10px; font-size: 12px; border: none; border-radius: 3px; cursor: pointer; float: right; }
.seller-block { background: rgba(255, 255, 255, 0.9); padding: 15px; border-radius: 5px; margin-bottom: 15px; border-left: 5px solid #660050; }
</style>


<!DOCTYPE html>
<html>
    
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" charset="UTF-8">
     <?php 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/first.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/select2.min.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/chosen.min.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/Index_CSS.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/font-awesome.min.css'>"; 
    
    echo "<script src=\"" . $provwebhttp . "/CSS/jquery.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/chosen.jquery.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/select2.min.js\"></script>";
    ?>
    
    <?php echo "<link rel='stylesheet' href='" . htmlspecialchars($provwebhttp, ENT_QUOTES, 'UTF-8') . "/CSS/first.css'>"; ?>
	
	<script> 
		$(document).ready(function () { 
			//Select2 
			$(".country").select2({ 
				maximumSelectionLength: 1, 
			}); 
			//Chosen 
			$(".country1").chosen({ 
				max_selected_options: 1, 
			}); 
		}); 
	</script> 

<?php
    if (isset($_GET['lang']) ) { $lang= $_GET['lang'];}
    $_SESSION['lang'] = $lang;
    echo "<title> $LineP[2] </title>"; 
?>



</head>
<body>
    
<?php
   
	$forms = $provwebhttp.'Self/Add/Online_PaySlip_Land_Details.php';
    
    if ($lang == 'si') {
        include ROOT_PATH_NOT . "Login/header.php";
        include ROOT_PATH_NOT . "Login/menuEn.php";

    }
   else if ($lang == 'ta') {
        include ROOT_PATH_NOT . "Login/header.php";
        include ROOT_PATH_NOT . "Login/menuEn.php";

    }
    else {
        include ROOT_PATH_NOT . "Login/header.php";
        include ROOT_PATH_NOT . "Login/menuEn.php";
    }
	
    
     // Get Notary and Deed Details
    $sql_Not_Deed = "SELECT PreReg, DeedNotary, DeedNotaryAddress, DeedNotaryMob, DeedNotaryEmail, DeedNo, DeedDate, DeedType, GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, GtorTel, GtorMob, GtorEmail, GteeNIC, GteeName, GteeAdd1, GteeAdd2, GteeAdd3, GteeTel, GteeMob, GteeEmail FROM Pay_Slip_Temp WHERE ID = :my_id LIMIT 1";

    if ($stmt_Not_Deed = $pdo_notsl->prepare($sql_Not_Deed)) {
        $stmt_Not_Deed->bindParam(':my_id', $my_id, PDO::PARAM_STR);
        
        if ($stmt_Not_Deed->execute()) {
            $row_Not_Deed = $stmt_Not_Deed->fetch(PDO::FETCH_ASSOC);
            
            if ($row_Not_Deed) {
                $prereg_Not_Deed = $row_Not_Deed["PreReg"];
                $notname_Not_Deed = $row_Not_Deed["DeedNotary"];
                $notadd_Not_Deed = $row_Not_Deed["DeedNotaryAddress"];
                $notmob_Not_Deed = $row_Not_Deed["DeedNotaryMob"];
                $notemail_Not_Deed = $row_Not_Deed["DeedNotaryEmail"];
                $deedno_Not_Deed = $row_Not_Deed["DeedNo"];
                $deeddate_Not_Deed = $row_Not_Deed["DeedDate"];
                $deedtype_Not_Deed = $row_Not_Deed["DeedType"];
                
                $gtor_nic_Not_Deed = $row_Not_Deed["GtorNIC"];
                $gtor_name_Not_Deed = $row_Not_Deed["GtorName"];
                $gtor_add1_Not_Deed = $row_Not_Deed["GtorAdd1"];
                $gtor_add2_Not_Deed = $row_Not_Deed["GtorAdd2"];
                $gtor_add3_Not_Deed = $row_Not_Deed["GtorAdd3"];
                $gtor_tel_Not_Deed = $row_Not_Deed["GtorTel"];
                $gtor_email_Not_Deed = $row_Not_Deed["GtorEmail"];
                $gtor_mob_Not_Deed = $row_Not_Deed["GtorMob"];
                            
                $gtee_nic_Not_Deed = $row_Not_Deed["GteeNIC"];
                $gtee_name_Not_Deed = $row_Not_Deed["GteeName"];
                $gtee_add1_Not_Deed = $row_Not_Deed["GteeAdd1"];
                $gtee_add2_Not_Deed = $row_Not_Deed["GteeAdd2"];
                $gtee_add3_Not_Deed = $row_Not_Deed["GteeAdd3"];
                $gtee_tel_Not_Deed = $row_Not_Deed["GteeTel"];
                $gtee_email_Not_Deed = $row_Not_Deed["GteeEmail"];
                $gtee_mob_Not_Deed = $row_Not_Deed["GteeMob"];
                
            } else {
                $prereg_Not_Deed = '';
                $notname_Not_Deed = '';
                $notadd_Not_Deed = '';
                $notmob_Not_Deed = '';
                $notemail_Not_Deed = '';
                $deedno_Not_Deed = '';
                $deeddate_Not_Deed = '';
                $deedtype_Not_Deed = '';
                $gtor_nic_Not_Deed = '';
                $gtor_name_Not_Deed = '';
                $gtor_add1_Not_Deed = '';
                $gtor_add2_Not_Deed = '';
                $gtor_add3_Not_Deed = '';
                $gtor_tel_Not_Deed = '';
                $gtor_email_Not_Deed = '';
                $gtor_mob_Not_Deed = '';
                
                $gtee_nic_Not_Deed = '';
                $gtee_name_Not_Deed = '';
                $gtee_add1_Not_Deed = '';
                $gtee_add2_Not_Deed = '';
                $gtee_add3_Not_Deed = '';
                $gtee_tel_Not_Deed = '';
                $gtee_email_Not_Deed = '';
                $gtee_mob_Not_Deed = '';
            }
        }
    }
    
     $sql_dt = "SELECT Code, NatureE, NatureS, NatureT FROM deed_type WHERE Code = :deedtype LIMIT 1";

    if ($stmt_dt = $pdo_notsl->prepare($sql_dt)) {
        $stmt_dt->bindParam(':deedtype', $deedtype_Not_Deed, PDO::PARAM_STR);
        
        if ($stmt_dt->execute()) {
            $row_dt = $stmt_dt->fetch(PDO::FETCH_ASSOC);
            
            if ($row_dt) {
                if ($notlang == 'en'){ $nature_Not_Deed = $row_dt['NatureE'];}
                else if ($notlang == 'ta'){ $nature_Not_Deed = $row_dt['NatureT'];}
                else { $nature_Not_Deed = $row_dt['NatureS'];}
                
            } else {
                $nature_Not_Deed = '';
            }
        }
    }

    
    echo "<div  id='StafSi' class ='container1'>";
    
    echo "<h1> $LineP[2]</h1>";
    
    echo "<button type='button' class='collapsible'>$LineP[2]</button>";
    echo "<div class='contentcol'>";
        echo "<table>";
            echo "<tr> <td> $LineP[7] </td> <td> : </td> <td>$prereg_Not_Deed </td> </tr> ";
            echo "<tr> <td colspan ='3'> <label id='GteeNameL'><span class='style3'> $LineP[9] </span> </label></td> </tr> ";
            echo "<tr> <td> $LineP[10] </td> <td> : </td> <td>$notname_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[11] </td> <td> : </td> <td>$notadd_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[13] </td> <td> : </td> <td>$notmob_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[14] </td> <td> : </td> <td>$notemail_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[15] </td> <td> : </td> <td>$deedno_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[16] </td> <td> : </td> <td>$deeddate_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[29] </td> <td> : </td> <td>$nature_Not_Deed </td> </tr> ";
            
            if ($deedtype_Not_Deed == 'DT001' || $deedtype_Not_Deed == 'DT007'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[33]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT002'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[34]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT003' || $deedtype_Not_Deed == 'DT004' || $deedtype_Not_Deed == 'DT011'){ 
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[35]</span> </label></td> </tr>"; }
            else { 
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[36]</span> </label></td> </tr>"; }
            echo "<tr> <td> $LineP[43] </td> <td> : </td> <td>$gtor_nic_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[44] </td> <td> : </td> <td>$gtor_name_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[45] </td> <td> : </td> <td>$gtor_add1_Not_Deed, $gtor_add2_Not_Deed, $gtor_add3_Not_Deed </td> </tr> "; 
            if ($gtor_tel_Not_Deed <>'') { echo "<tr> <td> $LineP[46] </td> <td> : </td> <td>$gtor_tel_Not_Deed </td> </tr>"; }
            if ($gtor_mob_Not_Deed <>'') { echo "<tr> <td> $LineP[47] </td> <td> : </td> <td>$gtor_mob_Not_Deed </td> </tr>"; }
            if ($gtor_email_Not_Deed <>'') { echo "<tr> <td> $LineP[48] </td> <td> : </td> <td>$gtor_email_Not_Deed </td> </tr>"; }
            
            if ($deedtype_Not_Deed == 'DT001' || $deedtype_Not_Deed == 'DT007'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[38]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT002'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[39]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT003' || $deedtype_Not_Deed == 'DT004' || $deedtype_Not_Deed == 'DT011'){ 
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[40]</span> </label></td> </tr>"; }
            else { 
            echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[41]</span> </label></td> </tr>"; }
            echo "<tr> <td> $LineP[43] </td> <td> : </td> <td>$gtee_nic_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[44] </td> <td> : </td> <td>$gtee_name_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[45] </td> <td> : </td> <td>$gtee_add1_Not_Deed, $gtee_add2_Not_Deed, $gtee_add3_Not_Deed </td> </tr> "; 
            if ($gtee_tel_Not_Deed <>'') { echo "<tr> <td> $LineP[46] </td> <td> : </td> <td>$gtee_tel_Not_Deed </td> </tr>"; }
            if ($gtee_mob_Not_Deed <>'') { echo "<tr> <td> $LineP[47] </td> <td> : </td> <td>$gtee_mob_Not_Deed </td> </tr>"; }
            if ($gtee_email_Not_Deed <>'') { echo "<tr> <td> $LineP[48] </td> <td> : </td> <td>$gtee_email_Not_Deed </td> </tr>"; }
        echo "</table>";
    echo "</div>";
    
    
    echo "<form id='landForm' action='/Self/Insert/Online_PaySlip_Land_Details_Insert.php' name='Deed_Details_Add' method='post'>";
        echo " <input type='hidden' name='tempno' id='tempno' value = '$my_id'/> ";
        echo "<hr class='rounded'>";
        ?>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <div id="txtDeedReqLand">
            <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[49] ." -> ".$titlehead." - Line 49"; ?>" ><?php echo $LineP[49] ?? ''; ?> :</div>
            
            <div id="dynamic_land_container">
    <?php
                        $all_gsdivs = []; 
                        $error_msg = '';
                        $searchProv = "%" . ($notpro ?? '') . "%";
                        
                        // 1. GS
                        $sqlAllGSDiv = "SELECT GSCode, GSDivNoName, GSDivNo, GSDivNameS, GSDivNameE, GSDivNameT 
                                        FROM GS_Div 
                                        WHERE PC LIKE :pcname 
                                        GROUP BY GSCode, GSDivNoName, GSDivNo, GSDivNameS, GSDivNameE, GSDivNameT 
                                        ORDER BY GSDivNameE";
                        
                        $params = ['pcname' => $searchProv];
                            
                        try {
                            $stmtAllGSDiv = $pdo_notsl->prepare($sqlAllGSDiv);
                            $stmtAllGSDiv->execute($params);
                            $all_gsdivs = $stmtAllGSDiv->fetchAll(PDO::FETCH_ASSOC);
                        } catch (PDOException $e) {
                            die("Error retrieving GS Divisions: " . $e->getMessage());
                        }
                        
                        // Edit Mode to Default display value 
                        $default_display_value = '';
                        foreach ($all_gsdivs as $all_gsdiv) {
                            if ($all_gsdiv['GSCode'] === ($prov1 ?? '')) {
                                if (($notlang ?? '') == 'en') { $default_display_value = $all_gsdiv['GSDivNameE']; }
                                elseif (($notlang ?? '') == 'ta') { $default_display_value = $all_gsdiv['GSDivNameT']; }
                                else { $default_display_value = $all_gsdiv['GSDivNameS']; }
                                
                                if (!empty($all_gsdiv['GSDivNo'])) { $default_display_value .= " (" . $all_gsdiv['GSDivNo'] . ")"; }
                                break;
                            }
                        }
                    ?>
    <div class="land-parcel-block" id="parcel_block_1" style="border: 2px solid #660050; padding: 20px; margin-bottom: 25px; border-radius: 8px; background: #fdfdfd; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
        <h3 style="margin-top: 0; color: #660050; border-bottom: 1px solid #eee; padding-bottom: 5px;">Details of the Land #1</h3>
        
        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[51] ." -> ".$titlehead." - Line 51"; ?>" ><?php echo htmlspecialchars($LineP[51] ?? 'ග්‍රාම නිලධාරී වසම', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
            <div style="width: 75%;">
                <input type="text" class="gs-search-input" data-index="1" list="gsdiv_list_1" placeholder="--- වසමේ නම හෝ අංකය Type කරන්න ---" autocomplete="off" required style="width: 95%; padding: 10px; font-size: 16px;" />
                <input type="hidden" name="gsdiv1[]" id="gsdiv1_hidden_1" />
                <datalist id="gsdiv_list_1">
                    <?php
                    foreach ($all_gsdivs as $all_gsdiv) {
                        $gs_name = (($notlang ?? '') == 'en') ? $all_gsdiv['GSDivNameE'] : ((($notlang ?? '') == 'ta') ? $all_gsdiv['GSDivNameT'] : $all_gsdiv['GSDivNameS']);
                        $displayText = $gs_name . (!empty($all_gsdiv['GSDivNo']) ? " (" . $all_gsdiv['GSDivNo'] . ")" : "");
                        echo "<option data-code='".htmlspecialchars($all_gsdiv['GSCode'], ENT_QUOTES, 'UTF-8')."' value='".htmlspecialchars($displayText, ENT_QUOTES, 'UTF-8')."'>";
                    }
                    ?>
                </datalist>
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[52] ." -> ".$titlehead." - Line 52"; ?>" ><?php echo htmlspecialchars($LineP[52] ?? 'පළාත', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
            <div style="width: 75%;">
                <select name="pc0_1[]" id="pc0_1_1" class="province-select" required style="width: 95%; padding: 10px; font-size: 16px;" disabled >
                    <option value="">-- Select Province --</option>
                    <?php
                    $sqlAllPC = "SELECT PC, PCNameS, PCNameE, PCNameT FROM GS_Div  GROUP BY PC, PCNameS, PCNameE, PCNameT ORDER BY PC";
                    $stmtAllPC = $pdo_notsl->query($sqlAllPC);
                    while ($rowpc = $stmtAllPC->fetch(PDO::FETCH_ASSOC)) {
                        $p_name = (($notlang ?? '') == 'en') ? $rowpc['PCNameE'] : ((($notlang ?? '') == 'ta') ? $rowpc['PCNameT'] : $rowpc['PCNameS']);
                        echo "<option value='".htmlspecialchars($rowpc['PC'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($p_name, ENT_QUOTES, 'UTF-8')."</option>";
                    }
                    ?>
                </select>
                <input type="hidden" name="pc_1[]" id="pc_1_1" />
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[53] ." -> ".$titlehead." - Line 53"; ?>" ><?php echo htmlspecialchars($LineP[53] ?? 'දිස්ත්‍රික්කය', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
            <div style="width: 75%;">
                <select name="dist0_1[]" id="dist0_1_1" class="district-select" required style="width: 95%; padding: 10px; font-size: 16px;" disabled>
                    <option value="">-- Select District --</option>
                    <?php
                    $sqlAllDist = "SELECT DistNo, DistNameS, DistNameE, DistNameT FROM GS_Div GROUP BY DistNo, DistNameS, DistNameE, DistNameT ORDER BY DistNo";
                    $stmtAllDist = $pdo_notsl->query($sqlAllDist);
                    while ($rowdist = $stmtAllDist->fetch(PDO::FETCH_ASSOC)) {
                        $d_name = (($notlang ?? '') == 'en') ? $rowdist['DistNameE'] : ((($notlang ?? '') == 'ta') ? $rowdist['DistNameT'] : $rowdist['DistNameS']);
                        echo "<option value='".htmlspecialchars($rowdist['DistNo'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($d_name, ENT_QUOTES, 'UTF-8')."</option>";
                    }
                    ?>
                </select>
                <input type="hidden" name="dist_1[]" id="dist_1_1" />
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[54] ." -> ".$titlehead." - Line 54"; ?>" ><?php echo htmlspecialchars($LineP[54] ?? 'පළාත් පාලන ආයතනය', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
            <div style="width: 75%;">
                <input type="text" class="lgc-search-input" id="lgc1_search_1" list="lgc1_list_1" placeholder="--- පළාත් පාලන ආයතනය Type කර සොයන්න ---" autocomplete="off" style="width: 95%; padding: 10px; font-size: 16px;" disabled/>
                <input type="hidden" name="lgc_1[]" id="lgc_1_1" />
                <datalist id="lgc1_list_1">
                    <?php
                    $sqlAllLGC = "SELECT LGCNo, LGCNameS, LGCNameE, LGCNameT FROM GS_Div WHERE LGCNameS <> '' GROUP BY LGCNo, LGCNameS, LGCNameE, LGCNameT ORDER BY LGCNo";
                    $stmtAllLGC = $pdo_notsl->query($sqlAllLGC);
                    while ($all_lgc = $stmtAllLGC->fetch(PDO::FETCH_ASSOC)) {
                        $lgc_name = (($notlang ?? '') == 'en') ? $all_lgc['LGCNameE'] : ((($notlang ?? '') == 'ta') ? $all_lgc['LGCNameT'] : $all_lgc['LGCNameS']);
                        echo "<option data-code='".htmlspecialchars($all_lgc['LGCNo'], ENT_QUOTES, 'UTF-8')."' value='".htmlspecialchars($lgc_name, ENT_QUOTES, 'UTF-8')."'>";
                    }
                    ?>
                </datalist>
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[55] ." -> ".$titlehead." - Line 55"; ?>" ><?php echo htmlspecialchars($LineP[55] ?? 'ගම', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
            <div style="width: 75%;">
                <input type="text" name="Village_1[]" class="form-control" placeholder="" maxlength="250" required style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[56] ." -> ".$titlehead." - Line 56"; ?>"  ><?php echo htmlspecialchars($LineP[56] ?? 'ඉඩමේ නම', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
            <div style="width: 75%;">
                <input type="text" name="landname_1[]" class="form-control" placeholder="" maxlength="500" required style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>
        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[56] ." -> ".$titlehead." - Line 95"; ?>"  ><?php echo htmlspecialchars($LineP[95] ?? 'වරිපනම් අංකය', ENT_QUOTES, 'UTF-8'); ?>  :</div>
            <div style="width: 75%;">
                <input type="text" name="asstno_1[]" class="form-control" placeholder="" maxlength="500" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>
        
        <!-- Plan Details -->
        <hr style="border: 0; border-top: 1px dashed #ccc; margin: 20px 0;">
        <h4 style="color:#660050;"><?php echo htmlspecialchars($LineP[57] ?? 'මැනුම් විස්තර', ENT_QUOTES, 'UTF-8'); ?></h4>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[58] ." -> ".$titlehead." - Line 58"; ?>"  ><?php echo htmlspecialchars($LineP[58] ?? 'මිනින්දෝරු', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="surveyor_1[]" list="sur_list" placeholder="--- මිනින්දෝරු Type කර තෝරන්න ---" autocomplete="off" style="width: 95%; padding: 8px; font-size: 16px;" />
                <datalist id="sur_list">
                    <?php
                     if (($notlang ?? '') == 'en') { 
                        $sqlAllSur = "SELECT SurName FROM sur_details WHERE SurNo <> '' AND SurName <> '' ORDER BY SurNameE ASC"; 
                    } else if (($notlang ?? '') == 'ta') { 
                        $sqlAllSur = "SELECT SurName FROM sur_details WHERE SurNo <> '' AND SurName <> '' ORDER BY SurNameT ASC"; 
                    } else { 
                        $sqlAllSur = "SELECT SurName FROM sur_details WHERE SurNo <> '' AND SurName <> '' ORDER BY SurNameS ASC"; 
                    }
                    $stmtAllSur = $pdo_notsl->query($sqlAllSur);
                    while ($all_sur = $stmtAllSur->fetch(PDO::FETCH_ASSOC)) {
                        echo "<option value='".htmlspecialchars($all_sur['SurName'], ENT_QUOTES, 'UTF-8')."'>";
                    }
                    ?>
                </datalist>
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[59] ." -> ".$titlehead." - Line 59"; ?>" ><?php echo htmlspecialchars($LineP[59] ?? 'සැලසුම් අංකය', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="surplanno_1[]" maxlength="20" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[60] ." -> ".$titlehead." - Line 60"; ?>" ><?php echo htmlspecialchars($LineP[60] ?? 'සැලසුම් දිනය', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="date" name="surplandate_1[]" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[61] ." -> ".$titlehead." - Line 61"; ?>" ><?php echo htmlspecialchars($LineP[61] ?? 'බෙදීම් අංකය / කොටස', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="lotno_1[]" maxlength="50" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>
        
        <!-- Stary Title Certificate -->
        <hr style="border: 0; border-top: 1px dashed #ccc; margin: 20px 0;">
        <h4 style="color:#660050;"><?php echo htmlspecialchars($LineP[62] ?? 'මැනුම් විස්තර', ENT_QUOTES, 'UTF-8'); ?></h4>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[63] ." -> ".$titlehead." - Line 63"; ?>" ><?php echo htmlspecialchars($LineP[63] ?? 'සැලසුම් අංකය', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="mapno_1[]" maxlength="20" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>

        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[65] ." -> ".$titlehead." - Line 65"; ?>" ><?php echo htmlspecialchars($LineP[65] ?? 'සැලසුම් අංකය', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="zoneno_1[]" maxlength="20" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>
        
        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[64] ." -> ".$titlehead." - Line 64"; ?>" ><?php echo htmlspecialchars($LineP[64] ?? 'සැලසුම් අංකය', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="parcelno_1[]" maxlength="20" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>


        <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[61] ." -> ".$titlehead." - Line 61"; ?>" ><?php echo htmlspecialchars($LineP[61] ?? 'බෙදීම් අංකය / කොටස', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="cadasterlotno_1[]" maxlength="50" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>

        <!-- End Title Certificate -->

        <hr style="border: 0; border-top: 1px dashed #ccc; margin: 20px 0;">

        <div class="land-size-container" style="width: 100%; margin-bottom: 15px;">
            <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 5px; font-weight: bold; text-align: center;">
                <div style="width: 25%; text-align: left;" title="<?php echo $LineP[66] ." -> ".$titlehead." - Line 66"; ?>" ><label><?php echo htmlspecialchars($LineP[66] ?? 'Land Size', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[67] ." -> ".$titlehead." - Line 67"; ?>" ><label><?php echo htmlspecialchars($LineP[67] ?? 'A', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[68] ." -> ".$titlehead." - Line 68"; ?>" ><label><?php echo htmlspecialchars($LineP[68] ?? 'R', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[69] ." -> ".$titlehead." - Line 69"; ?>" ><label><?php echo htmlspecialchars($LineP[69] ?? 'P', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[70] ." -> ".$titlehead." - Line 70"; ?>" ><label><?php echo htmlspecialchars($LineP[70] ?? 'H', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[72] ." -> ".$titlehead." - Line 72"; ?>" ><label><?php echo htmlspecialchars($LineP[72] ?? 'O', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 20%;" title="<?php echo $LineP[73] ." -> ".$titlehead." - Line 73"; ?>" ><label><?php echo htmlspecialchars($LineP[73] ?? 'Unit', ENT_QUOTES, 'UTF-8'); ?></label></div>
            </div>
            <div style="display: flex; gap: 10px; align-items: center;">
                <div style="width: 25%;"></div>
                <div style="width: 11%"><input type="number" name="a1[]" min="0" max="2000" style="width: 100%; padding: 5px;" /></div>
                <div style="width: 11%"><input type="number" name="r1[]" min="0" max="3" style="width: 100%; padding: 5px;" /></div>
                <div style="width: 11%"><input type="number" name="p1[]" min="0" max="39.999999" step="0.000001" style="width: 100%; padding: 5px;" /></div>
                <div style="width: 11%"><input type="number" name="h1[]" min="0" max="1000" step="0.000001" style="width: 100%; padding: 5px;" /></div>
                <div style="width: 11%"><input type="number" name="o1[]" min="0" max="1000" step="0.000001" style="width: 100%; padding: 5px;" /></div>
                <div style="width: 20%;">
                    <select name="u1[]" style="width: 100%; padding: 5px;">
                        <option value="<?php echo htmlspecialchars($LinkA[30] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[30] ?? '', ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php
                        $sqldt = "SELECT No, UnitE, UnitS, UnitT FROM unit ORDER BY UnitE DESC";
                        $resultdt = $pdo_notsl->query($sqldt);
                        while ($rowdt = $resultdt->fetch(PDO::FETCH_ASSOC)) {
                            $nat = (($notlang ?? '') == 'en') ? $rowdt['UnitE'] : ((($notlang ?? '') == 'ta') ? $rowdt['UnitT'] : $rowdt['UnitS']);
                            echo "<option value='".htmlspecialchars($rowdt['No'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($nat, ENT_QUOTES, 'UTF-8')."</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="boundaries-container" style="width: 100%; display: flex; flex-direction: column; gap: 8px;">
            <div style="display: flex; align-items: center;">
                <div style="width: 25%; font-weight:bold;" title="<?php echo $LineP[75] ." -> ".$titlehead." - Line 75"; ?>" ><?php echo htmlspecialchars($LineP[75] ?? 'North', ENT_QUOTES, 'UTF-8'); ?>:</div>
                <div style="width: 75%"><input type="text" name="north1[]" style="width: 95%; padding: 5px;" maxlength="500" /></div>
            </div>
            <div style="display: flex; align-items: center;">
                <div style="width: 25%; font-weight:bold;" title="<?php echo $LineP[76] ." -> ".$titlehead." - Line 76"; ?>" ><?php echo htmlspecialchars($LineP[76] ?? 'East', ENT_QUOTES, 'UTF-8'); ?>:</div>
                <div style="width: 75%"><input type="text" name="east1[]" style="width: 95%; padding: 5px;" maxlength="500" /></div>
            </div>
            <div style="display: flex; align-items: center;">
                <div style="width: 25%; font-weight:bold;" title="<?php echo $LineP[77] ." -> ".$titlehead." - Line 77"; ?>" ><?php echo htmlspecialchars($LineP[77] ?? 'South', ENT_QUOTES, 'UTF-8'); ?>:</div>
                <div style="width: 75%"><input type="text" name="south1[]" style="width: 95%; padding: 5px;" maxlength="500" /></div>
            </div>
            <div style="display: flex; align-items: center;">
                <div style="width: 25%; font-weight:bold;"><?php echo htmlspecialchars($LineP[78] ?? 'West', ENT_QUOTES, 'UTF-8'); ?>:</div>
                <div style="width: 75%"><input type="text" name="west1[]" style="width: 95%; padding: 5px;" maxlength="500" /></div>
            </div>
        </div>

        <div class="form-group" style="margin-top: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[79] ." -> ".$titlehead." - Line 79"; ?>" ><?php echo htmlspecialchars($LineP[79] ?? 'Nadir', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="zenith_1[]" maxlength="500" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>
        <div class="form-group" style="margin-top: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[80] ." -> ".$titlehead." - Line 80"; ?>" ><?php echo htmlspecialchars($LineP[80] ?? 'Nadir', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="nadir_1[]" maxlength="500" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>
        <div class="form-group" style="margin-top: 15px; display: flex; align-items: center;">
            <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[81] ." -> ".$titlehead." - Line 81"; ?>" ><?php echo htmlspecialchars($LineP[81] ?? 'Other Details', ENT_QUOTES, 'UTF-8'); ?> :</div>
            <div style="width: 75%;">
                <input type="text" name="od_1[]" maxlength="500" style="width: 95%; padding: 8px; font-size: 16px;" />
            </div>
        </div>
    </div>
</div>

<div style="margin: 20px 0;">
    <button type="button" id="add_more_parcel_btn" style="padding: 12px 25px; font-size: 16px; background-color: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
        ➕ තව ඉඩම් කැබැල්ලක් එකතු කරන්න
    </button>
</div>
        </div>
       <table style="width: 100%;"> 
            <tr>
                <td colspan="2" style="width: 100%;"> 
                    <input type="submit" value="Next" name="submit" class="buttonnext"> 
                </td>
            </tr>
        </table>
    </form>
    
    <table>
        <tr><td> <i class='fa fa-users' style='font-size:16px;color:green'></i> </td> <td> <?php echo $ViewDaily ?? 0; ?></td> </tr>
    </table>
                    
                    
                  
                    
                    
                    
                    
        

<script language="javascript">
  
    var message="This function is not allowed here.";
    function clickIE4(){
        if (event.button==2){
            alert(message);
            return false;
        }
    }
    function clickNS4(e){
        if (document.layers||document.getElementById&&!document.all){
            if (e.which==2||e.which==3){
                alert(message);
                return false;
            }
        }
    }
    if (document.layers){
        document.captureEvents(Event.MOUSEDOWN);
        document.onmousedown=clickNS4;
    }
    else if (document.all&&!document.getElementById){
        document.onmousedown=clickIE4;
    }
    document.oncontextmenu=new Function("alert(message);return false;")
    


function DisplayMultiLineMessage(str, str1, str2, str3) {
    if (str=='S') { var jj=<?php echo json_encode($LineS ); ?>; }
    if (str=='T') { var jj=<?php echo json_encode($LineT ); ?>; }
    if (str=='E') { var jj=<?php echo json_encode($LineE ); ?>; }

    var newLine = "\r\n"
    var message = jj[23];

    message += newLine;
    message += jj[27] + ' - ' + str1;

    message += newLine;
    message += jj[28] + ' - ' + str2;

    message += newLine;
    message += jj[12] + ' - ' + str3;

    if (str1 == "") {}
    else{ alert(message);}
}

function CheckDataPreReg(str, str1){
    let text = document.getElementById(str1).value;
    let index = text.indexOf("<script>");
    let index_1 = text.indexOf(">");
    let index_2 = text.indexOf("<");
    let index_3 = text.indexOf("</");
    
    if (index >=0 || index_1 >=0 || index_2 >=0 || index_3 >=0) {
       // let newprereg = text.replace(/<script>/i,"");
        document.getElementById(str1).value = ''; 
        alert("Hi\nPl. Insert Correct Data\n"+text);
    }
}

function CheckDataValidityText(str, str1){
   let text = document.getElementById(str1).value;
    
    let patterna = /[^0-9a-zA-Z.ං-ෟ ‌ෙ‌්‍ර්‍රෙ]/g;
    let resulta = text.match(patterna);


    if ( resulta == null ) {
    }
    else {
       // document.getElementById(str1).value = resulta; 
         alert("Hi\nPl. Insert Only අ ආ ඇ ඈ  . (Leters or Space) Without sign  \n"+text );
        let newString = text.slice(0, -1);
      document.getElementById(str1).value = newString;
    }
    
}

function CheckDataValidityFullName(str, str1){
   let text = document.getElementById(str1).value;
    
    let patterna = /[^a-zA-Z.ං-ෟ ‌ෙ‌්‍ර්‍රෙ]/g;
    let resulta = text.match(patterna);


    if ( resulta == null ) {
    }
    else {
       // document.getElementById(str1).value = resulta; 
         alert("Hi\nPl. Insert Only අ ආ ඇ ඈ  . ( Sinhala Leters or Space) Without numbers or sign  \n"+text );
        let newString = text.slice(0, -1);
      document.getElementById(str1).value = newString;
    }
    
}

function CheckDataValidityAddress(str, str1){
   let text = document.getElementById(str1).value;
    
    let patterna = /[^0-9a-zA-Z-,/\|.ං,-ෟ ‌ෙ‌්‍ර්‍රෙ]/g;
    let resulta = text.match(patterna);


    if ( resulta == null ) {
    }
    else {
       // document.getElementById(str1).value = resulta; 
         alert("Hi\nPl. Insert Only අ ආ ඇ ඈ  . ( Sinhala Leters or Space) Without numbers or sign  \n"+text );
        let newString = text.slice(0, -1);
      document.getElementById(str1).value = newString;
    }
    
}

function showNoLandDet(str) {
    if (str>=0){
        document.getElementById("txtNoLandDet").innerHTML ='';
        if (window.XMLHttpRequest) {
            xmlhttp = new XMLHttpRequest();
        } else {
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
        }
        xmlhttp.onreadystatechange = function() {
            if (this.readyState == 4 && this.status == 200) {
                document.getElementById("txtNoLandDet").innerHTML = this.responseText;
            }
        };
        xmlhttp.open("GET","/Self/Search/NoOfLandDet.php?noland="+str,true);
        xmlhttp.send();
    }
}

function showNoOfLands(str) {
    if (str == 'title') {
     document.getElementById("txtNoLands").innerHTML ='';
    }
    
     document.getElementById("txtNoLands").innerHTML =str;
   if (str == "") {
        document.getElementById("txtNoLands").innerHTML ='';
        return;
    } else { 
        if (window.XMLHttpRequest) {
            xmlhttp = new XMLHttpRequest();
        } else {
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
        }
        xmlhttp.onreadystatechange = function() {
            if (this.readyState == 4 && this.status == 200) {
                document.getElementById("txtNoLands").innerHTML = this.responseText;
            }
        };
        xmlhttp.open("GET","/Self/Search/NoOfLands.php?nooflands="+str,true);
        xmlhttp.send();
    }
}

document.addEventListener("DOMContentLoaded", function() {
    var parcelCount = 1;
    var container = document.getElementById("dynamic_land_container");
    var addBtn = document.getElementById("add_more_parcel_btn");

    // පළමු කැබැල්ලට Event Listener එක සක්‍රීය කිරීම
    bindGSEventListener(1);

    // "Add More" බොත්තම ක්ලික් කළ විට ක්‍රියාත්මක වන function එක
    addBtn.addEventListener("click", function() {
        parcelCount++;
        
        // පවතින select options dynamic ලෙස ලබා ගැනීම
        var gsOptions = container.querySelector("#gsdiv_list_1").innerHTML;
        var pcOptions = container.querySelector("#pc_1_1").innerHTML;
        var distOptions = container.querySelector("#dist_1_1").innerHTML;
        
        var pcOptions0 = container.querySelector("#pc0_1_1").innerHTML;
        var distOptions0 = container.querySelector("#dist0_1_1").innerHTML;
        var lgcOptions = container.querySelector("#lgc1_list_1").innerHTML;
        var surOptions = container.querySelector("#sur_list").innerHTML;
        var unitOptions = container.querySelector("select[name='u1[]']").innerHTML;

        var newParcelHTML = `
        <div class="land-parcel-block" id="parcel_block_${parcelCount}" style="border: 2px solid #660050; padding: 20px; margin-bottom: 25px; border-radius: 8px; background: #fdfdfd; position: relative; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
            <h3 style="margin-top: 0; color: #660050; border-bottom: 1px solid #eee; padding-bottom: 5px;">Details of the Land #${parcelCount}</h3>
            
            <button type="button" onclick="removeParcelBlock(${parcelCount})" style="position: absolute; top: 15px; right: 15px; background: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight:bold;">Remove ඉවත් කරන්න</button>
            
            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[51] ." -> ".$titlehead." - Line 51"; ?>" > <?php echo htmlspecialchars($LineP[51] ?? 'GS Division', ENT_QUOTES, 'UTF-8'); ?>: <span style="color:red;">*</span> :</div>
                <div style="width: 75%;">
                    <input type="text" class="gs-search-input" data-index="${parcelCount}" list="gsdiv_list_${parcelCount}" placeholder="--- වසමේ නම හෝ අංකය Type කරන්න ---" autocomplete="off" required style="width: 95%; padding: 10px; font-size: 16px;" />
                    <input type="hidden" name="gsdiv1[]" id="gsdiv1_hidden_${parcelCount}" />
                    <datalist id="gsdiv_list_${parcelCount}">${gsOptions}</datalist>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[52] ." -> ".$titlehead." - Line 52"; ?>" > <?php echo htmlspecialchars($LineP[52] ?? 'Province', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span> :</div>
                <div style="width: 75%;">
                    <select name="pc0_1[]" id="pc0_1_${parcelCount}" class="province-select" required style="width: 95%; padding: 10px; font-size: 16px;" disabled >${pcOptions0}</select>
                    <input type="hidden" name="pc_1[]" id="pc_1_${parcelCount}" />
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[53] ." -> ".$titlehead." - Line 53"; ?>"  > <?php echo htmlspecialchars($LineP[53] ?? 'Districts', ENT_QUOTES, 'UTF-8'); ?>:  <span style="color:red;">*</span> :</div>
                <div style="width: 75%;">
                    <select name="dist0_1[]" id="dist0_1_${parcelCount}" class="district-select" required style="width: 95%; padding: 10px; font-size: 16px;" disabled > ${distOptions0} </select>
                    <input type="hidden" name="dist_1[]" id="dist_1_${parcelCount}" />
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[54] ." -> ".$titlehead." - Line 54"; ?>" > <?php echo htmlspecialchars($LineP[54] ?? 'LGA', ENT_QUOTES, 'UTF-8'); ?>:  <span style="color:red;">*</span> :</div>
                <div style="width: 75%;">
                    <input type="text" class="lgc-search-input" id="lgc1_search_${parcelCount}" list="lgc1_list_${parcelCount}" placeholder="--- පළාත් පාලන ආයතනය Type කර සොයන්න ---" autocomplete="off" required style="width: 95%; padding: 10px; font-size: 16px;" disabled />
                    <input type="hidden" name="lgc_1[]" id="lgc_1_${parcelCount}" />
                    <datalist id="lgc1_list_${parcelCount}">${lgcOptions}</datalist>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[55] ." -> ".$titlehead." - Line 55"; ?>"  > <?php echo htmlspecialchars($LineP[55] ?? 'Village', ENT_QUOTES, 'UTF-8'); ?>:  <span style="color:red;">*</span> :</div>
                <div style="width: 75%;">
                    <input type="text" name="Village_1[]" class="form-control" placeholder="" maxlength="250" required style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[56] ." -> ".$titlehead." - Line 56"; ?>"  ><?php echo htmlspecialchars($LineP[56] ?? 'Land Name', ENT_QUOTES, 'UTF-8'); ?>:  <span style="color:red;">*</span> :</div>
                <div style="width: 75%;">
                    <input type="text" name="landname_1[]" class="form-control" placeholder="" maxlength="500" required style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>
            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[95] ." -> ".$titlehead." - Line 95"; ?>"  ><?php echo htmlspecialchars($LineP[95] ?? 'Asset No', ENT_QUOTES, 'UTF-8'); ?>:  <span style="color:red;">*</span> :</div>
                <div style="width: 75%;">
                    <input type="text" name="asstno_1[]" class="form-control" placeholder="" maxlength="500" required style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>
            
            <hr style="border: 0; border-top: 1px dashed #ccc; margin: 20px 0;">
            <h4 style="color:#660050;" title="<?php echo $LineP[57] ." -> ".$titlehead." - Line 57"; ?>"  ><?php echo htmlspecialchars($LineP[57] ?? 'Plan Details', ENT_QUOTES, 'UTF-8'); ?>: </h4>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[58] ." -> ".$titlehead." - Line 58"; ?>"  ><?php echo htmlspecialchars($LineP[58] ?? 'Sur Name', ENT_QUOTES, 'UTF-8'); ?>: </div>
                <div style="width: 75%;">
                    <input type="text" name="surveyor_1[]" list="sur_list_${parcelCount}" placeholder="--- මිනින්දෝරු Type කර තෝරන්න ---" autocomplete="off" style="width: 95%; padding: 8px; font-size: 16px;" />
                    <datalist id="sur_list_${parcelCount}">${surOptions}</datalist>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[59] ." -> ".$titlehead." - Line 59"; ?>" > <?php echo htmlspecialchars($LineP[59] ?? 'Plan No', ENT_QUOTES, 'UTF-8'); ?>: </div>
                <div style="width: 75%;">
                    <input type="text" name="surplanno_1[]" maxlength="20" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[60] ." -> ".$titlehead." - Line 60"; ?>" > <?php echo htmlspecialchars($LineP[60] ?? 'Date of Plan', ENT_QUOTES, 'UTF-8'); ?>: </div>
                <div style="width: 75%;">
                    <input type="date" name="surplandate_1[]" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[61] ." -> ".$titlehead." - Line 61"; ?>" > <?php echo htmlspecialchars($LineP[61] ?? 'Lot No', ENT_QUOTES, 'UTF-8'); ?>: </div>
                <div style="width: 75%;">
                    <input type="text" name="lotno_1[]" maxlength="50" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>

            
            <hr style="border: 0; border-top: 1px dashed #ccc; margin: 20px 0;">
            <h4 style="color:#660050;" title="<?php echo $LineP[62] ." -> ".$titlehead." - Line 62"; ?>"  ><?php echo htmlspecialchars($LineP[62] ?? 'Plan Details', ENT_QUOTES, 'UTF-8'); ?>: </h4>
            
            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[63] ." -> ".$titlehead." - Line 63"; ?>" > <?php echo htmlspecialchars($LineP[63] ?? 'Map No', ENT_QUOTES, 'UTF-8'); ?>: </div>
                <div style="width: 75%;">
                    <input type="text" name="mapno_1[]" maxlength="20" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[65] ." -> ".$titlehead." - Line 65"; ?>" > <?php echo htmlspecialchars($LineP[65] ?? 'Parcel No', ENT_QUOTES, 'UTF-8'); ?>: </div>
                <div style="width: 75%;">
                    <input type="text" name="zoneno_1[]" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>
            
            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[64] ." -> ".$titlehead." - Line 64"; ?>" > <?php echo htmlspecialchars($LineP[64] ?? 'Zone No', ENT_QUOTES, 'UTF-8'); ?>: </div>
                <div style="width: 75%;">
                    <input type="text" name="parcelno_1[]" maxlength="20" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[61] ." -> ".$titlehead." - Line 61"; ?>" > <?php echo htmlspecialchars($LineP[61] ?? 'Lot No', ENT_QUOTES, 'UTF-8'); ?>: </div>
                <div style="width: 75%;">
                    <input type="text" name="cadasterlotno_1[]" maxlength="50" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>
            
            <hr style="border: 0; border-top: 1px dashed #ccc; margin: 20px 0;">
            
            <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 5px; font-weight: bold; text-align: center;">
                <div style="width: 25%; text-align: left;" title="<?php echo $LineP[66] ." -> ".$titlehead." - Line 66"; ?>" ><label><?php echo htmlspecialchars($LineP[66] ?? 'Land Size', ENT_QUOTES, 'UTF-8'); ?> <span style="color:red;">*</span></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[67] ." -> ".$titlehead." - Line 67"; ?>" ><label><?php echo htmlspecialchars($LineP[67] ?? 'A', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[68] ." -> ".$titlehead." - Line 68"; ?>" ><label><?php echo htmlspecialchars($LineP[68] ?? 'R', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[69] ." -> ".$titlehead." - Line 69"; ?>" ><label><?php echo htmlspecialchars($LineP[69] ?? 'P', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[70] ." -> ".$titlehead." - Line 70"; ?>" ><label><?php echo htmlspecialchars($LineP[70] ?? 'H', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 11%;" title="<?php echo $LineP[72] ." -> ".$titlehead." - Line 72"; ?>" ><label><?php echo htmlspecialchars($LineP[72] ?? 'O', ENT_QUOTES, 'UTF-8'); ?></label></div>
                <div style="width: 20%;" title="<?php echo $LineP[73] ." -> ".$titlehead." - Line 73"; ?>" ><label><?php echo htmlspecialchars($LineP[73] ?? 'Unit', ENT_QUOTES, 'UTF-8'); ?></label></div>
            </div>
            
            <div class="land-size-container" style="width: 100%; margin-bottom: 15px;">
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div style="width: 25%; font-weight: bold;"> </div>
                    <div style="width: 11%"><input type="number" name="a1[]" min="0" max="2000" style="width: 100%; padding: 5px;" /></div>
                    <div style="width: 11%"><input type="number" name="r1[]" min="0" max="3" style="width: 100%; padding: 5px;" /></div>
                    <div style="width: 11%"><input type="number" name="p1[]" min="0" max="39.99999" step="0.000001" style="width: 100%; padding: 5px;" /></div>
                    <div style="width: 11%"><input type="number" name="h1[]" min="0" max="1000" step="0.000001" style="width: 100%; padding: 5px;" /></div>
                    <div style="width: 11%"><input type="number" name="o1[]" min="0" max="1000" step="0.000001" style="width: 100%; padding: 5px;" /></div>
                    <div style="width: 20%;">
                        <select name="u1[]" style="width: 100%; padding: 5px;">${unitOptions}</select>
                    </div>
                </div>
            </div>

            <div class="boundaries-container" style="width: 100%; display: flex; flex-direction: column; gap: 8px;">
                <div style="display: flex; align-items: center;">
                    <div style="width: 25%; font-weight:bold;" title="<?php echo $LineP[75] ." -> ".$titlehead." - Line 75"; ?>" ><?php echo htmlspecialchars($LineP[75] ?? 'North', ENT_QUOTES, 'UTF-8'); ?>:</div>
                    <div style="width: 75%"><input type="text" name="north1[]" style="width: 95%; padding: 5px;" maxlength="500" /></div>
                </div>
                <div style="display: flex; align-items: center;" title="<?php echo $LineP[76] ." -> ".$titlehead." - Line 76"; ?>" >
                    <div style="width: 25%; font-weight:bold;"><?php echo htmlspecialchars($LineP[76] ?? 'East', ENT_QUOTES, 'UTF-8'); ?>: </div>
                    <div style="width: 75%"><input type="text" name="east1[]" style="width: 95%; padding: 5px;" maxlength="500" /></div>
                </div>
                <div style="display: flex; align-items: center;">
                    <div style="width: 25%; font-weight:bold;" title="<?php echo $LineP[77] ." -> ".$titlehead." - Line 77"; ?>" ><?php echo htmlspecialchars($LineP[77] ?? 'South', ENT_QUOTES, 'UTF-8'); ?>:</div>
                    <div style="width: 75%"><input type="text" name="south1[]" style="width: 95%; padding: 5px;" maxlength="500" /></div>
                </div>
                <div style="display: flex; align-items: center;" title="<?php echo $LineP[78] ." -> ".$titlehead." - Line 78"; ?>" >
                    <div style="width: 25%; font-weight:bold;"><?php echo htmlspecialchars($LineP[78] ?? 'West', ENT_QUOTES, 'UTF-8'); ?>:</div>
                    <div style="width: 75%"><input type="text" name="west1[]" style="width: 95%; padding: 5px;" maxlength="500" /></div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[79] ." -> ".$titlehead." - Line 79"; ?>" ><?php echo htmlspecialchars($LineP[79] ?? 'Zenith', ENT_QUOTES, 'UTF-8'); ?>:</div>
                <div style="width: 75%;">
                    <input type="text" name="zenith_1[]" maxlength="500" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>
            <div class="form-group" style="margin-top: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[80] ." -> ".$titlehead." - Line 80"; ?>" ><?php echo htmlspecialchars($LineP[80] ?? 'Nadir', ENT_QUOTES, 'UTF-8'); ?>:</div>
                <div style="width: 75%;">
                    <input type="text" name="nadir_1[]" maxlength="500" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>
            <div class="form-group" style="margin-top: 15px; display: flex; align-items: center;">
                <div style="width: 25%; font-weight: bold;" title="<?php echo $LineP[81] ." -> ".$titlehead." - Line 81"; ?>" ><?php echo htmlspecialchars($LineP[81] ?? 'Other Details of Land (Undivided, Case,....) :', ENT_QUOTES, 'UTF-8'); ?>:</div>
                <div style="width: 75%;">
                    <input type="text" name="od_1[]" maxlength="500" style="width: 95%; padding: 8px; font-size: 16px;" />
                </div>
            </div>
        </div>`;

        container.insertAdjacentHTML('beforeend', newParcelHTML);
        
        // අලුත් කැබැල්ලේ GS Input එකට Event Listener එක dynamic ලෙස බන්ධනය කිරීම
        bindGSEventListener(parcelCount);
    });
});

// එක් එක් කැබැල්ලට ස්වාධීනව AJAX ක්‍රියා කරවීමට Listener එකක් බැඳීමේ function එක
function bindGSEventListener(index) {
    var block = document.getElementById("parcel_block_" + index);
    if (!block) return;

    var gsInput = block.querySelector(".gs-search-input");
    var gsHidden = block.querySelector("#gsdiv1_hidden_" + index);
    var gsDatalist = block.querySelector("#gsdiv_list_" + index);

    gsInput.addEventListener("input", function() {
        var options = gsDatalist.options;
        var hiddenVal = "";

        for (var i = 0; i < options.length; i++) {
            if (options[i].value.trim() === gsInput.value.trim()) {
                hiddenVal = options[i].getAttribute("data-code");
                break;
            }
        }
        gsHidden.value = hiddenVal;

        if (hiddenVal !== "") {
            // අදාළ කැබැල්ලේ index අංකය සමඟ AJAX වෙත යොමු කරයි
            showGSDetMultiple(hiddenVal, index);
        }
    });
}

function showGSDetMultiple(selectedCode, index) {
    fetch('get_gs_details.php?gscode=' + encodeURIComponent(selectedCode))
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                var pc0Select = document.getElementById('pc0_1_' + index);
                var dist0Select = document.getElementById('dist0_1_' + index);
                var pcSelect = document.getElementById('pc_1_' + index);
                var distSelect = document.getElementById('dist_1_' + index);
                var lgcHidden = document.getElementById('lgc_1_' + index);
                var lgcSearch = document.getElementById('lgc1_search_' + index);
                var lgcDatalist = document.getElementById('lgc1_list_' + index);

                if (pc0Select && result.data.PC) { pc0Select.value = String(result.data.PC).trim(); }
                if (dist0Select && result.data.DistNo) { dist0Select.value = String(result.data.DistNo).trim(); }
                
                if (pcSelect && result.data.PC) { pcSelect.value = String(result.data.PC).trim(); }
                if (distSelect && result.data.DistNo) { distSelect.value = String(result.data.DistNo).trim(); }
                
                if (lgcHidden && result.data.LGCNo) {
                    var lgcCode = String(result.data.LGCNo).trim();
                    lgcHidden.value = lgcCode;
                    
                    if (lgcSearch && lgcDatalist) {
                        var options = lgcDatalist.options;
                        var foundName = "";
                        for (var i = 0; i < options.length; i++) {
                            if (options[i].getAttribute("data-code") === lgcCode) {
                                foundName = options[i].value;
                                break;
                            }
                        }
                        lgcSearch.value = foundName;
                    }
                }
            }
        })
        .catch(error => console.error('AJAX Error:', error));
}

function removeParcelBlock(id) {
    var block = document.getElementById("parcel_block_" + id);
    if (block) { block.remove(); }
}


    
var coll = document.getElementsByClassName("collapsible");
var i;

for (i = 0; i < coll.length; i++) {
  coll[i].addEventListener("click", function() {
    this.classList.toggle("active");
    var content = this.nextElementSibling;
    if (content.style.display === "block") {
      content.style.display = "none";
    } else {
      content.style.display = "block";
    }
  });
}


document.querySelector('#landForm').addEventListener('submit', function(event) {
    // a1, r1, p1, h1, o1 යන සියලුම input arrays ලබා ගැනීම
    const aInputs = document.querySelectorAll('input[name="a1[]"]');
    const rInputs = document.querySelectorAll('input[name="r1[]"]');
    const pInputs = document.querySelectorAll('input[name="p1[]"]');
    const hInputs = document.querySelectorAll('input[name="h1[]"]');
    const oInputs = document.querySelectorAll('input[name="o1[]"]');

    for (let i = 0; i < aInputs.length; i++) {
        let aVal = aInputs[i].value.trim();
        let rVal = rInputs[i].value.trim();
        let pVal = pInputs[i].value.trim();
        let hVal = hInputs[i].value.trim();
        let oVal = oInputs[i].value.trim();

        if (aVal === '' && rVal === '' && pVal === '' && hVal === '' && oVal === '') {
            alert('කරුණාකර  ඉඩමේ ප්‍රමාණය දැක්වීමට අැති අක්. රූඩ්, පර්, ෙහක්. වලින් අවම වශයෙන් එකක් හෝ පුරවන්න!');
            event.preventDefault(); 
            aInputs[i].focus();
            return false;
        }
    }
});
</script>
    
</body>

</html> 