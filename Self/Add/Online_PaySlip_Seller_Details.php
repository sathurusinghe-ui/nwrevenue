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
    
    $writehistory = $_SESSION['writehistory'] ?? 0;
    $weblang = $_SESSION['weblang'] ?? '';

    if (isset($_GET['lang']) ) { $lang= $_GET['lang'];}
    else {$lang = $_SESSION['weblang'] ?? 'si';}
    if ($lang == '') { $lang = 'si'; }
    $_SESSION['lang'] = $lang;
    
    $gen ='';
    date_default_timezone_set("Asia/Colombo");
    $add_date= date("Y-m-d");
    $add_time= date("H:i:s");
    $todays = date("Y-m-d");
    $add_timeF= date("H:i:sA");
    $add_timeH= date("H");
    $add_timeM= date("i");
    $add_day= date("l");
    $ampm = substr($add_timeF, -2);
    $add_Year= date("Y");
    
    $gtorname1 = $gtoradd11 = $gtoradd21 = $gtoradd31 = $gtortel1 = $gtormob1 = $gtoremail1 = '';
    if ($writehistory =='0' || $writehistory =='' || $weblang <> $lang){
         $target_dir = ROOT_PATH_NOT . "History/Web/" . $add_Year . "/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        } 
        
        $file_path = $target_dir . "Online_SD_Pay_in_Slip.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to Online SD Pay in Slip For Seller Details: " . ($notuser ?? 'Unknown') . " " . ($lang ?? '') . " by :  - IP: " . ($ipadd ?? 'No IP') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . " - DT: " . ($add_date ?? date("Y-m-d")) . " - " . ($add_time ?? date("H:i:s"));
            fwrite($myfile, $txt);
            fclose($myfile);
        } else {
            error_log("Unable to write web history log to: " . $file_path);
        }
        
        $writehistory = (int)$writehistory + 1;
        $_SESSION['writehistory']=$writehistory;
        $_SESSION['weblang']=$lang;
        
        $formlang = "Online_SD_Pay_in_Slip_For_Seller_Details-".$lang;
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ipdate = $ipadd."-".$add_date."-".$formlang;
        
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

    $formlang = "Online_SD_Pay_in_Slip_For_Seller_Details-".$lang;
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
    
    function showGtorDet(str, str1) {
           // document.getElementById("txtGtorDet_1").innerHTML =str;
        if (str.length>5){
            if (window.XMLHttpRequest) {
                xmlhttp = new XMLHttpRequest();
            } else {
                xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
            }
            xmlhttp.onreadystatechange = function() {
                if (this.readyState == 4 && this.status == 200) {
                    document.getElementById("txtGtorDet_"+str1).innerHTML = this.responseText;
                }
            };
            xmlhttp.open("GET","/Self/Search/GtorDet.php?gtornic="+str+"&nogtor="+str1,true);
            xmlhttp.send();
        }
    }

    // Dynamic ලෙස ගැණුම්කරුවන් ඇතුළත් කිරීමට අදාළ කේතය
    var sellerCount = 1;
    function addMoreSeller() {
        sellerCount++;
        var container = document.getElementById("sellerContainer");
        var newSellerHtml = `
        <div class="seller-block" id="seller_block_${sellerCount}">
            <button type="button" class="buttonremove" onclick="removeSeller(${sellerCount})">✖ Remove</button>
            <h4 style="color:#660050; margin-top:0;">Details of the transferor #${sellerCount}</h4>
            
            <div class="form-group">
                <div class="label-cell" title="<?php echo $LineP[43] ." -> ".$titlehead." - Line 43"; ?>" ><?php echo $LineP[43] ?? 'NIC'; ?> <span class='error'>*</span> :</div>
                <div class="input-container">
                    <div class="input-cell">
                        <input type="text" name="seller_nic[]" id="gtornic_${sellerCount}" placeholder="1979721897" maxlength="20" onkeyup="CheckDataValidityNIC(this.value, 'gtornic_${sellerCount}'), showGtorDet(this.value, '${sellerCount}')" required>
                    </div>
                </div>
            </div>
            
            
            <div id='txtGtorDet_${sellerCount}'> 
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[44] ." -> ".$titlehead." - Line 44"; ?>" ><?php echo $LineP[44] ?? 'Full Name'; ?> <span class='error'>*</span> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="seller_name[]" id="gtorname_${sellerCount}" maxlength="550" onkeyup="CheckDataValidityFullName(this.value, 'gtorname_${sellerCount}')" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[45] ." -> ".$titlehead." - Line 45"; ?>"  ><?php echo $LineP[45] ?? 'Address'; ?> <span class='error'>*</span> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="seller_add1[]" id="gtoradd1_${sellerCount}" maxlength="250" onkeyup="CheckDataValidityAddress(this.value, 'gtoradd1_${sellerCount}')" required style="margin-bottom:5px;">
                            <input type="text" name="seller_add2[]" id="gtoradd2_${sellerCount}" maxlength="250" onkeyup="CheckDataValidityAddress(this.value, 'gtoradd2_${sellerCount}')" style="margin-bottom:5px;">
                            <input type="text" name="seller_add3[]" id="gtoradd3_${sellerCount}" maxlength="250" onkeyup="CheckDataValidityAddress(this.value, 'gtoradd3_${sellerCount}')">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[46] ." -> ".$titlehead." - Line 46"; ?>" ><?php echo $LineP[46] ?? 'Telephone'; ?> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="seller_tel[]" id="gtortel_${sellerCount}" maxlength="10" onkeyup="CheckDataValidityTelNo(this.value, 'gtortel_${sellerCount}')">
                        </div>
                    </div>
                </div> 
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[47] ." -> ".$titlehead." - Line 47"; ?>"  ><?php echo $LineP[47] ?? 'Mobile'; ?> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="seller_mob[]" id="gtormob_${sellerCount}" maxlength="10" onkeyup="CheckDataValidityTelNo(this.value, 'gtormob_${sellerCount}')">
                        </div>
                    </div>
                </div> 
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[48] ." -> ".$titlehead." - Line 48"; ?>"  ><?php echo $LineP[48] ?? 'Email'; ?> :</div>
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="seller_email[]" id="gtoremail_${sellerCount}" maxlength="50" onkeyup="CheckDataValidityEmail(this.value, 'gtoremail_${sellerCount}')">
                        </div>
                    </div>
                </div>
            </div>
        </div>`;
        
        container.insertAdjacentHTML('beforeend', newSellerHtml);
    }

    function removeSeller(id) {
        var element = document.getElementById("seller_block_" + id);
        if(element) { element.remove(); }
    }
