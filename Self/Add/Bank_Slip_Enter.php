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
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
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
    
$offid     = $_SESSION['offuseid_sd'] ?? '';
$offper    = $_SESSION['offper_sd'] ?? '';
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
  
	$titlehead = "Setting - Notary - Bank Certificate";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH FROM Bank_Certificate_Dept_Prog ORDER BY No";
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
    
	// Login Details Log
	$ref = $_GET['ref'] ?? '';
	if (empty($ref)) {
		$add_Year = date("Y");
		$target_dir = ROOT_PATH_NOT . "History/Dept/" . $add_Year . "/Self/Add/";
		if (!is_dir($target_dir)) {
			mkdir($target_dir, 0755, true);
		} 
		
		$file_path = $target_dir . "Bank_Slip_Enter.txt";
		
		if ($myfile = @fopen($file_path, "a")) {
			$txt = PHP_EOL . "Log to Bank Slip Enter: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
				   " by :  - IP: " . ($ipadd ?? 'No IP') . 
				   " - CN - " . ($clientna ?? '') . 
				   " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
				   " - DT: " . $nowday . " - " . $nowtime;
				
			fwrite($myfile, $txt);
			fclose($myfile);
		}
	}

?>
 

<html>
<head>
<?php
    
    if ($lang == 'si') { echo "<title> $LineS[198] </title>"; }
    else if ($lang == 'ta') { echo "<title> $LineT[198] </title>"; }
    else  { echo "<title> $LineE[198] </title>"; }
?>

<script>

function ShowFileNoDisplay(str) {
    document.getElementById("txtpayslipdetails").innerHTML = str;
if (str == "") {
document.getElementById("txtpayslipdetails").innerHTML = str;
return;
} else {

if (window.XMLHttpRequest) {
xmlhttp = new XMLHttpRequest();
} else {
xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
}
xmlhttp.onreadystatechange = function() {
if (this.readyState == 4 && this.status == 200) {
document.getElementById("txtpayslipdetails").innerHTML = this.responseText;
}
};

xmlhttp.open("GET","/Self/Search/Bank_Certificate_Details_Checked_For_Bank_Slip_Enter.php?bcserial="+str,true); 
xmlhttp.send();
}
}



function ShowPaySlipNoDisplay(str, str1, str2) {
    document.getElementById("txtpayslipno").innerHTML = str;
if (str == "") {
document.getElementById("txtpayslipdetails").innerHTML = str;
return;
} else {

if (window.XMLHttpRequest) {
xmlhttp = new XMLHttpRequest();
} else {
xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
}
xmlhttp.onreadystatechange = function() {
if (this.readyState == 4 && this.status == 200) {
document.getElementById("txtpayslipno").innerHTML = this.responseText;
}
};

xmlhttp.open("GET","/Self/Search/Create_PaySlipNo_For_Bank_Slip_Enter.php?bcserial="+str+"&paiddate="+str1+"&paidbank="+str2,true); 
xmlhttp.send();
}
}

let myWindow;
function closeWin() {
  close();
}
</script>


</head>

 
<style type="text/css">
.container1 {
  padding: 15px;
  width: 80%;
  max-width: 950px;
  margin: auto;
}

.containerGreen {
  padding: 1px;
  width: 100%;
  max-width: 950px;
  margin: auto;
}

.style3 {
  font-family: Georgia, "Times New Roman", Times, serif;
  font-size: 18px;
  font-weight: bold;
  color: #660050;
}

.style6 {
  font-family: Geneva, Arial, Helvetica, sans-serif;
  font-size: 24px;
  font-weight: bold;
  color: #660000;
}

.style4M {
  font-family: Georgia, "Times New Roman", Times, serif;
  font-size: 28px;
  color: #C71585;
}

.columnB {
  text-align: left;
  margin: 2px 0;  
  float: left;
  width: 100%;
  padding: 1px;
}

