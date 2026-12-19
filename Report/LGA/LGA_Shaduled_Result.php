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
$nowday  = date("Y-m-d");
$nowtime = date("H:i:s");
$_SESSION['totime'] = $nowtime;
$_SESSION['today']  = $nowday;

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

$landreg = $_SESSION['LGA_Shaduled_landreg'] ?? '';
if ($landreg === '') { echo "Pl. Select Correct Land Reg"; exit; }

$lga = $_SESSION['LGA_Shaduled_lga'] ?? '';
if ($lga === '') { echo "Pl. Select Correct LGA"; exit; }

$sdeeddate     = $_SESSION['LGA_Shaduled_sdeeddate'] ?? '';
$edeeddate     = $_SESSION['LGA_Shaduled_edeeddate'] ?? '';
$slandregdate  = $_SESSION['LGA_Shaduled_slandregdate'] ?? '';
$elandregdate  = $_SESSION['LGA_Shaduled_elandregdate'] ?? '';
$sdeedvalue    = $_SESSION['LGA_Shaduled_sdeedvalue'] ?? 0;
$edeedvalue    = $_SESSION['LGA_Shaduled_edeedvalue'] ?? 0;

if ($sdeedvalue < 0 || $edeedvalue < 0) { echo "Pl. Insert Correct Land Value"; exit; }
if ($sdeedvalue > $edeedvalue && $edeedvalue > 0) { echo "Pl. Insert Correct Land Value"; exit; }

$nor    = $_SESSION['LGA_Shaduled_noofraw'] ?? 25;
$pageno = $_SESSION['LGA_Shaduled_pageno'] ?? 1;
$sno  = $_SESSION['LGA_Shaduled_SNO'] ?? 0;
$cumbal  = $_SESSION['LGA_Shaduled_CumBal'] ?? 0;

$ccumbal = isset($_GET['ccumbal']) ? (float)test_input($_GET['ccumbal']) : 0.0;

$rowperpage = (int)$nor; 
$row        = 0; 

// Pagination Logic
if (isset($_POST['but_prev'])) {
    $row = (int)($_POST['row'] ?? 0);
    $row -= $rowperpage;
    if ($row < 0) { $row = 0; }
}

if (isset($_POST['but_next'])) {
    $row      = (int)($_POST['row'] ?? 0);
    $allcount = (int)($_POST['allcount'] ?? 0);
    $val      = $row + $rowperpage;
    if ($val < $allcount) {
        $row = $val;
    }
}

function sortorder($fieldname1, $fieldname2, $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno) {
    $sorturl = "";
    if ($fieldname1 !== '') { 
        $sorturl = "?order_by=" . urlencode($fieldname1) . ($fieldname2 ? "," . urlencode($fieldname2) : ""); 
    }
    
    $sorttype = "asc";
    if (isset($_GET['sort']) && $_GET['sort'] === "asc") {
        $sorttype = "desc";
    }
    
    $sorturl .= "&sort=" . $sorttype;
    $sorturl .= "&landreg=" . urlencode($landreg) . "&sdeeddate=" . urlencode($sdeeddate) . "&edeeddate=" . urlencode($edeeddate) . "&slandregdate=" . urlencode($slandregdate) . "&elandregdate=" . urlencode($elandregdate) . "&sdeedvalue=" . urlencode($sdeedvalue) . "&edeedvalue=" . urlencode($edeedvalue) . "&lga=" . urlencode($lga) . "&nor=" . urlencode($nor) . "&pageno=" . urlencode($pageno);
    
    return htmlspecialchars($sorturl, ENT_QUOTES, 'UTF-8');
}

// Fetch Office Details
$sqloff = "SELECT * FROM Land_Reg 
           WHERE LandRegNo = :landreg 
              OR LandReg_No = :landreg 
              OR LandRegName LIKE :landreg_like 
              OR LandRegS LIKE :landreg_like 
              OR LandRegE LIKE :landreg_like 
              OR LandRegT LIKE :landreg_like";

