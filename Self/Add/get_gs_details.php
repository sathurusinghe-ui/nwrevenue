<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php"; 

header('Content-Type: application/json');

if (isset($_GET['gscode'])) {
    $gsCode = trim($_GET['gscode']);
    
    try {
        $sql = "SELECT PC, DistNo, LGCNo 
                FROM GS_Div 
                WHERE GSCode = :gscode 
                LIMIT 1";
                
        $stmt = $pdo_notsl->prepare($sql);
        $stmt->execute(['gscode' => $gsCode]);
        $details = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($details) {
            
            echo json_encode(['success' => true, 'data' => $details]);
        } else {
            echo json_encode(['success' => false, 'message' => 'දත්ත සොයාගත නොහැක']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'අවලංගු ඉල්ලීමකි']);
}