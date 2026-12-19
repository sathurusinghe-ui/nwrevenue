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

// Auto Log Off සැකසුම්
$inactivity_time = $logofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

$user = $_SESSION['notuse_notsl'] ?? '';
$notuser = $_SESSION['notuse_notsl'] ?? '';
if ($notuser == '') { 
    header("Location: ".$provwebhttp); 
    exit;
}
      
$notper = $_SESSION['notper_notsl'] ?? '';
$mybankcertificateno = $_SESSION['mybankcertificateno'] ?? '';
if (strlen($mybankcertificateno) !== 16) { header("Location: ".$provwebhttp); exit; }

    $per = $_SESSION['per_notsl'] ?? '';

    $arrivaltime = $_SESSION['totime'] ?? '';
    $arrivaldate = $_SESSION['today'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    $notlang = $_SESSION['notlang'] ?? '';
    $deptnas = $_SESSION['deptnas'] ?? '';
    $deptnat = $_SESSION['deptnat'] ?? '';
    $deptnae = $_SESSION['deptnae'] ?? '';
    $langs = $_SESSION['langs'] ?? '';
    $langt = $_SESSION['langt'] ?? '';
    $lange = $_SESSION['lange'] ?? '';
    $marq = $_SESSION['marq'] ?? '';    
    
    $NID =''; $mediam='';
    
    
    $writehistory=''; $weblang=''; $ipcon ='';
    
    $writehistory = $_SESSION['writehistory'] ?? '';
    $weblang = $_SESSION['weblang'] ?? '';

    if (isset($_GET['lang']) ) { $lang= $_GET['lang'];}
    else {$lang = $_SESSION['weblang'];}
    if ($lang == '') { $lang = 'si'; }
    $_SESSION['lang'] = $lang;
    
    $gen ='';
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $PaySlipYear = date("Y");
    
     if ($writehistory =='0' || $writehistory =='' || $weblang <> $lang){
        
        $target_dir = ROOT_PATH_NOT . "History/Web/" . $add_Year . "/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        } 
        
        $file_path = $target_dir . "Online_SD_Pay_in_Slip.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to Online Print SD Pay in Slip : " . ($notuser ?? 'Unknown') . " " . ($lang ?? '') . 
                   " by :  - IP: " . ($ipadd ?? 'No IP') . 
                   " - CN - " . ($clientna ?? '') . 
                   " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
                   " - DT: " . ($add_date ?? date("Y-m-d")) . " - " . ($add_time ?? date("H:i:s"));
                
            fwrite($myfile, $txt);
            fclose($myfile);
        } else {
            error_log("Unable to write web history log to: " . $file_path);
        }
        
        $writehistory = $writehistory +1;
        $_SESSION['writehistory']=$writehistory;
        $_SESSION['weblang']=$lang;
        
        // Save View to Data base
        $formlang = "Online_Print_SD_Pay_in_Slip-".$lang;
        $ipdate = $ip_address."-".$add_date."-".$formlang;
        
        try {
            $sqlBlackList = "INSERT INTO WebSite (IPDateForm, IP, CN, Con, City, LogDate, LogTime, LogPage) 
                             VALUES (:ipdateform, :connaip, :cn, :con, :city, :logdate, :logtime, :logpage)";
        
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
    $formlang = "Online_Print_SD_Pay_in_Slip-".$lang;
    
    $sqlViewDaily = "SELECT COUNT(*) FROM WebSite WHERE LogPage = :formlang";
    if ($stmtViewDaily = $pdo_notsl->prepare($sqlViewDaily)) {
        $stmtViewDaily->bindParam(':formlang', $formlang, PDO::PARAM_STR);
        
        if ($stmtViewDaily->execute()) {
            $ViewDaily = $stmtViewDaily->fetchColumn();
        }
    }

        
    /////////////////////////////////////////////////////////////////
    $titlehead = "Setting - Online - Pay-in-Slip Self";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, NameE, NameS, NameT, NameH, LinkA FROM Pay_in_Slip_Self ORDER BY No";
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();
    
    $DeptWebRaw = $stmt->rowCount();
    
    if ($DeptWebRaw > 0) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $LineNo[] = $row["No"];
            $LineE[]  = $row["NameE"];
            $LineS[]  = $row["NameS"];
            $LineT[]  = $row["NameT"];
            $LineH[]  = $row["NameH"];
            $LineA[]  = $row["LinkA"];
            
            if ($notlang === 'si') {
                $LineP[] = $row["NameS"];
            } elseif ($notlang === 'ta') {
                $LineP[] = $row["NameT"];
            } else {
                $LineP[] = $row["NameE"];
            }
        }
    } else {
        echo "0 results - Pay_in_Slip_Self";
    }