$stmtoff = $pdo_notsl->prepare($sqloff);
$stmtoff->execute([
    ':landreg'      => $landreg,
    ':landreg_like' => '%' . $landreg . '%'
]);
$rowoff = $stmtoff->fetch(PDO::FETCH_ASSOC);
$landregno = ''; $landreg_no = '';
$offna   = '';
$offadd1 = '';
$offadd2 = '';
$offadd3 = '';

if ($rowoff) {
	$landregno   = $rowoff["LandRegNo"];
	$landreg_no   = $rowoff["LandReg_No"];
	
    if ($lang === 'ta') {
        $offna   = $rowoff["LandRegT"]      ?: ($rowoff["LandRegE"] ?: $rowoff["LandRegS"]);
        $offadd1 = $rowoff["LandRegAdd1T"]  ?: ($rowoff["LandRegAdd1E"] ?: $rowoff["LandRegAdd1S"]);
        $offadd2 = $rowoff["LandRegAdd2T"]  ?: ($rowoff["LandRegAdd2E"] ?: $rowoff["LandRegAdd2S"]);
        $offadd3 = $rowoff["LandRegAdd3T"]  ?: ($rowoff["LandRegAdd3E"] ?: $rowoff["LandRegAdd3S"]);
    } elseif ($lang === 'en') {
        $offna   = $rowoff["LandRegE"]      ?: ($rowoff["LandRegS"] ?: $rowoff["LandRegT"]);
        $offadd1 = $rowoff["LandRegAdd1E"]  ?: ($rowoff["LandRegAdd1S"] ?: $rowoff["LandRegAdd1T"]);
        $offadd2 = $rowoff["LandRegAdd2E"]  ?: ($rowoff["LandRegAdd2S"] ?: $rowoff["LandRegAdd2T"]);
        $offadd3 = $rowoff["LandRegAdd3E"]  ?: ($rowoff["LandRegAdd3S"] ?: $rowoff["LandRegAdd3T"]);
    } else { 
        $offna   = $rowoff["LandRegS"]      ?: ($rowoff["LandRegE"] ?: $rowoff["LandRegT"]);
        $offadd1 = $rowoff["LandRegAdd1S"]  ?: ($rowoff["LandRegAdd1E"] ?: $rowoff["LandRegAdd1S"]);
        $offadd2 = $rowoff["LandRegAdd2S"]  ?: ($rowoff["LandRegAdd2E"] ?: $rowoff["LandRegAdd2S"]);
        $offadd3 = $rowoff["LandRegAdd3S"]  ?: ($rowoff["LandRegAdd3E"] ?: $rowoff["LandRegAdd3S"]);
    }
}

// Fetch LGA Details
$sqllgc = "SELECT LGCNameE, LGCNameS, LGCNameT FROM GS_Div WHERE LGCNo = :lga LIMIT 1";
$stmtlgc = $pdo_notsl->prepare($sqllgc);
$stmtlgc->execute([':lga' => $lga]);
$rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC);

