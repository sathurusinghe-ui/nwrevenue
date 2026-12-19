<?php
ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";
include_once ROOT_PATH_NOT . "DBPath/Conn_notary.php";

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
$_SESSION['totime'] = $nowtime;
$_SESSION['today'] = $nowday;

$titlehead = "Setting - Notary - Monthly List Of Deed";

$LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineA = []; $LineP = []; 

$sql  = "SELECT * FROM Monthly_List_Of_Deed_Dept_Prog ORDER BY ID";
$stmt = $pdo_notsl->prepare($sql);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $LineE[] = $row["WordE"];
        $LineS[] = $row["WordS"];
        $LineT[] = $row["WordT"];
        $LineH[] = $row["WordH"];
        $LineA[] = $row["LinkA"];
        
        if ($lang === 'si') {
            $LineP[] = $row["WordS"];
        } elseif ($lang === 'ta') {
            $LineP[] = $row["WordT"];
        } else {
            $LineP[] = $row["WordE"];
        }
    }
}
       
$not = $_SESSION['Monthly_List_not'] ?? '';
if ($not == '') { echo "Pl. Select Correct Notary"; exit; }
$sdeeddate = $_SESSION['Monthly_List_sdeeddate'] ?? '';
$edeeddate = $_SESSION['Monthly_List_edeeddate'] ?? '';
$nor = $_SESSION['Monthly_List_noofraw'] ?? 25;
$pageno = $_SESSION['Monthly_List_pageno'] ?? 1;
    
$sno = $_SESSION['Monthly_List_SNO'] ?? 0;
$cbal = $_SESSION['Monthly_List_cbal'] ?? 0;
$cumbaldeed = $_SESSION['Monthly_List_cumbaldeed'] ?? 0; 
$cumbalsdpc = $_SESSION['Monthly_List_cumbalsdpc'] ?? 0; 
$cumbalsdcg = $_SESSION['Monthly_List_cumbalsdcg'] ?? 0; 
    
/// Notary Details ///
$sqloff = "SELECT NotaryCode, NICNo, NotaryNameE, NotaryNameS, NotaryNameT 
           FROM Notary_Details 
           WHERE NotaryCode = :not1 OR NotaryName = :not2";

$stmt = $pdo_notsl->prepare($sqloff);
$stmt->execute([
    ':not1' => $not,
    ':not2' => $not
]);

$rowoff = $stmt->fetch(PDO::FETCH_ASSOC);

if ($rowoff) {
    $notcode  = $rowoff["NotaryCode"] ?? '';
    $notnicno = $rowoff["NICNo"] ?? '';
    
    if ($lang === 'si' && !empty($rowoff["NotaryNameS"])) {  
        $notna = $rowoff["NotaryNameS"]; 
    } elseif ($lang === 'ta' && !empty($rowoff["NotaryNameT"])) {   
        $notna = $rowoff["NotaryNameT"]; 
    } else {   
        $notna = $rowoff["NotaryNameE"] ?? ''; 
    }
} else {
    $notcode  = '';
    $notnicno = '';
    $notna    = '';
}
    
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
    $sno = $_SESSION['Monthly_List_SNO'] ?? 0;
    $cumbaldeed = $_SESSION['Monthly_List_cumbaldeed'] ?? 0; 
    $cumbalsdpc = $_SESSION['Monthly_List_cumbalsdpc'] ?? 0; 
    $cumbalsdcg = $_SESSION['Monthly_List_cumbalsdcg'] ?? 0; 
    
   // if ($sno > 0) { $sno = $sno - 1; }
    $allcount = (int)($_POST['allcount'] ?? 0);
    $val = $row + $rowperpage;
    if ($val < $allcount) {
        $row = $val;
    }
}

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

