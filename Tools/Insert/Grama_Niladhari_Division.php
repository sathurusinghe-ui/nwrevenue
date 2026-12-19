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
$selgsno = isset($_POST["selgsno"]) ? test_input($_POST["selgsno"]) : '';
$province  = isset($_POST["province"]) ? test_input($_POST["province"]) : '';
$dist    = isset($_POST["dist"]) ? test_input($_POST["dist"]) : '';
$ds    = isset($_POST["ds"]) ? test_input($_POST["ds"]) : '';
$lgc    = isset($_POST["lgc"]) ? test_input($_POST["lgc"]) : '';
$landreg    = isset($_POST["landreg"]) ? test_input($_POST["landreg"]) : '';

$gsnoa   = isset($_POST["selgsno"]) ? test_input($_POST["selgsno"]) : '';
$gsnewno   = isset($_POST["gsnewno"]) ? test_input($_POST["gsnewno"]) : '';
$gsoldno   = isset($_POST["gsoldno"]) ? test_input($_POST["gsoldno"]) : '';
$gsnames = isset($_POST["gsnames"]) ? test_input($_POST["gsnames"]) : '';
$gsnamet = isset($_POST["gsnamet"]) ? test_input($_POST["gsnamet"]) : '';
$gsnamee = isset($_POST["gsnamee"]) ? test_input($_POST["gsnamee"]) : '';
$gsname  = trim($gsoldno . " " .$gsnamee . " " . $gsnames . " " . $gsnamet);

if ($selgsno === '00' || empty($gsnewno)) { 
    echo "Pl. Insert Correct GS Division"; 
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

// Get DS Details with Fallbacks
$dsno = $ds;
$dsname = ''; $dsnames = ''; $dsnamet = ''; $dsnamee = '';
$sqlds = "SELECT DSDivCode, DSDivNo, DSDivName, DSDivNameS, DSDivNameT, DSDivNameE FROM GS_Div WHERE DSDivCode = ? LIMIT 1";
$stmtds = $pdo_notsl->prepare($sqlds);
$stmtds->execute([$ds]);

if ($rowds = $stmtds->fetch(PDO::FETCH_ASSOC)) {
    $dscode   = $rowds['DSDivCode'] ?? $ds;
	$dsno  = $rowds['DSDivNo'] ?? '';
    $dsname = $rowds['DSDivName'] ?? '';
    $dsnames = $rowds['DSDivNameS'] ?? '';
    $dsnamet = $rowds['DSDivNameT'] ?? '';
    $dsnamee = $rowds['DSDivNameE'] ?? '';
}

// Get LGC Details with Fallbacks
$lgcno = $lgc;
$lgcname = ''; $lgcnames = ''; $lgcnamet = ''; $lgcnamee = '';
$sqllgc = "SELECT LGCCode, LGCNo, LGCName, LGCNameS, LGCNameT, LGCNameE FROM GS_Div WHERE LGCCode = ? LIMIT 1";
$stmtlgc = $pdo_notsl->prepare($sqllgc);
$stmtlgc->execute([$lgc]);

if ($rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC)) {
    $lgccode   = $rowlgc['LGCCode'] ?? $lgc;
    $lgcno = $rowlgc['LGCNo'] ?? '';
    $lgcname = $rowlgc['LGCName'] ?? '';
    $lgcnames = $rowlgc['LGCNameS'] ?? '';
    $lgcnamet = $rowlgc['LGCNameT'] ?? '';
    $lgcnamee = $rowlgc['LGCNameE'] ?? '';
}

// Get Land Reg Details with Fallbacks
$landregno = $landreg;
$landregname = ''; $landregnames = ''; $landregnamet = ''; $landregnamee = '';
$sqllandreg = "SELECT LandRegNo, LandRegName, LandRegNameS, LandRegNameT, LandRegNameE FROM GS_Div WHERE LandRegNo = ? LIMIT 1";
$stmtlandreg = $pdo_notsl->prepare($sqllandreg);
$stmtlandreg->execute([$landreg]);

