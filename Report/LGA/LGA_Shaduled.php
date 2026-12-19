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
$offoffno  = $_SESSION['offoffno_sd'] ?? ''; 
$lang      = $_SESSION['offlang_sd'] ?? 'en';

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';
$writehistory = $_SESSION['writehistory'] ?? '';
    
date_default_timezone_set("Asia/Colombo");
$nowday = date("Y-m-d");
$nowtime = date("H:i:s");
$_SESSION['totime'] = $nowtime;
$_SESSION['today'] = $nowday;

$_SESSION['Monthly_Deed_Summary_SNO']    = 0;
$_SESSION['Monthly_Deed_Summary_cumbaldeed'] = 0;  
$_SESSION['Monthly_Deed_Summary_cumbalsdpc'] = 0;  
$_SESSION['Monthly_Deed_Summary_cumbalsdcg'] = 0;  

// Login Details Log
$ref = $_GET['ref'] ?? '';
if (empty($ref)) {
    $add_Year = date("Y");
    $target_dir = ROOT_PATH_NOT . "History/Dept/" . $add_Year . "/Report/Land/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "Monthly_Shaduled.txt";
    
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Monthly Shaduled: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
               " by :  - IP: " . ($ipadd ?? 'No IP') . 
               " - CN - " . ($clientna ?? '') . 
               " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
               " - DT: " . $nowday . " - " . $nowtime;
            
        fwrite($myfile, $txt);
        fclose($myfile);
    }
}
    ///// End Login Details
    
// Form Submission Handling
if (isset($_POST['btnSubmit'])) {
    $_SESSION['LGA_Shaduled_landreg']          = test_input($_POST['landregno'] ?? '');
    $_SESSION['LGA_Shaduled_lga']          = test_input($_POST['lga'] ?? '');
    $_SESSION['LGA_Shaduled_sdeeddate']    = test_input($_POST['sdeeddate'] ?? '');
    $_SESSION['LGA_Shaduled_edeeddate']    = test_input($_POST['edeeddate'] ?? '');
    $_SESSION['LGA_Shaduled_slandregdate'] = test_input($_POST['slandregdate'] ?? '');
    $_SESSION['LGA_Shaduled_elandregdate'] = test_input($_POST['elandregdate'] ?? '');
    $_SESSION['LGA_Shaduled_sdeedvalue'] = test_input($_POST['sdeedvalue'] ?? '');
    $_SESSION['LGA_Shaduled_edeedvalue'] = test_input($_POST['edeedvalue'] ?? '');
    $_SESSION['LGA_Shaduled_noofraw']      = test_input($_POST['noofraw'] ?? 0);
    $_SESSION['LGA_Shaduled_pageno']       = 0;
    $_SESSION['LGA_Shaduled_SNO']          = 0;
    $_SESSION['LGA_Shaduled_CumBal']   = 0;
    
    header("Location: /Report/LGA/LGA_Shaduled_Result.php");
    exit();
}

$titlehead = "Setting - LGA - LGA Monthly Payment";

$LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; 

$sql  = "SELECT * FROM LGA_Monthly_Payment_Dept_Prog ORDER BY ID";
$stmt = $pdo_notsl->prepare($sql);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $LineE[] = $row["WordE"];
        $LineS[] = $row["WordS"];
        $LineT[] = $row["WordT"];
        $LineH[] = $row["WordH"];
        
        if ($lang === 'si') {
            $LineP[] = $row["WordS"];
        } elseif ($lang === 'ta') {
            $LineP[] = $row["WordT"];
        } else {
            $LineP[] = $row["WordE"];
        }
    }
}   

?>
 


<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php
    if ($lang == 'si') { echo "<title>" . htmlspecialchars($LineS[1] ?? '') . "</title>"; }
    else if ($lang == 'ta') { echo "<title>" . htmlspecialchars($LineT[1] ?? '') . "</title>"; }
    else { echo "<title>" . htmlspecialchars($LineE[1] ?? '') . "</title>"; }
?>
 
<style type="text/css">
<!--

.container1 {
  padding: 1px;
  width: 80%;
  max-width: 950px;
  margin: auto;
}

