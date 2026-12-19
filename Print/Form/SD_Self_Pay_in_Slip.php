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
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Auto Log Off
$logofftime = $logofftime ?? 30; // Default 30 mins if not set
$inactivity_time = $logofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

$notuser = $_SESSION['notuse_notsl'] ?? '';
if (empty($notuser)) { 
    header("Location: ".$provwebhttp); 
    exit();
}

$notper = $_SESSION['notper_notsl'] ?? '';
$mybankcertificateno = $_SESSION['mybankcertificateno'] ?? '';
if (strlen($mybankcertificateno) !== 16) { 
    header("Location: ".$provwebhttp); 
    exit(); 
}

$notlang    = $_SESSION['notlang'] ?? 'si';
$ipadd      = $_SESSION['ipadd'] ?? $_SERVER['REMOTE_ADDR'];
$clientna   = $_SESSION['clientna'] ?? '';
$conna      = $_SESSION['conna'] ?? '';
$cityna     = $_SESSION['cityna'] ?? '';
$payslipprepix = $payslipprepix ?? '';

$lang = $_GET['lang'] ?? ($_SESSION['weblang'] ?? 'si');
$_SESSION['lang'] = $lang;

date_default_timezone_set("Asia/Colombo");
$nowday      = date("Y-m-d");
$nowtime     = date("H:i:s");
$PaySlipYear = intval(date("Y"));

// Web History & Database Log
$writehistory = $_SESSION['writehistory'] ?? '0';
$weblang      = $_SESSION['weblang'] ?? '';