if ($rowlandreg = $stmtlandreg->fetch(PDO::FETCH_ASSOC)) {
    $landregno = $rowlandreg['LandRegNo'] ?? $landreg;
    $landregname = $rowlandreg['LandRegName'] ?? '';
    $landregnames = $rowlandreg['LandRegNameS'] ?? '';
    $landregnamet = $rowlandreg['LandRegNameT'] ?? '';
    $landregnamee = $rowlandreg['LandRegNameE'] ?? '';
}

$gslifecode = $provinceno."-".$distno."-".$dsno."-".$gsnewno;
$gscode = $provinceno."".$distno."".$dsno."".$gsnewno;
$gsnoname = $gsoldno."-".$gsnamee." ".$gsnames." ".$gsnamet;

// History Text Log Preparation
$txt1  = "\nProvince  : " . $provincename;
$txt1 .= "\nDistrict  : " . $distname;
$txt1 .= "\nDS Div Name : " . $dsname;
$txt1 .= "\nLGC Name : " . $lgcname;
$txt1 .= "\nLand Reg Name : " . $landregname;
$txt1 .= "\nGS Life Code : " . $gslifecode;
$txt1 .= "\nGS Div New No : " . $gsnewno;
$txt1 .= "\nGS Div Old No : " . $gsoldno;
$txt1 .= "\nGS Div Name : " . $gsname;

$addyear = date("Y");
$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";

if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
} 

$file_path = $target_dir . "Tools_Grama_Niladari_Division.txt";
$myfile = @fopen($file_path, "a");

