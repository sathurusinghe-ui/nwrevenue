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
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

// Auto Log Off සැකසුම්
$inactivity_time = $offlogofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

$offuser = $_SESSION['offuse_sd'] ?? '';
if ($offuser == '') { 
    header("Location: " . $provwebhttp); 
    exit();
}

$offper = $_SESSION['offper_sd'] ?? '';

$arrivaltime = $_SESSION['totime'] ?? '';
$arrivaldate = $_SESSION['today'] ?? '';
$ipadd       = $_SESSION['ipadd'] ?? '';
$clientna    = $_SESSION['clientna'] ?? '';
$conna       = $_SESSION['conna'] ?? '';
$cityna      = $_SESSION['cityna'] ?? '';

// Permission Check
if ($offper !== 'DeptSup' ) { 
    header("Location: " . $provwebhttp);  
    exit(); 
}   

// Array Initialization (Undefined variable errors වැළැක්වීමට)
$LineS = []; $LineT = []; $LineE = []; $LineH = []; $LinkA = [];
$LDO   = []; $LDA   = []; $LDS   = []; $LLO   = []; $LLA   = []; 
$LGO   = []; $LCO   = []; $LLW   = []; $Oth   = [];

// 0 To 1200
for ($x = 0; $x <= 1200; $x++) {
    $LineS[$x] = isset($_REQUEST['LS' . $x]) ? test_input($_REQUEST['LS' . $x]) : '';
    $LineT[$x] = isset($_REQUEST['LT' . $x]) ? test_input($_REQUEST['LT' . $x]) : '';
    $LineE[$x] = isset($_REQUEST['LE' . $x]) ? test_input($_REQUEST['LE' . $x]) : '';
}

if ($offper === 'DeptSup') {
    for ($x = 0; $x <= 1200; $x++) {
        $LineH[$x] = isset($_REQUEST['LH' . $x]) ? test_input($_REQUEST['LH' . $x]) : '';
        $LinkA[$x] = isset($_REQUEST['LK' . $x]) ? test_input($_REQUEST['LK' . $x]) : '';
        $LDO[$x]   = isset($_REQUEST['LDO' . $x]) ? test_input($_REQUEST['LDO' . $x]) : '';
        $LDA[$x]   = isset($_REQUEST['LDA' . $x]) ? test_input($_REQUEST['LDA' . $x]) : '';
        $LDS[$x]   = isset($_REQUEST['LDS' . $x]) ? test_input($_REQUEST['LDS' . $x]) : '';
        $LLO[$x]   = isset($_REQUEST['LLO' . $x]) ? test_input($_REQUEST['LLO' . $x]) : '';
        $LLA[$x]   = isset($_REQUEST['LLA' . $x]) ? test_input($_REQUEST['LLA' . $x]) : '';
        $LGO[$x]   = isset($_REQUEST['LGO' . $x]) ? test_input($_REQUEST['LGO' . $x]) : '';
        $LCO[$x]   = isset($_REQUEST['LCO' . $x]) ? test_input($_REQUEST['LCO' . $x]) : '';
        $LLW[$x]   = isset($_REQUEST['LLW' . $x]) ? test_input($_REQUEST['LLW' . $x]) : '';
        $Oth[$x]   = isset($_REQUEST['LOT' . $x]) ? test_input($_REQUEST['LOT' . $x]) : '';
    }
}

$txt1 = '';

