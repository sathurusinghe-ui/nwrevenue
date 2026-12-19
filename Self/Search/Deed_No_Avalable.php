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

// Auto Log Off
$inactivity_time = ($logofftime ?? 15) * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: ' . ($provwebhttp ?? '/'));
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
}

$deedno = isset($_GET["deedno"]) ? test_input($_GET["deedno"]) : '';
$notary = isset($_GET["notary"]) ? test_input($_GET["notary"]) : '';

if (empty($deedno) || (int)$deedno < 1) { 
    exit; 
}

$notuser = $_SESSION['offuse_sd'] ?? '';
if (empty($notuser)) { 
    header("Location: /index.php"); 
    exit; 
}

$lang = $_SESSION['offlang_sd'] ?? 'en';
if (!empty($_GET['lang'])) {
    $lang = test_input($_GET['lang']);
}

// Language/Page Setup Data
$titlehead = "Setting - Notary - Bank Certificate";

$LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 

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

// Search Notary Details (Prepared Statement)
$sqlNotU = "SELECT NotaryName, NotaryNameE, NotaryNameS, NotaryNameT 
            FROM Notary_Details 
            WHERE NotaryCode = :notary 
               OR NotaryName LIKE :notary_like 
               OR NotaryNameE = :notary 
               OR NotaryNameS = :notary 
               OR NotaryNameT = :notary 
            LIMIT 1"; 

$stmtNotU = $pdo_notsl->prepare($sqlNotU);
$stmtNotU->execute([
    ':notary'      => $notary,
    ':notary_like' => '%' . $notary . '%'
]);
$rowNotU = $stmtNotU->fetch(PDO::FETCH_ASSOC);
$notname = $rowNotU['NotaryName'] ?? '';

date_default_timezone_set("Asia/Colombo");
$PaySlipYear = (int)date("Y");
$nogtee = $nogtee ?? '';

echo "<table style='width: 100%;'>";

$chavl = '';            

// Search Pay Slip Tables
for ($x = 2026; $x <= $PaySlipYear; $x++) {
    $sqldeednot = "SELECT PaySlip_SerialNo, PaidDate, PaidSD 
                   FROM Pay_Slip_" . $x . " 
                   WHERE (DeedNotary = :notary OR NotaryCode = :notary) 
                     AND DeedNo = :deedno 
                     AND (FileNo = '' OR FileNo LIKE 'SDD/%' OR FileNo LIKE 'SDO/%') 
                   LIMIT 1";
    
    $stmtdeednot = $pdo_notsl->prepare($sqldeednot);
    $stmtdeednot->execute([
        ':notary' => $notary,
        ':deedno' => $deedno
    ]);

    if ($stmtdeednot->rowCount() > 0) {
        $rowdeednot = $stmtdeednot->fetch(PDO::FETCH_ASSOC);
        $payslipnodeednot = $rowdeednot["PaySlip_SerialNo"] ?? '';
        $paydatedeednot   = $rowdeednot["PaidDate"] ?? '';
        $paysddeednot     = $rowdeednot["PaidSD"] ?? 0;
        
        $chavl = 'AA';

        if (!empty($paydatedeednot) && $paydatedeednot !== '0000-00-00' && $paysddeednot > 0) {
            echo "<tr><td style='width: 100%;' title='" . htmlspecialchars(($LineP[17] ?? '') . " -> " . $titlehead . " - Line 17-21", ENT_QUOTES, 'UTF-8') . "'><label id='DeedAvalbaleL{$nogtee}'><span class='style3'>" . htmlspecialchars(($LineP[17] ?? '') . " {$notname} " . ($LineP[18] ?? '') . " {$deedno} " . ($LineP[19] ?? '') . " {$payslipnodeednot} " . ($LineP[20] ?? '') . " {$paydatedeednot} ({$paysddeednot}) " . ($LineP[21] ?? ''), ENT_QUOTES, 'UTF-8') . "</span></label></td></tr>";
        } else {
            echo "<tr><td style='width: 100%;' title='" . htmlspecialchars(($LineP[17] ?? '') . " -> " . $titlehead . " - Line 17-20", ENT_QUOTES, 'UTF-8') . "'><label id='DeedAvalbaleL{$nogtee}'><span class='style3'>" . htmlspecialchars(($LineP[17] ?? '') . " {$notname} " . ($LineP[18] ?? '') . " {$deedno} " . ($LineP[19] ?? '') . " {$payslipnodeednot} " . ($LineP[20] ?? ''), ENT_QUOTES, 'UTF-8') . "</span></label></td></tr>";
        }
        break;
    }
}

// Get Last Deed No if Not Found
if (empty($chavl)) {
    for ($x = $PaySlipYear; $x >= 2026; $x--) {
        $sqlLastDeedNo = "SELECT DeedNo, DeedDate 
                          FROM Pay_Slip_" . $x . " 
                          WHERE (DeedNotary = :notary OR NotaryCode = :notary) 
                          ORDER BY ID DESC 
                          LIMIT 1";
                          
        $stmtLastDeedNo = $pdo_notsl->prepare($sqlLastDeedNo);
        $stmtLastDeedNo->execute([':notary' => $notary]);

        if ($stmtLastDeedNo->rowCount() > 0) {
            $rowLastDeedNo = $stmtLastDeedNo->fetch(PDO::FETCH_ASSOC);
            $LastDeedNo   = (int)($rowLastDeedNo["DeedNo"] ?? 0);
            $LastDeedDate = $rowLastDeedNo["DeedDate"] ?? '';

            if ($LastDeedNo >= (int)$deedno) {
                echo "<tr><td style='width: 100%;'><label id='DeedAvalbaleL{$nogtee}'><span class='style3'>" . htmlspecialchars(($LineP[243] ?? '') . " {$LastDeedNo} " . ($LineP[244] ?? ''), ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars(($LineP[245] ?? ''), ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars(($LineP[246] ?? ''), ENT_QUOTES, 'UTF-8') . "<br/></span></label></td></tr>";
            }

            if ((int)$deedno < 500000) {
                $def_deed_no = (int)$deedno - $LastDeedNo;
                if ($def_deed_no > 25) {
                    echo "<tr><td style='width: 100%;'><label id='DeedAvalbaleL{$nogtee}'><span class='style3'>" . htmlspecialchars(($LineP[243] ?? '') . " {$LastDeedNo} " . ($LineP[244] ?? ''), ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars(($LineP[247] ?? '') . " {$def_deed_no} " . ($LineP[248] ?? ''), ENT_QUOTES, 'UTF-8') . "<br/>" . htmlspecialchars(($LineP[246] ?? ''), ENT_QUOTES, 'UTF-8') . "<br/></span></label></td></tr>";
                }
            }
            break;
        }
    }
}

echo "</table>";