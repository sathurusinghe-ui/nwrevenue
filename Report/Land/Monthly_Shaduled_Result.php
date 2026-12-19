<?php
   ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";
include_once ROOT_PATH_NOT . "DBPath/Conn_LandReg.php";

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


$titlehead = "Setting - Land - Monthly Deed Summary";

$LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; 

$sql  = "SELECT * FROM Monthly_Deed_Summary_Dept_Prog ORDER BY ID";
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
       
$landreg = $_SESSION['Monthly_Deed_Summary_landreg'] ?? '';
if ($landreg == '') { echo "Pl. Select Correct Land Reg"; exit; }

$sdeeddate = $_SESSION['Monthly_Deed_Summary_sdeeddate'] ?? '';
$edeeddate = $_SESSION['Monthly_Deed_Summary_edeeddate'] ?? '';
$slandregdate = $_SESSION['Monthly_Deed_Summary_slandregdate'] ?? '';
$elandregdate = $_SESSION['Monthly_Deed_Summary_elandregdate'] ?? '';
$sdeedvalue = $_SESSION['Monthly_Deed_Summary_sdeedvalue'] ?? '';
$edeedvalue = $_SESSION['Monthly_Deed_Summary_edeedvalue'] ?? '';
$copyno = $_SESSION['Monthly_Deed_Summary_copyno'] ?? '';
$lrnot = $_SESSION['Monthly_Deed_Summary_not'] ?? '';
$nor = $_SESSION['Monthly_Deed_Summary_noofraw'] ?? 25;
$pageno = $_SESSION['Monthly_Deed_Summary_pageno'] ?? 1;
    
$sno = $_SESSION['Monthly_Deed_Summary_SNO'] ?? 0;
  
$rowperpage = (int)$nor; 
$row = 0; 

// Pagination Logic
if (isset($_POST['but_prev'])) {
    $row = (int)($_POST['row'] ?? 0);
    $row -= $rowperpage;
    if ($row < 0) { $row = 0; }
}

if (isset($_POST['but_next'])) {
    $row = (int)($_POST['row'] ?? 0);
    $sno = $_SESSION['Monthly_Deed_Summary_SNO'] ?? 0;
    
   // if ($sno > 0) { $sno = $sno - 1; }
    $allcount = (int)($_POST['allcount'] ?? 0);
    $val = $row + $rowperpage;
    if ($val < $allcount) {
        $row = $val;
    }
}

//function sortorder($fieldname1, $fieldname2, $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno){
function sortorder($fieldname1, $fieldname2, $not, $sdeeddate, $edeeddate, $nor, $pageno) {
    $sorturl = "";
    if ($fieldname1 != '') { $sorturl = "?order_by=" . urlencode($fieldname1) . ($fieldname2 ? "," . urlencode($fieldname2) : ""); }
    
    $sorttype = "asc";
    if (isset($_GET['sort']) && $_GET['sort'] == "asc") {
        $sorttype = "desc";
    }
    
    $sorturl .= "&sort=" . $sorttype;
    $sorturl .= "&not=" . urlencode($not) . "&sdeeddate=" . urlencode($sdeeddate) . "&edeeddate=" . urlencode($edeeddate) . "&nor=" . urlencode($nor) . "&pageno=" . urlencode($pageno);
    
    return htmlspecialchars($sorturl, ENT_QUOTES, 'UTF-8');
}
?>


<!doctype html>

<html>

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($LineP[1] ?? '', ENT_QUOTES, 'UTF-8'); ?></title>
<link rel='stylesheet' type='text/css' href='/CSS/style_LandReg.css' />
<link href="/CSS/Table_Style.css" type="text/css" rel="stylesheet">

<script>

// History Stack  Fill 
function preventBack() {
    window.history.forward();
}
setTimeout("preventBack()", 0);
window.onunload = function () { null };

// User Back or Reload Confirm Alert 
window.addEventListener("beforeunload", function (e) {
    var confirmationMessage = 'ඔබට මෙම පිටුවෙන් ඉවත්වීමට අවශ්‍යද?';
    (e || window.event).returnValue = confirmationMessage;
    return confirmationMessage;
});

function printDiv(divName) {
     var printContents = document.getElementById(divName).innerHTML;
     var originalContents = document.body.innerHTML;
     document.body.innerHTML = printContents;

     window.print();

     document.body.innerHTML = originalContents;
}
</script>