?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN" "http://www.w3.org/TR/html4/strict.dtd">

<html>
<head>
	<meta http-equiv='Content-Type' content='text/html; charset=UTF-8' />

<title><?php echo $LineE[2]; ?></title>
	<meta name="viewport"
          content="width=device-width, initial-scale=1.0">
<meta name="description" content="">
    <meta name="author" content="">
 <?php 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/first.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/select2.min.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/chosen.min.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/Index_CSS.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/font-awesome.min.css'>"; 
    
    echo "<script src=\"" . $provwebhttp . "/CSS/jquery.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/chosen.jquery.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/select2.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/jspdf.umd.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/html2canvas.min.js\"></script>";

    ?>

	
<link rel="stylesheet" href="http://spprd.lk/Web/Login_Web/CSS/bootstrap.min.css" /> 
<script src="http://spprd.lk/Web/Login_Web/CSS/bootstrap.min.js"></script>

</head>
<body>



<form action="">


<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>


@media screen {
#printSection {
display: none;
}
}

@media print {
body * {
    visibility:hidden;
}
#printSection, #printSection * {
visibility:visible;
}
#printSection {
position:absolute;
left:0;
top:0;
}

 .hidden-print {
    display: none !important;
  }
  
  
}

</style>
</head>
<body>

<br /><br /> 
<div class="container" style="width:700px;"> 
<h3 align="center"><?php echo "".$LineP[2].""; ?></h3> 
<br /> 
<div class="table-responsive">
<br />
<div id="Default_table">

<table class="table table-borderless">
<tr>
<td width="10%"><?php echo "".$LineS[193].""; ?> </td> 