if ($writehistory === '0' || $writehistory === '' || $weblang !== $lang) {
    $target_dir = ROOT_PATH_NOT . "History/Web/" . $PaySlipYear . "/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "Online_SD_Pay_in_Slip.txt";
    $txt = PHP_EOL . "Log to Online Print SD Pay in Slip : " . $notuser . " " . $lang . 
           " by : - IP: " . $ipadd . " - CN - " . $clientna . 
           " - Con - " . $conna . "-" . $cityna . 
           " - DT: " . $nowday . " - " . $nowtime;
            
    @file_put_contents($file_path, $txt, FILE_APPEND);
    
    $_SESSION['writehistory'] = intval($writehistory) + 1;
    $_SESSION['weblang']      = $lang;
    
    $formlang = "Online_Print_SD_Pay_in_Slip-".$lang;
    $ipdate   = $ipadd . "-" . $nowday . "-" . $formlang;
    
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
            'logdate'    => $nowday,
            'logtime'    => $nowtime,
            'logpage'    => $formlang
        ]);
    } catch (PDOException $e) {
        error_log("Database Error: " . $e->getMessage());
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

// Get Last Bank Certificate No
$lastpayslip = '';
$sql_lastpayslip = "SELECT PaySlip_SerialNo 
                    FROM Pay_Slip_" . $PaySlipYear . " 
                    WHERE (PaySlipSType = :prefix OR PaySlipSType = '3') 
                      AND AddLoger = :user 
                      AND DeedNo IS NOT NULL AND TRIM(DeedNo) != '' 
                      AND DeedDate IS NOT NULL AND DeedDate > '1991-01-01' 
                      AND StampDuty IS NOT NULL AND StampDuty > 0 
                      AND StampDutyLetter IS NOT NULL AND TRIM(StampDutyLetter) != '' 
                    ORDER BY ID DESC LIMIT 1";

try {
    $stmt_last = $pdo_notsl->prepare($sql_lastpayslip);
    $stmt_last->execute([
        ':prefix' => trim($payslipprepix), 
        ':user'   => $notuser
    ]);
    $lastpayslip = $stmt_last->fetchColumn() ?: '';
} catch (PDOException $e) {
    $lastpayslip = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($LineE[2] ?? 'Pay-in-Slip'); ?></title>

    <link rel="stylesheet" href="<?php echo $provwebhttp; ?>/CSS/first.css">
    <link rel="stylesheet" href="<?php echo $provwebhttp; ?>/CSS/select2.min.css">
    <link rel="stylesheet" href="<?php echo $provwebhttp; ?>/CSS/chosen.min.css">
    <link rel="stylesheet" href="<?php echo $provwebhttp; ?>/CSS/Index_CSS.css">
    <link rel="stylesheet" href="<?php echo $provwebhttp; ?>/CSS/font-awesome.min.css">
    <link rel="stylesheet" href="<?php echo $provwebhttp; ?>/CSS/bootstrap.min.css" /> 

    <script src="<?php echo $provwebhttp; ?>/CSS/jquery.min.js"></script>
    <script src="<?php echo $provwebhttp; ?>/CSS/bootstrap.min.js"></script>
    <script src="<?php echo $provwebhttp; ?>/CSS/chosen.jquery.min.js"></script>
    <script src="<?php echo $provwebhttp; ?>/CSS/select2.min.js"></script>

    <style>
        @media screen { #printSection { display: none; } }
        @media print {
            body * { visibility: hidden; }
            #printSection, #printSection * { visibility: visible; }
            #printSection { position: absolute; left: 0; top: 0; }
            .hidden-print { display: none !important; }
        }
        .copy-icon { cursor: pointer; font-size: 20px; color: #333; margin-left: 5px; }
        .copy-icon:hover { color: #007bff; }
    </style>
</head>
<body>

<div class="container" style="width:700px; margin-top:20px;"> 
    <h3 align="center"><?php echo htmlspecialchars($LineP[2] ?? ''); ?></h3> 
    <br /> 
    <div class="table-responsive">
        <div id="Default_table">
            <table class="table table-borderless">
                <tr>
                    <td width="20%"><?php echo htmlspecialchars($LineS[193] ?? ''); ?></td> 
                    <td width="80%">
                        <select name="opno1" id="opno1" style="font-size: 18px; width: 95%" onchange="DisplayLastPaySlip(this.value)">
                        <?php
                        for ($x = $PaySlipYear; $x >= 2023; $x--) {
                            $tableName = "Pay_Slip_" . $x;
                            
                            if ($notper === 'ALL' || $notper === 'Dept') {
                                $sql = "SELECT PaySlip_SerialNo FROM $tableName 
                                        WHERE (PaySlipSType = :prefix OR PaySlipSType = '3') 
                                          AND DeedNo IS NOT NULL AND TRIM(DeedNo) != '' 
                                          AND DeedDate IS NOT NULL AND DeedDate > '1991-01-01' 
                                          AND StampDuty IS NOT NULL AND StampDuty > 0 
                                          AND StampDutyLetter IS NOT NULL AND TRIM(StampDutyLetter) != '' 
                                        ORDER BY ID DESC";
                                $params = [':prefix' => trim($payslipprepix)];
                            } else {
                                $sql = "SELECT PaySlip_SerialNo FROM $tableName 
                                        WHERE (PaySlipSType = :prefix OR PaySlipSType = '3') 
                                          AND AddLoger = :user 
                                          AND DeedNo IS NOT NULL AND TRIM(DeedNo) != '' 
                                          AND DeedDate IS NOT NULL AND DeedDate > '1991-01-01' 
                                          AND StampDuty IS NOT NULL AND StampDuty > 0 
                                          AND StampDutyLetter IS NOT NULL AND TRIM(StampDutyLetter) != '' 
                                        ORDER BY ID DESC";
                                $params = [':prefix' => trim($payslipprepix), ':user' => $notuser];
                            }
                            
                            try {
                                $stmt = $pdo_notsl->prepare($sql);
                                $stmt->execute($params);
                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    $serial = $row['PaySlip_SerialNo'];
                                    if (strlen($serial) === 16) {
                                        echo "<option value='" . htmlspecialchars($serial) . "' style='background-color:#0e7a0a; color:#fff;'>" . htmlspecialchars($serial) . "</option>";
                                    }
                                }
                            } catch (PDOException $e) {
                                continue;
                            }
                        }
                        ?>
                        </select>
                    </td>
                </tr>
                <tr> 
                    <td>
                        <button type="button" id="view5" class="btn btn-warning btn-xs view_data5">Print Pay-in-Slip</button>
                    </td>
                </tr>
            </table>

            <?php  
            $bocaccno = str_replace(["-", " "], "", $LineS[122] ?? '');
            $pbaccno  = str_replace(["-", " "], "", $LineS[125] ?? '');
            ?>
            <table class="table table-borderless">
                <tr><td colspan="4" style="font-size: 22px; font-weight:bold;">Online Banking</td></tr>
                <tr>
                    <td width="30%">Beneficiary Bank Name</td>
                    <td width="2%">:-</td>
                    <td width="34%"><a target="_blank" href="https://online.boc.lk/T001/channel.jsp">BOC</a></td>
                    <td width="34%"><a target="_blank" href="https://www.digital.peoplesbank.lk/sde.ib.web">Peoples Bank</a></td>
                </tr>
                <tr>
                    <td>Beneficiary Account Branch</td>
                    <td>:-</td>
                    <td>
                        Galle Bazzar 
                        <i class="fa fa-copy copy-icon" onclick="copyToClipboard('Galle Bazzar')"></i>
                    </td>
                    <td>
                        Galle Fort 
                        <i class="fa fa-copy copy-icon" onclick="copyToClipboard('Galle Fort')"></i>
                    </td>
                </tr>
                <tr>
                    <td>Beneficiary Account Number</td>
                    <td>:-</td>
                    <td>
                        <?php echo htmlspecialchars($bocaccno); ?>
                        <i class="fa fa-copy copy-icon" onclick="copyToClipboard('<?php echo $bocaccno; ?>')"></i>
                    </td>
                    <td>
                        <?php echo htmlspecialchars($pbaccno); ?>
                        <i class="fa fa-copy copy-icon" onclick="copyToClipboard('<?php echo $pbaccno; ?>')"></i>
                    </td>
                </tr>
                <tr>
                    <td>Beneficiary Account Name</td>
                    <td>:-</td>
                    <td colspan="2">
                        Stamp Duty Account Of The Provincial Revenue Commissioner 
                        <i class="fa fa-copy copy-icon" onclick="copyToClipboard('Stamp Duty Account Of The Provincial Revenue Commissioner')"></i>
                    </td>
                </tr>
                <tr>
                    <td>Transfer Description</td>
                    <td>:-</td>
                    <td colspan="2">
                        <div id="LastPaySlipDiv">
                            <span id="lblLastPaySlip"><?php echo htmlspecialchars($lastpayslip); ?></span>
                            <i class="fa fa-copy copy-icon" onclick="copyToClipboard($('#lblLastPaySlip').text())"></i>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>Beneficiary Email Address</td>
                    <td>:-</td>
                    <td colspan="2">
                        prdcom@gmail.com 
                        <i class="fa fa-copy copy-icon" onclick="copyToClipboard('prdcom@gmail.com')"></i>
                    </td>
                </tr>
                <tr>
                    <td>Beneficiary Mobile Number</td>
                    <td>:-</td>
                    <td colspan="2">
                        +94705534194 
                        <i class="fa fa-copy copy-icon" onclick="copyToClipboard('+94705534194')"></i>
                    </td>
                </tr>
            </table>
        </div>
    </div> 
</div>

<!-- Modal -->
<div id="dataModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><?php echo htmlspecialchars($LineP[155] ?? 'View Details'); ?></h4>
            </div>
            <div id="printThis"> 
                <div class="modal-body" id="employee_detail"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-default" data-dismiss="modal">Close</button>
                <button id="btnPrint" type="button" class="btn btn-primary">Print</button>
            </div>
        </div>
    </div>
</div>

<script> 
$(document).ready(function(){

    $(document).on('click', '.view_data5', function(e){
        e.preventDefault(); // Default form submit 

        var opno1 = $('#opno1').val();

        if(!opno1) {
            alert("කරුණාකර Pay Slip Serial එක තෝරන්න.");
            return;
        }

        console.log("Fetching data for Serial:", opno1);

        $.ajax({
            url: "Print_SD_Self_Pay_in_Slip.php", // File Name  Case-Sensitivity Check
            method: "POST",
            data: { opno1: opno1 },
            success: function(data){
                console.log("AJAX Success. Data received.");
                
                // Response 
                $('#employee_detail').html(data);

                // Modal Open 
                if (typeof $.fn.modal !== 'undefined') {
                    $('#dataModal').modal('show');
                } else {
                    alert("Error: Bootstrap JavaScript (bootstrap.min.js) එක හරියාකාරව Load වී නොමැත!");
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error Response:", xhr.responseText);
                
                if (xhr.status === 404) {
                    alert("Error 404: 'Print_SD_Self_Pay_in_Slip.php' File එක සොයා ගැනීමට නැත. File Name එක හෝ Path එක පරීක්ෂා කරන්න.");
                } else if (xhr.status === 500) {
                    alert("Error 500: Print_SD_Self_Pay_in_Slip.php File එක ඇතුළේ PHP Error එකක් ඇත. Server Error Log පරීක්ෂා කරන්න.");
                } else {
                    alert("AJAX Error: " + error + " (Status: " + xhr.status + ")");
                }
            }
        });
    });

});


function printElement(elem) {
    var domClone = elem.cloneNode(true);
    var $printSection = document.getElementById("printSection");

    if (!$printSection) {
        $printSection = document.createElement("div");
        $printSection.id = "printSection";
        document.body.appendChild($printSection);
    }

    $printSection.innerHTML = "";
    $printSection.appendChild(domClone);
    window.print();
}

// Centralized Copy Function
function copyToClipboard(text) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function() {
            // Optional copy notification
        });
    } else {
        let textArea = document.createElement("textarea");
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
    }
}

function DisplayLastPaySlip(str) {
    if (str.length > 11) {
        $.ajax({
            url: "/Self/Print/Search/LastPayslipNo.php",
            method: "GET",
            data: { lastpayslipno: str },
            success: function(response) {
                $('#LastPaySlipDiv').html(response);
            }
        });
    }
}
</script>

</body> 
</html>