</head>
<body>


<?php
 
    if ( $sdeedvalue <0 ||  $edeedvalue <0) { echo "Pl. Insert Correct Land Value"; exit; }
    if ( $sdeedvalue > $edeedvalue ) { echo "Pl. Insert Correct Land Value"; exit;}
    //////////////////////////////////
    
   $sqloff = "SELECT * FROM Land_Reg 
           WHERE LandRegNo = :landreg 
              OR LandReg_No LIKE :landreg 
              OR LandRegName LIKE :landregna 
              OR LandRegS LIKE :landregna 
              OR LandRegE LIKE :landregna 
              OR LandRegT LIKE :landregna";

	$stmtoff = $pdo_notsl->prepare($sqloff);

	$stmtoff->execute([
		':landreg'   => $landreg ?? '',
		':landregna' => '%' . ($landreg ?? '') . '%'
	]);

	$rowoff = $stmtoff->fetch(PDO::FETCH_ASSOC);
	
	$landregno = '';
	$offna   = '';
	$offadd1 = '';
	$offadd2 = '';
	$offadd3 = '';

	if ($rowoff) {
		$landreg_no   = $rowoff["LandReg_No"];
		$landregno   = $rowoff["LandRegNo"];
		if ($lang === 'ta') {
			$offna   = $rowoff["LandRegT"]     ?: ($rowoff["LandRegE"] ?: $rowoff["LandRegS"]);
			$offadd1 = $rowoff["LandRegAdd1T"] ?: ($rowoff["LandRegAdd1E"] ?: $rowoff["LandRegAdd1S"]);
			$offadd2 = $rowoff["LandRegAdd2T"] ?: ($rowoff["LandRegAdd2E"] ?: $rowoff["LandRegAdd2S"]);
			$offadd3 = $rowoff["LandRegAdd3T"] ?: ($rowoff["LandRegAdd3E"] ?: $rowoff["LandRegAdd3S"]);
		} elseif ($lang === 'en') {
			$offna   = $rowoff["LandRegE"]     ?: ($rowoff["LandRegS"] ?: $rowoff["LandRegT"]);
			$offadd1 = $rowoff["LandRegAdd1E"] ?: ($rowoff["LandRegAdd1S"] ?: $rowoff["LandRegAdd1T"]);
			$offadd2 = $rowoff["LandRegAdd2E"] ?: ($rowoff["LandRegAdd2S"] ?: $rowoff["LandRegAdd2T"]);
			$offadd3 = $rowoff["LandRegAdd3E"] ?: ($rowoff["LandRegAdd3S"] ?: $rowoff["LandRegAdd3T"]);
		} else { 
			$offna   = $rowoff["LandRegS"]     ?: ($rowoff["LandRegE"] ?: $rowoff["LandRegT"]);
			$offadd1 = $rowoff["LandRegAdd1S"] ?: ($rowoff["LandRegAdd1E"] ?: $rowoff["LandRegAdd1T"]);
			$offadd2 = $rowoff["LandRegAdd2S"] ?: ($rowoff["LandRegAdd2E"] ?: $rowoff["LandRegAdd2T"]);
			$offadd3 = $rowoff["LandRegAdd3S"] ?: ($rowoff["LandRegAdd3E"] ?: $rowoff["LandRegAdd3T"]);
		}
	}
/////////////////////////////////////////////////

///////// Get Notary Details ///////////////////////////////////////////////
    $notcode = ''; 
	$notna   = '';

	if (!in_array($lrnot, [$LineP[39] ?? '', $LineS[39] ?? '', $LineE[39] ?? '', $LineT[39] ?? ''])) {
		
		$sqlnot = "SELECT NotaryCode, NotaryNameS, NotaryNameE, NotaryNameT FROM Notary_Details WHERE NotaryName = :lrnot OR NotaryCode = :lrnot";
		$stmtnot = $pdo_notsl->prepare($sqlnot);
		$stmtnot->execute([':lrnot' => $lrnot]);
		
		$rownot = $stmtnot->fetch(PDO::FETCH_ASSOC);

		if ($rownot) {
			$notcode = $rownot["NotaryCode"] ?? '';

			if ($lang === 'ta') {
				$notna = !empty($rownot["NotaryNameT"]) ? $rownot["NotaryNameT"] : (!empty($rownot["NotaryNameE"]) ? $rownot["NotaryNameE"] : $rownot["NotaryNameS"]);
			} elseif ($lang === 'en') {
				$notna = !empty($rownot["NotaryNameE"]) ? $rownot["NotaryNameE"] : (!empty($rownot["NotaryNameS"]) ? $rownot["NotaryNameS"] : $rownot["NotaryNameT"]);
			} else { 
				$notna = !empty($rownot["NotaryNameS"]) ? $rownot["NotaryNameS"] : (!empty($rownot["NotaryNameE"]) ? $rownot["NotaryNameE"] : $rownot["NotaryNameT"]);
			}
		}
	}

    