$lgana = '';
if ($rowlgc) {
    if ($lang === 'ta') {
        $lgana = !empty($rowlgc["LGCNameT"]) ? $rowlgc["LGCNameT"] : (!empty($rowlgc["LGCNameE"]) ? $rowlgc["LGCNameE"] : $rowlgc["LGCNameS"]);
    } elseif ($lang === 'en') {
        $lgana = !empty($rowlgc["LGCNameE"]) ? $rowlgc["LGCNameE"] : (!empty($rowlgc["LGCNameS"]) ? $rowlgc["LGCNameS"] : $rowlgc["LGCNameT"]);
    } else { 
        $lgana = !empty($rowlgc["LGCNameS"]) ? $rowlgc["LGCNameS"] : (!empty($rowlgc["LGCNameE"]) ? $rowlgc["LGCNameE"] : $rowlgc["LGCNameT"]);
    }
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
    function preventBack() { window.history.forward(); }
    setTimeout("preventBack()", 0);
    window.onunload = function () { null };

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
    <div id="page-wrapPotraitA4">
        <table width='100%' border='0'>
            <tr><td style='text-align: center' title="<?php echo ($LineS[15] ?? '') ." -> ".$titlehead." - Line 15"; ?>" ><span class="style1"><?php echo htmlspecialchars(($LineP[15] ?? '') . " :- " . $offna, ENT_QUOTES, 'UTF-8'); ?></span></td></tr>
            <tr><td style='text-align: center' title="<?php echo ($LineS[16] ?? '') ." -> ".$titlehead." - Line 16"; ?>" ><span class="style1"><?php echo htmlspecialchars($LineP[16] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></td></tr>
            <tr><td style='text-align: center' title="<?php echo ($LineS[17] ?? '') ." ". ($LineE[18] ?? '') ." -> ".$titlehead." - Line 17, 18, 19"; ?>" ><span class="style1"><?php echo htmlspecialchars(($LineP[17] ?? '') . " :- " . $sdeeddate . " " . ($LineP[18] ?? '') . " " . $edeeddate . " " . ($LineP[19] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td></tr>
            <tr><td style='text-align: center'title="<?php echo ($LineS[20] ?? '') ." -> ".$titlehead." - Line 20"; ?>"  ><span class="style1A"><?php echo htmlspecialchars($lgana . " " . ($LineS[20] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td></tr>
        </table>

        <table width='100%' border='1'>
            <tr class='tr_header'>
                <th><a href="<?php echo sortorder('ID', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">1</a></th>
                <th><a href="<?php echo sortorder('DeedNotary', 'DeedNoInt', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">2</a></th>
                <th><a href="<?php echo sortorder('DeedNoInt', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">3</a></th>
                <th><a href="<?php echo sortorder('DeedDate', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">4</a></th>
                <th><a href="<?php echo sortorder('DeedType', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">5</a></th>
                <th><a href="<?php echo sortorder('GtorName', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">6</a></th>
                <th><a href="<?php echo sortorder('Dist', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">7</a></th>
                <th><a href="<?php echo sortorder('Village', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">8</a></th>
                <th><a href="<?php echo sortorder('Village', '', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort">9</a></th>
            </tr>
            
            <tr class='tr_header'>
                <th title="<?php echo ($LineS[22] ?? '') ." -> ".$titlehead." - Line 22"; ?>" ><a href="<?php echo sortorder('ID', 'AddDate', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[22] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
                <th title="<?php echo ($LineS[23] ?? '') ." -> ".$titlehead." - Line 23"; ?>" ><a href="<?php echo sortorder('DeedNotary', 'DeedNoInt', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[23] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
                <th title="<?php echo ($LineS[24] ?? '') ." -> ".$titlehead." - Line 24"; ?>" ><a href="<?php echo sortorder('DeedNoInt', 'ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[24] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
                <th title="<?php echo ($LineS[25] ?? '') ." -> ".$titlehead." - Line 25"; ?>" ><a href="<?php echo sortorder('DeedDate', 'DeedNoInt', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[25] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
                <th title="<?php echo ($LineS[26] ?? '') ." -> ".$titlehead." - Line 26"; ?>" ><a href="<?php echo sortorder('DeedType', 'ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[26] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
                <th title="<?php echo ($LineS[27] ?? '') ." -> ".$titlehead." - Line 27"; ?>" ><a href="<?php echo sortorder('GtorName', 'ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[27] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
                <th title="<?php echo ($LineS[28] ?? '') ." -> ".$titlehead." - Line 28"; ?>" ><a href="<?php echo sortorder('Dist', 'ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[28] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
                <th title="<?php echo ($LineS[29] ?? '') ." -> ".$titlehead." - Line 29"; ?>" ><a href="<?php echo sortorder('LandName', 'ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[29] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
                <th title="<?php echo ($LineS[30] ?? '') ." -> ".$titlehead." - Line 30"; ?>" ><a href="<?php echo sortorder('LandName', 'ID', $landreg, $sdeeddate, $edeeddate, $slandregdate, $elandregdate, $sdeedvalue, $edeedvalue, $lga, $nor, $pageno); ?>" class="sort"><?php echo htmlspecialchars($LineP[30] ?? '', ENT_QUOTES, 'UTF-8'); ?></a></th>
            </tr>

<?php
//echo $landreg."--".$sdeeddate."-".$edeeddate."-".$slandregdate."-".$elandregdate."-".$sdeedvalue."-".$edeedvalue."-".$lga;
    // Dynamically Construct SQL Query using Prepared Statements
    $conditions = ["ID > 0"];
    $params = [];
    $landRegConditions = [];

	if (!empty($landreg) && $landreg !== '00') {
		$landRegConditions[] = "LandReg = :landreg";
		$params[':landreg'] = $landreg;
	} 

	if (!empty($landregno)) {
		$landRegConditions[] = "LandReg = :landregno";
		$params[':landregno'] = $landregno;
	}

	if (!empty($landreg_no)) {
		$landRegConditions[] = "LandReg = :landreg_no";
		$params[':landreg_no'] = $landreg_no;
	}

	if (!empty($landRegConditions)) {
		$conditions[] = "(" . implode(" OR ", $landRegConditions) . ")";
	}
	
    if (!empty($sdeeddate) && $sdeeddate !== '0000-00-00') {
        $conditions[] = "DeedDate >= :sdeeddate";
        $params[':sdeeddate'] = $sdeeddate;
    }
    if (!empty($edeeddate) && $edeeddate !== '0000-00-00') {
        $conditions[] = "DeedDate <= :edeeddate";
        $params[':edeeddate'] = $edeeddate;
    }
    if (!empty($slandregdate) && $slandregdate !== '0000-00-00') {
        $conditions[] = "AddDate >= :slandregdate";
        $params[':slandregdate'] = $slandregdate;
    }
    if (!empty($elandregdate) && $elandregdate !== '0000-00-00') {
        $conditions[] = "AddDate <= :elandregdate";
        $params[':elandregdate'] = $elandregdate;
    }
    if (!empty($sdeedvalue) && $sdeedvalue > 0) {
        $conditions[] = "LandValue >= :sdeedvalue";
        $params[':sdeedvalue'] = $sdeedvalue;
    }
    if (!empty($edeedvalue) && $edeedvalue > 0) {
        $conditions[] = "LandValue <= :edeedvalue";
        $params[':edeedvalue'] = $edeedvalue;
    }
    if (!empty($lga)) {
        $conditions[] = "LGA = :lga";
        $params[':lga'] = $lga;
    }

    $whereClause = " WHERE " . implode(" AND ", $conditions);

    // Count Total Records
    $sqlcaserep = "SELECT COUNT(*) AS cntrows FROM Land_Reg_2nd_Copy " . $whereClause;
    $stmtCount = $pdo_landreg->prepare($sqlcaserep);
    $stmtCount->execute($params);
    $fetchresultcaserep = $stmtCount->fetch(PDO::FETCH_ASSOC);
    $allcount = $fetchresultcaserep['cntrows'] ?? 0;

    // Sorting Logic
    $orderby = " ORDER BY DeedNotary ASC, DeedNoInt ASC ";
    if (isset($_GET['order_by']) && isset($_GET['sort'])) {
        $order_by = preg_replace('/[^a-zA-Z0-9_,]/', '', $_GET['order_by']);
        $sort_dir = (strtolower($_GET['sort']) === 'desc') ? 'DESC' : 'ASC';
        $orderby  = " ORDER BY " . $order_by . " " . $sort_dir;
    }

    // Fetch Records with Pagination
    $sql = "SELECT * FROM Land_Reg_2nd_Copy " . $whereClause . " " . $orderby . " LIMIT :offset, :rowperpage";
    $stmtData = $pdo_landreg->prepare($sql);

    foreach ($params as $key => $val) {
        $stmtData->bindValue($key, $val);
    }
    $stmtData->bindValue(':offset', (int)$row, PDO::PARAM_INT);
    $stmtData->bindValue(':rowperpage', (int)$rowperpage, PDO::PARAM_INT);
    $stmtData->execute();

    $sno = $sno + 1; 
    $predeedtype = ''; 
    $pregsdiv    = '';
    $predeedno   = '';
    $predeednot  = '';

    // Prepared statements for loop logic
    $stmtDt = $pdo_notsl->prepare("SELECT Code, NatureE, NatureS, NatureT FROM deed_type WHERE Code = :code LIMIT 1");
    $stmtGs = $pdo_notsl->prepare("SELECT DistNameE, DistNameS, DistNameT, LGCNameE, LGCNameS, LGCNameT FROM GS_Div WHERE GSCode = :gscode LIMIT 1");

    while ($fetch = $stmtData->fetch(PDO::FETCH_ASSOC)) {
        $payslipno = $fetch['PaySlip_SerialNo'] ?? '';
        $deednot   = $fetch['DeedNotary'] ?? '';
        $deedno    = $fetch['DeedNo'] ?? '';
        $deeddate  = $fetch['DeedDate'] ?? '';
        $deedtype  = $fetch['DeedType'] ?? '';
        $landvalue = $fetch['LandValue'] ?? 0;
        $sd        = $fetch['StampDuty'] ?? 0;
        $paidsd    = $fetch['PaidSD'] ?? 0;
        $paiddate  = $fetch['PaidDate'] ?? '';
        $gsdiv     = $fetch['GSCode'] ?? '';

        $paysd = ($sd < $paidsd) ? $sd : $paidsd;

        $dtna = '';
        if ($predeedtype !== $deedtype) {
            $stmtDt->execute([':code' => $deedtype]);
            $rowdt = $stmtDt->fetch(PDO::FETCH_ASSOC);
            if ($rowdt) {
                if ($lang === 'en') { $dtna = $rowdt['NatureE']; }
                elseif ($lang === 'ta') { $dtna = $rowdt['NatureT']; }
                else { $dtna = $rowdt['NatureS']; }
            }
            $predeedtype = $deedtype;
        }

        $distna = '';
        if (!empty($gsdiv) && $pregsdiv !== $gsdiv) {
            $stmtGs->execute([':gscode' => $gsdiv]);
            $rowgs = $stmtGs->fetch(PDO::FETCH_ASSOC);
            if ($rowgs) {
                if ($lang === 'en') { $distna = $rowgs['DistNameE']; $lgana = $rowgs['LGCNameE']; }
                elseif ($lang === 'ta') { $distna = $rowgs['DistNameT']; $lgana = $rowgs['LGCNameT']; }
                else { $distna = $rowgs['DistNameS']; $lgana = $rowgs['LGCNameS']; }
            }
            $pregsdiv = $gsdiv;
        }

        $landvalue1 = number_format((float)$landvalue, 2, ".", ",");
        $sd1        = number_format((float)$sd, 2, ".", ",");
        $paysd1     = number_format((float)$paysd, 2, ".", ",");

        $cumbal  += $paysd;
        $cumbal1  = number_format((float)$cumbal, 2, ".", ",");

        if ($predeedno === $deedno && $predeednot === $deednot) {
            echo "<tr>";
            echo "<td align='center'></td>"; 
            echo "<td align='left'></td>";
            echo "<td align='right'></td>";
            echo "<td align='left'></td>";
            echo "<td align='left'></td>"; 
            echo "<td align='right'>" . htmlspecialchars($paysd1, ENT_QUOTES, 'UTF-8') . "</td>"; 
            echo "<td align='left'>" . htmlspecialchars($payslipno, ENT_QUOTES, 'UTF-8') . " <br/> " . htmlspecialchars($paiddate, ENT_QUOTES, 'UTF-8') . "</td>"; 
            echo "<td align='right'>" . htmlspecialchars($landvalue1, ENT_QUOTES, 'UTF-8') . " <br/> " . htmlspecialchars($sd1, ENT_QUOTES, 'UTF-8') . "</td>"; 
            echo "<td align='right'>" . htmlspecialchars($cumbal1, ENT_QUOTES, 'UTF-8') . "</td>";
            echo "</tr>";
        } else {
            echo "<tr>";
            echo "<td align='center'>" . htmlspecialchars((string)$sno, ENT_QUOTES, 'UTF-8') . "</td>"; 
            echo "<td align='left'>" . htmlspecialchars($deednot, ENT_QUOTES, 'UTF-8') . "</td>";
            echo "<td align='right'>" . htmlspecialchars($deedno, ENT_QUOTES, 'UTF-8') . "</td>";
            echo "<td align='left'>" . htmlspecialchars($deeddate, ENT_QUOTES, 'UTF-8') . "</td>";
            echo "<td align='left'>" . htmlspecialchars($dtna, ENT_QUOTES, 'UTF-8') . "</td>"; 
            echo "<td align='right'>" . htmlspecialchars($paysd1, ENT_QUOTES, 'UTF-8') . "</td>"; 
            echo "<td align='left'>" . htmlspecialchars($payslipno, ENT_QUOTES, 'UTF-8') . " <br/> " . htmlspecialchars($paiddate, ENT_QUOTES, 'UTF-8') . "</td>"; 
            echo "<td align='right'>" . htmlspecialchars($landvalue1, ENT_QUOTES, 'UTF-8') . " <br/> " . htmlspecialchars($sd1, ENT_QUOTES, 'UTF-8') . "</td>"; 
            echo "<td align='right'>" . htmlspecialchars($cumbal1, ENT_QUOTES, 'UTF-8') . "</td>";
            echo "</tr>";

            $sno++;
            $predeedno  = $deedno; 
            $predeednot = $deednot;
        }

        $pageno = ceil(($sno - 1) / $rowperpage);
    }
    echo "</table>";

    echo "<table width='100%' border='0'>";
    echo "<tr>";
    echo "  <td style='text-align: left' height='12px'><span class=\"style1B\">Print Date and Time :- " . htmlspecialchars($nowday . " (" . $nowtime . ")", ENT_QUOTES, 'UTF-8') . " Print by :- " . htmlspecialchars($offuser, ENT_QUOTES, 'UTF-8') . "</span></td>";
    echo "  <td style='text-align: right'><span class=\"style1B\">" . htmlspecialchars($LineP[32] ?? '', ENT_QUOTES, 'UTF-8') . " :- ................ </span></td>";
    echo "</tr>";
    echo "</table>";
?>
    </div>     

    <form method="post" action="">
        <div id="div_pagination">
            <input type="hidden" name="row" value="<?php echo htmlspecialchars((string)$row, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="pageno" value="<?php echo htmlspecialchars((string)$pageno, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="allcount" value="<?php echo htmlspecialchars((string)$allcount, ENT_QUOTES, 'UTF-8'); ?>">
			<?php
				$_SESSION['LGA_Shaduled_SNO'] = $sno-1; 
				$_SESSION['LGA_Shaduled_CumBal'] = $cumbal; 			
			?>

            <?php if (($row + $rowperpage) < $allcount): ?>
                <input type="submit" class="button" name="but_next" value="Next">
            <?php endif; ?>

            <input type="submit" class="button" onclick="printDiv('printableArea')" name="but_cnext" value="Print">
        </div>
    </form>
</div>

</body>
</html>