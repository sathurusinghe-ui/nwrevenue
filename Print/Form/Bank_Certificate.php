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

$offuser = $_SESSION['offuse_sd'] ?? '';
if (empty($offuser)) { 
    header("Location: ".$provwebhttp); 
    exit();
}

$offper = $_SESSION['offper_sd'] ?? '';

$offlang    = $_SESSION['offlang_sd'] ?? 'si';
$ipadd      = $_SESSION['ipadd'] ?? $_SERVER['REMOTE_ADDR'];
$clientna   = $_SESSION['clientna'] ?? '';
$conna      = $_SESSION['conna'] ?? '';
$cityna     = $_SESSION['cityna'] ?? '';
$payslipprepix = $payslipprepix ?? '';

date_default_timezone_set("Asia/Colombo");
$nowday      = date("Y-m-d");
$nowtime     = date("H:i:s");
$PaySlipYear = intval(date("Y"));

// Web History & Database Log
$writehistory = $_SESSION['writehistory'] ?? '0';

if ($writehistory === '0' || $writehistory === '' ) {
    $target_dir = ROOT_PATH_NOT . "History/Web/" . $PaySlipYear . "/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "Online_SD_Bank_Certificate.txt";
    $txt = PHP_EOL . "Log to Online Print SD Bank_Certificate : " . $offuser . " " . $offlang . 
           " by : - IP: " . $ipadd . " - CN - " . $clientna . 
           " - Con - " . $conna . "-" . $cityna . 
           " - DT: " . $nowday . " - " . $nowtime;
            
    @file_put_contents($file_path, $txt, FILE_APPEND);
    
    $_SESSION['writehistory'] = intval($writehistory) + 1;
    $_SESSION['weblang']      = $offlang;
    
    $formlang = "Online_Print_SD_Bank_Certificate-".$offlang;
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
        
        if ($offlang === 'si') {
            $LineP[] = $row["WordS"];
        } elseif ($offlang === 'ta') {
            $LineP[] = $row["WordT"];
        } else {
            $LineP[] = $row["WordE"];
        }
    }
} else {
    echo "0 results - Bank Certificate";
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

        /* FIX: Bootstrap override for Top Navigation & Dropdown */
        .topnav .dropdown {
            position: relative;
            float: left;
        }
        .topnav .dropdown:hover .dropdown-content_mega,
        .topnav .dropdown:hover .dropdown-content {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
        .dropdown-content_mega, .dropdown-content {
            display: none;
            position: absolute;
            z-index: 9999 !important;
        }
    </style>
</head>
<body>
<?php
$forms = $provwebhttp.'Print/Bank_Certificate.php';
    
if ($offlang == 'si') {
    include ROOT_PATH_NOT . "Login/header.php";
    include ROOT_PATH_NOT . "Login/menuEn.php";
} else if ($offlang == 'ta') {
    include ROOT_PATH_NOT . "Login/header.php";
    include ROOT_PATH_NOT . "Login/menuEn.php";
} else {
    include ROOT_PATH_NOT . "Login/header.php";
    include ROOT_PATH_NOT . "Login/menuEn.php";
}
?>

<div class="container" style="width:700px; margin-top:20px;"> 
    <h3 align="center"><?php echo htmlspecialchars($LineP[2] ?? ''); ?></h3> 
    <br /> 
    <div class="table-responsive">
        <div id="Default_table">
            <table class="table table-borderless">
                <tr>
                    <td width="20%"><?php echo htmlspecialchars($LineS[193] ?? ''); ?></td> 
                    <td width="80%">
                        <input type="text" 
                               name="opno1" 
                               id="opno1" 
                               list="payslip_list" 
                               class="form-control" 
                               style="font-size: 18px; width: 95%;" 
                               onchange="DisplayLastPaySlip(this.value)" 
                               placeholder="-- Select or Type Serial No --" 
                               autocomplete="off">

                        <datalist id="payslip_list">
                        <?php
                        for ($x = (int)$PaySlipYear; $x >= 2026; $x--) {
							$tableName = "Pay_Slip_" . $x;

							$whereClause = "";
							$params = [];

							if (in_array($offper, ['DeptSup', 'DeptAdm', 'DeptOff'], true)) {
								$whereClause = "(PaySlipSType = :prefix OR PaySlipSType = :prefixop)";
								
								$params[':prefix'] = trim($payslipprepix ?? '');
								$params[':prefixop'] = trim($payslipprepixop ?? '');

							} elseif ($offper === 'LAW') {
								$whereClause = "AddLoger = :username";
								$params[':username'] = $offuser ?? '';
							} else {
								continue; 
							}

							$sql = "SELECT PaySlip_SerialNo 
									FROM {$tableName} 
									WHERE {$whereClause}
									  AND DeedNo IS NOT NULL AND TRIM(DeedNo) != '' 
									  AND DeedDate IS NOT NULL AND DeedDate > '1991-01-01' 
									  AND StampDuty IS NOT NULL AND StampDuty > 0 
									  AND StampDutyLetter IS NOT NULL AND TRIM(StampDutyLetter) != '' 
									ORDER BY ID DESC";

							try {
								$stmt = $pdo_notsl->prepare($sql);
								$stmt->execute($params);

								while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
									$serial = $row['PaySlip_SerialNo'] ?? '';
									if (strlen($serial) === 16) {
										echo "<option value='" . htmlspecialchars($serial, ENT_QUOTES, 'UTF-8') . "'></option>";
									}
								}
							} catch (PDOException $e) {
								continue;
							}
						}
                        ?>
                        </datalist>
                    </td>
					
                </tr>
                <tr> 
                    <td>
                        <button type="button" id="view5" class="btn btn-warning btn-xs view_data5">Print Pay-in-Slip</button>
                    </td>
                </tr>
            </table>
        </div>
    </div> 
</div>

<!-- Modal -->

		
<div id="dataModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="margin-top: 150px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <button id="btnPdf" type="button" class="btn btn-primary">Download PDF</button>
                <button id="btnPrint" type="button" class="btn btn-primary">Print</button>
                <h4 class="modal-title"><?php echo htmlspecialchars($LineP[155] ?? 'View Details'); ?></h4>
            </div>
            <div id="printThis"> 
                <div class="modal-body" id="employee_detail"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-default" data-dismiss="modal">Close</button>
                <button id="btnPrintBottom" type="button" class="btn btn-primary">Print</button>
            </div>
        </div>
    </div>
</div>

<script> 
$(document).ready(function(){

    $(document).on('click', '.view_data5', function(e){
        e.preventDefault(); 

        var opno1 = $('#opno1').val();

        if(!opno1) {
            alert("කරුණාකර Pay Slip Serial එක තෝරන්න.");
            return;
        }

        $.ajax({
            url: "Bank_Certificate_Create_For_Print.php", 
            method: "POST",
            data: { opno1: opno1 },
            success: function(data){
                $('#employee_detail').html(data);

                if (typeof $.fn.modal !== 'undefined') {
                    $('#dataModal').modal('show');
                } else {
                    alert("Error: Bootstrap JavaScript එක Load වී නොමැත!");
                }
            },
            error: function(xhr, status, error) {
                if (xhr.status === 404) {
                    alert("Error 404: File එක සොයා ගැනීමට නැත.");
                } else if (xhr.status === 500) {
                    alert("Error 500: PHP Error එකක් ඇත.");
                } else {
                    alert("AJAX Error: " + error);
                }
            }
        });
    });
    
    $(document).on('click', '#btnPrint', function(){
        var printContent = document.getElementById('employee_detail');
        if (printContent) {
            printElement(printContent);
        }
    });

    $(document).on('click', '#btnPrintBottom', function(){
        var printContent = document.getElementById('employee_detail');
        if (printContent) {
            printElement(printContent);
        }
    });
	
	$(document).on('click', '#btnPdf', function(e){
		e.preventDefault();
		
		var payslipNo = $('#opno1').val();

		if(!payslipNo) {
			alert("කරුණාකර පළමුව Pay Slip Serial එකක් තෝරන්න.");
			return;
		}

		window.location.href = "download_pdf.php?payslip=" + encodeURIComponent(payslipNo);
	});
	
	
	
	
});

function printElement(elem) {
    var mywindow = window.open('', 'PRINT', 'height=600,width=790');

    mywindow.document.write('<html><head><title>' + document.title  + '</title>');
    mywindow.document.write('<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.6/css/bootstrap.min.css" />');
    
    mywindow.document.write('<style>');
    mywindow.document.write('@page { size: auto; margin: 0; }');
    mywindow.document.write('html, body { height: 100%; margin: 0 !important; padding: 10px !important; overflow: hidden !important; }');
    mywindow.document.write('.no-print { display: none !important; }');
    mywindow.document.write('* { page-break-after: avoid !important; page-break-before: avoid !important; }');
    mywindow.document.write('</style>');

    mywindow.document.write('</head><body>');
    mywindow.document.write(elem.innerHTML);
    mywindow.document.write('</body></html>');

    mywindow.document.close();
    mywindow.focus();

    setTimeout(function () {
        mywindow.print();
        mywindow.close();
    }, 1000);

    return true;
}


</script>

</body> 
</html>