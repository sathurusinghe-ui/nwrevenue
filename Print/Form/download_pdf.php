<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';

$payslip = isset($_GET['payslip']) ? trim($_GET['payslip']) : '';

if (!empty($payslip)) {
    // ෆෝල්ඩරයේ මාර්ගය සකස් කිරීම (உදා: History/2026/6001/SerialNo.pdf)
    //$year = date('Y'); // හෝ අදාළ වසර ලබා ගන්න
	
	$filenoyear = substr($payslip,4,2);
	$payslipprepixA = substr($payslip,0,4);
    $file_path = ROOT_PATH_NOT . "History/PaySlip/20" . $filenoyear . "/".$payslipprepixA."/" . $payslip . "/BankCertificate_".$payslip.".pdf";

    if (file_exists($file_path)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($file_path));
        flush();
        readfile($file_path);
        exit;
    } else {
        http_response_code(404);
        echo "සමාවන්න, අදාළ PDF ගොනුව හමුවුණේ නැත.";
    }
} else {
    http_response_code(400);
    echo "වැරදි ඉල්ලීමකි.";
}
?>