// 0 to 300
try {
    for ($x = 0; $x <= 1200; $x++) {
        $lh  = $LineH[$x] ?? '';
        $le  = $LineE[$x] ?? '';
        $ls  = $LineS[$x] ?? '';
        $lt  = $LineT[$x] ?? '';
        $lka = $LinkA[$x] ?? '';
        $ldo = $LDO[$x] ?? '';
        $lda = $LDA[$x] ?? '';
        $lds = $LDS[$x] ?? '';
        $llo = $LLO[$x] ?? '';
        $lla = $LLA[$x] ?? '';
        $lgo = $LGO[$x] ?? '';
        $lco = $LCO[$x] ?? '';
        $llw = $LLW[$x] ?? '';
        $oth = $Oth[$x] ?? '';

        // if Data then Process
        if ($le != '' || $ls != '' || $lt != '' || $lh != '') {
            
            $txt1 .= "\n" . $x . " -\t " . $lh . ">>\t" . $le . "\t" . $ls . "\t" . $lt . "\t" . $lka . "\t" . $ldo . "\t" . $lda . "\t" . $lds . "\t" . $llo . "\t" . $lla . "\t" . $lgo . "\t" . $lco . "\t" . $llw . "\t" . $oth;

            // is there Record
            $stmtCheck = $pdo_notsl->prepare("SELECT No FROM Menu_List_Dept_Prog WHERE No = :no");
            $stmtCheck->execute([':no' => $x]);

            if ($stmtCheck->rowCount() > 0) {
                // UPDATE Queries
                if ($offper === 'DeptSup') {
                    $sqlUpdate = "UPDATE Menu_List_Dept_Prog SET 
                        WordE = :le, WordS = :ls, WordT = :lt, WordH = :lh, LinkA = :lka, 
                        DeptOff = :ldo, DeptAdm = :lda, DeptSup = :lds, LandOff = :llo, 
                        LandAdm = :lla, LGAOff = :lgo, CSOff = :lco, LAW = :llw, Oth = :oth 
                        WHERE No = :no";
                    
                    $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);
                    $stmtUpdate->execute([
                        ':le' => $le, ':ls' => $ls, ':lt' => $lt, ':lh' => $lh, ':lka' => $lka,
                        ':ldo' => $ldo, ':lda' => $lda, ':lds' => $lds, ':llo' => $llo,
                        ':lla' => $lla, ':lgo' => $lgo, ':lco' => $lco, ':llw' => $llw,  ':oth' => $oth,
                        ':no' => $x
                    ]);
                } else {
                    $sqlUpdate = "UPDATE Menu_List_Dept_Prog SET WordE = :le, WordS = :ls, WordT = :lt WHERE No = :no";
                    $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);
                    $stmtUpdate->execute([':le' => $le, ':ls' => $ls, ':lt' => $lt, ':no' => $x]);
                }
            } else {
                // INSERT Query (DeptSup සඳහා පමණි)
                if ($offper === 'DeptSup') {
                    $sqlInsert = "INSERT INTO Menu_List_Dept_Prog 
                        (No, WordE, WordS, WordT, WordH, LinkA, DeptOff, DeptAdm, DeptSup, LandOff, LandAdm, LGAOff, CSOff, LAW, Oth) 
                        VALUES (:no, :le, :ls, :lt, :lh, :lka, :ldo, :lda, :lds, :llo, :lla, :lgo, :lco, :llw, :oth)";
                    
                    $stmtInsert = $pdo_notsl->prepare($sqlInsert);
                    $stmtInsert->execute([
                        ':no' => $x, ':le' => $le, ':ls' => $ls, ':lt' => $lt, ':lh' => $lh, ':lka' => $lka,
                        ':ldo' => $ldo, ':lda' => $lda, ':lds' => $lds, ':llo' => $llo,
                        ':lla' => $lla, ':lgo' => $lgo, ':lco' => $lco, ':llw' => $llw, ':oth' => $oth
                    ]);
                }
            }
        }
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}



// Login Details & Logging
date_default_timezone_set("Asia/Colombo");
$add_date = date("Y-m-d");
$add_time = date("h:i:s");
$addyear  = date("Y");

$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Setting/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Setting_Menu_List.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n Menu List Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
           " \n by : - IP: " . ($ipadd ?? 'No IP') . 
           " - CN - " . ($clientna ?? '') . 
           " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
           " - DT: " . $add_date . " - " . $add_time .
           " \n: " . ($txt1 ?? 'No Data') .             
           "\n------------------------------------------------------------------- ";
    fwrite($myfile, $txt);
    fclose($myfile);
} else {
    error_log("Unable to write web history log to: " . $file_path);
}

$ref = 'ref';
header("Location: /Setting/Add/Comman/Menu_List.php?ref=$ref");
exit();
?>