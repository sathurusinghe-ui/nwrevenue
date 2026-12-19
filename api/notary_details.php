<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set("Asia/Colombo");

file_put_contents(__DIR__ . '/debug_log.txt', date("Y-m-d H:i:s") . " - Request Received: " . print_r($_REQUEST, true) . "\n", FILE_APPEND);

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php"; 

header('Content-Type: application/json');

$token = trim($_REQUEST['token'] ?? '');

if (empty($token)) {
    http_response_code(400); // Bad Request
    echo json_encode([
        'status' => 'error',
        'message' => 'Token not provided.'
    ]);
    exit();
}

try {
    $sql = "SELECT * 
            FROM Notary_Details 
            WHERE NotaryCode = :token 
            LIMIT 1";

    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute([':token' => $token]);
    $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tokenData) {
        http_response_code(444); 
        echo json_encode([
            'status' => 'invalid',
            'message' => 'Invalid token.'
        ]);
        exit();
    }

    http_response_code(200);
    echo json_encode([
        'status'         => 'success',
        'message'        => 'Token is active and valid',
        'notary_code'    => $tokenData['NotaryCode'] ?? '',         
        'notary_pc'      => $tokenData['PC'] ?? '',       
        'notary_regnoe'  => $tokenData['NotaryRegNoE'] ?? '',
        'notary_regnos'  => $tokenData['NotaryRegNoS'] ?? '', 
        'notary_regnot'  => $tokenData['NotaryRegNoT'] ?? '',       
        'notary_nic'     => $tokenData['NICNo'] ?? '',    
        'notary_name'    => $tokenData['NotaryName'] ?? '',
        'notary_title'    => $tokenData['Title'] ?? '',
        'notary_fullnamee'    => $tokenData['NotaryFullNameE'] ?? '',
        'notary_fullnames'    => $tokenData['NotaryFullNameS'] ?? '',
        'notary_fullnamet'    => $tokenData['NotaryFullNameT'] ?? '',
        'notary_namee'    => $tokenData['NotaryNameE'] ?? '',
        'notary_names'    => $tokenData['NotaryNameS'] ?? '',
        'notary_namet'    => $tokenData['NotaryNameT'] ?? '',
        'notary_add1e'    => $tokenData['NotaryAdd1E'] ?? '',
        'notary_add1s'    => $tokenData['NotaryAdd1S'] ?? '',
        'notary_add1t'    => $tokenData['NotaryAdd1T'] ?? '',
        'notary_add2e'    => $tokenData['NotaryAdd2E'] ?? '',
        'notary_add2s'    => $tokenData['NotaryAdd2S'] ?? '',
        'notary_add2t'    => $tokenData['NotaryAdd2T'] ?? '',
        'notary_add3e'    => $tokenData['NotaryAdd3E'] ?? '',
        'notary_add3s'    => $tokenData['NotaryAdd3S'] ?? '',
        'notary_add3t'    => $tokenData['NotaryAdd3T'] ?? '',
        'notary_telno'    => $tokenData['TelNo'] ?? '',
        'notary_faxno'    => $tokenData['FaxNo'] ?? '',
        'notary_mobno'    => $tokenData['MobNo'] ?? '',
        'notary_emailadd'    => $tokenData['EmailAdd'] ?? '',
        'notary_landreg'    => $tokenData['LandReg'] ?? '',
        'notary_username'    => $tokenData['UserName'] ?? '',
        'notary_per'    => $tokenData['Per'] ?? ''
    ]);

} catch (PDOException $e) {
    error_log("Token Verification Error: " . $e->getMessage());
    
    http_response_code(500); // Internal Server Error
    echo json_encode([
        'status' => 'error',
        'message' => 'A system error has occurred.'
    ]);
}
?>