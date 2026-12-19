<?php
ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_department.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

function sanitizeDate($date) {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return null;
    }
    return $date;
}

// --- 0. Last Processed ID සහ Copy Date කියවීම ---
$file_path = __DIR__ . '/last_payment_id.txt';
$file_path_copy = __DIR__ . '/last_payment_copy_date.txt';

$preid = 0;
if (file_exists($file_path)) {
    $preid = (int)file_get_contents($file_path);
}
$id = $preid;
if ($id < 1) { $id = 1; }

$precopydate = '1970-01-01';
if (file_exists($file_path_copy)) {
    $temp_date = trim(file_get_contents($file_path_copy));
    if (!empty($temp_date) && $temp_date != '0000-00-00') {
        $precopydate = $temp_date;
    }
}

$data = array(
    'id'       => $id,
    'copydate' => $precopydate
);

// Payment API URL එක මෙතැනට යොදන්න
$url = "https://revenuesp.com/API/listen_payment.php"; 

// --- 1. cURL Request එක යැවීම ---
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$new_logs_processed = false;

if (curl_errno($ch)) {
    echo 'cURL Error: ' . curl_error($ch) . "<br>";
} else {
    $result = json_decode($response, true);

    if (isset($result['status']) && $result['status'] === 'success' && !empty($result['data'])) {
        $res = $result['data'];
		/*echo "<pre>";
    print_r($res);
    echo "</pre>"; exit;*/

        $fetched_id   = $res['id'] ?? $id;
        $pay_slip_no = $res['payslipno'] ?? '';
        $copydate     = $res['copydate'] ?? $precopydate;

        // --- 2. Data Mapping Array ---
        $params = [
            ':id'                 => $fetched_id,
            ':payslipserialno'    => $res['payslipserialno'] ?? null,
            ':bankdate'           => sanitizeDate($res['bankdate'] ?? null),
            ':bankslipno'         => $res['bankslipno'] ?? null,
            ':bankslipserial'     => $res['bankslipserial'] ?? null,
            ':payslipno'          => $pay_slip_no,
            ':payslipnodist'      => $res['payslipnodist'] ?? null,
            ':payslipnoyear'      => $res['payslipnoyear'] ?? null,
            ':payslipnoserial'    => $res['payslipnoserial'] ?? null,
            ':bank'               => $res['bank'] ?? null,
            ':branch'             => $res['branch'] ?? null,
            ':deedno'             => $res['deedno'] ?? null,
            ':deeddate'           => sanitizeDate($res['deeddate'] ?? null),
            ':notary'             => $res['notary'] ?? null,
            ':fileno'             => $res['fileno'] ?? null,
            ':filenodist'         => $res['filenodist'] ?? null,
            ':filenoyear'         => $res['filenoyear'] ?? null,
            ':filenoserial'       => $res['filenoserial'] ?? null,
            ':chargeno'           => $res['chargeno'] ?? null,
            ':chargenodist'       => $res['chargenodist'] ?? null,
            ':chargenoyear'       => $res['chargenoyear'] ?? null,
            ':chargenoserial'     => $res['chargenoserial'] ?? null,
            ':landregno'          => $res['landregno'] ?? null,
            ':saamount'           => $res['saamount'] ?? 0.00,
            ':defamttax'          => $res['defamttax'] ?? 0.00,
            ':defamtpen'          => $res['defamtpen'] ?? 0.00,
            ':defamount'          => $res['defamount'] ?? 0.00,
            ':debitbalance'       => $res['debitbalance'] ?? 0.00,
            ':debrefno'           => $res['debrefno'] ?? null,
            ':balance'            => $res['balance'] ?? 0.00,
            ':sdopenionno'        => $res['sdopenionno'] ?? null,
            ':sdopeniondist'      => $res['sdopeniondist'] ?? null,
            ':sdopenionyear'      => $res['sdopenionyear'] ?? null,
            ':sdopenionserial'    => $res['sdopenionserial'] ?? null,
            ':gtorname'           => $res['gtorname'] ?? null,
            ':gtoradd1'           => $res['gtoradd1'] ?? null,
            ':gtoradd2'           => $res['gtoradd2'] ?? null,
            ':gtoradd3'           => $res['gtoradd3'] ?? null,
            ':gteename'           => $res['gteename'] ?? null,
            ':gteeadd1'           => $res['gteeadd1'] ?? null,
            ':gteeadd2'           => $res['gteeadd2'] ?? null,
            ':gteeadd3'           => $res['gteeadd3'] ?? null,
            ':deedtype'           => $res['deedtype'] ?? null,
            ':deedvalue'          => $res['deedvalue'] ?? 0.00,
            ':fixed'              => $res['fixed'] ?? null,
            ':slipaddloger'       => $res['slipaddloger'] ?? null,
            ':slipadddate'        => sanitizeDate($res['slipadddate'] ?? null),
            ':slipaddtime'        => sanitizeDate($res['slipaddtime'] ?? null),
            ':slipeditloger'      => $res['slipeditloger'] ?? null,
            ':slipeditdate'       => sanitizeDate($res['slipeditdate'] ?? null),
            ':slipedittime'       => sanitizeDate($res['slipedittime'] ?? null),
            ':slipcheckloger'     => $res['slipcheckloger'] ?? null,
            ':slipcheckdate'      => sanitizeDate($res['slipcheckdate'] ?? null),
            ':slipchecktime'      => sanitizeDate($res['slipchecktime'] ?? null),
            ':lgc'                => $res['lgc'] ?? null,
            ':landreg'            => $res['landreg'] ?? null,
            ':myrefno'            => $res['myrefno'] ?? null,
            ':myletterdate'       => sanitizeDate($res['myletterdate'] ?? null),
            ':csrefno'            => $res['csrefno'] ?? null,
            ':csletterdate'       => sanitizeDate($res['csletterdate'] ?? null),
            ':lgctimeperiod'      => $res['lgctimeperiod'] ?? null,
            ':lgcdeedno'          => $res['lgcdeedno'] ?? null,
            ':lgcdeeddate'        => sanitizeDate($res['lgcdeeddate'] ?? null),
            ':lgcnotary'          => $res['lgcnotary'] ?? null,
            ':lgcdeedtype'        => $res['lgcdeedtype'] ?? null,
            ':lgcdeedvalue'       => $res['lgcdeedvalue'] ?? 0.00,
            ':lgcdeedduty'        => $res['lgcdeedduty'] ?? 0.00,
            ':lgcbankslipno'      => $res['lgcbankslipno'] ?? null,
            ':remarks'            => $res['remarks'] ?? null,
            ':realisloger'        => $res['realisloger'] ?? null,
            ':realislogerdate'    => sanitizeDate($res['realislogerdate'] ?? null),
            ':realisetime'        => sanitizeDate($res['realisetime'] ?? null),
            ':realiseeditloger'   => $res['rRealiseeditloger'] ?? null,
            ':realiseeditdate'    => sanitizeDate($res['realiseeditdate'] ?? null),
            ':realiseedittime'    => sanitizeDate($res['realiseedittime'] ?? null),
            ':realizecheckloger'  => $res['realizecheckloger'] ?? null,
            ':realizecheckdate'   => sanitizeDate($res['realizecheckdate'] ?? null),
            ':realizechecktime'   => sanitizeDate($res['realizechecktime'] ?? null)
        ];

        // --- 3. Record Exists ද යන්න Check කිරීම (PaySlipNo Unique Key එක හරහා) ---
        $sqlCheck = "SELECT COUNT(*) FROM payment WHERE PaySlipNo = :psno";
        $stmtCheck = $pdo_department->prepare($sqlCheck);
        $stmtCheck->execute([':psno' => $pay_slip_no]);
        $exists = $stmtCheck->fetchColumn() > 0;

        if ($exists) {
            $sqlEdit = "UPDATE payment SET 
                ID = :id, PaySlipSerialNo = :payslipserialno, BankDate = :bankdate, BankSlipNo = :bankslipno, 
                BankSlipSerial = :bankslipserial, PaySlipNoDist = :payslipnodist, PaySlipNoYear = :payslipnoyear, 
                PaySlipNoSerial = :payslipnoserial, Bank = :bank, Branch = :branch, DeedNo = :deedno, DeedDate = :deeddate, 
                Notary = :notary, FileNo = :fileno, FileNoDist = :filenodist, FileNoYear = :filenoyear, FileNoSerial = :filenoserial, 
                ChargeNo = :chargeno, ChargeNoDist = :chargenodist, ChargeNoYear = :chargenoyear, ChargeNoSerial = :chargenoserial, 
                LandRegNo = :landregno, SAAmount = :saamount, DefAmtTax = :defamttax, DefAmtPen = :defamtpen, DefAmount = :defamount, 
                DebitBalance = :debitbalance, DebRefNo = :debrefno, Balance = :balance, SDOpenionNo = :sdopenionno, 
                SDOpenionDist = :sdopeniondist, SDOpenionYear = :sdopenionyear, SDOpenionSerial = :sdopenionserial, 
                GtorName = :gtorname, GtorAdd1 = :gtoradd1, GtorAdd2 = :gtoradd2, GtorAdd3 = :gtoradd3, 
                GteeName = :gteename, GteeAdd1 = :gteeadd1, GteeAdd2 = :gteeadd2, GteeAdd3 = :gteeadd3, 
                DeedType = :deedtype, DeedValue = :deedvalue, Fixed = :fixed, SlipAddLoger = :slipaddloger, 
                SlipAddDate = :slipadddate, SlipAddTime = :slipaddtime, SlipEditLoger = :slipeditloger, 
                SlipEditDate = :slipeditdate, SlipEditTime = :slipedittime, SlipCheckLoger = :slipcheckloger, 
                SlipCheckDate = :slipcheckdate, SlipCheckTime = :slipchecktime, LGC = :lgc, LandReg = :landreg, 
                MyRefNo = :myrefno, MyLetterDate = :myletterdate, CSRefNo = :csrefno, CSLetterDate = :csletterdate, 
                LGCTimePeriod = :lgctimeperiod, LGCDeedNo = :lgcdeedno, LGCDeedDate = :lgcdeeddate, LGCNotary = :lgcnotary, 
                LGCDeedType = :lgcdeedtype, LGCDeedValue = :lgcdeedvalue, LGCDeedDuty = :lgcdeedduty, 
                LGCBankSlipNo = :lgcbankslipno, Remarks = :remarks, RealisLoger = :realisloger, 
                RealisLogerDate = :realislogerdate, RealiseTime = :realisetime, RealiseEditLoger = :realiseeditloger, 
                RealiseEditDate = :realiseeditdate, RealiseEditTime = :realiseedittime, RealizeCheckLoger = :realizecheckloger, 
                RealizeCheckDate = :realizecheckdate, RealizeCheckTime = :realizechecktime
                WHERE PaySlipNo = :payslipno";
            
            $stmtPayment = $pdo_department->prepare($sqlEdit);
        } else {
            $sqlInsert = "INSERT INTO payment (
                ID, PaySlipSerialNo, BankDate, BankSlipNo, BankSlipSerial, PaySlipNo, PaySlipNoDist, PaySlipNoYear, PaySlipNoSerial,
                Bank, Branch, DeedNo, DeedDate, Notary, FileNo, FileNoDist, FileNoYear, FileNoSerial, ChargeNo, ChargeNoDist,
                ChargeNoYear, ChargeNoSerial, LandRegNo, SAAmount, DefAmtTax, DefAmtPen, DefAmount, DebitBalance, DebRefNo, Balance,
                SDOpenionNo, SDOpenionDist, SDOpenionYear, SDOpenionSerial, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, GteeName,
                GteeAdd1, GteeAdd2, GteeAdd3, DeedType, DeedValue, Fixed, SlipAddLoger, SlipAddDate, SlipAddTime, SlipEditLoger,
                SlipEditDate, SlipEditTime, SlipCheckLoger, SlipCheckDate, SlipCheckTime, LGC, LandReg, MyRefNo, MyLetterDate,
                CSRefNo, CSLetterDate, LGCTimePeriod, LGCDeedNo, LGCDeedDate, LGCNotary, LGCDeedType, LGCDeedValue, LGCDeedDuty,
                LGCBankSlipNo, Remarks, RealisLoger, RealisLogerDate, RealiseTime, RealiseEditLoger, RealiseEditDate,
                RealiseEditTime, RealizeCheckLoger, RealizeCheckDate, RealizeCheckTime
            ) VALUES (
                :id, :payslipserialno, :bankdate, :bankslipno, :bankslipserial, :payslipno, :payslipnodist, :payslipnoyear, :payslipnoserial,
                :bank, :branch, :deedno, :deeddate, :notary, :fileno, :filenodist, :filenoyear, :filenoserial, :chargeno, :chargenodist,
                :chargenoyear, :chargenoserial, :landregno, :saamount, :defamttax, :defamtpen, :defamount, :debitbalance, :debrefno, :balance,
                :sdopenionno, :sdopeniondist, :sdopenionyear, :sdopenionserial, :gtorname, :gtoradd1, :gtoradd2, :gtoradd3, :gteename,
                :gteeadd1, :gteeadd2, :gteeadd3, :deedtype, :deedvalue, :fixed, :slipaddloger, :slipadddate, :slipaddtime, :slipeditloger,
                :slipeditdate, :slipedittime, :slipcheckloger, :slipcheckdate, :slipchecktime, :lgc, :landreg, :myrefno, :myletterdate,
                :csrefno, :csletterdate, :lgctimeperiod, :lgcdeedno, :lgcdeeddate, :lgcnotary, :lgcdeedtype, :lgcdeedvalue, :lgcdeedduty,
                :lgcbankslipno, :remarks, :realisloger, :realislogerdate, :realisetime, :realiseeditloger, :realiseeditdate,
                :realiseedittime, :realizecheckloger, :realizecheckdate, :realizechecktime
            )";

            $stmtPayment = $pdo_department->prepare($sqlInsert);
        }

        // --- 4. Database Execution & Log Files Update ---
        if ($stmtPayment->execute($params)) {
            echo "Payment data processed successfully for PaySlipNo: {$pay_slip_no} (ID: {$fetched_id})<br>";
            file_put_contents($file_path, $fetched_id);
            file_put_contents($file_path_copy, $copydate);
            $new_logs_processed = true;
        }
    }
}
curl_close($ch);

if (!$new_logs_processed) {
    date_default_timezone_set("Asia/Colombo");
    echo "No new payment logs processed.<br>" . date("Y-m-d @ H:i:s");
}

date_default_timezone_set("Asia/Colombo");
$add_time = date("H:i:s");

// --- 5. Auto Refresh ---
if ($add_time >= "08:45:00" && $add_time <= "16:10:00") {
    echo '<meta http-equiv="refresh" content="10">'; 
} else {	
    echo '<meta http-equiv="refresh" content="1">'; 
}	

ob_end_flush();
?>