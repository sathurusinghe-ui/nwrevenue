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
    $my_id = $_SESSION['my_id'] ?? '';
    $arrivaltime = $_SESSION['totime'] ?? '';
    $arrivaldate = $_SESSION['today'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    $lang = $_SESSION['offlang_sd'] ?? 'si';
    $marq = $_SESSION['marq'] ?? '';
    
    $NID =''; $mediam='';

    $writehistory=''; $weblang=''; $ipcon ='';
    
    $writeHistory = $_SESSION['writeHistory'] ?? '';
    $weblang = $_SESSION['weblang'] ?? '';

    //$lang='en';
    if (isset($_GET['lang']) ) { $lang= $_GET['lang'];}
    else {$lang = $_SESSION['weblang'] ?? '';}
    if ($lang == '') { $lang = 'si'; }
    $_SESSION['lang'] = $lang;
    
    $gen ='';
    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."";
    $add_time="".date("H:i:s")."";
    $todays = "".date("Y-m-d")."";
    $add_timeF="".date("H:I:SA")."";
    $add_timeH="".date("H")."";
    $add_timeM="".date("i")."";
    $add_day="".date("l")."";
    $ampm = substr($add_timeF, -2);
    $add_Year="".date("Y")."";

    $gteename1 = $gteeadd11 = $gteeadd21 = $gteeadd31 = $gteetel1 = $gteemob1 = $gteeemail1 = '';
    
    if ($writehistory =='0' || $writehistory =='' || $weblang <> $lang){
         $target_dir = ROOT_PATH_NOT . "History/Web/" . $add_Year . "/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        } 
        
        $file_path = $target_dir . "Online_SD_Pay_in_Slip.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to Online SD Pay in Slip For Buyer Details: " . ($notuser ?? 'Unknown') . " " . ($lang ?? '') . " by :  - IP: " . ($ipadd ?? 'No IP') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . " - DT: " . ($add_date ?? date("Y-m-d")) . " - " . ($add_time ?? date("H:i:s"));
            fwrite($myfile, $txt);
            fclose($myfile);
        } else {
            error_log("Unable to write web history log to: " . $file_path);
        }
        
        $writehistory = (int)$writehistory + 1;
        $_SESSION['writehistory']=$writehistory;
        $_SESSION['weblang']=$lang;
        
        $formlang = "Online_SD_Pay_in_Slip_For_Buyer_Details-".$lang;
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

    $formlang = "Online_SD_Pay_in_Slip_For_Buyer_Details-".$lang;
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
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/Index_CSS.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/font-awesome.min.css'>";     
    
	echo "<title> " . ($LineP[2] ?? 'Pay-In-Slip') . " </title>"; ?>
    
    
<script language="javascript">
    var message="This function is not allowed here.";
    function clickIE4(){ if (event.button==2){ alert(message); return false; } }
    function clickNS4(e){ if (document.layers||document.getElementById&&!document.all){ if (e.which==2||e.which==3){ alert(message); return false; } } }
    if (document.layers){ document.captureEvents(Event.MOUSEDOWN); document.onmousedown=clickNS4; }
    else if (document.all&&!document.getElementById){ document.onmousedown=clickIE4; }
    document.oncontextmenu=new Function("alert(message);return false;")

    function CheckDataValidityNIC(text, id){
        let patterna = /[^0-9a-zA-Z]/g; 
        if (text.match(patterna) != null) {
            alert("Hi\nPl. Insert Only Numbers and Letters for NIC\n"+text);
            document.getElementById(id).value = text.slice(0, -1);
        }
    }

    function CheckDataValidityFullName(text, id){
        let patterna = /[^a-zA-Z().ං-ෟ ‌ෙ‌්‍ර්‍රෙ\s]/g;
        if (text.match(patterna) != null) {
            alert("Hi\nPl. Insert Only Sinhala / English Letters or Space\n"+text);
            document.getElementById(id).value = text.slice(0, -1);
        }
    }

    function CheckDataValidityAddress(text, id){
        let patterna = /[^a-zA-Z0-9()-,/\|.ං-ෟ ‌ෙ‌්‍ර්‍රෙ\s]/g;
        if (text.match(patterna) != null) {
            alert("Hi\nPl. Insert Valid Characters for Address\n"+text);
            document.getElementById(id).value = text.slice(0, -1);
        }
    }

    function CheckDataValidityTelNo(text, id){
        let patterna = /[^0-9]/g;
        if (text.match(patterna) != null) {
            alert("Hi\nPl. Insert Only 0-9 (Numbers)\n"+text);
            document.getElementById(id).value = text.slice(0, -1);
        }
    }

    function CheckDataValidityEmail(text, id){
        let patterna = /[^a-zA-Z.@0-9_-]/g;
        if (text.match(patterna) != null) {
            alert("Hi\nPl. Insert Valid Email Address \n"+text);
            document.getElementById(id).value = text.slice(0, -1);
        }
    }
    
    function showGteeDet(str, str1) {
           // document.getElementById("txtGtorDet_1").innerHTML =str;
        if (str.length>5){
            if (window.XMLHttpRequest) {
                xmlhttp = new XMLHttpRequest();
            } else {
                xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
            }
            xmlhttp.onreadystatechange = function() {
                if (this.readyState == 4 && this.status == 200) {
                    document.getElementById("txtGteeDet_"+str1).innerHTML = this.responseText;
                }
            };
            xmlhttp.open("GET","/Self/Search/GteeDet.php?gteenic="+str+"&nogtee="+str1,true);
            xmlhttp.send();
        }
    }

    // Dynamic ලෙස ගැණුම්කරුවන් ඇතුළත් කිරීමට අදාළ කේතය
    var buyerCount = 1;
    function addMoreBuyer() {
        buyerCount++;
        var container = document.getElementById("buyerContainer");
        var newBuyerHtml = `
        <div class="buyer-block" id="buyer_block_${buyerCount}">
            <button type="button" class="buttonremove" onclick="removeBuyer(${buyerCount})">✖ Remove</button>
            <h4 style="color:#660050; margin-top:0;">Details of the Recipient #${buyerCount}</h4>
            
            <div class="form-group">
                <div class="label-cell" title="<?php echo $LineP[43] ." -> ".$titlehead." - Line 43"; ?>"><?php echo $LineP[43] ?? 'NIC'; ?> <span class='error'>*</span> :</div>
                <div class="input-container">
                    <div class="input-cell">
                        <input type="text" name="buyer_nic[]" id="gteenic_${buyerCount}" placeholder="1979721897" maxlength="20" onkeyup="CheckDataValidityNIC(this.value, 'gteenic_${buyerCount}'), showGteeDet(this.value, '${buyerCount}')" required>
                    </div>
                </div>
            </div>
            
            
            <div id='txtGteeDet_${buyerCount}'> 
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[44] ." -> ".$titlehead." - Line 44"; ?>"><?php echo $LineP[44] ?? 'Full Name'; ?> <span class='error'>*</span> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="buyer_name[]" id="gteename_${buyerCount}" maxlength="550" onkeyup="CheckDataValidityFullName(this.value, 'gteename_${buyerCount}')" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[45] ." -> ".$titlehead." - Line 45"; ?>"><?php echo $LineP[45] ?? 'Address'; ?> <span class='error'>*</span> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="buyer_add1[]" id="gteeadd1_${buyerCount}" maxlength="250" onkeyup="CheckDataValidityAddress(this.value, 'gteeadd1_${buyerCount}')" required style="margin-bottom:5px;">
                            <input type="text" name="buyer_add2[]" id="gteeadd2_${buyerCount}" maxlength="250" onkeyup="CheckDataValidityAddress(this.value, 'gteeadd2_${buyerCount}')" style="margin-bottom:5px;">
                            <input type="text" name="buyer_add3[]" id="gteeadd3_${buyerCount}" maxlength="250" onkeyup="CheckDataValidityAddress(this.value, 'gteeadd3_${buyerCount}')">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[46] ." -> ".$titlehead." - Line 46"; ?>"><?php echo $LineP[46] ?? 'Telephone'; ?> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="buyer_tel[]" id="gteetel_${buyerCount}" maxlength="10" onkeyup="CheckDataValidityTelNo(this.value, 'gteetel_${buyerCount}')">
                        </div>
                    </div>
                </div> 
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[47] ." -> ".$titlehead." - Line 47"; ?>"><?php echo $LineP[47] ?? 'Mobile'; ?> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="buyer_mob[]" id="gteemob_${buyerCount}" maxlength="10" onkeyup="CheckDataValidityTelNo(this.value, 'gteemob_${buyerCount}')">
                        </div>
                    </div>
                </div> 
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[48] ." -> ".$titlehead." - Line 48"; ?>"><?php echo $LineP[48] ?? 'Email'; ?> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="buyer_email[]" id="gteeemail_${buyerCount}" maxlength="50" onkeyup="CheckDataValidityEmail(this.value, 'gteeemail_${buyerCount}')">
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
        
        container.insertAdjacentHTML('beforeend', newBuyerHtml);
    }

    function removeBuyer(id) {
        var element = document.getElementById("buyer_block_" + id);
        if(element) { element.remove(); }
    }
</script>
    

</head>
<body>
    <?php
    // Get Notary and Deed Details
    $sql_Not_Deed = "SELECT PreReg, DeedNotary, DeedNotaryAddress, DeedNotaryMob, DeedNotaryEmail, DeedNo, DeedDate, DeedType, GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, GtorTel, GtorMob, GtorEmail FROM Pay_Slip_Temp WHERE ID = :my_id LIMIT 1";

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
            }
        }
    }
    
     $sql_dt = "SELECT Code, NatureE, NatureS, NatureT FROM deed_type WHERE Code = :deedtype LIMIT 1";

    if ($stmt_dt = $pdo_notsl->prepare($sql_dt)) {
        $stmt_dt->bindParam(':deedtype', $deedtype_Not_Deed, PDO::PARAM_STR);
        
        if ($stmt_dt->execute()) {
            $row_dt = $stmt_dt->fetch(PDO::FETCH_ASSOC);
            
            if ($row_dt) {
                if ($lang == 'en'){ $nature_Not_Deed = $row_dt['NatureE'];}
                else if ($lang == 'ta'){ $nature_Not_Deed = $row_dt['NatureT'];}
                else { $nature_Not_Deed = $row_dt['NatureS'];}
                
            } else {
                $nature_Not_Deed = '';
            }
        }
    }

?>
    
    <?php
	$forms = $provwebhttp.'Self/Add/Online_PaySlip_Buyer_Details.php';
    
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
	?>
	
<div id='StafSi' class ='container1'>
    <h1 title="<?php echo $LineP[28] ." -> ".$titlehead." - Line 28"; ?>"><?php echo $LineP[28] ?? ''; ?></h1>
    
    <button type='button' class='collapsible'><?php echo $LineP[1] ?? ''; ?></button>
    <div class='contentcol'>
        <table>
            <tr> <td title="<?php echo $LineP[7] ." -> ".$titlehead." - Line 7"; ?>" > <?php echo $LineP[7] ?? ''; ?> </td> <td> : </td> <td><?php echo $prereg_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td colspan ='3' title="<?php echo $LineP[9] ." -> ".$titlehead." - Line 9"; ?>"> <h3><?php echo $LineP[9] ?? ''; ?> </h3></td> </tr> 
            <tr> <td title="<?php echo $LineP[10] ." -> ".$titlehead." - Line 10"; ?>" > <?php echo $LineP[10] ?? ''; ?> </td> <td> : </td> <td><?php echo $notname_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[11] ." -> ".$titlehead." - Line 11"; ?>"> <?php echo $LineP[11] ?? ''; ?> </td> <td> : </td> <td><?php echo $notadd_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[13] ." -> ".$titlehead." - Line 13"; ?>"> <?php echo $LineP[13] ?? ''; ?> </td> <td> : </td> <td><?php echo $notmob_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[14] ." -> ".$titlehead." - Line 14"; ?>" > <?php echo $LineP[14] ?? ''; ?> </td> <td> : </td> <td><?php echo $notemail_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[15] ." -> ".$titlehead." - Line 15"; ?>" > <?php echo $LineP[15] ?? ''; ?> </td> <td> : </td> <td><?php echo $deedno_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[16] ." -> ".$titlehead." - Line 16"; ?>" > <?php echo $LineP[16] ?? ''; ?> </td> <td> : </td> <td><?php echo $deeddate_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[29] ." -> ".$titlehead." - Line 29"; ?>"> <?php echo $LineP[29] ?? ''; ?> </td> <td> : </td> <td><?php echo $nature_Not_Deed ?? ''; ?> </td> </tr> 
            
            <tr> <td colspan ='3'> <h3> </h3></td> </tr> 
            <?php 
            if ($deedtype_Not_Deed == 'DT001' || $deedtype_Not_Deed == 'DT007'){ ?>
                <tr> <td colspan ='3' title="<?php echo $LineP[32] ." -> ".$titlehead." - Line 32"; ?>" > <h3><?php echo $LineP[32] ?? ''; ?> </h3></td> </tr> 
            <?php
            } else if ($deedtype_Not_Deed == 'DT002'){ ?>
                <tr> <td colspan ='3' title="<?php echo $LineP[33] ." -> ".$titlehead." - Line 33"; ?>"> <h3><?php echo $LineP[33] ?? ''; ?> </h3></td> </tr> 
            <?php
            } else if ($deedtype_Not_Deed == 'DT003' || $deedtype_Not_Deed == 'DT004' || $deedtype_Not_Deed == 'DT011'){ ?>
                <tr> <td colspan ='3' title="<?php echo $LineP[34] ." -> ".$titlehead." - Line 34"; ?>"> <h3><?php echo $LineP[34] ?? ''; ?> </h3></td> </tr> 
            <?php
            } else { ?>
                <tr> <td colspan ='3' title="<?php echo $LineP[35] ." -> ".$titlehead." - Line 35"; ?>"> <h3><?php echo $LineP[35] ?? ''; ?> </h3></td> </tr>     
            <?php
            } ?>    
            
            <tr> <td title="<?php echo $LineP[43] ." -> ".$titlehead." - Line 43"; ?>"> <?php echo $LineP[43] ?? ''; ?> </td> <td> : </td> <td><?php echo $gtor_nic_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[44] ." -> ".$titlehead." - Line 44"; ?>"> <?php echo $LineP[44] ?? ''; ?> </td> <td> : </td> <td><?php echo $gtor_name_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[45] ." -> ".$titlehead." - Line 45"; ?>" > <?php echo $LineP[45] ?? ''; ?> </td> <td> : </td> <td><?php echo $gtor_add1_Not_Deed, $gtor_add2_Not_Deed, $gtor_add3_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[46] ." -> ".$titlehead." - Line 46"; ?>" > <?php echo $LineP[46] ?? ''; ?> </td> <td> : </td> <td><?php echo $gtor_tel_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[47] ." -> ".$titlehead." - Line 47"; ?>" > <?php echo $LineP[47] ?? ''; ?> </td> <td> : </td> <td><?php echo $gtor_mob_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[48] ." -> ".$titlehead." - Line 48"; ?>" > <?php echo $LineP[48] ?? ''; ?> </td> <td> : </td> <td><?php echo $gtor_email_Not_Deed ?? ''; ?> </td> </tr> 
        </table>
    </div>

    <form action='/Self/Insert/Online_PaySlip_Buyer_Details_Insert.php' name='Deed_Details_Add' method='post'>
		<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <input type='hidden' name='tempno' id='tempno' value = '<?php echo $my_id ?? ''; ?>'/> 
        <hr class='rounded'>

        <div id="txtDeedReqGtee">
            <?php 
                $deedtype_Not_Deed = $deedtype_Not_Deed ?? '';
                if ($deedtype_Not_Deed == 'DT001' || $deedtype_Not_Deed == 'DT007'){ ?>
                    <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[37] ." -> ".$titlehead." - Line 37"; ?>" ><?php echo $LineP[37] ?? ''; ?> :</div> 
                <?php } else if ($deedtype_Not_Deed == 'DT002'){ ?>
                    <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[38] ." -> ".$titlehead." - Line 38"; ?>"><?php echo $LineP[38] ?? ''; ?> :</div> 
                <?php } else if ($deedtype_Not_Deed == 'DT003' || $deedtype_Not_Deed == 'DT004' || $deedtype_Not_Deed == 'DT011'){ ?>
                    <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[39] ." -> ".$titlehead." - Line 39"; ?>" ><?php echo $LineP[39] ?? ''; ?> :</div> 
                <?php } else { ?>
                    <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[40] ." -> ".$titlehead." - Line 40"; ?>"><?php echo $LineP[40] ?? ''; ?> :</div> 
                <?php } ?>
                
            <div id="buyerContainer">
                <div class="buyer-block" id="buyer_block_1">
                    <h4 style="color:#660050; margin-top:0;">Details of the Recipient #1</h4>
                    
                    <div class="form-group">
                        <div class="label-cell" title="<?php echo $LineP[43] ." -> ".$titlehead." - Line 43"; ?>"><?php echo $LineP[43] ?? ''; ?> <span class='error'>*</span> :</div>
                        <div class="input-container">
                            <div class="input-cell">
                                <input type="text" name="buyer_nic[]" id="gteenic_1" placeholder="1979721897" maxlength="20" onkeyup="CheckDataValidityNIC(this.value,'gteenic_1'),  showGteeDet(this.value, '1')" required>
                            </div>
                        </div>
                    </div>
                    
                    <div id="txtGteeDet_1"> 
                        
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[44] ." -> ".$titlehead." - Line 44"; ?>" ><?php echo $LineP[44] ?? ''; ?> <span class='error'>*</span> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="buyer_name[]" id="gteename_1" value="<?php echo $gteename1; ?>" maxlength="550" onkeyup="CheckDataValidityFullName(this.value,'gteename_1')" required>
                                </div>
                            </div>
                        </div>
                    
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[45] ." -> ".$titlehead." - Line 45"; ?>"><?php echo $LineP[45] ?? ''; ?> <span class='error'>*</span> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="buyer_add1[]" id="gteeadd1_1" value="<?php echo $gteeadd11; ?>" maxlength="250" onkeyup="CheckDataValidityAddress(this.value,'gteeadd1_1')" required style="margin-bottom:5px;">
                                    <input type="text" name="buyer_add2[]" id="gteeadd2_1" value="<?php echo $gteeadd21; ?>" maxlength="250" onkeyup="CheckDataValidityAddress(this.value,'gteeadd2_1')" style="margin-bottom:5px;">
                                    <input type="text" name="buyer_add3[]" id="gteeadd3_1" value="<?php echo $gteeadd31; ?>" maxlength="250" onkeyup="CheckDataValidityAddress(this.value,'gteeadd31')">
                                </div>
                            </div>
                        </div>
                    
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[46] ." -> ".$titlehead." - Line 46"; ?>" ><?php echo $LineP[46] ?? ''; ?> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="buyer_tel[]" id="gteetel_1" value="<?php echo $gteetel1; ?>" maxlength="10" onkeyup="CheckDataValidityTelNo(this.value,'gteetel_1')">
                                </div>
                            </div>
                        </div> 
                    
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[47] ." -> ".$titlehead." - Line 47"; ?>"><?php echo $LineP[47] ?? ''; ?> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="buyer_mob[]" id="gteemob_1" value="<?php echo $gteemob1; ?>" maxlength="10" onkeyup="CheckDataValidityTelNo(this.value,'gteemob_1')">
                                </div>
                            </div>
                        </div> 
                        
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[48] ." -> ".$titlehead." - Line 48"; ?>"><?php echo $LineP[48] ?? ''; ?> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="buyer_email[]" id="gteeemail_1" value="<?php echo $gteeemail1; ?>" maxlength="50" onkeyup="CheckDataValidityEmail(this.value,'gteeemail_1')">
                                </div>
                            </div>
                        </div> 
                    </div>
                </div>
            </div>
            
            <div style="text-align: right; padding-right: 10px;">
                <button type="button" class="buttonadd" onclick="addMoreBuyer()">➕ Add Buyer <button>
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
</div>

<script>
var coll = document.getElementsByClassName("collapsible");
var i;
for (i = 0; i < coll.length; i++) {
  coll[i].addEventListener("click", function() {
    this.classList.toggle("active");
    var content = this.nextElementSibling;
    if (content.style.display === "block") { content.style.display = "none"; } 
    else { content.style.display = "block"; }
  });
}
</script>
</body>
</html>
    
    
    
    
    
    
    
    
    
    
    
    
<?php
  /*
    
    $sql_Not_Deed = "SELECT PreReg, DeedNotary, DeedNotaryAddress, DeedNotaryMob, DeedNotaryEmail, DeedNo, DeedDate, DeedType, GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, GtorTel, GtorEmail, GtorMob FROM Pay_Slip_Temp Where ID ='$my_id' ";
    $result_Not_Deed = $connPaySlipIssue->query($sql_Not_Deed);
    $row_Not_Deed = $result_Not_Deed->fetch_assoc();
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
    
    $sql_dt = "SELECT Code, NatureE, NatureS, NatureT FROM deed_type Where Code = '$deedtype_Not_Deed' ";
    $resultdt = $conn_prd->query($sql_dt);

    $rowdt = $resultdt->fetch_assoc();
    if ($lang == 'en'){ $nature_Not_Deed = $rowdt['NatureE'];}
    else if ($lang == 'ta'){ $nature_Not_Deed = $rowdt['NatureT'];}
    else { $nature_Not_Deed = $rowdt['NatureS'];}
                
    mysqli_close($conn_prd); 
    
    echo "<div  id='StafSi' class ='container1'>";
    
    echo "<h1> $LineP[29]</h1>";
    
    echo "<button type='button' class='collapsible'>$LineP[3]</button>";
    echo "<div class='contentcol'>";
        echo "<table>";
            echo "<tr> <td> $LineP[8] </td> <td> : </td> <td>$prereg_Not_Deed </td> </tr> ";
            echo "<tr> <td colspan ='3'> <label id='GteeNameL'><span class='style3'> $LineP[10] </span> </label></td> </tr> ";
            echo "<tr> <td> $LineP[11] </td> <td> : </td> <td>$notname_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[12] </td> <td> : </td> <td>$notadd_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[14] </td> <td> : </td> <td>$notmob_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[15] </td> <td> : </td> <td>$notemail_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[16] </td> <td> : </td> <td>$deedno_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[17] </td> <td> : </td> <td>$deeddate_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[30] </td> <td> : </td> <td>$nature_Not_Deed </td> </tr> ";
            
            if ($deedtype_Not_Deed == 'DT001' || $deedtype_Not_Deed == 'DT007'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[33]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT002'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[34]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT003' || $deedtype_Not_Deed == 'DT004' || $deedtype_Not_Deed == 'DT011'){ 
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[35]</span> </label></td> </tr>"; }
            else { 
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[36]</span> </label></td> </tr>"; }
            echo "<tr> <td> $LineP[44] </td> <td> : </td> <td>$gtor_nic_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[45] </td> <td> : </td> <td>$gtor_name_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[46] </td> <td> : </td> <td>$gtor_add1_Not_Deed, $gtor_add2_Not_Deed, $gtor_add3_Not_Deed </td> </tr> "; 
            if ($gtor_tel_Not_Deed <>'') { echo "<tr> <td> $LineP[47] </td> <td> : </td> <td>$gtor_tel_Not_Deed </td> </tr>"; }
            if ($gtor_mob_Not_Deed <>'') { echo "<tr> <td> $LineP[48] </td> <td> : </td> <td>$gtor_mob_Not_Deed </td> </tr>"; }
            if ($gtor_email_Not_Deed <>'') { echo "<tr> <td> $LineP[49] </td> <td> : </td> <td>$gtor_email_Not_Deed </td> </tr>"; }
        echo "</table>";
    echo "</div>";
    */
?>