?>



<div id="printableArea">
    

 <?php
 
 
if ($pageno ==0 && $pageno ==1) {
    
 }
 
 else {
    echo "<div id=\"#page-wrapLandscape\">";
          
    echo "<table width='100%' border='0'>";
    echo "<tr> <td style='text-align: center' title='" . htmlspecialchars(($LineP[2] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 2', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1A\">$LineP[2] $sdeeddate $LineP[5] $edeeddate $LineP[6] </span> </td> </tr>";
    echo "<tr> <td style='text-align: center' title='" . htmlspecialchars(($LineP[4] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 4, 5, 6', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1A\">$LineP[4] $slandregdate $LineP[5] $elandregdate $LineP[6] </span> </td> </tr>";
    echo "<tr> <td style='text-align: center' title='" . htmlspecialchars(($LineP[9] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 9, 10, 5, 10, 6', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1A\">$LineP[9] $LineP[10] $sdeedvalue $LineP[5]  $LineP[10] $edeedvalue $LineP[6] </span> </td> </tr>";
    if ($copyno == '1') { echo "<tr> <td style='text-align: center' title='" . htmlspecialchars(($LineP[38] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 38', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1A\">$LineP[38] </span> </td> </tr>"; }
    if ($notcode <> '') { echo "<tr> <td style='text-align: center' title='" . htmlspecialchars(($LineP[22] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 22', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1A\">$LineP[22] : $notna ($notcode)</span> </td> </tr>"; }
    echo "<tr> <td style='text-align: center' title='" . htmlspecialchars(($LineP[17] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 17', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1A\">$LineS[17] </br> $LineE[17] </span> </td> </tr>";
    echo "</table>";
    
    //width='100%' id='emp_table' border='0'
      //class='tr_header'
    echo "<table width='100%' border='1'>";
    echo "<tr class='tr_header'>";
  
    ?>
    <th> <a href="<?php echo sortorder('ID', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "1" ; ?></a></th>
    
    <th><a href="<?php echo sortorder('DeedNotary', 'DeedNoInt', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "2" ; ?></a></th>
    
    <th><a href="<?php echo sortorder('DeedNoInt', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor,$pageno); ?>" class="sort"><?php echo "3" ; ?></a></th>
    
	<th><a href="<?php echo sortorder('DeedDate','', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "4" ; ?></a></th>
	 
    <th><a href="<?php echo sortorder('DeedType','', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "5" ; ?></a></th>
     
	<th colspan ="2"><a href="<?php echo sortorder('GtorName','', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "6" ; ?></a></th>
	
	<th><a href="<?php echo sortorder('Dist','', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "7" ; ?></a></th>
	 
    <th><a href="<?php echo sortorder('Village','', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "8" ; ?></a></th>
	 
    <th><a href="<?php echo sortorder('LandName','', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "9" ; ?></a></th>
	 
    <th ><a href="<?php echo sortorder('LandDet','', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "10" ; ?></a></th>
    <th><a href="<?php echo sortorder('LandValue','', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo "11" ; ?></a></th>
	</tr>
	
	<tr class='tr_header'>
    <th rowspan ="2" title="<?php echo ($LineS[19] ?? '') ." ". ($LineE[19] ?? '') ." -> ".$titlehead." - Line 19"; ?>" > <a href="<?php echo sortorder('ID', 'AddDate', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[19]." <br> ".$LineE[19]."" ; ?></a></th>
    
    <th rowspan ="2" title="<?php echo ($LineS[20] ?? '') ." ". ($LineE[20] ?? '') ." -> ".$titlehead." - Line 20"; ?>" ><a href="<?php echo sortorder('DeedNotary', 'DeedNoInt', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[20]." <br> ".$LineE[20]."" ; ?></a></th>
    
    <th rowspan ="2" title="<?php echo ($LineS[21] ?? '') ." ". ($LineE[21] ?? '') ." -> ".$titlehead." - Line 21"; ?>" ><a href="<?php echo sortorder('DeedNoInt', 'ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor,$pageno); ?>" class="sort"><?php echo $LineS[21]." <br> ".$LineE[21]."" ; ?></a></th>
    
	<th rowspan ="2" title="<?php echo ($LineS[22] ?? '') ." ". ($LineE[22] ?? '') ." -> ".$titlehead." - Line 22"; ?>" ><a href="<?php echo sortorder('DeedDate','DeedNoInt', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[22]." <br> ".$LineE[22]."" ; ?></a></th>
	 
    <th rowspan ="2" title="<?php echo ($LineS[23] ?? '') ." ". ($LineE[23] ?? '') ." -> ".$titlehead." - Line 23"; ?>" ><a href="<?php echo sortorder('DeedType','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[23]." <br> ".$LineE[23]."" ; ?></a></th>
     
	<th colspan ="2" title="<?php echo ($LineS[24] ?? '') ." ". ($LineE[24] ?? '') ." -> ".$titlehead." - Line 24"; ?>" ><a href="<?php echo sortorder('GtorName','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[24]." <br> ".$LineE[24]."" ; ?></a></th>
	
	<th rowspan ="2" title="<?php echo ($LineS[27] ?? '') ." ". ($LineE[27] ?? '') ." -> ".$titlehead." - Line 27"; ?>" ><a href="<?php echo sortorder('Dist','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[27]." <br> ".$LineE[27]."" ; ?></a></th>
	 
    <th rowspan ="2" title="<?php echo ($LineS[28] ?? '') ." ". ($LineE[28] ?? '') ." -> ".$titlehead." - Line 28"; ?>" ><a href="<?php echo sortorder('Village','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[28]." <br> ".$LineE[28]."" ; ?></a></th>
	 
    <th rowspan ="2" title="<?php echo ($LineS[29] ?? '') ." ". ($LineE[29] ?? '') ." -> ".$titlehead." - Line 29"; ?>" ><a href="<?php echo sortorder('LandName','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[29]." <br> ".$LineE[29]."" ; ?></a></th>
	 
    <th rowspan ="2" title="<?php echo ($LineS[30] ?? '') ." ". ($LineE[30] ?? '') ." -> ".$titlehead." - Line 30"; ?>" ><a href="<?php echo sortorder('LandDet','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[30]." <br> ".$LineE[30]."" ; ?></a></th>
    <th rowspan ="2" title="<?php echo ($LineS[31] ?? '') ." ". ($LineE[31] ?? '') ." -> ".$titlehead." - Line 31"; ?>" ><a href="<?php echo sortorder('LandValue','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[31]." <br> ".$LineE[31]."" ; ?></a></th>
	</tr>
	
	<tr class='tr_header'>
	<th  title="<?php echo ($LineS[25] ?? '') ." ". ($LineE[25] ?? '') ." -> ".$titlehead." - Line 25"; ?>" ><a href="<?php echo sortorder('GtorName','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[25]." <br> ".$LineE[25]."" ; ?></a></th>
    <th  title="<?php echo ($LineS[26] ?? '') ." ". ($LineE[26] ?? '') ." -> ".$titlehead." - Line 26"; ?>" ><a href="<?php echo sortorder('GteeName','ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $nor, $pageno); ?>" class="sort"><?php echo $LineS[26]." <br> ".$LineE[26]."" ; ?></a></th>
	</tr>
 

<?php

 }
 
    $wherecase = "Where ";
    if ($landregno <> '00') { $wherecase .=" ((LandReg = '$landregno' OR LandReg = '$landreg_no' ) && "; }
    
    if ($sdeeddate <>'' && $sdeeddate <> '0000-00-00' ) { $wherecase .=" DeedDate >= '".$sdeeddate."' && ";}
    if ($edeeddate <>'' && $edeeddate <> '0000-00-00' ) { $wherecase .=" DeedDate <= '".$edeeddate."' && ";}
    
    if ($slandregdate <>'' && $slandregdate <> '0000-00-00' ) { $wherecase .=" AddDate >= '".$slandregdate."' && ";}
    if ($elandregdate <>'' && $elandregdate <> '0000-00-00' ) { $wherecase .="AddDate <= '".$elandregdate."' && ";}
    
    if ($sdeedvalue <>'' && $sdeedvalue <> '0000-00-00' ) { $wherecase .=" LandValue >= '".$sdeedvalue."' && ";}
    if ($edeedvalue <>'' && $edeedvalue <> '0000-00-00' ) { $wherecase .=" LandValue <= '".$edeedvalue."' && ";}
    
    if ($notcode <> '' ) { $wherecase .=" NotaryCode = '".$notcode."' && "; }
    
	$wherecase .=" ID >'0' )";
      
	$allcount = 0;
	$addyear  = date("Y");

	if (isset($copyno) && $copyno == '1') { 
		$sqlcaserep = "SELECT COUNT(*) AS cntrows FROM Land_Reg " . ($wherecase ?? '');
	} else { 
		$sqlcaserep = "SELECT COUNT(*) AS cntrows FROM Land_Reg_2nd_Copy " . ($wherecase ?? '');
	}

	$stmtcaserep = $pdo_landreg->query($sqlcaserep);
	$fetchresultcaserep = $stmtcaserep->fetch(PDO::FETCH_ASSOC);

	$acount = $fetchresultcaserep['cntrows'] ?? 0;
	$allcount += (int)$acount;

    $allowed_orders = ['DeedNotary', 'DeedNoInt', 'DeedNo', 'DeedDate', 'LandValue'];
	$allowed_sorts  = ['ASC', 'DESC'];

	$order_by = $_GET['order_by'] ?? 'DeedNotary';
	$sort     = strtoupper($_GET['sort'] ?? 'ASC');

	if (!in_array($order_by, $allowed_orders)) { $order_by = 'DeedNotary'; }
	if (!in_array($sort, $allowed_sorts)) { $sort = 'ASC'; }

	$orderby = " ORDER BY {$order_by} {$sort}, DeedNoInt ASC ";

	// 2. Query Preparation
	$realrowperpage = (int)($rowperpage ?? 10);
	$row_start      = (int)($row ?? 0);
	$table_name     = (isset($copyno) && $copyno == '1') ? 'Land_Reg' : 'Land_Reg_2nd_Copy';

	$sql = "SELECT * FROM {$table_name} " . ($wherecase ?? '') . " {$orderby} LIMIT {$row_start}, {$realrowperpage}";

	$stmt = $pdo_landreg->query($sql);

	$predeedtype = ''; 
	$pregsdiv    = '';
	$dtna        = '';
	$distna      = '';
	$lgana       = '';
	//$premed = ''; $deednot1  = '';

	while ($fetch = $stmt->fetch(PDO::FETCH_ASSOC)) {
		$gtornic  = $fetch['GtorNIC'] ?? '';
		$gtorname = $fetch['GtorName'] ?? '';
		$gtoradd1 = $fetch['GtorAdd1'] ?? '';
		$gtoradd2 = $fetch['GtorAdd2'] ?? '';
		$gtoradd3 = $fetch['GtorAdd3'] ?? '';
		
		$gteenic  = $fetch['GteeNIC'] ?? '';
		$gteename = $fetch['GteeName'] ?? '';
		$gteeadd1 = $fetch['GteeAdd1'] ?? '';
		$gteeadd2 = $fetch['GteeAdd2'] ?? '';
		$gteeadd3 = $fetch['GteeAdd3'] ?? '';
		
		$deednotcode  = $fetch['NotaryCode'] ?? '';
		$deednot  = $fetch['DeedNotary'] ?? '';
		$deedno   = $fetch['DeedNo'] ?? '';
		$deeddate = $fetch['DeedDate'] ?? '';
		
		$gsdiv     = $fetch['GSDiv'] ?? '';
		$village   = $fetch['Village'] ?? '';
		$landname  = $fetch['LandName'] ?? '';
		$landdet   = $fetch['LandDet'] ?? '';
		$deedtype  = $fetch['DeedType'] ?? '';
		$landvalue = $fetch['LandValue'] ?? 0;
		
		$na1 = $gtorname[2] ?? ''; 
		$na2 = $gteename[5] ?? ''; 
		$na3 = $gtorname[8] ?? ''; 

		$medium = 'S';
		if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
			$medium = 'E';
		}
		if (preg_match('/[\x{0B80}-\x{0BFF}]/u', $na1 . $na2 . $na3)) {
			$medium = 'T';
		}
				
		// Deed Type Caching / Optimization
		if ($predeedtype !== $deedtype && !empty($deedtype)) {
			$sqldt  = "SELECT Code, NatureE, NatureS, NatureT FROM deed_type WHERE Code = :deedtype";
			$stmtdt = $pdo_notsl->prepare($sqldt);
			$stmtdt->execute([':deedtype' => $deedtype]);
			$rowdt = $stmtdt->fetch(PDO::FETCH_ASSOC);

			if ($rowdt) {
				if ($medium === 'E') { $dtna = $rowdt['NatureE'] ?: ($rowdt['NatureS'] ?: $rowdt['NatureT']); }
				elseif ($medium=== 'T') { $dtna = $rowdt['NatureT'] ?: ($rowdt['NatureE'] ?: $rowdt['NatureS']); }
				else { $dtna = $rowdt['NatureS'] ?: ($rowdt['NatureE'] ?: $rowdt['NatureT']); }
			}
			$predeedtype = $deedtype;
		}
		
		// GS Div Details Optimization
		if ($pregsdiv !== $gsdiv && !empty($gsdiv)) {
			$sqlgs  = "SELECT DistNameE, DistNameS, DistNameT, LGCNameE, LGCNameS, LGCNameT FROM GS_Div WHERE GSCode = :gsdiv";
			$stmtgs = $pdo_notsl->prepare($sqlgs);
			$stmtgs->execute([':gsdiv' => $gsdiv]);
			$rowgs = $stmtgs->fetch(PDO::FETCH_ASSOC);

			if ($rowgs) {
				if ($medium === 'E') {
					$distna = $rowgs['DistNameE']; $lgana = $rowgs['LGCNameE'];
				} elseif ($medium === 'T') {
					$distna = $rowgs['DistNameT']; $lgana = $rowgs['LGCNameT'];
				} else {
					$distna = $rowgs['DistNameS']; $lgana = $rowgs['LGCNameS'];
				}
			}
			$pregsdiv = $gsdiv;
		}
		/*
		// Notary name
		
		if ($medium === 'S' AND $premed <> $medium){
			$premed = $medium;	$predeednotcode = $deednotcode;	
			$sqlnot = "SELECT NotaryNameS, NotaryNameE, NotaryNameT FROM Notary_Details WHERE NotaryCode = :lrnot";
			$stmtnot = $pdo_notsl->prepare($sqlnot);
			$stmtnot->execute([':lrnot' => $deednotcode]);
			
			$rownot = $stmtnot->fetch(PDO::FETCH_ASSOC);

			if ($rownot) {$deednot1 = !empty($rownot["NotaryNameS"]) ? $rownot["NotaryNameS"] : (!empty($rownot["NotaryNameE"]) ? $rownot["NotaryNameE"] : $rownot["NotaryNameT"]); }
		}
		elseif ($medium === 'T' AND $premed <> $medium AND $predeednotcode <> $deednotcode) {		
			$premed = $medium; $predeednotcode = $deednotcode;				
			$sqlnot = "SELECT NotaryNameS, NotaryNameE, NotaryNameT FROM Notary_Details WHERE NotaryCode = :lrnot";
			$stmtnot = $pdo_notsl->prepare($sqlnot);
			$stmtnot->execute([':lrnot' => $deednotcode]);
			
			$rownot = $stmtnot1->fetch(PDO::FETCH_ASSOC);

			if ($rownot) {$deednot = !empty($rownot["NotaryNameT"]) ? $rownot["NotaryNameT"] : (!empty($rownot["NotaryNameE"]) ? $rownot["NotaryNameE"] : $rownot["NotaryNameS"]); }
		} 	
		elseif ($medium === 'E' AND $premed <> $medium AND $predeednotcode <> $deednotcode ) {	
			$premed = $medium; $predeednotcode = $deednotcode;					
			$sqlnot = "SELECT NotaryNameS, NotaryNameE, NotaryNameT FROM Notary_Details WHERE NotaryCode = :lrnot";
			$stmtnot = $pdo_notsl->prepare($sqlnot);
			$stmtnot->execute([':lrnot' => $deednotcode]);
			
			$rownot = $stmtnot->fetch(PDO::FETCH_ASSOC);

			if ($rownot) { $deednot1 = !empty($rownot["NotaryNameE"]) ? $rownot["NotaryNameE"] : (!empty($rownot["NotaryNameS"]) ? $rownot["NotaryNameS"] : $rownot["NotaryNameT"]);}
		} 
		*/
		
		$landvalue1 = is_numeric($landvalue) ? number_format((float)$landvalue, 2, ".", ",") : '0.00';

		$sno++; 
		echo "<tr>";
		echo "<td align='center'>" . htmlspecialchars($sno, ENT_QUOTES, 'UTF-8') . "</td>"; 
		echo "<td align='left'>" . htmlspecialchars($deednotcode, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($deednot, ENT_QUOTES, 'UTF-8'). "</td>"; 
		echo "<td align='right'>" . htmlspecialchars($deedno, ENT_QUOTES, 'UTF-8') . "</td>";
		echo "<td align='left'>" . htmlspecialchars($deeddate, ENT_QUOTES, 'UTF-8') . "</td>";
		echo "<td align='left'>" . htmlspecialchars($dtna, ENT_QUOTES, 'UTF-8') . "</td>"; 
		echo "<td align='left'>" . htmlspecialchars($gtornic, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($gtorname, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($gtoradd1, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($gtoradd2, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($gtoradd3, ENT_QUOTES, 'UTF-8') . "</td>"; 
		echo "<td align='left'>" . htmlspecialchars($gteenic, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($gteename, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($gteeadd1, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($gteeadd2, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($gteeadd3, ENT_QUOTES, 'UTF-8') . "</td>"; 
		echo "<td align='left'>" . htmlspecialchars($distna, ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars($lgana, ENT_QUOTES, 'UTF-8') . "</td>"; 
		echo "<td align='left'>" . htmlspecialchars($village, ENT_QUOTES, 'UTF-8') . "</td>"; 
		echo "<td align='left'>" . htmlspecialchars($landname, ENT_QUOTES, 'UTF-8') . "</td>"; 
		echo "<td align='left'>" . htmlspecialchars($landdet, ENT_QUOTES, 'UTF-8') . "</td>"; 
		echo "<td align='right'>" . htmlspecialchars($landvalue1, ENT_QUOTES, 'UTF-8') . "</td>";
		echo "</tr>";
		
	}

	$pageno    = ceil(($sno - 1) / $realrowperpage);
	$totpageno = ceil(($NoOfDO ?? 0) / $realrowperpage);
//	}

    echo "</table>";
    
     echo "<table width='100%' border='0'>";
    echo "<tr> <td colspan ='2' style='text-align: left' height='10px' title='" . htmlspecialchars(($LineP[32] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 32', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1\"> $LineP[32] </span> </td> </tr>";
    echo "<tr> <td colspan ='2' style='text-align: right' height='10px' title='" . htmlspecialchars(($LineP[33] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 33', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1\"> $LineP[33] </span> </td> </tr>";
    echo "<tr> <td colspan ='2' style='text-align: right' height='10px'> <span class=\"style1\"> $offna </span> </td> </tr>";
    echo "<tr> <td style='text-align: left' height='12px'> <span class=\"style1B\"> Print Date and Time :- $nowday ( $nowtime) Print by :- $offuser </span> </td>  <td style='text-align: right' title='" . htmlspecialchars(($LineP[34] ?? '') . ' -> ' . ($titlehead ?? '') . ' - Line 34', ENT_QUOTES, 'UTF-8') . "'> <span class=\"style1B\"> $LineP[34] </span> </td> </tr>";
    echo "</table>";
    
 
	?>
    </div>     
    
    
	   
<form method="post" action="">
    <div id="div_pagination">
		<?php
		if ($allcount > $sno){
		?>
        <input type="hidden" name="row" value="<?php echo (int)$row; ?>">
        <input type="hidden" name="pageno" value="<?php echo htmlspecialchars($pageno, ENT_QUOTES); ?>">
        <input type="hidden" name="allcount" value="<?php echo (int)$allcount; ?>">
        <?php
			$_SESSION['Monthly_Deed_Summary_SNO'] = $sno; 			
        ?>
        
			<input type="submit" class="button" name="but_next" value="Next">
		<?php 
		}
		?>
        <input type="button" class="button" onclick="printDiv('printableArea')" name="but_cnext" value="Print">
    </div>
</form>

</body>
</html>