<td width="40%">
    <?php
    
    echo "<select name='opno1' id = 'opno1' STYLE=' font-size: 18px; width: 95%' onblur = \"DisplayLastPaySlip(this.value)\" onClick = \"DisplayLastPaySlip(this.value)\">";
    for ($x = $PaySlipYear; $x >= 2023; $x--) {
        if ($notper === 'ALL' || $notper === 'Dept' ) {
            $sql = "SELECT PaySlip_SerialNo, PaySlipNo_Dept FROM Pay_Slip_" . $x . " 
                    WHERE (PaySlipSType = :prefix OR PaySlipSType = '3') 
                      AND DeedNo IS NOT NULL AND TRIM(DeedNo) != '' 
                      AND DeedDate IS NOT NULL AND DeedDate > '1991-01-01' 
                      AND StampDuty IS NOT NULL AND StampDuty > 0 
                      AND StampDutyLetter IS NOT NULL AND TRIM(StampDutyLetter) != '' 
 
                    ORDER BY ID DESC";
                    
            try {
                $stmt = $pdo_notsl->prepare($sql);
                
                $stmt->execute([
                    ':prefix' => trim($payslipprepix) 
                ]);
                
                $result = $stmt; 
                
            } catch (PDOException $e) {
                continue;
            }
            
        } 
        else if ($notper === 'LAW' ) {
            $sql = "SELECT PaySlip_SerialNo, PaySlipNo_Dept FROM Pay_Slip_" . $x . " 
                    WHERE (PaySlipSType = :prefix OR PaySlipSType = '3') 
                      AND AddLoger = :user 
                      AND DeedNo IS NOT NULL AND TRIM(DeedNo) != '' 
                      AND DeedDate IS NOT NULL AND DeedDate > '1991-01-01' 
                      AND StampDuty IS NOT NULL AND StampDuty > 0 
                      AND StampDutyLetter IS NOT NULL AND TRIM(StampDutyLetter) != '' 
                    ORDER BY ID DESC";
                    
            try {
                $stmt = $pdo_notsl->prepare($sql);
                $stmt->execute([
                    ':prefix' => trim($payslipprepix),
                    ':user'   => $notuser
                ]);
                
                $result = $stmt;
                
            } catch (PDOException $e) {
                continue;
            }
        } 
        else {
            $sql = "SELECT PaySlip_SerialNo, PaySlipNo_Dept FROM Pay_Slip_" . $x . " 
                    WHERE (PaySlipSType = :prefix OR PaySlipSType = '3') 
                      AND AddLoger = :user 
                      AND DeedNo IS NOT NULL AND TRIM(DeedNo) != '' 
                      AND DeedDate IS NOT NULL AND DeedDate > '1991-01-01' 
                      AND StampDuty IS NOT NULL AND StampDuty > 0 
                      AND StampDutyLetter IS NOT NULL AND TRIM(StampDutyLetter) != '' 
                    ORDER BY ID DESC";
                    
            try {
                $stmt = $pdo_notsl->prepare($sql);
                
                $stmt->execute([
                    ':prefix' => trim($payslipprepix), 
                    ':user'   => $notuser
                ]);
                
                $result = $stmt; 
                
            } catch (PDOException $e) {
                continue; 
            }
        }
    
        if ($result) {
            while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                $payslipserial = $row['PaySlip_SerialNo'];
                
                if (strlen($payslipserial) === 16) {
                    echo "<option value='" . htmlspecialchars($payslipserial) . "' style='background-color:#0e7a0a'>" . htmlspecialchars($payslipserial) . "</option>";
                }
            }
        }
    }
     echo "</select> ";  
     
     // Get Last Bank Certificate No
     $lastpayslip = '';
    $PaySlipYear = $PaySlipYear ?? date('Y');

     $sql_lastpayslip = "SELECT PaySlip_SerialNo 
                    FROM Pay_Slip_" . intval($PaySlipYear) . " 
                    WHERE (PaySlipSType = :prefix OR PaySlipSType = '3') 
                      AND AddLoger = :user 
                      AND DeedNo IS NOT NULL AND TRIM(DeedNo) != '' 
                      AND DeedDate IS NOT NULL AND DeedDate > '1991-01-01' 
                      AND StampDuty IS NOT NULL AND StampDuty > 0 
                      AND StampDutyLetter IS NOT NULL AND TRIM(StampDutyLetter) != '' 
                    ORDER BY ID DESC 
                    LIMIT 1";
        
    try {
        $stmt_last = $pdo_notsl->prepare($sql_lastpayslip);
        
        $stmt_last->execute([
            ':prefix' => trim($payslipprepix), 
            ':user'   => $notuser
        ]);
        
        $fetched_serial = $stmt_last->fetchColumn();
        
        if ($fetched_serial !== false) {
            $lastpayslip = $fetched_serial;
        }
    
    } catch (PDOException $e) {
        $lastpayslip = '';
         die("Error: " . $e->getMessage()); 
    }
    ?>
    
    </td>
    </tr>
    
    
    <tr> 
    <td width="20%"> <input type="button" name="view5" value="Print Pay-in-Slip" id="view5" class="btn btn-warning btn-xs view_data5" /> </td>
    
    <!--<td width="20%"> <input  type="button" value="Create PDF"  onclick="generatePDF()"></td>-->
    </tr></table>
  