if ($myfile) {
    $txt = PHP_EOL . "\n\n New Grama Niladhari Division Insert: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') .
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
//OR GSDivNameE = :gsselnoa OR GSDivNameS = :gsselnoa OR GSDivNameT = :gsselnoa
//OR GSDivNameE = :gsnoa2 OR GSDivNameS = :gsnoa3 OR GSDivNameT = :gsnoa4
$sqlLandRegAve = "SELECT COUNT(*) FROM GS_Div WHERE GN_Code = :gsselnoa OR GSCode = :gsselnoa OR GSDivNoName = :gsselnoa ";
$stmtCheck = $pdo_notsl->prepare($sqlLandRegAve);
$stmtCheck->execute([':gsselnoa' => $selgsno]);
$exists = $stmtCheck->fetchColumn() > 0;

if ($exists) {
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
        DSDivCode = :dscode, 
        DSDivNo = :dsno, 
        DSDivName = :dsname,
        DSDivNameS = :dsnames, 
        DSDivNameT = :dsnamet, 
        DSDivNameE = :dsnamee, 		
        LGCCode = :lgccode, 
        LGCNo = :lgcno, 
        LGCName = :lgcname,
        LGCNameS = :lgcnames, 
        LGCNameT = :lgcnamet, 
        LGCNameE = :lgcnamee, 	
        LandRegNo = :landregno, 
        LandRegName = :landregname,
        LandRegNameS = :landregnames, 
        LandRegNameT = :landregnamet, 
        LandRegNameE = :landregnamee, 	 
        GN_Code = :gsnewno, 	 
        GN_Life_Code = :gslifecode, 
        GSDivNoName = :gsnoname,
        GSCode = :gscode, 
        GSDivNameS = :gsnames, 
        GSDivNameT = :gsnamet, 
        GSDivNameE = :gsnamee, 	
        GSDivNo = :gsoldno,		
        AddLoger = :user, 
        AddDate = :add_date, 
        AddTime = :add_time 
        WHERE GSDivNoName = :gsnoa1  OR GSCode = :gsnoa5";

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
        ':dscode'        => $dscode,
        ':dsno'        => $dsno,
        ':dsname'      => $dsname,
        ':dsnames'     => $dsnames, 
        ':dsnamet'     => $dsnamet, 
        ':dsnamee'     => $dsnamee, 
        ':lgccode'        => $lgccode,
        ':lgcno'        => $lgcno,
        ':lgcname'      => $lgcname,
        ':lgcnames'     => $lgcnames, 
        ':lgcnamet'     => $lgcnamet, 
        ':lgcnamee'     => $lgcnamee, 
        ':landregno'        => $landregno,
        ':landregname'      => $landregname,
        ':landregnames'     => $landregnames, 
        ':landregnamet'     => $landregnamet, 
        ':landregnamee'     => $landregnamee, 
        ':gsnewno'        => $gsnewno,
        ':gslifecode'        => $gslifecode,
        ':gsnoname'        => $gsnoname,
        ':gscode'      => $gscode,
        ':gsnames'     => $gsnames, 
        ':gsnamet'     => $gsnamet, 
        ':gsnamee'     => $gsnamee,  
        ':gsoldno'     => $gsoldno, 
		
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time, 
        ':gsnoa1'       => $gsnoa,
        ':gsnoa5'       => $gsnoa
    ];
} else {
	$dscode = $distno.''.$dsno;
    $sqlEditLandReg = "INSERT INTO GS_Div (
        PC, PCName, PCNameS, PCNameT, PCNameE, 
        DistNo, DistName, DistNameS, DistNameT, DistNameE, 
        DSDivCode, DSDivNo,DSDivName, DSDivNameS, DSDivNameT, DSDivNameE, 
		LGCCode, LGCNo, LGCName, LGCNameS, LGCNameT, LGCNameE, 	
        LandRegNo, LandRegName, LandRegNameS, LandRegNameT, LandRegNameE, 	 
        GN_Code, GN_Life_Code, GSDivNoName, GSCode, GSDivNameS, GSDivNameT, GSDivNameE, GSDivNo,		
        AddLoger, AddDate, AddTime 
    ) VALUES (
        :provinceno, :provincename, :provincenames, :provincenamet, :provincenamee, 
        :distno, :distname, :distnames, :distnamet, :distnamee, 
        :dscode, :dsno, :dsname, :dsnames, :dsnamet, :dsnamee, 
		:lgccode, :lgcno, :lgcname, :lgcnames, :lgcnamet, :lgcnamee, 
        :landregno, :landregname, :landregnames, :landregnamet, :landregnamee, 
        :gsnewno, :gslifecode, :gsnoname, :gscode, :gsnames,:gsnamet, :gsnamee, :gsoldno, 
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
        ':dscode'        => $dscode, 
        ':dsno'        => $dsno, 
        ':dsname'      => $dsname,
        ':dsnames'     => $dsnames, 
        ':dsnamet'     => $dsnamet, 
        ':dsnamee'     => $dsnamee,
        ':lgccode'        => $lgccode,
        ':lgcno'        => $lgcno,
        ':lgcname'      => $lgcname,
        ':lgcnames'     => $lgcnames, 
        ':lgcnamet'     => $lgcnamet, 
        ':lgcnamee'     => $lgcnamee, 
        ':landregno'        => $landregno,
        ':landregname'      => $landregname,
        ':landregnames'     => $landregnames, 
        ':landregnamet'     => $landregnamet, 
        ':landregnamee'     => $landregnamee, 
        ':gsnewno'        => $gsnewno,
        ':gslifecode'        => $gslifecode,
        ':gsnoname'        => $gsnoname,
        ':gscode'      => $gscode,
        ':gsnames'     => $gsnames, 
        ':gsnamet'     => $gsnamet, 
        ':gsnamee'     => $gsnamee,  
        ':gsoldno'     => $gsoldno, 
        ':user'          => $offuser, 
        ':add_date'      => $add_date, 
        ':add_time'      => $add_time
    ];
}

$stmtLandReg->execute($params);

$_SESSION['RefToolGS'] = 'ref';
header("Location: /Tools/Add/Grama_Niladhari_Division.php"); 
exit();
?>