.columnB {
  text-align: left;
  margin: 2px 0 2px 0;  
  float: left;
  width: 100%;
  padding: 1px;
  height: 50px; /* Should be removed. Only for demonstration */
}

body {
  /*background-image: url('/images/Logo/top.jpg');*/
  background-image: linear-gradient(#d27979, white);
  background-repeat: no-repeat;
  background-attachment: fixed;  
  background-size: cover;
}

#StafSi {background-image: linear-gradient(#144faa, #ff6006);}
-->
</style>
</head>

 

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
<script>

function showLGADetails(str, str2, str3, str4, str5, str6, str7, str8, str9) {
    document.getElementById("txtlgadetails").innerHTML = "";
if (str == "") {
document.getElementById("txtlgadetails").innerHTML = "";
return;
} else {

if (window.XMLHttpRequest) {
xmlhttp = new XMLHttpRequest();
} else {
xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
}
xmlhttp.onreadystatechange = function() {
if (this.readyState == 4 && this.status == 200) {
document.getElementById("txtlgadetails").innerHTML = this.responseText;
}
};

xmlhttp.open("GET","/Report/LGA/Search/LGA_Details.php?landreg="+str+"&sdeeddate="+str2+"&edeeddate="+str3+"&slandregdate="+str4+"&elandregdate="+str5+"&sdeedvalue="+str6+"&edeedvalue="+str7+"&lang="+str8+"&lineP="+str9,true); 
xmlhttp.send();
}
}
</script>


<body>

<?php
if (empty($offuser)) { header("Location: /index.php"); exit; }

	$forms = $provwebhttp . 'Report/Land/Monthly_Shaduled.php';
	include ROOT_PATH_NOT . "Login/header.php";
    include ROOT_PATH_NOT . "Login/menuEn.php";
echo "<div id='StafSi' class='container1'>";
	echo " <div class='columnB'>";
		if (($marq ?? '') == 'Y') {
			echo "<marquee style='font-family:Cursive;font-size:26pt;color:#ffcc00;' behavior='right' height='50px'>";
			echo " " . ($LineS[1] ?? '') . " " . ($LineT[1] ?? '') . " " . ($LineE[1] ?? '');
			echo "</marquee>";
		} else {
			echo "<br/>";
			echo "<label id='MarqPaththu'><span class='style4M'>" . htmlspecialchars($LineP[1] ?? '') . "</span></label>";
		}
	echo "</div>";
	
?>

<form action="" method="post" id="Monthly_Deed_Summary" name="Monthly_Deed_Summary" target="_blank">

    <table border="0" style="width: 100%;">
	
		<!-- Permission For Land Reg and Others--------------->
		<?php if (in_array($offper, ['LandAdm', 'LandOff', 'DeptSup', 'DeptAdm', 'DeptOff', 'CSOff'])): ?>
		
			<input type="hidden" name="linep" id="linep" value="<?php echo htmlspecialchars($LineP[13] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
			<input type="hidden" name="lang" id="lang" value="<?php echo htmlspecialchars($lang ?? 'si', ENT_QUOTES, 'UTF-8'); ?>" />
	
			<tr> 
				<td style="width: 20%;"  title="<?php echo ($LineP[7] ?? '') ." -> ".$titlehead." - Line 7"; ?>" > 
					<label id="officeL" title="<?php echo ($LineP[7] ?? '') ." -> ".$titlehead." - Line 7"; ?>" > <span class="style3"> <?php echo htmlspecialchars($LineP[7] ?? 'Land Reg'); ?></span></label> 
				</td>
				<?php if (in_array($offper, ['DeptSup', 'DeptAdm', 'DeptOff', 'CSOff'])): ?>
					<td>
						<input list="landreg" id="landregno" name="landregno" class="form-control" style="font-size: 16px; width: 95%; padding: 6px;" placeholder="<?php echo htmlspecialchars($LineP[8] ?? 'Search Land Reg...'); ?>"  onkeyup ="showLGADetails(this.value, sdeeddate.value, edeeddate.value, slandregdate.value, elandregdate.value, sdeedvalue.value, edeedvalue.value, lang.value, linep.value)">
						<datalist id="landreg">
							<?php
							$sql = "SELECT LandReg_No, LandRegName, LandRegE FROM Land_Reg WHERE LandReg_No <> '' && NonLandReg <> 'Y' ORDER BY LandRegE";
							$stmt = $pdo_notsl->query($sql);
							while ($row1 = $stmt->fetch(PDO::FETCH_ASSOC)) {
								if (!empty($row1['LandRegName'])) {
									echo "<option value='" . htmlspecialchars($row1['LandRegName'], ENT_QUOTES, 'UTF-8') . "'</option>";
								}
							}
							?>
						</datalist>
					</td>
				<?php else: ?>
					<?php  
				
						$sqloff = "SELECT LandRegNo, LandReg_No, LandRegName FROM Land_Reg WHERE  LandRegNo = :landregno OR LandReg_No = :landregno";
						$stmt = $pdo_notsl->prepare($sqloff);
						$stmt->execute([':landregno' => $offoffno]);
						$rowoff = $stmt->fetch(PDO::FETCH_ASSOC);

						// Safe null-coalescing extraction
						$notno = $rowoff['LandReg_No'] ?? '';
						$notname = $rowoff['LandRegName'] ?? '';
					?>
					<td > 
						<select name="landregno" class="form-control" style="font-size: 15px; width: 95%; padding: 6px;" onkeyup ="showLGADetails(this.value, sdeeddate.value, edeeddate.value, slandregdate.value, elandregdate.value, sdeedvalue.value, edeedvalue.value, lang.value, linep.value)">
							<?php if (!empty($notno) && !empty($notname)): ?>
								<option value="<?php echo htmlspecialchars($notno, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($notname, ENT_QUOTES, 'UTF-8'); ?></option>
							<?php else: ?>
								<option value="00"><?php echo htmlspecialchars($LineP[8] ?? 'Select', ENT_QUOTES, 'UTF-8'); ?></option>
							<?php endif; ?>
						</select> 
					</td>
				
				<?php endif; ?>
			</tr>
			
		<!-- Permission For LGA --------------->
		<?php else: ?>
			<input type="hidden" name="linep" id="linep" value="<?php echo htmlspecialchars($LineP[7] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
			<input type="hidden" name="lang" id="lang" value="<?php echo htmlspecialchars($lang ?? 'si', ENT_QUOTES, 'UTF-8'); ?>" />

			<tr>
				<td style="width: 20%;" title="<?php echo ($LineP[13] ?? '') ." -> ".$titlehead." - Line 13"; ?>" >
					<span class="style3"><?php echo htmlspecialchars($LineP[13] ?? 'LGA', ENT_QUOTES, 'UTF-8'); ?></span>
				</td>
				<td style="width: 80%;">
					<select name="lga" class="form-control" style="font-size: 15px; width: 95%; padding: 6px;" onblur ="showLGADetails(this.value, sdeeddate.value, edeeddate.value, slandregdate.value, elandregdate.value, sdeedvalue.value, edeedvalue.value, lang.value, linep.value)">
						<?php
								
							if (in_array($offper, ['LGAOff'])){
								
								$sqllgc = "SELECT LGCNo, LGCNameE, LGCNameS, LGCNameT FROM GS_Div WHERE LGCNo = :lga LIMIT 1";
								$stmtlgc = $pdo_notsl->prepare($sqllgc);

								$stmtlgc->execute([':lga' => $offoffno]);
								$rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC);

								$lgcname = '';
								if ($rowlgc) {
									$lgcno = $rowlgc['LGCNo'] ?? '';
									
									if (($lang ?? 'si') === 'ta') {
										$lgcname = !empty($rowlgc['LGCNameT']) ? $rowlgc['LGCNameT'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : $rowlgc['LGCNameS']);
									} elseif (($lang ?? 'si') === 'en') {
										$lgcname = !empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : (!empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : $rowlgc['LGCNameT']);
									} else { 
										$lgcname = !empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : $rowlgc['LGCNameT']);
									}
								}

								if (!empty($lgcname)) {
									echo "<option value='" . htmlspecialchars($lgcno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($lgcname, ENT_QUOTES, 'UTF-8') . "</option>\n";
								}
							}
						
						?>
					</select>
				</td>
			</tr>
		
        <?php endif; ?>
		 </table>
		 
	<!-- Select Land Reg Or LGA ---->					
	<div id="txtlgadetails">
		<table border="0" style="width: 100%;">
			
			
			<!-- Permission For LGA-------------->
			<?php if (in_array($offper, ['LGAOff'])): ?>
			<tr> 
				<td style="width: 20%;"  title="<?php echo ($LineP[7] ?? '') ." -> ".$titlehead." - Line 7"; ?>" > 
					<label id="officeL" title="<?php echo ($LineP[7] ?? '') ." -> ".$titlehead." - Line 7"; ?>" > <span class="style3"> <?php echo htmlspecialchars($LineP[7] ?? 'Land Reg'); ?></span></label> 
				</td>
					<td>
						<input list="landreg" id="landregno" name="landregno" class="form-control" style="font-size: 16px; width: 95%; padding: 6px;" placeholder="<?php echo htmlspecialchars($LineP[8] ?? 'Search Land Reg...'); ?>"  onClick ="showLGADetails(lga.value, sdeeddate.value, edeeddate.value, slandregdate.value, elandregdate.value, sdeedvalue.value, edeedvalue.value, lang.value, linep.value)">
						<datalist id="landreg">
							<?php
							$sql = "SELECT LandReg_No, LandRegName, LandRegE FROM Land_Reg WHERE LandReg_No <> '' && NonLandReg <> 'Y' ORDER BY LandRegE";
							$stmt = $pdo_notsl->query($sql);
							while ($row1 = $stmt->fetch(PDO::FETCH_ASSOC)) {
								if (!empty($row1['LandRegName'])) {
									echo "<option value='" . htmlspecialchars($row1['LandRegName'], ENT_QUOTES, 'UTF-8') . "'</option>";
								}
							}
							?>
						</datalist>
					</td>
			</tr>
			
			
			<!-- Permission For Other --------------->
			<?php else: ?>
			<tr>
				<td style="width: 20%;" title="<?php echo ($LineP[13] ?? '') ." -> ".$titlehead." - Line 13"; ?>" >
					<span class="style3"><?php echo htmlspecialchars($LineP[13] ?? 'LGA', ENT_QUOTES, 'UTF-8'); ?></span>
				</td>
				<td style="width: 80%;">
					<select name="lga" class="form-control" style="font-size: 15px; width: 95%; padding: 6px;">
						<?php
								
							if (in_array($offper, ['LGAOff'])){
								
								$sqllgc = "SELECT LGCNo, LGCNameE, LGCNameS, LGCNameT FROM GS_Div WHERE LGCNo = :lga LIMIT 1";
								$stmtlgc = $pdo_notsl->prepare($sqllgc);

								$stmtlgc->execute([':lga' => $offoffno]);
								$rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC);

								$lgcname = '';
								if ($rowlgc) {
									$lgcno = $rowlgc['LGCNo'] ?? '';
									
									if (($lang ?? 'si') === 'ta') {
										$lgcname = !empty($rowlgc['LGCNameT']) ? $rowlgc['LGCNameT'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : $rowlgc['LGCNameS']);
									} elseif (($lang ?? 'si') === 'en') {
										$lgcname = !empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : (!empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : $rowlgc['LGCNameT']);
									} else { 
										$lgcname = !empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : $rowlgc['LGCNameT']);
									}
								}

								if (!empty($lgcname)) {
									echo "<option value='" . htmlspecialchars($lgcno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($lgcname, ENT_QUOTES, 'UTF-8') . "</option>\n";
								}
							}
							else {
								
								$sqllgc = "SELECT LGCNo, LGCNameE, LGCNameS, LGCNameT FROM GS_Div WHERE LGCNo IS NOT NULL AND LGCNo <> '' GROUP BY LGCNo, LGCNameE, LGCNameS, LGCNameT ORDER BY LGCNameE ASC";
								$stmtlgc = $pdo_notsl->query($sqllgc);

								while ($rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC)) {
									$lgcno = $rowlgc['LGCNo'] ?? '';

									if ($lang === 'ta') {
										$lgcname = !empty($rowlgc['LGCNameT']) ? $rowlgc['LGCNameT'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : $rowlgc['LGCNameS']);
									} elseif ($lang === 'en') {
										$lgcname = !empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : (!empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : $rowlgc['LGCNameT']);
									} else {
										$lgcname = !empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : $rowlgc['LGCNameT']);
									}

									if (!empty($lgcno) && !empty($lgcname)) {
										echo "<option value='" . htmlspecialchars($lgcno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($lgcname, ENT_QUOTES, 'UTF-8') . "</option>\n";
									}
								}
							}
								
						
						?>
					</select>
				</td>
			</tr>
		
			
        <?php endif; ?>
		</table>
	</div>

        <?php
        $syear = date("Y");
        $smon  = date("m");
		$minyear = $syear -5; if ($minyear < 2026) { $minyear = 2026; }
        $mindate = $minyear.'-01-01';
        $sdate   = $syear . '-' . $smon . '-01';
        $edate   = date("Y-m-d");
        ?>

	<table border="0" style="width: 100%;">
        <tr> 
            <td style="width: 20%;"></td> 
            <td style="width: 40%;" title="<?php echo ($LineP[5] ?? '') ." -> ".$titlehead." - Line 5"; ?>"> <span class="style3"><?php echo htmlspecialchars($LineP[5] ?? 'Start Date'); ?></span></td> 
            <td style="width: 40%;" title="<?php echo ($LineP[6] ?? '') ." -> ".$titlehead." - Line 6"; ?>" ><span class="style3"><?php echo htmlspecialchars($LineP[6] ?? 'End Date'); ?></span></td> 
        </tr> 

        <tr> 
            <td><span class="style3" title="<?php echo ($LineP[2] ?? '') ." -> ".$titlehead." - Line 2"; ?>" ><?php echo htmlspecialchars($LineP[2] ?? 'Deed Date'); ?></span></td> 
            <td><input type="date" name="sdeeddate" id="sdeeddate" value="<?php echo $mindate; ?>" style="font-size: 16px; width: 90%;" min="<?php echo $mindate; ?>" required /></td>
            <td><input type="date" name="edeeddate" id="edeeddate" value="<?php echo $edate; ?>" style="font-size: 16px; width: 90%;" min="<?php echo $mindate; ?>" required /></td> 
        </tr> 
		
		<tr> 
            <td><span class="style3" title="<?php echo ($LineP[4] ?? '') ." -> ".$titlehead." - Line 4"; ?>" ><?php echo htmlspecialchars($LineP[4] ?? 'Deed Date'); ?></span></td> 
            <td><input type="date" name="slandregdate" id="slandregdate" value="<?php echo $mindate; ?>" style="font-size: 16px; width: 90%;" min="<?php echo $mindate; ?>" required /></td>
            <td><input type="date" name="elandregdate" id="elandregdate" value="<?php echo $edate; ?>" style="font-size: 16px; width: 90%;" min="<?php echo $mindate; ?>" required /></td> 
        </tr> 
		
        <tr> 
            <td>
				<span class="style3" title="<?php echo htmlspecialchars(($LineP[9] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 9, Line 10', ENT_QUOTES, 'UTF-8'); ?>">
					<?php echo htmlspecialchars(($LineP[9] ?? '') . ' ' . ($LineP[10] ?? 'Deed Value'), ENT_QUOTES, 'UTF-8'); ?>
				</span>
			</td>
			<td>
                <input type="number" step="1" name="sdeedvalue" id="sdeedvalue" value="1" style="font-size: 16px; width: 90%;" />
            </td> 
			<td>
                <input type="number" step="1" name="edeedvalue" id="edeedvalue" value="10000000000000" style="font-size: 16px; width: 90%;" />
            </td> 
        </tr> 
		
        <tr> 
            <td><span class="style3" title="<?php echo ($LineP[11] ?? '') ." -> ".$titlehead." - Line 11"; ?>" ><?php echo htmlspecialchars($LineP[11] ?? 'Rows Per Page'); ?></span></td> 
            <td>
                <input type="number" step="1" name="noofraw" id="noofraw" value="<?php echo htmlspecialchars($LineP[12] ?? '25'); ?>" style="font-size: 16px; width: 30%;" />
            </td> 
        </tr> 
		
    </table>

    <br />
    <button type="submit" name="btnSubmit" class="btn-custom">Get Result</button>
</form>
</div>


</body>
</html>