<div id="printableArea">
<div id='content'>

    <table width='100%' border='0'>
        <tr> <td style='text-align: right' title='<?php echo htmlspecialchars(($LineP[13] ?? '') . " -> " . $titlehead . " - Line 13", ENT_QUOTES); ?>'> <span class="style1"><?php echo htmlspecialchars($LineP[13] ?? '', ENT_QUOTES); ?></span> </td> </tr>
        <tr> <td style='text-align: right' title='<?php echo htmlspecialchars(($LineP[14] ?? '') . " -> " . $titlehead . " - Line 14", ENT_QUOTES); ?>'> <span class="style1"><?php echo htmlspecialchars($LineP[14] ?? '', ENT_QUOTES); ?></span> </td> </tr>
        <tr> <td style='text-align: right' title='<?php echo htmlspecialchars(($LineP[15] ?? '') . " -> " . $titlehead . " - Line 15", ENT_QUOTES); ?>'> <span class="style1"><?php echo htmlspecialchars($LineP[15] ?? '', ENT_QUOTES); ?></span> </td> </tr>
        <?php
        $syearmon = substr($sdeeddate, 0, 7);
        $eyearmon = substr($edeeddate, 0, 7);
        if ($syearmon == $eyearmon) {
            $syear = substr($sdeeddate, 0, 4);
            $smon = (int)substr($sdeeddate, 5, 2);
            $monno = 48 + $smon;
            $month_text = $LineP[$monno] ?? '';
            echo "<tr> <td style='text-align: center' title='" . htmlspecialchars(($LineP[16]??'')." ".($LineP[17]??'')." ".($LineP[18]??''). " -> " . $titlehead . " - Line 16, 17, 18", ENT_QUOTES) . "' > <span class=\"style1\">" . htmlspecialchars(($LineP[16]??'') . " " . $syear . " " . ($LineP[17]??'') . " " . $month_text . " " . ($LineP[18]??''), ENT_QUOTES) . "</span> </td> </tr>";
        } else { 
            echo "<tr> <td style='text-align: center' title='" . htmlspecialchars(($LineP[19]??'')." ".($LineP[20]??'')." ".($LineP[21]??''). " -> " . $titlehead . " - Line 19, 20, 21", ENT_QUOTES) . "'> <span class=\"style1\">" . htmlspecialchars(($LineP[19]??'') . " " . $sdeeddate . " " . ($LineP[20]??'') . " " . $edeeddate . " " . ($LineP[21]??''), ENT_QUOTES) . "</span> </td> </tr>"; 
        }
        ?>
        <tr> <td style='text-align: left' title='<?php echo htmlspecialchars(($LineP[22] ?? '') . " -> " . $titlehead . " - Line 22", ENT_QUOTES); ?>' > <span class="style1"> <?php echo htmlspecialchars(($LineP[22] ?? '') . " " . $notna, ENT_QUOTES); ?> </span> </td> </tr>
        <tr> <td style='text-align: left' title='<?php echo htmlspecialchars(($LineP[23] ?? '') . " -> " . $titlehead . " - Line 23", ENT_QUOTES); ?>' > <span class="style1"> <?php echo htmlspecialchars(($LineP[23] ?? '') . " " . $notnicno, ENT_QUOTES); ?> </span> </td> </tr>
        <tr> <td style='text-align: left' title='<?php echo htmlspecialchars(($LineP[24] ?? '') . " -> " . $titlehead . " - Line 24", ENT_QUOTES); ?>' > <span class="style1"> <?php echo htmlspecialchars(($LineP[24] ?? '') . " " . $notcode, ENT_QUOTES); ?> </span> </td> </tr>
    </table>
    
    <table width='100%' border='1'>
        <tr class='tr_header'>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('ID', '', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"></a></th>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('DeedNo', '', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">1</a></th>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('DeedDate', 'DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">2</a></th>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('DeedType', 'DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">3</a></th>
            <th colspan="2"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('GtorName','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">4</a></th>     
            <th colspan="2"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('GteeName','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">5</a></th>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('LandReg','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">6</a></th>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('DSDiv','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">7</a></th>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('LandName','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">8</a></th>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('LGA','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">9</a></th>
            <th> <a style='text-decoration: none; color: black;' href="<?php echo sortorder('DeedValue','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">10</a></th>
            <th colspan="2"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('SD','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort">11</a></th>
        </tr>
        
        <tr class='tr_header'>
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[25]??'') ." -> ".$titlehead." - Line 25", ENT_QUOTES); ?>" > <a style='text-decoration: none; color: black;' href="<?php echo sortorder('ID', '', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[25]??'', ENT_QUOTES); ?></a></th>
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[26]??'') ." -> ".$titlehead." - Line 26", ENT_QUOTES); ?>" > <a style='text-decoration: none; color: black;' href="<?php echo sortorder('DeedNo', '', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[26]??'', ENT_QUOTES); ?></a></th>
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[27]??'') ." -> ".$titlehead." - Line 27", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('DeedDate', 'DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[27]??'', ENT_QUOTES); ?></a></th>
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[28]??'') ." -> ".$titlehead." - Line 28", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('DeedType', 'DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[28]??'', ENT_QUOTES); ?></a></th>
            <th colspan="2" title="<?php echo htmlspecialchars(($LineP[29]??'') ." -> ".$titlehead." - Line 29", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('GtorName','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[29]??'', ENT_QUOTES); ?></a></th>
            <th colspan="2" title="<?php echo htmlspecialchars(($LineP[32]??'') ." -> ".$titlehead." - Line 32", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('GteeName','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[32]??'', ENT_QUOTES); ?></a></th>
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[33]??'') ." -> ".$titlehead." - Line 33", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('LandReg','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[33]??'', ENT_QUOTES); ?></a></th>     
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[34]??'') ." -> ".$titlehead." - Line 34", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('DSDiv','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[34]??'', ENT_QUOTES); ?></a></th>
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[35]??'') ." -> ".$titlehead." - Line 35", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('LandName','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[35]??'', ENT_QUOTES); ?></a></th>
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[36]??'') ." -> ".$titlehead." - Line 36", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('LGA','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[36]??'', ENT_QUOTES); ?></a></th>
            <th rowspan="2" title="<?php echo htmlspecialchars(($LineP[37]??'') ." -> ".$titlehead." - Line 37", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('DeedValue','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[37]??'', ENT_QUOTES); ?></a></th>
            <th colspan="2" title="<?php echo htmlspecialchars(($LineP[38]??'') ." -> ".$titlehead." - Line 38", ENT_QUOTES); ?>" ><a style='text-decoration: none; color: black;' href="<?php echo sortorder('SD','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[38]??'', ENT_QUOTES); ?></a></th>
        </tr>
        
        <tr class='tr_header'>
            <th title="<?php echo htmlspecialchars(($LineP[30]??'') ." -> ".$titlehead." - Line 30", ENT_QUOTES); ?>"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('GtorName','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[30]??'', ENT_QUOTES); ?></a></th>
            <th title="<?php echo htmlspecialchars(($LineP[31]??'') ." -> ".$titlehead." - Line 31", ENT_QUOTES); ?>"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('GtorNIC','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[31]??'', ENT_QUOTES); ?></a></th>
            <th title="<?php echo htmlspecialchars(($LineP[30]??'') ." -> ".$titlehead." - Line 30", ENT_QUOTES); ?>"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('GteeName','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[30]??'', ENT_QUOTES); ?></a></th>
            <th title="<?php echo htmlspecialchars(($LineP[31]??'') ." -> ".$titlehead." - Line 31", ENT_QUOTES); ?>"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('GteeNIC','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[31]??'', ENT_QUOTES); ?></a></th>
            <th title="<?php echo htmlspecialchars(($LineP[39]??'') ." -> ".$titlehead." - Line 39", ENT_QUOTES); ?>"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('SD','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[39]??'', ENT_QUOTES); ?></a></th>
            <th title="<?php echo htmlspecialchars(($LineP[40]??'') ." -> ".$titlehead." - Line 40", ENT_QUOTES); ?>"><a style='text-decoration: none; color: black;' href="<?php echo sortorder('SD','DeedNo', $not, $sdeeddate, $edeeddate, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[40]??'', ENT_QUOTES); ?></a></th>
        </tr>

<?php
// Data Sync Loop
$syear = (int)substr($sdeeddate, 0, 4);
$eyear = (int)substr($edeeddate, 0, 4);

for ($x = $syear; $x <= $eyear; $x++) {
    $tableName = "Pay_Slip_" . $x;

    $checkTableSql = "SHOW TABLES LIKE :tablename";
    $stmtTable = $pdo_notsl->prepare($checkTableSql);
    $stmtTable->execute([':tablename' => $tableName]);

    if ($stmtTable->rowCount() === 0) {
        continue;
    }
  
    $sqlSync = "SELECT * FROM {$tableName} 
            WHERE (NotaryCode = :notcode OR AddLoger = :offuser) 
              AND (PaySlipSType = :prefix OR PaySlipSType = '3') 
              AND DeedNo <> '' 
              AND DeedDate >= :sdeeddate 
              AND DeedDate <= :edeeddate 
              AND PaySlipNo_Dept <> ''";

    $stmtSync = $pdo_notsl->prepare($sqlSync);
    $stmtSync->execute([
        ':notcode'   => $notcode,
        ':offuser'   => $offuser,
        ':prefix'    => $payslipprepix,
        ':sdeeddate' => $sdeeddate,
        ':edeeddate' => $edeeddate
    ]);

    while ($fetch = $stmtSync->fetch(PDO::FETCH_ASSOC)) {
        $payslipno   = $fetch['PaySlipSerial'] ?? '';
        $gtornic     = $fetch['GtorNIC'] ?? '';
        $gtorname    = $fetch['GtorName'] ?? '';
        $gtoradd1    = $fetch['GtorAdd1'] ?? '';
        $gtoradd2    = $fetch['GtorAdd2'] ?? '';
        $gtoradd3    = $fetch['GtorAdd3'] ?? '';
        $gteenic     = $fetch['GteeNIC'] ?? '';
        $gteename    = $fetch['GteeName'] ?? '';
        $gteeadd1    = $fetch['GteeAdd1'] ?? '';
        $gteeadd2    = $fetch['GteeAdd2'] ?? '';
        $gteeadd3    = $fetch['GteeAdd3'] ?? '';
        $deednotcode = $fetch['NotaryCode'] ?? '';
        $deedno      = $fetch['DeedNo'] ?? '';
        $deeddate    = $fetch['DeedDate'] ?? '';
        $gsdiv       = $fetch['GSDiv'] ?? '';
        $landname    = $fetch['LandName'] ?? '';
        $deedtype    = $fetch['DeedType'] ?? '';
        $landvalue   = $fetch['LandValue'] ?? 0;
        $stampduty   = $fetch['StampDuty'] ?? 0;
        $paiddate    = $fetch['PaidDate'] ?? '';
        $paidbank    = $fetch['PaidBank'] ?? '';
        
        $medium = 'S';
        if (preg_match('/\p{Tamil}/u', $gtorname)) {
            $medium = 'T';
        } elseif (preg_match('/[a-zA-Z]/', $gtorname)) {
            $medium = 'E';
        }
        
        $sql1 = "SELECT DSDivNameE, DSDivNameS, DSDivNameT, 
                        LGCNameE, LGCNameS, LGCNameT, 
                        LandRegNameE, LandRegNameS, LandRegNameT 
                 FROM GS_Div 
                 WHERE GSDivNo = :gsdiv1 OR GSCode = :gsdiv2";

        $stmt1 = $pdo_notsl->prepare($sql1);
        $stmt1->execute([':gsdiv1' => $gsdiv, ':gsdiv2' => $gsdiv]);
        $row1 = $stmt1->fetch(PDO::FETCH_ASSOC);

        if ($medium === 'S') {
            $dsdiv   = $row1['DSDivNameS'] ?? '';
            $lga     = $row1['LGCNameS'] ?? '';
            $landreg = $row1['LandRegNameS'] ?? '';
        } elseif ($medium === 'T') {
            $dsdiv   = $row1['DSDivNameT'] ?? '';
            $lga     = $row1['LGCNameT'] ?? '';
            $landreg = $row1['LandRegNameT'] ?? '';
        } else {
            $dsdiv   = $row1['DSDivNameE'] ?? '';
            $lga     = $row1['LGCNameE'] ?? '';
            $landreg = $row1['LandRegNameE'] ?? '';
        }

        $deedno      = trim($deedno ?? '');
		$deednotcode = trim($deednotcode ?? '');
		$deeddate    = trim($deeddate ?? '');

		if (!empty($deedno)) {
			if (strlen($deedno) < 9) {
				$not_deed_no = $deednotcode . "-" . $deedno;
				$deedno1     = $deedno;
				$deedno2     = is_numeric($deedno) ? (int)$deedno : null;
			} else {
				$not_deed_no = $deednotcode . "-" . $deedno . "-" . $deeddate;
				$deedno1     = null;
				$deedno2     = is_numeric($deedno) ? (int)$deedno : null;
			}
		} else {
			$not_deed_no = null;
			$deedno1     = null;
			$deedno2     = null; 
		}

        $paydet = $payslipno . "-" . $paiddate . "-" . $paidbank;

        $sql_check = "SELECT COUNT(*) FROM Deed WHERE NotaryNo_DeedNo = :not_deed_no";
        $stmt_check = $pdo_notary->prepare($sql_check);
        $stmt_check->execute([':not_deed_no' => $not_deed_no]);
        $exists = $stmt_check->fetchColumn();

        if ($exists == 0) {
            $sqlNotAdd = "INSERT INTO Deed (
                            NotaryNo_DeedNo, NotaryNo, DeedNo, DeedNo_Text, DeedDate, DeedType, 
                            GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, 
                            GteeNIC, GteeName, GteeAdd1, GteeAdd2, GteeAdd3, 
                            LandReg, DSDiv, LandName, LGA, DeedValue, SD, SDPaymentDetails, 
                            AddLoger, AddDate, AddTime
                        ) VALUES (
                            :not_deed_no, :deednotcode, :deedno1, :deedno2, :deeddate, :deedtype, 
                            :gtornic, :gtorname, :gtoradd1, :gtoradd2, :gtoradd3, 
                            :gteenic, :gteename, :gteeadd1, :gteeadd2, :gteeadd3, 
                            :landreg, :dsdiv, :landname, :lga, :landvalue, :stampduty, :paydet, 
                            :user, :nowday, :nowtime
                        )";
        } else {
            $sqlNotAdd = "UPDATE Deed SET 
                            NotaryNo = :deednotcode, DeedNo = :deedno1, DeedNo_Text = :deedno2, 
                            DeedDate = :deeddate, DeedType = :deedtype, GtorNIC = :gtornic, 
                            GtorName = :gtorname, GtorAdd1 = :gtoradd1, GtorAdd2 = :gtoradd2, GtorAdd3 = :gtoradd3, 
                            GteeNIC = :gteenic, GteeName = :gteename, GteeAdd1 = :gteeadd1, GteeAdd2 = :gteeadd2, GteeAdd3 = :gteeadd3, 
                            LandReg = :landreg, DSDiv = :dsdiv, LandName = :landname, LGA = :lga, 
                            DeedValue = :landvalue, SD = :stampduty, SDPaymentDetails = :paydet, 
                            AddLoger = :user, AddDate = :nowday, AddTime = :nowtime 
                          WHERE NotaryNo_DeedNo = :not_deed_no AND (EditLoger IS NULL OR EditLoger = '')";
        }

        $stmtSave = $pdo_notary->prepare($sqlNotAdd);
        $stmtSave->execute([
            ':not_deed_no' => $not_deed_no,
            ':deednotcode' => $deednotcode,
            ':deedno1'     => $deedno1,
            ':deedno2'     => $deedno2,
            ':deeddate'    => $deeddate,
            ':deedtype'    => $deedtype,
            ':gtornic'     => $gtornic,
            ':gtorname'    => $gtorname,
            ':gtoradd1'    => $gtoradd1,
            ':gtoradd2'    => $gtoradd2,
            ':gtoradd3'    => $gtoradd3,
            ':gteenic'     => $gteenic,
            ':gteename'    => $gteename,
            ':gteeadd1'    => $gteeadd1,
            ':gteeadd2'    => $gteeadd2,
            ':gteeadd3'    => $gteeadd3,
            ':landreg'     => $landreg,
            ':dsdiv'       => $dsdiv,
            ':landname'    => $landname,
            ':lga'         => $lga,
            ':landvalue'   => $landvalue,
            ':stampduty'   => $stampduty,
            ':paydet'      => $paydet,
            ':user'        => $offuser,
            ':nowday'      => $nowday,
            ':nowtime'     => $nowtime
        ]);
    }
}

// Dynamic WHERE Clause & Prepared Parameters
$where_conditions = [];
$params = [];

if ($not !== '00' && !empty($notcode)) {
    $where_conditions[] = "NotaryNo = :notcode";
    $params[':notcode'] = $notcode;
}

if (!empty($sdeeddate) && $sdeeddate !== '0000-00-00') {
    $where_conditions[] = "DeedDate >= :sdeeddate";
    $params[':sdeeddate'] = $sdeeddate;
}

if (!empty($edeeddate) && $edeeddate !== '0000-00-00') {
    $where_conditions[] = "DeedDate <= :edeeddate";
    $params[':edeeddate'] = $edeeddate;
}

$wherecase = !empty($where_conditions) ? " WHERE " . implode(" AND ", $where_conditions) : "";

// Count Records
$sqlcaserep = "SELECT COUNT(*) AS cntrows FROM Deed " . $wherecase;
$stmtcaserep = $pdo_notary->prepare($sqlcaserep);
$stmtcaserep->execute($params);
$fetchresultcaserep = $stmtcaserep->fetch(PDO::FETCH_ASSOC);
$allcount = $fetchresultcaserep['cntrows'] ?? 0;

// Order By Clause White-listing
$allowed_cols = ['DeedNo', 'DeedDate', 'DeedType', 'DeedValue', 'ID', 'GtorName', 'GteeName', 'LandReg', 'DSDiv', 'LandName', 'LGA', 'SD'];
$order_by_col = 'DeedNo';
if (isset($_GET['order_by']) && in_array($_GET['order_by'], $allowed_cols)) {
    $order_by_col = $_GET['order_by'];
}

$sort_dir = 'ASC';
if (isset($_GET['sort']) && strtoupper($_GET['sort']) === 'DESC') {
    $sort_dir = 'DESC';
}

$orderby = " ORDER BY `{$order_by_col}` {$sort_dir} ";

// Fetch Data Rows
$realrowperpage = (int)($rowperpage ?? 25);
$row = (int)($row ?? 0);

$sqlData = "SELECT * FROM Deed " . $wherecase . $orderby . " LIMIT :row, :realrowperpage";
$stmtData = $pdo_notary->prepare($sqlData);

foreach ($params as $key => $val) {
    $stmtData->bindValue($key, $val);
}
$stmtData->bindValue(':row', $row, PDO::PARAM_INT);
$stmtData->bindValue(':realrowperpage', $realrowperpage, PDO::PARAM_INT);
$stmtData->execute();

$predeedtype = ''; 

while ($fetch_Table = $stmtData->fetch(PDO::FETCH_ASSOC)) {
    $sno++; 
    
    $gtornic  = htmlspecialchars($fetch_Table['GtorNIC'] ?? '', ENT_QUOTES, 'UTF-8');
    $gtorname = htmlspecialchars($fetch_Table['GtorName'] ?? '', ENT_QUOTES, 'UTF-8');
    $gtoradd1 = htmlspecialchars($fetch_Table['GtorAdd1'] ?? '', ENT_QUOTES, 'UTF-8');
    $gtoradd2 = htmlspecialchars($fetch_Table['GtorAdd2'] ?? '', ENT_QUOTES, 'UTF-8');
    $gtoradd3 = htmlspecialchars($fetch_Table['GtorAdd3'] ?? '', ENT_QUOTES, 'UTF-8');
    
    $gteenic  = htmlspecialchars($fetch_Table['GteeNIC'] ?? '', ENT_QUOTES, 'UTF-8');
    $gteename = htmlspecialchars($fetch_Table['GteeName'] ?? '', ENT_QUOTES, 'UTF-8');
    $gteeadd1 = htmlspecialchars($fetch_Table['GteeAdd1'] ?? '', ENT_QUOTES, 'UTF-8');
    $gteeadd2 = htmlspecialchars($fetch_Table['GteeAdd2'] ?? '', ENT_QUOTES, 'UTF-8');
    $gteeadd3 = htmlspecialchars($fetch_Table['GteeAdd3'] ?? '', ENT_QUOTES, 'UTF-8');
    
    $deedno    = $fetch_Table['DeedNo'] ?? '';
    $deedno2   = !empty($fetch_Table['DeedNo_Text']) ? htmlspecialchars($fetch_Table['DeedNo_Text'], ENT_QUOTES) : htmlspecialchars($deedno, ENT_QUOTES);
    $deeddate  = htmlspecialchars($fetch_Table['DeedDate'] ?? '', ENT_QUOTES);
    
    $landreg   = htmlspecialchars($fetch_Table['LandReg'] ?? '', ENT_QUOTES);
    $dsdivna   = htmlspecialchars($fetch_Table['DSDiv'] ?? '', ENT_QUOTES);
    $landna    = htmlspecialchars($fetch_Table['LandName'] ?? '', ENT_QUOTES);
    $lgana     = htmlspecialchars($fetch_Table['LGA'] ?? '', ENT_QUOTES);
    $deedtype  = $fetch_Table['DeedType'] ?? '';
    $landvalue = (float)($fetch_Table['DeedValue'] ?? 0);
    $sd        = (float)($fetch_Table['SD'] ?? 0);
    
    $medium = 'S';
    if (preg_match('/\p{Tamil}/u', $gtorname)) {
        $medium = 'T';
    } elseif (preg_match('/[a-zA-Z]/', $gtorname)) {
        $medium = 'E';
    }
    
    if ($predeedtype !== $deedtype) {
        $sqldt = "SELECT Code, NatureE, NatureS, NatureT, CG_PC FROM deed_type WHERE Code = :deedtype";
        $stmtdt = $pdo_notsl->prepare($sqldt);
        $stmtdt->execute([':deedtype' => $deedtype]);
        $rowdt = $stmtdt->fetch(PDO::FETCH_ASSOC);
        
        $dtnaE = $rowdt['NatureE'] ?? '';
        
        if ($medium === 'E') { 
            $dtna = $rowdt['NatureE'] ?? ''; 
        } elseif ($medium === 'T') { 
            $dtna = $rowdt['NatureT'] ?? ''; 
        } else { 
            $dtna = $rowdt['NatureS'] ?? ''; 
        }
        
        $cg_pc = $rowdt['CG_PC'] ?? '';
        
        if ($dtnaE === 'Others' && !empty($fetch_Table['DeedTypeName'])) {
            $dtna = htmlspecialchars($fetch_Table['DeedTypeName'], ENT_QUOTES);
        }
        
        $predeedtype = $deedtype;
    }
    
    $cumbaldeed = (float)$cumbaldeed + (float)$landvalue;
    if (isset($cg_pc) && $cg_pc == '1') { $cumbalsdpc = (float)$cumbalsdpc + (float)$sd; }
    if (isset($cg_pc) && $cg_pc == '2') { $cumbalsdcg = (float)$cumbalsdcg + (float)$sd; }
    
    $landvalue1 = ($landvalue > 0) ? number_format($landvalue, 2, ".", ",") : '';
    $sd1        = ($sd > 0) ? number_format($sd, 2, ".", ",") : '';
    
    if (isset($cg_pc) && $cg_pc == '1') { 
        $cg_sd = ''; 
        $pc_sd = $sd1; 
    } elseif (isset($cg_pc) && $cg_pc == '2') { 
        $cg_sd = $sd1; 
        $pc_sd = ''; 
    } else {
        $cg_sd = '';
        $pc_sd = '';
    }
    
    echo "<tr>";
    echo "<td align='center'>{$sno}</td>"; 
    echo "<td align='left'>{$deedno2}</td>";
    echo "<td align='left'>{$deeddate}</td>";
    echo "<td align='left'>" . htmlspecialchars($dtna ?? '', ENT_QUOTES) . "</td>";
    echo "<td align='left'>{$gtorname}<br/>{$gtoradd1}<br/>{$gtoradd2}<br/>{$gtoradd3}</td>";
    echo "<td align='left'>{$gtornic}</td>"; 
    echo "<td align='left'>{$gteename}<br/>{$gteeadd1}<br/>{$gteeadd2}<br/>{$gteeadd3}</td>";
    echo "<td align='left'>{$gteenic}</td>"; 
    echo "<td align='left'>{$landreg}</td>"; 
    echo "<td align='left'>{$dsdivna}</td>";  
    echo "<td align='left'>{$landna}</td>"; 
    echo "<td align='left'>{$lgana}</td>"; 
    echo "<td align='right'>{$landvalue1}</td>";
    echo "<td align='right'>{$cg_sd}</td>"; 
    echo "<td align='right'>{$pc_sd}</td>";
    echo "</tr>";
}

// Display Totals Row
$cumbaldeed1 = ($cumbaldeed > 0) ? number_format($cumbaldeed, 2, ".", ",") : '';
$cumbalsdcg1 = ($cumbalsdcg > 0) ? number_format($cumbalsdcg, 2, ".", ",") : '';
$cumbalsdpc1 = ($cumbalsdpc > 0) ? number_format($cumbalsdpc, 2, ".", ",") : '';

echo "<tr>";
echo "<td colspan='12' align='left' title='" . htmlspecialchars(($LineP[41] ?? '') . " -> " . $titlehead . " - Line 41", ENT_QUOTES) . "' >" . htmlspecialchars($LineP[41] ?? 'Total', ENT_QUOTES) . "</td>"; 
echo "<td align='right'>{$cumbaldeed1}</td>";
echo "<td align='right'>{$cumbalsdcg1}</td>"; 
echo "<td align='right'>{$cumbalsdpc1}</td>";
echo "</tr>"; 

echo "</table>";

echo "<table width='100%' border='0'>";
echo "<tr> 
        <td style='text-align: left' height='12px'>
            <span class=\"style1B\">Print Date and Time :- {$nowday} ({$nowtime}) Print by :- " . htmlspecialchars($offuser, ENT_QUOTES) . "</span>
        </td>  
        <td style='text-align: right' title='" . htmlspecialchars(($LineP[42] ?? '') . " -> " . $titlehead . " - Line 42", ENT_QUOTES) . "' >
            <span class=\"style1B\" >" . htmlspecialchars($LineP[42] ?? '', ENT_QUOTES) . "</span>
        </td> 
      </tr>";
echo "</table>";
?>
</div>     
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
			$_SESSION['Monthly_List_cumbaldeed'] = $cumbaldeed;  
			$_SESSION['Monthly_List_cumbalsdpc'] = $cumbalsdpc;  
			$_SESSION['Monthly_List_cumbalsdcg'] = $cumbalsdcg;   
			$_SESSION['Monthly_List_SNO'] = $sno; 			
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