body {
  background-image: linear-gradient(#d27979, white);
  background-repeat: no-repeat;
  background-attachment: fixed;  
  background-size: cover;
  font-family: Verdana, sans-serif;
  margin: 0;
}

#StafSi { background-image: linear-gradient(#144faa, #ff6006); }
#GreenLine {background-image: linear-gradient(#009933, #ffffff);}
#RedLine {background-image: linear-gradient(#ff0000, #ffffff);}
#YellowLine {background-image: linear-gradient(#ffff00, #ffffff);}

* { box-sizing: border-box; }

.btn-custom {
  background-color: #4CAF50;
  color: white;
  padding: 10px 20px;
  font-size: 16px;
  border: none;
  cursor: pointer;
  border-radius: 4px;
  margin-top: 15px;
}

.btn-custom:hover {
  background-color: #45a049;
}
</style>

<style>
body {
font-family: Verdana, sans-serif;
margin: 0;
}

* {
box-sizing: border-box;
}

.row > .column {
padding: 0 8px;
}

.row:after {
content: "";
display: table;
clear: both;
}

.column {
float: left;
width: 20%;
}

/* The Modal (background) */
.modal {
display: none;
position: fixed;
z-index: 1;
padding-top: 100px;
left: 0;
top: 0;
width: 100%;
height: 100%;
overflow: auto;
background-color: black;
}

/* Modal Content */
.modal-content {
position: relative;
background-color: #fefefe;
margin: auto;
padding: 0;
width: 80%;
max-width: 1200px;
}

/* The Close Button */
.close {
color: blue;
position: absolute;
top: 10px;
right: 25px;
font-size: 35px;
font-weight: bold;
}

.close:hover,
.close:focus {
color: #999;
text-decoration: none;
cursor: pointer;
}

.mySlides {
display: none;
}

.cursor {
cursor: pointer;
}

/* Next & previous buttons */
.prev,
.next {
position: absolute;
top: 50%;
width: auto;
padding: 16px;
margin-top: -30px;
color: red;
font-weight: bold;
font-size: 40px;
transition: 0.6s ease;
border-radius: 0 3px 3px 0;
user-select: none;
-webkit-user-select: none;
}

/* Position the "next button" to the right */
.next {
right: 0;
border-radius: 3px 0 0 3px;
}

/* On hover, add a black background color with a little bit see-through */
.prev:hover,
.next:hover {
background-color: rgba(0, 0, 0, 0.8);
}

/* Number text (1/3 etc) */
.numbertext {
color: #f2f2f2;
font-size: 12px;
padding: 8px 12px;
position: absolute;
top: 0;
}

img {
margin-bottom: -4px;
}

.caption-container {
text-align: center;
background-color: black;
padding: 2px 16px;
color: white;
}

.demo {
opacity: 0.6;
}

.active,
.demo:hover {
opacity: 1;
}

img.hover-shadow {
transition: 0.3s;
}

.hover-shadow:hover {
box-shadow: 0 4px 8px 0 rgba(0, 0, 0, 0.2), 0 6px 20px 0 rgba(0, 0, 0, 0.19);
}

.rotater {
  transition: all 0.3s ease;
  border: 0.0625em solid black;
  border-radius: 3.75em;
}
/* The Pre Button */
.closepre {

color: blue;
position: absolute;
top: 10px;
right: 250px;
font-size: 35px;
font-weight: bold;
}

 


</style>

<body>

<?php

    if (empty($offuser)) { header("Location: /index.php"); exit; }

	$forms = $provwebhttp . 'Self/Add/Bank_Certificate_Check_For_First_Copy.php';
		
		include ROOT_PATH_NOT . "Login/header.php";
		include ROOT_PATH_NOT . "Login/menuEn.php";


	echo "<div id='StafSi' class='container1'>";
		echo " <div class='columnB'>";
			if (($marq ?? '') == 'Y') {
				echo "<marquee style='font-family:Cursive;font-size:26pt;color:#ffcc00;' behavior='right' height='50px'>";
				echo " " . ($LineS[198] ?? '') . " " . ($LineT[198] ?? '') . " " . ($LineE[198] ?? '');
				echo "</marquee>";
			} else {
				echo "<br/>";
				echo "<label id='MarqPaththu'><span class='style4M'>" . htmlspecialchars($LineP[198] ?? '') . "</span></label>";
			}
		echo "</div>";

?>


		<form action="/Self/Insert/Bank_Slip_Insert.php" method="post" name="Bank_Slip_Enter">
		<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
<?php
	$tableClass = "table table-borderless";
	$titleAttr = "";
	$labelTitle = "";

	if ($lang == 'si') { 
		$labelTitle = $LineS[193] ?? '';
		$titleAttr = ($LineS[193] ?? '') . " . -> ." . $titlehead . " - Line 193";
	} else if ($lang == 'ta') { 
		$labelTitle = $LineT[193] ?? '';
		$titleAttr = ($LineT[193] ?? '') . " . -> ." . $titlehead . " - Line 193";
	} else { 
		$labelTitle = $LineE[193] ?? '';
		$titleAttr = ($LineE[193] ?? '') . " . -> ." . $titlehead . " - Line 193";
	}

	echo "<table class='" . htmlspecialchars($tableClass, ENT_QUOTES, 'UTF-8') . "'>";
	echo "<tr><td width='10%' title='" . htmlspecialchars($titleAttr, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($labelTitle, ENT_QUOTES, 'UTF-8') . "</td>";

	echo "<td> <input list='bankcertnoa' name='bankcertnoa' class='form-control' id='bankcertnoas' onBlur='ShowFileNoDisplay(this.value)' STYLE='font-size: 17px; width: 50%;' autocomplete='Off'>";

	echo "<datalist id='bankcertnoa'>";

	$payslipyear = (int)date("Y");
	$i = 1;

	for ($x = 2026; $x <= $payslipyear; $x++) {
		$tableName = "Pay_Slip_" . $x;

		try {
			$sqlpayslip = "SELECT PaySlip_SerialNo, FileNo, ChargeNo FROM {$tableName} WHERE (PaidSD = 0 OR PaidDate IS NULL) ORDER BY ID";
			$stmtpayslip = $pdo_notsl->query($sqlpayslip);

			while ($row1 = $stmtpayslip->fetch(PDO::FETCH_ASSOC)) {
				$a   = $row1['PaySlip_SerialNo'] ?? '';
				$fno = $row1['FileNo'] ?? '';
				$chno = $row1['ChargeNo'] ?? '';

				if ($a !== '0' && !empty($a)) {
					
					echo "<option value='" . htmlspecialchars($a, ENT_QUOTES, 'UTF-8') . "'>" . $i++ . " - " . htmlspecialchars($fno, ENT_QUOTES, 'UTF-8') . " - " . htmlspecialchars($chno, ENT_QUOTES, 'UTF-8') . " - " . htmlspecialchars($a, ENT_QUOTES, 'UTF-8') . "</option>";
				}
			}
		} catch (PDOException $e) {
			continue;
		}
	}

	echo "</datalist>";
	echo "</td></tr>";
	echo "</table>";
	//echo $sqlpayslip."--".$a;
/*
		echo "<td width=40%> <input type=\"text\" name=\"bcserial\" id=\"bcserial\" value = \"\" placeholder=\"Bank Certificate Serial No\" maxlength=\"16\" onkeyup =\"showPaySlipDetails(this.value)\" STYLE=\"font-size: 18px;  width: 40%;\" /> <input type='hidden' name='lang' id='lang' value ='$lang' >  </td></tr>";
		echo "</table>";*/
		
		echo "<div id=\"txtpayslipdetails\"></div>";
    
		echo "</form>";
 
	echo "</div>";  

?>

</body>
</html>