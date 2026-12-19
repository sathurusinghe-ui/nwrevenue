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
    if (is_null($data)) return '';
    $data = trim($data);
    $data = stripslashes($data);
    return $data; 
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
    
$offid    = $_SESSION['offuseid_sd'] ?? '';
$offper   = $_SESSION['offper_sd'] ?? '';
$offoffno = $_SESSION['offoffno_sd'] ?? ''; 
$lang     = $_SESSION['offlang_sd'] ?? 'en';

$ipadd = $_SESSION['ipadd'] ?? '';
$clientna = $_SESSION['clientna'] ?? '';
$conna = $_SESSION['conna'] ?? '';
$cityna = $_SESSION['cityna'] ?? '';
$writehistory = $_SESSION['writehistory'] ?? '';

date_default_timezone_set("Asia/Colombo");
$add_date = date("Y-m-d");
$add_time = date("H:i:s");

// POST Variables Safe Initialization
$sellgano = isset($_POST["sellgano"]) ? test_input($_POST["sellgano"]) : '';
$province  = isset($_POST["province"]) ? test_input($_POST["province"]) : '';
$dist    = isset($_POST["dist"]) ? test_input($_POST["dist"]) : '';
$lganoa   = isset($_POST["sellgano"]) ? test_input($_POST["sellgano"]) : '';
$lgano   = isset($_POST["lgano"]) ? test_input($_POST["lgano"]) : '';
$lganames = isset($_POST["lganames"]) ? test_input($_POST["lganames"]) : '';
$lganamet = isset($_POST["lganamet"]) ? test_input($_POST["lganamet"]) : '';
$lganamee = isset($_POST["lganamee"]) ? test_input($_POST["lganamee"]) : '';
$lganame  = trim($lganamee . " " . $lganames . " " . $lganamet);

if ($sellgano === '00' || empty($lgano)) { 
    echo "Pl. Insert Correct Local Authority"; 
    exit; 
}
if ($province === '00' ) { 
    echo "Pl. Insert Correct Province"; 
    exit; 
}
if ($dist === '00' ) { 
    echo "Pl. Insert Correct District"; 
    exit; 
}
// Get Province Details with Fallbacks
$provinceno = $province;
$provincename = ''; $provincenames = ''; $provincenamet = ''; $provincenamee = '';
$sqlpc = "SELECT PC, PCName, PCNameS, PCNameT, PCNameE FROM GS_Div WHERE PC = ? LIMIT 1";
$stmtpc = $pdo_notsl->prepare($sqlpc);
$stmtpc->execute([$province]);

if ($rowpc = $stmtpc->fetch(PDO::FETCH_ASSOC)) {
    $provinceno   = $rowpc['PC'] ?? $province;
    $provincename = $rowpc['PCName'] ?? '';
    $provincenames = $rowpc['PCNameS'] ?? '';
    $provincenamet = $rowpc['PCNameT'] ?? '';
    $provincenamee = $rowpc['PCNameE'] ?? '';
}

// Get Dist Details with Fallbacks
$distno = $dist;
$distname = ''; $distnames = ''; $distnamet = ''; $distnamee = '';
$sqldist = "SELECT DistNo, DistName, DistNameS, DistNameT, DistNameE FROM GS_Div WHERE DistNo = ? LIMIT 1";
$stmtdist = $pdo_notsl->prepare($sqldist);
$stmtdist->execute([$dist]);

if ($rowdist = $stmtdist->fetch(PDO::FETCH_ASSOC)) {
    $distno   = $rowdist['DistNo'] ?? $dist;
    $distname = $rowdist['DistName'] ?? '';
    $distnames = $rowdist['DistNameS'] ?? '';
    $distnamet = $rowdist['DistNameT'] ?? '';
    $distnamee = $rowdist['DistNameE'] ?? '';
}