</script>
</head>
<body>
    <?php
	$forms = $provwebhttp.'Self/Add/Online_PaySlip_Seller_Details.php';
    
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
    $sql_Not_Deed = "SELECT PreReg, DeedNotary, DeedNotaryAddress, DeedNotaryMob, DeedNotaryEmail, DeedNo, DeedDate, DeedType FROM Pay_Slip_Temp WHERE ID = :my_id LIMIT 1";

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
                
            } else {
                $prereg_Not_Deed = '';
                $notname_Not_Deed = '';
                $notadd_Not_Deed = '';
                $notmob_Not_Deed = '';
                $notemail_Not_Deed = '';
                $deedno_Not_Deed = '';
                $deeddate_Not_Deed = '';
                $deedtype_Not_Deed = '';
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
<div id='StafSi' class ='container1'>
    <h1><?php echo $LineP[28] ?? ''; ?></h1>
    
    <button type='button' class='collapsible'><?php echo $LineP[1] ?? ''; ?></button>
    <div class='contentcol'>
        <table>
            <tr> <td title="<?php echo $LineP[7] ." -> ".$titlehead." - Line 7"; ?>" > <?php echo $LineP[7] ?? ''; ?> </td> <td> : </td> <td><?php echo $prereg_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td colspan ='3' title="<?php echo $LineP[9] ." -> ".$titlehead." - Line 9"; ?>" > <h3><?php echo $LineP[9] ?? ''; ?> </h3></td> </tr> 
            <tr> <td title="<?php echo $LineP[10] ." -> ".$titlehead." - Line 10"; ?>" > <?php echo $LineP[10] ?? ''; ?> </td> <td> : </td> <td><?php echo $notname_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[11] ." -> ".$titlehead." - Line 11"; ?>" > <?php echo $LineP[11] ?? ''; ?> </td> <td> : </td> <td><?php echo $notadd_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[13] ." -> ".$titlehead." - Line 13"; ?>" > <?php echo $LineP[13] ?? ''; ?> </td> <td> : </td> <td><?php echo $notmob_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[14] ." -> ".$titlehead." - Line 14"; ?>" > <?php echo $LineP[14] ?? ''; ?> </td> <td> : </td> <td><?php echo $notemail_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[15] ." -> ".$titlehead." - Line 15"; ?>" > <?php echo $LineP[15] ?? ''; ?> </td> <td> : </td> <td><?php echo $deedno_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[16] ." -> ".$titlehead." - Line 16"; ?>" > <?php echo $LineP[16] ?? ''; ?> </td> <td> : </td> <td><?php echo $deeddate_Not_Deed ?? ''; ?> </td> </tr> 
            <tr> <td title="<?php echo $LineP[29] ." -> ".$titlehead." - Line 29"; ?>" > <?php echo $LineP[29] ?? ''; ?> </td> <td> : </td> <td><?php echo $nature_Not_Deed ?? ''; ?> </td> </tr> 
        </table>
    </div>

    <form action='/Self/Insert/Online_PaySlip_Seller_Details_Insert.php' name='Deed_Details_Add' method='post'>
		<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <input type='hidden' name='tempno' id='tempno' value = '<?php echo $my_id ?? ''; ?>'/> 
        <hr class='rounded'>

        <div id="txtDeedReqGtor">
            <?php 
                $deedtype_Not_Deed = $deedtype_Not_Deed ?? '';
                if ($deedtype_Not_Deed == 'DT001' || $deedtype_Not_Deed == 'DT007'){ ?>
                    <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[32] ." -> ".$titlehead." - Line 32"; ?>" ><?php echo $LineP[32] ?? ''; ?> :</div> 
                <?php } else if ($deedtype_Not_Deed == 'DT002'){ ?>
                    <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[33] ." -> ".$titlehead." - Line 33"; ?>"  ><?php echo $LineP[33] ?? ''; ?> :</div> 
                <?php } else if ($deedtype_Not_Deed == 'DT003' || $deedtype_Not_Deed == 'DT004' || $deedtype_Not_Deed == 'DT011'){ ?>
                    <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[34] ." -> ".$titlehead." - Line 34"; ?>" ><?php echo $LineP[34] ?? ''; ?> :</div> 
                <?php } else { ?>
                    <div class="label-subhead" style="font-size: 20px; color: #660050; font-weight: bold;" title="<?php echo $LineP[35] ." -> ".$titlehead." - Line 35"; ?>" ><?php echo $LineP[35] ?? ''; ?> :</div> 
                <?php } ?>
                
            <div id="sellerContainer">
                <div class="seller-block" id="seller_block_1">
                    <h4 style="color:#660050; margin-top:0;">Details of the transferor #1</h4>
                    
                    <div class="form-group">
                        <div class="label-cell" title="<?php echo $LineP[43] ." -> ".$titlehead." - Line 43"; ?>" ><?php echo $LineP[43] ?? ''; ?> <span class='error'>*</span> :</div>
                        <div class="input-container">
                            <div class="input-cell">
                                <input type="text" name="seller_nic[]" id="gtornic_1" placeholder="1979721897" maxlength="20" onkeyup="CheckDataValidityNIC(this.value,'gtornic_1'),  showGtorDet(this.value, '1')" required>
                            </div>
                        </div>
                    </div>
                    
                    <div id="txtGtorDet_1"> 
                        
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[44] ." -> ".$titlehead." - Line 44"; ?>" ><?php echo $LineP[44] ?? ''; ?> <span class='error'>*</span> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="seller_name[]" id="gtorname_1" value="<?php echo $gtorname1; ?>" maxlength="550" onkeyup="CheckDataValidityFullName(this.value,'gtorname_1')" required>
                                </div>
                            </div>
                        </div>
                    
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[45] ." -> ".$titlehead." - Line 45"; ?>" ><?php echo $LineP[45] ?? ''; ?> <span class='error'>*</span> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="seller_add1[]" id="gtoradd1_1" value="<?php echo $gtoradd11; ?>" maxlength="250" onkeyup="CheckDataValidityAddress(this.value,'gtoradd1_1')" required style="margin-bottom:5px;">
                                    <input type="text" name="seller_add2[]" id="gtoradd2_1" value="<?php echo $gtoradd21; ?>" maxlength="250" onkeyup="CheckDataValidityAddress(this.value,'gtoradd2_1')" style="margin-bottom:5px;">
                                    <input type="text" name="seller_add3[]" id="gtoradd3_1" value="<?php echo $gtoradd31; ?>" maxlength="250" onkeyup="CheckDataValidityAddress(this.value,'gtoradd31')">
                                </div>
                            </div>
                        </div>
                    
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[46] ." -> ".$titlehead." - Line 46"; ?>" ><?php echo $LineP[46] ?? ''; ?> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="seller_tel[]" id="gtortel_1" value="<?php echo $gtortel1; ?>" maxlength="10" onkeyup="CheckDataValidityTelNo(this.value,'gtortel_1')">
                                </div>
                            </div>
                        </div> 
                    
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[47] ." -> ".$titlehead." - Line 47"; ?>" ><?php echo $LineP[47] ?? ''; ?> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="seller_mob[]" id="gtormob_1" value="<?php echo $gtormob1; ?>" maxlength="10" onkeyup="CheckDataValidityTelNo(this.value,'gtormob_1')">
                                </div>
                            </div>
                        </div> 
                        
                        <div class="form-group">
                            <div class="label-cell" title="<?php echo $LineP[48] ." -> ".$titlehead." - Line 48"; ?>" ><?php echo $LineP[48] ?? ''; ?> :</div>
                            <div class="input-container">
                                <div class="input-cell">
                                    <input type="text" name="seller_email[]" id="gtoremail_1" value="<?php echo $gtoremail1; ?>" maxlength="50" onkeyup="CheckDataValidityEmail(this.value,'gtoremail_1')">
                                </div>
                            </div>
                        </div> 
                    </div>
                </div>
            </div>
            
            <div style="text-align: right; padding-right: 10px;">
                <button type="button" class="buttonadd" onclick="addMoreSeller()">➕ Add Seller <button>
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