<?php  
    echo "<table class='table table-borderless'>";
    echo "<tr> <td colspan = '5'  STYLE='font-size: 24px; width: 95%' >  Online Banking   </td> </tr>";
    echo "<tr> <td width='30%'> Beneficiary Bank Name </td> <td width='2%'> :- </td> <td width='30%'> <a target='_BLANK' href='https://online.boc.lk/T001/channel.jsp'> BOC </a> </td> <td width='30%'> <a target='_BLANK' href='https://www.digital.peoplesbank.lk/sde.ib.web'> Peoples Bank </a> </td> </tr>";
    echo "<tr> <td> Beneficiary Account Branch </td> <td> :- </td> <td> <a target='_BLANK' href='https://online.boc.lk/T001/channel.jsp'> Galle Bazzar </a> <input type='text' value='Galle Bazzar' id='benaccbranchBOC' style ='opacity: 0;  position: absolute;  z-index: -9999;  pointer-events: none;' > <i class='fa fa-copy' style='font-size:24px;color:black' onclick='BenAccBranchBOC()'' ></i> </td> <td> <a target='_BLANK' href='https://www.digital.peoplesbank.lk/sde.ib.web'> Galle Fort </a> <input type='text' value='Galle Fort' id='benaccbranchPB' style ='opacity: 0;  position: absolute;  z-index: -9999;  pointer-events: none;' > <i class='fa fa-copy' style='font-size:24px;color:black' onclick='BenAccBranchPB()'' ></i> </td> </tr>";
    
        $bocaccno = str_replace("-","",$LineS[122]);
        $bocaccno = str_replace("-","",$bocaccno);
        $bocaccno = str_replace(" ","",$bocaccno);
        
        $pbaccno = str_replace("-","",$LineS[125]);
        $pbaccno = str_replace("-","",$pbaccno);
        $pbaccno = str_replace(" ","",$pbaccno);
    echo "<tr> <td> Beneficiary Account Number </td> <td> :- </td> <td> <a target='_BLANK' href='https://online.boc.lk/T001/channel.jsp'> $bocaccno </a> <input type='text' value='$bocaccno' id='benaccnoBOC' style ='opacity: 0;  position: absolute;  z-index: -9999;  pointer-events: none;' > <i class='fa fa-copy' style='font-size:24px;color:black' onclick='BenAccNoBOC()'' ></i> </td> <td> <a target='_BLANK' href='https://www.digital.peoplesbank.lk/sde.ib.web'> $pbaccno </a> <input type='text' value='$pbaccno' id='benaccnoPB' style ='opacity: 0;  position: absolute;  z-index: -9999;  pointer-events: none;' > <i class='fa fa-copy' style='font-size:24px;color:black' onclick='BenAccNoPB()'' ></i> </td> </tr>";
    echo "<tr> <td> Beneficiary Account Name </td> <td> :- </td> <td colspan = '3' > Stamp Duty Account Of The Provincial Revenue Commissioner <input type='text' value='Stamp Duty Account Of The Provincial Revenue Commissioner' id='benname' style ='opacity: 0;  position: absolute;  z-index: -9999;  pointer-events: none;' > <i class='fa fa-copy' style='font-size:24px;color:black' onclick='BenName()'' ></i> </td> </tr>";
     
    echo "<tr> <td> Transfer Description </td> <td> :- </td>  <td colspan = '3' >";
    echo "<div id='LastPaySlipDiv'> $lastpayslip <input type='text' value='$lastpayslip' id='lastpayslip' style ='opacity: 0;  position: absolute;  z-index: -9999;  pointer-events: none;' > <i class='fa fa-copy' style='font-size:24px;color:black' onclick='LastPaySlipNo()'' ></i>";
    echo "</div> </td> </tr>";
    
    echo "<tr> <td > Beneficiary Email Address </td> <td> :- </td> <td colspan = '3' > prdcom@gmail.com <input type='text' value='prdcom@gmail.com' id='offemail' style ='opacity: 0;  position: absolute;  z-index: -9999;  pointer-events: none;' > <i class='fa fa-copy' style='font-size:24px;color:black' onclick='OffEmail()'' ></i> </td> </tr>";
    echo "<tr> <td> Beneficiary Mobile Number </td> <td> :- </td> <td colspan = '3' > +94705534194 <input type='text' value='+94705534194' id='offsms' style ='opacity: 0;  position: absolute;  z-index: -9999;  pointer-events: none;' > <i class='fa fa-copy' style='font-size:24px;color:black' onclick='OffSMS()'' ></i> </td> </tr>";
      
    echo "</table>";
    echo "<table class='table table-borderless'>";
   
    echo "<tr>  <td> <a target='_BLANK' href='https://online.boc.lk/T001/channel.jsp'> <img src='/Icon/Logo/boc-logo.svg' alt='HTML tutorial' style='width:90px;height:42px;'> BOC </a> </td>  <td> <a target='_BLANK' href='https://www.digital.peoplesbank.lk/sde.ib.web'> <img src='/Icon/Logo/PB_LOGO_Pride of the Nation11.png' alt='HTML tutorial' style='width:90px;height:42px;'> Peoples Bank </a> </td>  <td> <a target='_BLANK' href='https://digital.nsb.lk/'> <img src='/Icon/Logo/nsb-logo.png' alt='HTML tutorial' style='width:90px;height:42px;'> NSB </a> </td></tr>";
    
    echo "<tr>  <td> <a target='_BLANK' href='https://www.combank.lk/digitalbanking/'> <img src='/Icon/Logo/Commercial.svg' alt='HTML tutorial' style='width:90px;height:42px;'> Commercial </a> </td>  <td> <a target='_BLANK' href='https://www.seylanbank.lk/banking-internet-seylan-real/login'> <img src='/Icon/Logo/Seylan.png' alt='HTML tutorial' style='width:90px;height:42px;'> Seylan </a> </td>  <td> <a target='_BLANK' href='https://online.dfcc.lk/DFCCRetail/servletcontroller'> <img src='/Icon/Logo/dfcc-bank-logo.svg' alt='HTML tutorial' style='width:90px;height:42px;'> DFCC </a> </td></tr>";
    
    echo "<tr>  <td> <a target='_BLANK' href='https://www.sampathvishwa.com/'> <img src='/Icon/Logo/Sampath Bank.jpg' alt='HTML tutorial' style='width:90px;height:42px;'> Sampath </a> </td>  <td> <a target='_BLANK' href='https://onlinebanking.hnb.lk/'> <img src='/Icon/Logo/HNB.png' alt='HTML tutorial' style='width:90px;height:42px;'> HNB </a> </td>  <td> <a target='_BLANK' href='https://online.pabcbank.com/banking-internet-pabc-live/login'> <img src='/Icon/Logo/panAsia.png' alt='HTML tutorial' style='width:90px;height:42px;'> Pan Asia </a> </td></tr>";
   // <a href="default.asp"><img src="smiley.gif" alt="HTML tutorial" style="width:42px;height:42px;"></a>