// History Text Log Preparation
$txt1  = "\nProvince  : " . $provincename;
$txt1 .= "\nDistrict  : " . $distname;
$txt1 .= "\nLGA No   : " . $lgano;
$txt1 .= "\nLGA Name : " . $lganame;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Local_Authority.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Local Authority Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
           " \n by : - IP: " . ($ipadd ?? 'No IP') . 
           " - CN - " . ($clientna ?? '') . 
           " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
           " - DT: " . $add_date . " - " . $add_time .
           " \n : " . $txt1 . 
           "\n------------------------------------------------------------------- ";
            
    fwrite($myfile, $txt);
    fclose($myfile);
} else {
    error_log("Unable to write web history log to: " . $file_path);
}

// Check Existence in GS_Div table
$sqlLandRegAve = "SELECT COUNT(*) FROM GS_Div WHERE LGCCode = :lganoa";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':lganoa' => $lganoa]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
	$lgacode = $provinceno.''.$distno.''.$lgano;
    $sqlEditLandReg = "UPDATE GS_Div SET 
        PC = :provinceno, 
        PCName = :provincename,
        PCNameS = :provincenames, 
        PCNameT = :provincenamet, 
        PCNameE = :provincenamee, 
        DistNo = :distno, 
        DistName = :distname,
        DistNameS = :distnames, 
        DistNameT = :distnamet, 
        DistNameE = :distnamee, 
        LGCNo = :lgano, 
		LGCCode = :lgacode,
        LGCName = :lganame,
        LGCNameS = :lganames, 
        LGCNameT = :lganamet, 
        LGCNameE = :lganamee, 		
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE LGCCode = :lganoa";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':provinceno'   => $provinceno,
        ':provincename'  => $provincename,
        ':provincenames' => $provincenames, 
        ':provincenamet' => $provincenamet, 
        ':provincenamee' => $provincenamee,
        ':distno'        => $distno,
        ':distname'      => $distname,
        ':distnames'     => $distnames, 
        ':distnamet'     => $distnamet, 
        ':distnamee'     => $distnamee, 
		':lgacode'        => $lgacode,
        ':lgano'        => $lgano,
        ':lganame'      => $lganame,
        ':lganames'     => $lganames, 
        ':lganamet'     => $lganamet, 
        ':lganamee'     => $lganamee, 		
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time, 
        ':lganoa'       => $lganoa
    ];
} else {
	$lgacode = $provinceno.''.$distno.''.$lgano;
    $sqlEditLandReg = "INSERT INTO GS_Div (
        PC, PCName, PCNameS, PCNameT, PCNameE, 
        DistNo, DistName, DistNameS, DistNameT, DistNameE, 
        LGCCode, LGCNo, LGCName, LGCNameS, LGCNameT, LGCNameE, 
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :provinceno, :provincename, :provincenames, :provincenamet, :provincenamee, 
        :distno, :distname, :distnames, :distnamet, :distnamee, 
        :lgacode, :lgano, :lganame, :lganames, :lganamet, :lganamee, 
        :user, :add_date, :add_time 
    )";

    $stmtLandReg = $pdo_notsl->prepare($sqlEditLandReg);
    $params = [
        ':provinceno'    => $provinceno, 
        ':provincename'  => $provincename,
        ':provincenames' => $provincenames, 
        ':provincenamet' => $provincenamet, 
        ':provincenamee' => $provincenamee,
        ':distno'        => $distno, 
        ':distname'      => $distname,
        ':distnames'     => $distnames, 
        ':distnamet'     => $distnamet, 
        ':distnamee'     => $distnamee,
        ':lgacode'        => $lgacode, 
        ':lgano'        => $lgano, 
        ':lganame'      => $lganame,
        ':lganames'     => $lganames, 
        ':lganamet'     => $lganamet, 
        ':lganamee'     => $lganamee,
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolLGA'] = 'ref';
header("Location: /Tools/Add/Local_Authority.php"); 
exit();
?>