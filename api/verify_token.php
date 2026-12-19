<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set("Asia/Colombo");

file_put_contents(__DIR__ . '/debug_log.txt', date("Y-m-d H:i:s") . " - Request Received: " . print_r($_REQUEST, true) . "\n", FILE_APPEND);

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php"; 

header('Content-Type: application/json');

$token = $_REQUEST['token'] ?? '';

if (empty($token)) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Token not provided.'
    ]);
    exit();
}

try {
    date_default_timezone_set("Asia/Colombo");
    $current_time = date("Y-m-d H:i:s");

    $sql = "SELECT SessionToken, UserName, UserID, Permission, PermissionLevel, IPAddress, LogDate, LogTime, CreatedAt, Expires_At, Is_Used 
            FROM Shared_Sessions 
            WHERE SessionToken = :token 
            LIMIT 1";

    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute([':token' => $token]);
    $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$tokenData) {
        echo json_encode([
            'status' => 'invalid',
            'message' => 'Invalid token.'
        ]);
        exit();
    }

    if (isset($tokenData['Is_Used']) && $tokenData['Is_Used'] == 1) {
        echo json_encode([
            'status' => 'used',
            'message' => 'Token is used'
        ]);
        exit();
    }

    if ($tokenData['Expires_At'] < $current_time) {
        echo json_encode([
            'status' => 'expired',
            'message' => 'Token is Expire.'
        ]);
        exit();
    }
	
    $updateSql = "UPDATE Shared_Sessions SET Is_Used = 1 WHERE SessionToken = :token";
    $updateStmt = $pdo_notsl->prepare($updateSql);
    $updateStmt->execute([':token' => $token]);

    echo json_encode([
        'status' => 'success',
        'message' => 'Token is active and valid',
        'user_id'          => $tokenData['UserID'],         
        'user_name'        => $tokenData['UserName'],       
        'permission'       => $tokenData['Permission'],      
        'permission_level' => $tokenData['PermissionLevel']
    ]);

} catch (PDOException $e) {
    error_log("Token Verification Error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => 'A system error has occurred'
    ]);
}
?>