echo "</table>";
?>

</div>


</div> 
</div>
    
</body> 
</html>

   
<div id="dataModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
<div class="modal-dialog modal-lg">
<div class="modal-content">
    
<div class="modal-header">
<button type="button" class="close" data-dismiss="modal">&times;</button>
<h4 class="modal-title"><?php echo "".$LineP[155].""; ?></h4>
</div>

 <div id="printThis"> 
<div class="modal-body" id="employee_detail">
</div>
</div>

<div class="modal-footer">
<button class="btn" data-dismiss="modal" aria-hidden="true">Close</button>
 <button id="btnPrint" type="button" class="btn btn-default">Print</button>
 
</div>
</div>
</div>
</div>


<script> 
$(document).ready(function(){

    // Pay in slip 1 and 2
    $(document).on('click', '.view_data5', function(){
        
        var opno1 = $('#opno1').val();

        // opno1 හිස්දැයි පරීක්ෂාව
        if(!opno1) {
            console.error("opno1 value is missing!");
            return;
        }

        $.ajax({
            url: "Print_SD_Self_Pay_in_Slip.php", // Linux Case-sensitivity පරීක්ෂා කරන්න
            method: "POST",
            data: { opno1: opno1 },
            success: function(data){
                $('#employee_detail').html(data);
                $('#dataModal').modal('show');
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error: " + error);
                alert("File එක Load කිරීමට නොහැකි විය. (Status: " + xhr.status + ")");
            }
        });
    });

});
/*
$(document).ready(function(){


// Pay in slip 1 and 2

$(document).on('click', '.view_data5', function(){
    
var opno1 = document.getElementById("opno1").value;

$.ajax({
url:"Print_SD_Self_Pay_in_Slip.php",


method:"POST",
data:{opno1:opno1},
success:function(data){
$('#employee_detail').html(data);
$('#dataModal').modal('show');
}
});
});


}); */




document.getElementById("btnPrint").onclick = function () {
printElement(document.getElementById("printThis"));
}

function printElement(elem) {
var domClone = elem.cloneNode(true);

var $printSection = document.getElementById("printSection");

if (!$printSection) {
var $printSection = document.createElement("div");
$printSection.id = "printSection";
document.body.appendChild($printSection);
}

$printSection.innerHTML = "";
$printSection.appendChild(domClone);
window.print();


}


</script>

<script>
function BenAccBankPB() {
  var copyText = document.getElementById("benaccbankPB");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}
function BenAccBankBOC() {
  var copyText = document.getElementById("benaccbankBOC");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}
function BenAccBranchPB() {
  var copyText = document.getElementById("benaccbranchPB");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}
function BenAccBranchBOC() {
  var copyText = document.getElementById("benaccbranchBOC");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}

function BenAccNoPB() {
  var copyText = document.getElementById("benaccnoPB");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}

function BenAccNoBOC() {
  var copyText = document.getElementById("benaccnoBOC");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}

function BenName() {
  var copyText = document.getElementById("benname");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}
function LastPaySlipNo() {
  // Get the text field
  var copyText = document.getElementById("lastpayslip");

  // Select the text field
  copyText.select();
  copyText.setSelectionRange(0, 99999); // For mobile devices

  // Copy the text inside the text field
  navigator.clipboard.writeText(copyText.value);
  
  // Alert the copied text
 // alert("Copied the text: " + copyText.value);
}

function OffEmail() {
  var copyText = document.getElementById("offemail");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}

function OffSMS() {
  var copyText = document.getElementById("offsms");

  copyText.select();
  copyText.setSelectionRange(0, 99999); 
  
  navigator.clipboard.writeText(copyText.value);
}

function DisplayLastPaySlip(str) {
    if (str.length>11){
       // document.getElementById("LastPaySlipDiv").innerHTML =str;
  /* if (str == "") {
        document.getElementById("txtNotDet").innerHTML ='';
        return;
    } else { */
        if (window.XMLHttpRequest) {
            xmlhttp = new XMLHttpRequest();
        } else {
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
        }
        xmlhttp.onreadystatechange = function() {
            if (this.readyState == 4 && this.status == 200) {
                document.getElementById("LastPaySlipDiv").innerHTML = this.responseText;
            }
        };
        xmlhttp.open("GET","/Self/Print/Search/LastPayslipNo.php?lastpayslipno="+str,true);
        xmlhttp.send();
    }
}

</script>


 <script type="text/javascript">
 document.getElementById("btnpdf").onclick = function () {
convertHTMLtoPDF(document.getElementById("printThis"));
}
        function convertHTMLtoPDF() {
            const { jsPDF } = window.jspdf;
 
            let doc = new jsPDF('l', 'mm', [1500, 1400]);
            let pdfjs = document.querySelector('#printableA');
 
            doc.html(pdfjs, {
                callback: function(doc) {
                    doc.save("newpdf.pdf");
                },
                x: 12,
                y: 12
            });               
        }           
    </script>     

