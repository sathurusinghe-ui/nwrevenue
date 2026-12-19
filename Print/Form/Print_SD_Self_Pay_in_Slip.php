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

// Auto Log Off
$inactivity_time = $logofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 


$opno = $_POST["opno1"] ?? '';
$opno = preg_replace('/\s/', '',$opno);
$opno = strtoupper($opno);

if ($opno == '' )  { echo "Pl. Insert Correct Opinion No2 :- ".$opno; exit; }
// File No then Search Charge No /////////////////////////
if ((substr($opno,3,1)== "1") || (substr($opno,3,1)== "3") ){}
else {echo "Pl. Insert Correct Pay-in-Slip No :- ".$opno; exit; }
      

$user = $_SESSION['notuse_notsl'] ?? '';
$notuser = $_SESSION['notuse_notsl'] ?? '';
if ($notuser == '') { 
    header("Location: ".$provwebhttp); 
    exit;
}
      
$notper = $_SESSION['notper_notsl'] ?? '';

$per = $_SESSION['per_notsl'] ?? '';

    $arrivaltime = $_SESSION['totime'] ?? '';
    $arrivaldate = $_SESSION['today'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    $lang = $_SESSION['lang'] ?? '';
    $deptnas = $_SESSION['deptnas'] ?? '';
    $deptnat = $_SESSION['deptnat'] ?? '';
    $deptnae = $_SESSION['deptnae'] ?? '';
    $langs = $_SESSION['langs'] ?? '';
    $langt = $_SESSION['langt'] ?? '';
    $lange = $_SESSION['lange'] ?? '';
    $marq = $_SESSION['marq'] ?? '';
    
    $NID =''; $mediam='';

    include_once ROOT_PATH_NOT ."DBPath/Conn_notspprd.php";
    
    $writehistory=''; $weblang=''; $ipcon ='';
    
    $writehistory = $_SESSION['writehistory'] ?? '';
    $weblang = $_SESSION['weblang'] ?? '';

    if (isset($_GET['lang']) ) { $lang= $_GET['lang'];}
    else {$lang = $_SESSION['weblang'];}
    if ($lang == '') { $lang = 'si'; }
    $_SESSION['lang'] = $lang;
    
    $gen ='';
    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."";
    $add_time="".date("H:i:s")."";
    $todays = "".date("Y-m-d")."";
    $add_timeF="".date("H:I:SA")."";
    $add_timeH="".date("H")."";
    $add_timeM="".date("i")."";
    $add_day="".date("l")."";
    $ampm = substr($add_timeF, -2);
    $add_Year="".date("Y")."";
     if ($writehistory =='0' || $writehistory =='' || $weblang <> $lang){
        
        $target_dir = ROOT_PATH_NOT . "History/Web/" . $add_Year . "/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        } 
        
        $file_path = $target_dir . "Online_Print_SD_Pay_in_Slip.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to Online Print SD Pay in Slip: " . ($notuser ?? 'Unknown') . " " . ($lang ?? '') . 
                   " by :  - IP: " . ($ipadd ?? 'No IP') . 
                   " - CN - " . ($clientna ?? '') . 
                   " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
                   " - DT: " . ($add_date ?? date("Y-m-d")) . " - " . ($add_time ?? date("H:i:s"));
                
            fwrite($myfile, $txt);
            fclose($myfile);
        } else {
            error_log("Unable to write web history log to: " . $file_path);
        }
        
        $writehistory = (int)$writehistory +1;
        $_SESSION['writehistory']=$writehistory;
        $_SESSION['weblang']=$lang;
        
        // Save View to Data base
        $formlang = "Online_Print_SD_Pay_in_Slip-".$lang;
        $ipdate = $ipadd."-".$add_date."-".$formlang;
        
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
                'logdate'    => $add_date,
                'logtime'    => $add_time,
                'logpage'    => $formlang
            ]);
            
        
        } catch (PDOException $e) {
            echo "Database Error: " . $e->getMessage();
            exit();
        }
        
    }
    
    ////////////////////////////////////Views .........................
    $formlang = "Online_Print_SD_Pay_in_Slip-".$lang;
    
    $sqlViewDaily = "SELECT COUNT(*) FROM WebSite WHERE LogPage = :formlang";
    if ($stmtViewDaily = $pdo_notsl->prepare($sqlViewDaily)) {
        $stmtViewDaily->bindParam(':formlang', $formlang, PDO::PARAM_STR);
        
        if ($stmtViewDaily->execute()) {
            $ViewDaily = $stmtViewDaily->fetchColumn();
        }
    }

        
    /////////////////////////////////////////////////////////////////
    $titlehead = "Setting - Notary - Bank Certificate";
    
    $LineNo = []; $LineH = []; $LineP = []; $LineA = []; 
    $LineS = []; $LineXS = []; $LineYS = []; $LineFSS = []; $LineFBS = []; 
    $LineT = []; $LineXT = []; $LineYT = []; $LineFST = []; $LineFBT = [];
    $LineE = []; $LineXE = []; $LineYE = []; $LineFSE = []; $LineFBSE = [];
    $DeptWebRaw = 0;
    
    $sql = "SELECT * FROM Bank_Certificate_Dept_Prog ORDER BY No";
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();
    
    $DeptWebRaw = $stmt->rowCount();
    
    if ($DeptWebRaw > 0) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $LineNo[] = $row["No"];
            $LineE[]  = $row["WordE"];
            $LineFSE[]  = $row["FontSizeE"];
            $LineFBE[]  = $row["FontBoldE"];
            $LineXE[]  = $row["CoXE"];
            $LineYE[]  = $row["CoYE"];
            $LineS[]  = $row["WordS"];
            $LineFSS[]  = $row["FontSizeS"];
            $LineFBS[]  = $row["FontBoldS"];
            $LineXS[]  = $row["CoXS"];
            $LineYS[]  = $row["CoYS"];
            $LineT[]  = $row["WordT"];
            $LineFST[]  = $row["FontSizeT"];
            $LineFBT[]  = $row["FontBoldT"];
            $LineXT[]  = $row["CoXT"];
            $LineYT[]  = $row["CoYT"];
            $LineH[]  = $row["WordH"];
            $LineA[]  = $row["LinkA"];
        }
    } else {
        echo "0 results - Bank Certificate Dept Prog ";
    }



?>


<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN" "http://www.w3.org/TR/html4/strict.dtd">

<html>
<head>
	<meta http-equiv='Content-Type' content='text/html; charset=UTF-8' />
    <title><?php echo $LineE[2]; ?></title>
    
     <style>
    @media print {
        #printableArea {
            font-family: "iskpota", sans-serif !important;
        }
        text {
            /* SVG අකුරු වඩාත් පැහැදිලි කිරීමට */
            shape-rendering: crispEdges;
        }
    }
</style>
</head>
<body>


<!--<form action=""> -->

<?php

    $PaySlipYear = substr($opno, 4, 2);
    
    $sql = "SELECT * FROM Pay_Slip_20" . $PaySlipYear . " WHERE PaySlip_SerialNo = :opno";
    
    try {
        $stmt = $pdo_notsl->prepare($sql);
        
        $stmt->execute([
            ':opno' => trim($opno)
        ]);
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
        if ($row) {
            $payslipserial = $row['PaySlipSerial'];
            $fno           = $row['FileNo'];
            
            $gtorname      = $row['GtorName'];
            $gtoradd1      = $row['GtorAdd1'];
            $gtoradd2      = $row['GtorAdd2'];
            $gtoradd3      = $row['GtorAdd3'];
               
            $gteename      = $row['GteeName'];
            $gteeadd1      = $row['GteeAdd1'];
            $gteeadd2      = $row['GteeAdd2'];
            $gteeadd3      = $row['GteeAdd3'];
               
            $rbank         = $row['PaidBank'];
            $rbranch       = $row['PaidBranch'];
            $dist          = $row['Dist'];
            $lgcno         = $row['LGA'];
            $gsdivno       = $row['GSDiv'];
            $deedno        = $row['DeedNo'];
            $deeddate      = $row['DeedDate'];
            $notno         = $row['NotaryCode'];
            $notna         = $row['DeedNotary'];
            $notadd        = $row['DeedNotaryAddress'];
            $sd            = $row['StampDuty'];
            $sdlet         = $row['StampDutyLetter'];
            
            $paiddate      = $row['PaidDate'];
            $adddate       = $row['AddDate'];
        }
    
    } catch (PDOException $e) {
        // die("Error: " . $e->getMessage()); 
    }


    // Get Notary notary_details
    if ($notno !== '') {
        $sqlnot = "SELECT * FROM notary_details 
                   WHERE NotaryNo = :notno 
                      OR NotaryCode = :notno 
                      OR NotaryName = :notno"; 
        
        try {
            $stmtnot = $pdo_notsl->prepare($sqlnot);
            $stmtnot->execute([':notno' => trim($notno)]);
            
            $rownot = $stmtnot->fetch(PDO::FETCH_ASSOC);
            
            if ($rownot) {
                $notcode = $rownot['NotaryCode'];
                
                $notna = '';
                if ($lang === 'en') {
                    $notna = !empty($rownot['NotaryNameE']) ? $rownot['NotaryNameE'] : (!empty($rownot['NotaryNameS']) ? $rownot['NotaryNameS'] : ($rownot['NotaryNameT'] ?? ''));
                } elseif ($lang === 'ta') {
                    $notna = !empty($rownot['NotaryNameT']) ? $rownot['NotaryNameT'] : (!empty($rownot['NotaryNameE']) ? $rownot['NotaryNameE'] : ($rownot['NotaryNameS'] ?? ''));
                } else { 
                    $notna = !empty($rownot['NotaryNameS']) ? $rownot['NotaryNameS'] : (!empty($rownot['NotaryNameE']) ? $rownot['NotaryNameE'] : ($rownot['NotaryNameT'] ?? ''));
                }
                
                if (empty($notna)) { $notna = $rownot['NotaryFullNameE'] ?? ''; }
                if (empty($notna)) { $notna = $rownot['NotaryFullNameS'] ?? ''; }
                
                
                $notadd1 = $notadd2 = $notadd3 = '';
                
                if ($lang === 'en') {
                    if (!empty($rownot['NotaryAdd1E']) || !empty($rownot['NotaryAdd2E']) || !empty($rownot['NotaryAdd3E'])) {
                        $notadd1 = $rownot['NotaryAdd1E']; $notadd2 = $rownot['NotaryAdd2E']; $notadd3 = $rownot['NotaryAdd3E'];
                    } elseif (!empty($rownot['NotaryAdd1S']) || !empty($rownot['NotaryAdd2S']) || !empty($rownot['NotaryAdd3S'])) {
                        $notadd1 = $rownot['NotaryAdd1S']; $notadd2 = $rownot['NotaryAdd2S']; $notadd3 = $rownot['NotaryAdd3S'];
                    } else {
                        $notadd1 = $rownot['NotaryAdd1T']; $notadd2 = $rownot['NotaryAdd2T']; $notadd3 = $rownot['NotaryAdd3T'];
                    }
                } elseif ($lang === 'ta') {
                    if (!empty($rownot['NotaryAdd1T']) || !empty($rownot['NotaryAdd2T']) || !empty($rownot['NotaryAdd3T'])) {
                        $notadd1 = $rownot['NotaryAdd1T']; $notadd2 = $rownot['NotaryAdd2T']; $notadd3 = $rownot['NotaryAdd3T'];
                    } elseif (!empty($rownot['NotaryAdd1E']) || !empty($rownot['NotaryAdd2E']) || !empty($rownot['NotaryAdd3E'])) {
                        $notadd1 = $rownot['NotaryAdd1E']; $notadd2 = $rownot['NotaryAdd2E']; $notadd3 = $rownot['NotaryAdd3E'];
                    } else {
                        $notadd1 = $rownot['NotaryAdd1S']; $notadd2 = $rownot['NotaryAdd2S']; $notadd3 = $rownot['NotaryAdd3S'];
                    }
                } else { // 'si' හෝ වෙනත්
                    $notadd = '';
                    if (!empty($rownot['NotaryAdd1S']) || !empty($rownot['NotaryAdd2S']) || !empty($rownot['NotaryAdd3S'])) {
                        $notadd1 = $rownot['NotaryAdd1S']; $notadd2 = $rownot['NotaryAdd2S']; $notadd3 = $rownot['NotaryAdd3S'];
                    } elseif (!empty($rownot['NotaryAdd1E']) || !empty($rownot['NotaryAdd2E']) || !empty($rownot['NotaryAdd3E'])) {
                        $notadd1 = $rownot['NotaryAdd1E']; $notadd2 = $rownot['NotaryAdd2E']; $notadd3 = $rownot['NotaryAdd3E'];
                    } else {
                        $notadd1 = $rownot['NotaryAdd1T']; $notadd2 = $rownot['NotaryAdd2T']; $notadd3 = $rownot['NotaryAdd3T'];
                    }
                }
            }
        } catch (PDOException $e) {
            // die("Database Error: " . $e->getMessage());
        }
    }
    
    // Get LGC Name
    $lgcna = ''; 
    
    $sql = "";
    $params = [];
    
    if (!empty($lgcno)) {
        $sql = "SELECT * FROM GS_Div WHERE LGCNo = :val AND LGCNameS != '' GROUP BY LGCNo";
        $params = [':val' => trim($lgcno)];
    } elseif (!empty($gsdivno)) {
        $sql = "SELECT * FROM GS_Div WHERE GSDivNo = :val OR GSCode = :val";
        $params = [':val' => trim($gsdivno)];
    }
    
    if ($sql !== "") {
        try {
            $stmt = $pdo_notsl->prepare($sql);
            $stmt->execute($params);
            $rowlgc = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($rowlgc) {
                if ($lang === 'en') {
                    $lgcna = !empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : (!empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : ($rowlgc['LGCNameT'] ?? ''));
                } elseif ($lang === 'ta') {
                    $lgcna = !empty($rowlgc['LGCNameT']) ? $rowlgc['LGCNameT'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : ($rowlgc['LGCNameS'] ?? ''));
                } else { 
                    $lgcna = !empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : ($rowlgc['LGCNameT'] ?? ''));
                }
            }
        } catch (PDOException $e) {
        }
    }
    
    // Get Bank Name
    if ($rbank !== '') {
        $sqlbank = "SELECT * FROM bank_name 
                    WHERE BankNameE LIKE :bank_search 
                       OR BankNames LIKE :bank_search 
                       OR BankNamet LIKE :bank_search 
                       OR BankCode = :bank_code";
                       
        try {
            $stmtbank = $pdo_notsl->prepare($sqlbank);
            
            $search_term = "%" . trim($rbank) . "%";
            $exact_code  = trim($rbank);
            
            $stmtbank->execute([
                ':bank_search' => $search_term,
                ':bank_code'   => $exact_code
            ]);
            
            $rowbank = $stmtbank->fetch(PDO::FETCH_ASSOC);
            
            if ($rowbank) {
                $banke = $rowbank['BankNameE'] ?? '';
                $banks = $rowbank['BankNameS'] ?? '';
                $bankt = $rowbank['BankNameT'] ?? '';
                $accno = $rowbank['AccNo'] ?? '';
            } else {
                $banke = $banks = $bankt = $accno = '';
            }
            
        } catch (PDOException $e) {
            $banke = $banks = $bankt = $accno = '';
            // die("Database Error: " . $e->getMessage()); 
        }
    }
    
    // Get Bank Branch Name
    if ($rbranch !== '') {
    $sqlbank = "SELECT * FROM bank_branch_name WHERE BranchCode = :branch_code OR BranchAll = :branch_code LIMIT 1";
    
    try {
        $stmtbank = $pdo_notsl->prepare($sqlbank);
        $stmtbank->execute([':branch_code' => trim($rbranch ?? '')]);
        $rowbank = $stmtbank->fetch(PDO::FETCH_ASSOC);
        
        $branch = '';
        $bramed = ($lang === 'ta') ? 'ta' : (($lang === 'en') ? 'en' : 'si');

        if ($rowbank) {
            if ($lang === 'en') {
                if (!empty($rowbank['BranchNameE'])) { $branch = $rowbank['BranchNameE']; $bramed = 'en'; }
                elseif (!empty($rowbank['BranchNameS'])) { $branch = $rowbank['BranchNameS']; $bramed = 'si'; }
                else { $branch = $rowbank['BranchNameT'] ?? ''; $bramed = 'ta'; }
            } 
            elseif ($lang === 'ta') {
                if (!empty($rowbank['BranchNameT'])) { $branch = $rowbank['BranchNameT']; $bramed = 'ta'; }
                elseif (!empty($rowbank['BranchNameE'])) { $branch = $rowbank['BranchNameE']; $bramed = 'en'; }
                else { $branch = $rowbank['BranchNameS'] ?? ''; $bramed = 'si'; }
            } 
            else { 
                if (!empty($rowbank['BranchNameS'])) { $branch = $rowbank['BranchNameS']; $bramed = 'si'; }
                elseif (!empty($rowbank['BranchNameE'])) { $branch = $rowbank['BranchNameE']; $bramed = 'en'; }
                else { $branch = $rowbank['BranchNameT'] ?? ''; $bramed = 'ta'; }
            }
        }
        
    } catch (PDOException $e) {
        $branch = '';
        $bramed = ($lang === 'ta') ? 'ta' : (($lang === 'en') ? 'en' : 'si');
        // error_log("Database Error: " . $e->getMessage()); 
    }
}
    
     // PDF 
   
   // header('Content-Type: text/html; charset=utf-8');
    // mPDF 
    require_once ROOT_PATH_NOT . 'vendor/autoload.php';
    
    // 1. ConfigVariables and FontVariables 
    $defaultConfig = (new Mpdf\Config\ConfigVariables())->getDefaults();
    $fontDirs = $defaultConfig['fontDir'];
    
    $defaultFontConfig = (new Mpdf\Config\FontVariables())->getDefaults();
    $fontData = $defaultFontConfig['fontdata'];
    
    // 2.New Font
    $mpdf = new \Mpdf\Mpdf([
        'fontDir' => array_merge($fontDirs, [
            ROOT_PATH_NOT . 'ttfonts' // Folder
        ]),
        'fontdata' => $fontData + [
            'iskpota' => [
                'R' => 'Nirmala.ttf',     // Regular font 
                'B' => 'NirmalaB.ttf',    // Bold font 
                'useOTL' => 0xFF,         // Sinhala Font
                'useKashida' => 75,
            ]
        ],
        'default_font' => 'iskpota',      // Default font 
        'mode' => 'utf-8',
        'format' => 'A4',
        'autoScriptToLang' => true,
        'autoLangToFont' => true,
    ]);

// Make Directory and Set
    $fnodir = str_replace("/","_", $opno);
    $fnodir = str_replace(" ","_", $fnodir);
        
    $payslipprepix = substr($fnodir,0,4);
    $filenoyear = substr($fnodir,4,2);
    $folderPath = ROOT_PATH_NOT . "History/PaySlip/20" . $filenoyear ."/".$payslipprepix."/".$fnodir."/";
    
    if (!is_dir($folderPath)) {
        mkdir($folderPath, 0755, true); 
    }
//echo $notna."-".$notadd1."--".$lgcna; exit;




// Start Print Application Recived Note //////
    

    
   echo"<link rel='stylesheet' type='text/css' href='/Web/Online/BC/CSS/style_PaySlip.css' />";
   
    
if ($LineYS[99] == ''){ }
else{
    $html = "
    <div id='printableArea'>
        <div id='page-wrap'>
            <svg width='{$LineXS[99]}' height='{$LineYS[99]}'>";
    
                $hh = 0;
                $yy = $LineYS[100] + $hh;
                
                $html .= "
                    <!-- Side Box -->
                    <rect x='{$LineXS[100]}' y='{$LineYS[100]}' rx='{$LineXT[100]}' ry='{$LineYT[100]}' width='{$LineXE[100]}' height='{$LineYE[100]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                
                $yys =$LineYS[102] + $hh; $yyt =$LineYT[102] + $hh; $yye =$LineYE[102] + $hh;    
                $html .= " <text fill='#000000' font-size='{$LineFSS[102]}' font-family='iskpota' x='{$LineXS[102]}' y='{$yys}' transform='rotate(270 45 25)' > {$LineS[102]} </text>
                    <text fill='#000000' font-size='{$LineFST[102]}' font-family='iskpota' x='{$LineXT[102]}' y='{$yyt}' transform='rotate(270 45 25)'> {$LineT[102]} </text>
                    <text fill='#000000' font-size='{$LineFSE[102]}' font-family='sans-serif' x='{$LineXE[102]}' y='{$yye}' transform='rotate(270 45 25)'> {$LineE[102]} </text>";
                    
                $yys =$LineYS[105] + $hh; $yyt =$LineYT[105] + $hh; $yye =$LineYE[105] + $hh;   
                $html .= " <text fill='#000000' font-size='{$LineFSS[105]}' font-family='iskpota' x='{$LineXS[105]}' y='{$yys}' transform='rotate(270 45 25)'>  {$LineS[105]} </text>
                    <text fill='#000000' font-size='{$LineFST[105]}' font-family='iskpota' x='{$LineXT[105]}' y='{$yyt}' transform='rotate(270 45 25)'> {$LineT[105]} </text>
                    <text fill='#000000' font-size='{$LineFSE[105]}' font-family='sans-serif' x='{$LineXE[105]}' y='{$yye}' transform='rotate(270 45 25)'> {$LineE[105]} </text>";
    
                $yys =$LineYS[109] + $hh; 
                $html .= " <text fill='#000000' font-size='{$LineFSS[109]}' font-family='iskpota' x='{$LineXS[109]}' y='{$yys}' transform='rotate(270 45 25)'> {$LineS[109]} </text>";

                //1st raw box - with Logo
                $yys =$LineYS[110] + $hh; 
                $html .= " <rect x='{$LineXS[110]}' y='{$yys}' rx='{$LineXT[110]}' ry='{$LineYT[110]}' width='{$LineXE[110]}' height='{$LineYE[110]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                
                $yys =$LineYS[111] + $hh; 
                $html .= " <image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' xlink:href='" . $provwebhttp . "/Icon/Logo/Gov_Logo_L.png' />";
                
                //Slip Heading
                $yys =$LineYS[112] + $hh; $yyt =$LineYT[112] + $hh; $yye =$LineYE[112] + $hh;    
                $html .= " <text fill='#000000' font-size='{$LineFSS[112]}' font-family='iskpota' x='{$LineXS[112]}' y='{$yys}'> {$LineS[112]} </text>
                    <text fill='#000000' font-size='{$LineFST[112]}' font-family='iskpota' x='{$LineXT[112]}' y='{$yyt}'> {$LineT[112]} </text>
                    <text fill='#000000' font-size='{$LineFSE[112]}' font-family='sans-serif' x='{$LineXE[112]}' y='{$yye}'> {$LineE[112]} </text>";
                    
                $yys =$LineYS[113] + $hh; $yyt =$LineYT[113] + $hh; $yye =$LineYE[113] + $hh;   
                $html .= " <text fill='#000000' font-size='{$LineFSS[113]}' font-family='iskpota' x='{$LineXS[113]}' y='{$yys}'> {$LineS[113]} </text>
                    <text fill='#000000' font-size='{$LineFST[113]}' font-family='iskpota' x='{$LineXT[113]}' y='{$yyt}'> {$LineT[113]} </text>
                    <text fill='#000000' font-size='{$LineFSE[113]}' font-family='sans-serif' x='{$LineXE[113]}' y='{$yye}'> {$LineE[113]} </text>";
                
                //1st raw box - with Date and Branch
                $yys =$LineYS[114] + $hh; 
                $html .= " <rect x='{$LineXS[114]}' y='{$yys}' rx='{$LineXT[114]}' ry='{$LineYT[114]}' width='{$LineXE[114]}' height='{$LineYE[114]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                
                // Date
                $yys =$LineYS[115] + $hh; $yyt =$LineYT[115] + $hh; $yye =$LineYE[115] + $hh;    
                $html .= " <text fill='#000000' font-size='{$LineFSS[115]}' font-family='iskpota' x='{$LineXS[115]}' y='{$yys}'> {$LineS[115]} </text>
                    <text fill='#000000' font-size='{$LineFST[115]}' font-family='iskpota' x='{$LineXT[115]}' y='{$yyt}'> {$LineT[115]} </text>
                    <text fill='#000000' font-size='{$LineFSE[115]}' font-family='sans-serif' x='{$LineXE[115]}' y='{$yye}'> {$LineE[115]} </text>";
                    
                $fs = $LineFSS[115]+2; $xx = $LineXE[115] +40;  $yys = $LineYS[115] + $hh + 2;
    
                if ($adddate <= $paiddate) {
                    $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$paiddate} </text>"; }
                else {
                    if ($adddate <> '0000-00-00' && $adddate <> ''   ){
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$adddate} </text>"; }
                    else {
                        if ($nowday =='0000-00-00' ||  $nowday ==''){
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : .............. </text>"; }
                        else {
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$nowday} </text>";}
                    }   
                }
    
                // Branch
                $yys = $LineYS[116] + $hh; $yyt = $LineYT[116] + $hh; $yye = $LineYE[116] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[116]}' font-family='iskpota' x='{$LineXS[116]}' y='{$yys}'> {$LineS[116]} </text>
                            <text fill='#000000' font-size='{$LineFST[116]}' font-family='iskpota' x='{$LineXT[116]}' y='{$yyt}'> {$LineT[116]} </text>
                            <text fill='#000000' font-size='{$LineFSE[116]}' font-family='iskpota' x='{$LineXE[116]}' y='{$yye}'> {$LineE[116]} </text>";
                        
                $xx = $LineXS[117] - 20; $yys = $LineYS[117] + $hh + 12; $fs = $LineFSS[117] + 12;
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> } </text>";
                        
                if ($rbranch == '') {
                    $yys = $LineYS[117] + $hh + $LineFSS[116]; 
                    $html .= " <text fill='#000000' font-size='{$LineFSS[117]}' font-family='iskpota' x='{$LineXS[117]}' y='{$yys}'> .................. </text>";
                }
                else {
                    $yys = $LineYS[117]; $co_x = $LineXS[117]; $fs = $LineFSS[117]; 
                    $inwords = $branch;
                
                    if ($bramed == 'si' || $bramed == 'ta') {
                        $taxpadd1 = []; 
                        $taxpadd1l = [];
                        $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                        for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                            $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                        }
                    
                        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpadd1l1 = 0; 
                        for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                            if ($taxpadd1l1 < 12 ){
                                $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                            }
                            if ($taxpadd1l1 >= 12 && $taxpadd1l1 < 25 ){
                                $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                            }
                            if ($taxpadd1l1 >= 25 ){
                                $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                            }  
                        }
                        
                        $taxname1X = $co_x; $taxname1Y = $yys + $hh;
                        if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                            $taxname1Y = $taxname1Y;
                        }
                    
                        if ($taxpayadd11 != ''){ 
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        }
                        if ($taxpayadd12 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        }
                        if ($taxpayadd13 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        }
                    }
                
                    else {
                        $taxpadd1 = []; 
                        $taxpadd1l = [];
                        $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                        for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                            $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                        }
                    
                        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                        for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                            if ($taxpadd1l1 < 15 ){
                                $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                            }
                            if ($taxpadd1l1 >= 15 && $taxpadd1l1 < 30 ){
                                $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                            }
                            if ($taxpadd1l1 >= 30 ){
                                $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                            }  
                        }
                        
                        $taxname1X = $co_x;
                        $taxname1Y = $yys + $hh;
                        if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                            $taxname1Y = $taxname1Y;
                        }
                    
                        if ($taxpayadd11 != ''){ 
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        }
                    
                        if ($taxpayadd12 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        }
                    
                        if ($taxpayadd13 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        }
                    }
                }
       
                //2nd raw 1st box 
                $yys =$LineYS[118] + $hh; 
                $html .= " <rect x='{$LineXS[118]}' y='{$yys}' rx='{$LineXT[118]}' ry='{$LineYT[118]}' width='{$LineXE[118]}' height='{$LineYE[118]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // Acount No
                $yys = $LineYS[119] + $hh; $yyt = $LineYT[119] + $hh; $yye = $LineYE[119] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[119]}' font-family='iskpota' x='{$LineXS[119]}' y='{$yys}'> {$LineS[119]} </text>
                            <text fill='#000000' font-size='{$LineFST[119]}' font-family='iskpota' x='{$LineXT[119]}' y='{$yyt}'> {$LineT[119]} </text>
                            <text fill='#000000' font-size='{$LineFSE[119]}' font-family='sans-serif' x='{$LineXE[119]}' y='{$yye}'> {$LineE[119]} </text>";
    
				//2nd raw 2nd box 
                $yys =$LineYS[120] + $hh; 
                $html .= " <rect x='{$LineXS[120]}' y='{$yys}' rx='{$LineXT[120]}' ry='{$LineYT[120]}' width='{$LineXE[120]}' height='{$LineYE[120]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // BOC-Acc No 402478
                $yys = $LineYS[121] + $hh; $yyt = $LineYT[121] + $hh; $yye = $LineYE[121] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[121]}' font-family='iskpota' x='{$LineXS[121]}' y='{$yys}'> {$LineS[121]} </text>
                            <text fill='#000000' font-size='{$LineFST[121]}' font-family='iskpota' x='{$LineXT[121]}' y='{$yyt}'> {$LineT[121]} </text>
                            <text fill='#000000' font-size='{$LineFSE[121]}' font-family='sans-serif' x='{$LineXE[121]}' y='{$yye}'> {$LineE[121]} </text>";
							
				$xx = $LineXS[122] - 27;
				$yys = $LineYS[122] + $hh +1;
				$fs = $LineFSS[122]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[122];
				$yys = $LineYS[122] + $hh;
				$fs = $LineFSS[122];
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[122]} </text>	";	
							
				//2nd raw 3rd box 
                $yys =$LineYS[123] + $hh; 
                $html .= " <rect x='{$LineXS[123]}' y='{$yys}' rx='{$LineXT[123]}' ry='{$LineYT[123]}' width='{$LineXE[123]}' height='{$LineYE[123]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // PB-Acc No 21541
                $yys = $LineYS[124] + $hh; $yyt = $LineYT[124] + $hh; $yye = $LineYE[124] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[124]}' font-family='iskpota' x='{$LineXS[124]}' y='{$yys}'> {$LineS[124]} </text>
                            <text fill='#000000' font-size='{$LineFST[124]}' font-family='iskpota' x='{$LineXT[124]}' y='{$yyt}'> {$LineT[124]} </text>
                            <text fill='#000000' font-size='{$LineFSE[124]}' font-family='sans-serif' x='{$LineXE[124]}' y='{$yye}'> {$LineE[124]} </text>";
							
				$xx = $LineXS[125] - 27;
				$yys = $LineYS[125] + $hh +1;
				$fs = $LineFSS[125]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[125];
				$yys = $LineYS[125] + $hh;
				$fs = $LineFSS[125];
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[125]} </text>	";	
							
				//3rd raw 1st box Bank Payment
                $yys =$LineYS[126] + $hh; 
				$html .= " <rect x='{$LineXS[126]}' y='{$yys}' rx='{$LineXT[126]}' ry='{$LineYT[126]}' width='{$LineXE[126]}' height='{$LineYE[126]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$yys = $LineYS[127] + $hh; $yyt = $LineYT[127] + $hh; $yye = $LineYE[127] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[127]}' font-family='iskpota' x='{$LineXS[127]}' y='{$yys}'> {$LineS[127]} </text>
                            <text fill='#000000' font-size='{$LineFST[127]}' font-family='iskpota' x='{$LineXT[127]}' y='{$yyt}'> {$LineT[127]} </text>
                            <text fill='#000000' font-size='{$LineFSE[127]}' font-family='sans-serif' x='{$LineXE[127]}' y='{$yye}'> {$LineE[127]} </text>";
				$yys = $LineYS[128] + $hh; $yyt = $LineYT[128] + $hh; $yye = $LineYE[128] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[128]}' font-family='iskpota' x='{$LineXS[128]}' y='{$yys}'> {$LineS[128]} </text>
                            <text fill='#000000' font-size='{$LineFST[128]}' font-family='iskpota' x='{$LineXT[128]}' y='{$yyt}'> {$LineT[128]} </text>
                            <text fill='#000000' font-size='{$LineFSE[128]}' font-family='sans-serif' x='{$LineXE[128]}' y='{$yye}'> {$LineE[128]} </text>";
							
				//4th raw 1st box - Payment Metord
                $yys =$LineYS[129] + $hh; 
				$html .= " <rect x='{$LineXS[129]}' y='{$yys}' rx='{$LineXT[129]}' ry='{$LineYT[129]}' width='{$LineXE[129]}' height='{$LineYE[129]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$yys = $LineYS[130] + $hh; $yyt = $LineYT[130] + $hh; $yye = $LineYE[130] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[130]}' font-family='iskpota' x='{$LineXS[130]}' y='{$yys}'> {$LineS[130]} </text>
                            <text fill='#000000' font-size='{$LineFST[130]}' font-family='iskpota' x='{$LineXT[130]}' y='{$yyt}'> {$LineT[130]} </text>
                            <text fill='#000000' font-size='{$LineFSE[130]}' font-family='sans-serif' x='{$LineXE[130]}' y='{$yye}'> {$LineE[130]} </text>";
							
				//Cash Box
                $yys =$LineYS[131] + $hh; 
				$html .= " <rect x='{$LineXS[131]}' y='{$yys}' rx='{$LineXT[131]}' ry='{$LineYT[131]}' width='{$LineXE[131]}' height='{$LineYE[131]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$yys = $LineYS[132] + $hh; $yyt = $LineYT[132] + $hh; $yye = $LineYE[132] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[132]}' font-family='iskpota' x='{$LineXS[132]}' y='{$yys}'> {$LineS[132]} </text>
                            <text fill='#000000' font-size='{$LineFST[132]}' font-family='iskpota' x='{$LineXT[132]}' y='{$yyt}'> {$LineT[132]} </text>
                            <text fill='#000000' font-size='{$LineFSE[132]}' font-family='sans-serif' x='{$LineXE[132]}' y='{$yye}'> {$LineE[132]} </text>";
														
				//Bank Draft
                $yys =$LineYS[133] + $hh; 
				$html .= " <rect x='{$LineXS[133]}' y='{$yys}' rx='{$LineXT[133]}' ry='{$LineYT[133]}' width='{$LineXE[133]}' height='{$LineYE[133]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$yys = $LineYS[134] + $hh; $yyt = $LineYT[134] + $hh; $yye = $LineYE[134] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[134]}' font-family='iskpota' x='{$LineXS[134]}' y='{$yys}'> {$LineS[134]} </text>
                            <text fill='#000000' font-size='{$LineFST[134]}' font-family='iskpota' x='{$LineXT[134]}' y='{$yyt}'> {$LineT[134]} </text>
                            <text fill='#000000' font-size='{$LineFSE[134]}' font-family='sans-serif' x='{$LineXE[134]}' y='{$yye}'> {$LineE[134]} </text>";
							
				//Payment Order Box
                $yys =$LineYS[135] + $hh; 
				$html .= " <rect x='{$LineXS[135]}' y='{$yys}' rx='{$LineXT[135]}' ry='{$LineYT[135]}' width='{$LineXE[135]}' height='{$LineYE[135]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$yys = $LineYS[136] + $hh; $yyt = $LineYT[136] + $hh; $yye = $LineYE[136] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[136]}' font-family='iskpota' x='{$LineXS[136]}' y='{$yys}'> {$LineS[136]} </text>
                            <text fill='#000000' font-size='{$LineFST[136]}' font-family='iskpota' x='{$LineXT[136]}' y='{$yyt}'> {$LineT[136]} </text>
                            <text fill='#000000' font-size='{$LineFSE[136]}' font-family='sans-serif' x='{$LineXE[136]}' y='{$yye}'> {$LineE[136]} </text>";
					
				//Internet Bank Box
                $yys =$LineYS[137] + $hh; 
				$html .= " <rect x='{$LineXS[137]}' y='{$yys}' rx='{$LineXT[137]}' ry='{$LineYT[137]}' width='{$LineXE[137]}' height='{$LineYE[137]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$yys = $LineYS[138] + $hh; $yyt = $LineYT[138] + $hh; $yye = $LineYE[138] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[138]}' font-family='iskpota' x='{$LineXS[138]}' y='{$yys}'> {$LineS[138]} </text>
                            <text fill='#000000' font-size='{$LineFST[138]}' font-family='iskpota' x='{$LineXT[138]}' y='{$yyt}'> {$LineT[138]} </text>
                            <text fill='#000000' font-size='{$LineFSE[138]}' font-family='sans-serif' x='{$LineXE[138]}' y='{$yye}'> {$LineE[138]} </text>";
							
                // Bank Draft Pay Order No
                $yys = $LineYS[139] + $hh; $yyt = $LineYT[139] + $hh; $yye = $LineYE[139] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[139]}' font-family='iskpota' x='{$LineXS[139]}' y='{$yys}'> {$LineS[139]} </text>
                            <text fill='#000000' font-size='{$LineFST[139]}' font-family='iskpota' x='{$LineXT[139]}' y='{$yyt}'> {$LineT[139]} </text>
                            <text fill='#000000' font-size='{$LineFSE[139]}' font-family='sans-serif' x='{$LineXE[139]}' y='{$yye}'> {$LineE[139]} </text>";
							
				$xx = $LineXS[140] - 27;
				$yys = $LineYS[140] + $hh +1;
				$fs = $LineFSS[140]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[140];
				$yys = $LineYS[140] + $hh;
				$fs = $LineFSS[140];
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[140]} </text>";	
									
				//Cant be use Cheques
				$yys = $LineYS[141] + $hh; $yyt = $LineYT[141] + $hh; $yye = $LineYE[141] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[141]}' font-family='iskpota' x='{$LineXS[141]}' y='{$yys}'> {$LineS[141]} </text>
                            <text fill='#000000' font-size='{$LineFST[141]}' font-family='iskpota' x='{$LineXT[141]}' y='{$yyt}'> {$LineT[141]} </text>
                            <text fill='#000000' font-size='{$LineFSE[141]}' font-family='sans-serif' x='{$LineXE[141]}' y='{$yye}'> {$LineE[141]} </text>";
							
				$yys = $LineYS[142] + $hh; $yyt = $LineYT[142] + $hh; $yye = $LineYE[142] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[142]}' font-family='iskpota' x='{$LineXS[142]}' y='{$yys}'> {$LineS[142]} </text>
                            <text fill='#000000' font-size='{$LineFST[142]}' font-family='iskpota' x='{$LineXT[142]}' y='{$yyt}'> {$LineT[142]} </text>
                            <text fill='#000000' font-size='{$LineFSE[142]}' font-family='sans-serif' x='{$LineXE[142]}' y='{$yye}'> {$LineE[142]} </text>";
				
				//Serial No
                $yys =$LineYS[144] + $hh; 
                $html .= " <rect x='{$LineXS[144]}' y='{$yys}' rx='{$LineXT[144]}' ry='{$LineYT[144]}' width='{$LineXE[144]}' height='{$LineYE[144]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $yys = $LineYS[145] + $hh; $yyt = $LineYT[145] + $hh; $yye = $LineYE[145] + $hh;                   
                $html .= " <text fill='#000000' font-size='{$LineFSS[145]}' font-family='iskpota' x='{$LineXS[145]}' y='{$yys}'> {$LineS[145]} </text>
                            <text fill='#000000' font-size='{$LineFST[145]}' font-family='iskpota' x='{$LineXT[145]}' y='{$yyt}'> {$LineT[145]} </text>
                            <text fill='#000000' font-size='{$LineFSE[145]}' font-family='sans-serif' x='{$LineXE[145]}' y='{$yye}'> {$LineE[145]} </text>";
							
				$xx = $LineXS[146] + 5;
				$yys = $LineYS[146] + $hh +0;
				$fs = $LineFSS[146]+1;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$payslipserial} </text>	";	
								
				// Bar Code ////////////////////////     
				$fnodir = str_replace("/", "_", $opno);
				$fnodir = str_replace(" ", "_", $fnodir);

				$payslipprepix = substr($fnodir, 0, 4); 
				$filenoyear    = substr($fnodir, 4, 2);

				$target_dir = ROOT_PATH_NOT . "/History/PaySlip/20" . $filenoyear . "/" . $payslipprepix . "/" . $fnodir . "/";
				$dirfilebc  = $target_dir . "BC_" . $fnodir . ".png";

				$dirfile_bc = "History/PaySlip/20" . $filenoyear . "/" . $payslipprepix . "/" . $fnodir . "/BC_" . $fnodir . ".png";

				/*if (file_exists($dirfilebc)) {
					$ALX = ($LineXS[146] ?? 0) + 173;
					$ALY = ($LineYS[146] ?? 0) - 40 + ($hh ?? 0) + 6;

					$html .= "<image x='{$ALX}' y='{$ALY}' width='180' height='42' xlink:href='{$dirfile_bc}' />";
				}*/
				if (file_exists($dirfilebc)) {
					$imageData = base64_encode(file_get_contents($dirfilebc));
					$base64Src = 'data:image/png;base64,' . $imageData;

					$ALX = ($LineXS[146] ?? 0) + 190;
					$ALY = ($LineYS[146] ?? 0) - 40 + ($hh ?? 0) + 6;

					$html .= "<image x='{$ALX}' y='{$ALY}' width='176' height='45' href='{$base64Src}' />";
				}
				
				//4th Row 3rd box Grantors Name and Address
                $yys =$LineYS[147] + $hh; 
                $html .= " <rect x='{$LineXS[147]}' y='{$yys}' rx='{$LineXT[147]}' ry='{$LineYT[147]}' width='{$LineXE[147]}' height='{$LineYE[147]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $yys = $LineYS[148] + $hh; $yyt = $LineYT[148] + $hh; $yye = $LineYE[148] + $hh;                    
                $html .= " <text fill='#000000' font-size='{$LineFSS[148]}' font-family='iskpota' x='{$LineXS[148]}' y='{$yys}'> {$LineS[148]} </text>
                            <text fill='#000000' font-size='{$LineFST[148]}' font-family='iskpota' x='{$LineXT[148]}' y='{$yyt}'> {$LineT[148]} </text>
                            <text fill='#000000' font-size='{$LineFSE[148]}' font-family='sans-serif' x='{$LineXE[148]}' y='{$yye}'> {$LineE[148]} </text>";
						
                $yys = $LineYS[149] + $hh; $yyt = $LineYT[149] + $hh; $yye = $LineYE[149] + $hh;                 
                $html .= " <text fill='#000000' font-size='{$LineFSS[149]}' font-family='iskpota' x='{$LineXS[149]}' y='{$yys}'> {$LineS[149]} </text>
                            <text fill='#000000' font-size='{$LineFST[149]}' font-family='iskpota' x='{$LineXT[149]}' y='{$yyt}'> {$LineT[149]} </text>
                            <text fill='#000000' font-size='{$LineFSE[149]}' font-family='sans-serif' x='{$LineXE[149]}' y='{$yye}'> {$LineE[149]} </text>";
				
				$xx = $LineXS[150] - 20; $yys = $LineYS[150] + $hh + 7; $fs = $LineFSS[150] + 7;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> } </text>";
				
				$na1 = $gtorname[2] ?? ''; 
				$na2 = $gtorname[5] ?? ''; 
				$na3 = $gtorname[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[150]+ $hh; $co_x = $LineXS[150]; $fs = $LineFSS[150]; 
                $inwords = $gtorname;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = [];
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 45 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 45 && $taxpadd1l1 < 90 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 90 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys + $hh;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = [];
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 45 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 45 && $taxpadd1l1 < 90 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 90 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x;
                    $taxname1Y = $yys + $hh;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
                    if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
                
				// Address				
                $yys = $LineYS[151] + $hh; $yyt = $LineYT[151] + $hh; $yye = $LineYE[151] + $hh;    
                
                $html .= " <text fill='#000000' font-size='{$LineFSS[151]}' font-family='iskpota' x='{$LineXS[151]}' y='{$yys}'> {$LineS[151]} </text>
                            <text fill='#000000' font-size='{$LineFST[151]}' font-family='iskpota' x='{$LineXT[151]}' y='{$yyt}'> {$LineT[151]} </text>
                            <text fill='#000000' font-size='{$LineFSE[151]}' font-family='sans-serif' x='{$LineXE[151]}' y='{$yye}'> {$LineE[151]} </text>";

				$xx = $LineXS[152] - 20; $yys = $LineYS[152] + $hh + 12; $fs = $LineFSS[152] + 12;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> } </text>";
						
				$na1 = $gtoradd1[2] ?? ''; 
				$na2 = $gtoradd1[5] ?? ''; 
				$na3 = $gtoradd1[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh; $co_x = $LineXS[152]; $fs = $LineFSS[152]; 
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";}
					
				$na1 = $gtoradd2[2] ?? ''; 
				$na2 = $gtoradd2[5] ?? ''; 
				$na3 = $gtoradd2[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh + $LineFSS[152] - 1; $co_x = $LineXS[152]; $fs = $LineFSS[152]; 
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";}
					
				$na1 = $gtoradd3[2] ?? ''; 
				$na2 = $gtoradd3[5] ?? ''; 
				$na3 = $gtoradd3[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh + $LineFSS[152] + $LineFSS[152] - 2; $co_x = $LineXS[152]; $fs = $LineFSS[152]; 
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>";}
					
					
					
					
					
					
					
                $html .= "
            </svg>
        </div>
    </div>";
   // $taxpadd1l= mb_strlen($inwords);
    // echo "ASD".$inwords."--".$taxpayadd11."--".$taxpayadd12."Lenth-".$taxpadd1l;
echo $html;


// 2. HTML -PDF 
$mpdf->WriteHTML($html);

// 3. Folder එකක Save කිරීම

//"saved_pdfs/";
$fileName = "Jou_" . $from_jouno . ".pdf";
$fullPath = $folderPath . $fileName;

if ($fromfilenodist === 'CDD') {
    // CDD නම්, ෆෝල්ඩරය පවතිනවා නම් පමණක් PDF එක සුරකියි
    if (file_exists($folderPath)) {
        $mpdf->Output($fullPath, \Mpdf\Output\Destination::FILE);
    }
} else {
    // CDD නොවන වෙනත් ඕනෑම අවස්ථාවක ෆෝල්ඩරය නැත්නම් සාදා PDF එක සුරකියි
    if (!file_exists($folderPath)) {
        mkdir($folderPath, 0777, true);
    }
   
    $mpdf->Output($fullPath, \Mpdf\Output\Destination::FILE);
}


    echo exit;


    
    echo "<div id=\"printableArea\">";
    
    echo "<div id=\"page-wrap\">";
    
    // 1st Para
    echo "<svg width= '$LineXS[99]' height='$LineYS[99]'>";
    $hh = 0;
    
    //Depositor's Copy
    $yy =$LineYS[100] + $hh;
    
    
    // 5th Row 1st box Deed No Date and .....
    $yy =$LineYS[153] + $hh;  echo "<rect rect x=\"$LineXS[153]\" y=\"$yy\" rx=\"$LineXT[153]\" ry=\"$LineYT[153]\" width=\"$LineXE[153]\" height=\"$LineYE[153]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    // Deed No
    
    $yy =$LineYS[154] + $hh; echo "<text fill='#000000' font-size='$LineFSS[154]' font-family='Verdana' x='$LineXS[154]' y='$yy' >".$LineS[154]."</text>"; 
    $yy =$LineYT[154] + $hh; echo "<text fill='#000000' font-size='$LineFST[154]' font-family='Verdana' x='$LineXT[154]' y='$yy' >".$LineT[154]."</text>"; 
    $yy =$LineYE[154] + $hh; echo "<text fill='#000000' font-size='$LineFSE[154]' font-family='Verdana' x='$LineXE[154]' y='$yy' >".$LineE[154]."</text>";  
    
    $yy =$LineYS[155] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[155]' font-family='Verdana' x='$LineXS[155]' y='$yy' >".$LineS[155]." ". $deedno."</text>"; 
    // Deed Date
    $yy =$LineYS[156] + $hh; echo "<text fill='#000000' font-size='$LineFSS[156]' font-family='Verdana' x='$LineXS[156]' y='$yy' >".$LineS[156]."</text>"; 
    $yy =$LineYT[156] + $hh; echo "<text fill='#000000' font-size='$LineFST[156]' font-family='Verdana' x='$LineXT[156]' y='$yy' >".$LineT[156]."</text>"; 
    $yy =$LineYE[156] + $hh; echo "<text fill='#000000' font-size='$LineFSE[156]' font-family='Verdana' x='$LineXE[156]' y='$yy' >".$LineE[156]."</text>";  
    
    $yy =$LineYS[157] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[157]' font-family='Verdana' x='$LineXS[157]' y='$yy' >".$LineS[157]." ". $deeddate."</text>"; 
    // Opinion No
    $yy =$LineYS[158] + $hh; echo "<text fill='#000000' font-size='$LineFSS[158]' font-family='Verdana' x='$LineXS[158]' y='$yy' >".$LineS[158]."</text>"; 
    $yy =$LineYT[158] + $hh; echo "<text fill='#000000' font-size='$LineFST[158]' font-family='Verdana' x='$LineXT[158]' y='$yy' >".$LineT[158]."</text>"; 
    $yy =$LineYE[158] + $hh; echo "<text fill='#000000' font-size='$LineFSE[158]' font-family='Verdana' x='$LineXE[158]' y='$yy' >".$LineE[158]."</text>";  
    
    $yy =$LineYS[159] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[159]' font-family='Verdana' x='$LineXS[159]' y='$yy' >".$LineS[159]." ". $fno."</text>"; 
     // LGA
    $yy =$LineYS[160] + $hh; echo "<text fill='#000000' font-size='$LineFSS[160]' font-family='Verdana' x='$LineXS[160]' y='$yy' >".$LineS[160]."</text>"; 
    $yy =$LineYT[160] + $hh; echo "<text fill='#000000' font-size='$LineFST[160]' font-family='Verdana' x='$LineXT[160]' y='$yy' >".$LineT[160]."</text>"; 
    $yy =$LineYE[160] + $hh; echo "<text fill='#000000' font-size='$LineFSE[160]' font-family='Verdana' x='$LineXE[160]' y='$yy' >".$LineE[160]."</text>";  
    
    $yy =$LineYS[161] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[161]' font-family='Verdana' x='$LineXS[161]' y='$yy' >$LineS[161]</text>"; 
    
    $na1 = $lgcna[2]; 
    $na2 = $lgcna[5]; 
    $na3 = $lgcna[8];
     $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z'  ) {
        $medium ='E';
    }
    if ( $na2 =='A' || $na2 =='B' || $na2 =='C' || $na2 =='D' || $na2 =='E' || $na2 =='F' || $na2 =='G' || $na2 =='H' || $na2 =='I' ||  $na2 =='J' || $na2 =='K' || $na2 =='L' || $na2 =='M' || $na2 =='N' || $na2 =='O' || $na2 =='P' || $na2 =='Q' || $na2 =='R' || $na2 =='S' || $na2 =='T' || $na2 =='U' || $na2 =='V' || $na2 =='W' || $na2 =='X' || $na2 =='Y' || $na2 =='Z'  || $na2 =='a' || $na2 =='b' || $na2 =='c' || $na2 =='d' || $na2 =='e' || $na2 =='f' || $na2 =='g' || $na2 =='h' || $na2 =='i' ||  $na2 =='j' || $na2 =='k' || $na2 =='l' || $na2 =='m' || $na2 =='n' || $na2 =='o' || $na2 =='p' || $na2 =='q' || $na2 =='r' || $na2 =='s' || $na2 =='t' || $na2 =='u' || $na2 =='v' || $na2 =='w' || $na2 =='x' || $na2 =='y' || $na2 =='z' ) {
        $medium ='E';
    }
    if ( $na3 =='A' || $na3 =='B' || $na3 =='C' || $na3 =='D' || $na3 =='E' || $na3 =='F' || $na3 =='G' || $na3 =='H' || $na3 =='I' ||  $na3 =='J' || $na3 =='K' || $na3 =='L' || $na3 =='M' || $na3 =='N' || $na3 =='O' || $na3 =='P' || $na3 =='Q' || $na3 =='R' || $na3 =='S' || $na3 =='T' || $na3 =='U' || $na3 =='V' || $na3 =='W' || $na3 =='X' || $na3 =='Y' || $na3 =='Z'  || $na3 =='a' || $na3 =='b' || $na3 =='c' || $na3 =='d' || $na3 =='e' || $na3 =='f' || $na3 =='g' || $na3 =='h' || $na3 =='i' ||  $na3 =='j' || $na3 =='k' || $na3 =='l' || $na3 =='m' || $na3 =='n' || $na3 =='o' || $na3 =='p' || $na3 =='q' || $na3 =='r' || $na3 =='s' || $na3 =='t' || $na3 =='u' || $na3 =='v' || $na3 =='w' || $na3 =='x' || $na3 =='y' || $na3 =='z' ) {
        $medium ='E';
    }
    
    $yy =$LineYS[161]; $co_x =$LineXS[161] + 20; $fs = $LineFSS[161] - 8; 
    $inwords=$lgcna;
    
    $na1 = substr($lgcna,0,1);
    $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z' ) {
        $medium ='E';
    }
    
    if ($medium =='S' || $medium =='T' ) {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <100 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=100 and $taxpadd1l1 <200 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=200 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x - 5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 5;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }
    
    else {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <25 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=25 and $taxpadd1l1 <70 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=70 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x -5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 5;}
    
        if ($taxpayadd11 <> ''){ 
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
    
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }

  
  
  
    // echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' >$lgcna</text>"; 
  
    // 5th Row 2nd box Grantees Name and Address
    $yy =$LineYS[162] + $hh;  echo "<rect rect x=\"$LineXS[162]\" y=\"$yy\" rx=\"$LineXT[162]\" ry=\"$LineYT[162]\" width=\"$LineXE[162]\" height=\"$LineYE[162]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    $yy =$LineYS[163] + $hh; echo "<text fill='#000000' font-size='$LineFSS[163]' font-family='Verdana' x='$LineXS[163]' y='$yy' >".$LineS[163]."</text>"; 
    $yy =$LineYT[163] + $hh; echo "<text fill='#000000' font-size='$LineFST[163]' font-family='Verdana' x='$LineXT[163]' y='$yy' >".$LineT[163]."</text>"; 
    $yy =$LineYE[163] + $hh; echo "<text fill='#000000' font-size='$LineFSE[163]' font-family='Verdana' x='$LineXE[163]' y='$yy' >".$LineE[163]."</text>";  
  
    $yy =$LineYS[164] + $hh; echo "<text fill='#000000' font-size='$LineFSS[164]' font-family='Verdana' x='$LineXS[164]' y='$yy' >".$LineS[164]."</text>"; 
    $yy =$LineYT[164] + $hh; echo "<text fill='#000000' font-size='$LineFST[164]' font-family='Verdana' x='$LineXT[164]' y='$yy' >".$LineT[164]."</text>"; 
    $yy =$LineYE[164] + $hh; echo "<text fill='#000000' font-size='$LineFSE[164]' font-family='Verdana' x='$LineXE[164]' y='$yy' >".$LineE[164]."</text>";  
    
   /* $xx = $LineXS[166] - 20;
    $yy = $LineYS[166] + $hh +7; 
    $fs = $LineFSS[166]+7;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[166] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[166]' font-family='Verdana' x='$LineXS[166]' y='$yy' >".$gteename."</text>"; */
    
    $xx = $LineXS[165] - 20;
    $yy = $LineYS[165] + $hh +7; 
    $fs = $LineFSS[165]+7;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    
    $na1 = $gteename[2]; 
    $na2 = $gteename[5]; 
    $na3 = $gteename[8];
     $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z'  ) {
        $medium ='E';
    }
    if ( $na2 =='A' || $na2 =='B' || $na2 =='C' || $na2 =='D' || $na2 =='E' || $na2 =='F' || $na2 =='G' || $na2 =='H' || $na2 =='I' ||  $na2 =='J' || $na2 =='K' || $na2 =='L' || $na2 =='M' || $na2 =='N' || $na2 =='O' || $na2 =='P' || $na2 =='Q' || $na2 =='R' || $na2 =='S' || $na2 =='T' || $na2 =='U' || $na2 =='V' || $na2 =='W' || $na2 =='X' || $na2 =='Y' || $na2 =='Z'  || $na2 =='a' || $na2 =='b' || $na2 =='c' || $na2 =='d' || $na2 =='e' || $na2 =='f' || $na2 =='g' || $na2 =='h' || $na2 =='i' ||  $na2 =='j' || $na2 =='k' || $na2 =='l' || $na2 =='m' || $na2 =='n' || $na2 =='o' || $na2 =='p' || $na2 =='q' || $na2 =='r' || $na2 =='s' || $na2 =='t' || $na2 =='u' || $na2 =='v' || $na2 =='w' || $na2 =='x' || $na2 =='y' || $na2 =='z' ) {
        $medium ='E';
    }
    if ( $na3 =='A' || $na3 =='B' || $na3 =='C' || $na3 =='D' || $na3 =='E' || $na3 =='F' || $na3 =='G' || $na3 =='H' || $na3 =='I' ||  $na3 =='J' || $na3 =='K' || $na3 =='L' || $na3 =='M' || $na3 =='N' || $na3 =='O' || $na3 =='P' || $na3 =='Q' || $na3 =='R' || $na3 =='S' || $na3 =='T' || $na3 =='U' || $na3 =='V' || $na3 =='W' || $na3 =='X' || $na3 =='Y' || $na3 =='Z'  || $na3 =='a' || $na3 =='b' || $na3 =='c' || $na3 =='d' || $na3 =='e' || $na3 =='f' || $na3 =='g' || $na3 =='h' || $na3 =='i' ||  $na3 =='j' || $na3 =='k' || $na3 =='l' || $na3 =='m' || $na3 =='n' || $na3 =='o' || $na3 =='p' || $na3 =='q' || $na3 =='r' || $na3 =='s' || $na3 =='t' || $na3 =='u' || $na3 =='v' || $na3 =='w' || $na3 =='x' || $na3 =='y' || $na3 =='z' ) {
        $medium ='E';
    }
    
    $yy =$LineYS[165] + 6; $co_x =$LineXS[165] + 5; $fs = $LineFSS[165]; 
    $inwords = $gteename;
    if ($medium =='S' || $medium =='T' ) {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <202 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=200 and $taxpadd1l1 <400 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=400 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x - 5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 8;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }
    
    else {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <40 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=40 and $taxpadd1l1 <80 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=80 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x -5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 8;}
    
        if ($taxpayadd11 <> ''){ 
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
    
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }
   
   
    $yy =$LineYS[166] + $hh; echo "<text fill='#000000' font-size='$LineFSS[166]' font-family='Verdana' x='$LineXS[166]' y='$yy' >".$LineS[166]."</text>"; 
    $yy =$LineYT[166] + $hh; echo "<text fill='#000000' font-size='$LineFST[166]' font-family='Verdana' x='$LineXT[166]' y='$yy' >".$LineT[166]."</text>"; 
    $yy =$LineYE[166] + $hh; echo "<text fill='#000000' font-size='$LineFSE[166]' font-family='Verdana' x='$LineXE[166]' y='$yy' >".$LineE[166]."</text>";  
    
    $xx = $LineXS[167] - 20;
    $yy = $LineYS[167] + $hh +15;
    $fs = $LineFSS[167]+15;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[167] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[167]' font-family='Verdana' x='$LineXS[167]' y='$yy' >".$gteeadd1."</text>"; 
    $yy =$LineYS[167] + $hh + $LineFSS[167]- 1;  echo "<text fill='#000000' font-size='$LineFSS[167]' font-family='Verdana' x='$LineXS[167]' y='$yy' >".$gteeadd2."</text>"; 
    $yy =$LineYS[167] + $hh + $LineFSS[167] + $LineFSS[167] - 2;  echo "<text fill='#000000' font-size='$LineFSS[167]' font-family='Verdana' x='$LineXS[167]' y='$yy' >".$gteeadd3."</text>"; 
  
  // 6th Row 1st box Amount
    $yy =$LineYS[169] + $hh;  echo "<rect rect x=\"$LineXS[169]\" y=\"$yy\" rx=\"$LineXT[169]\" ry=\"$LineYT[169]\" width=\"$LineXE[169]\" height=\"$LineYE[169]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
  
    $yy =$LineYS[170] + $hh; echo "<text fill='#000000' font-size='$LineFSS[170]' font-family='Verdana' x='$LineXS[170]' y='$yy' >".$LineS[170]."</text>"; 
    $yy =$LineYT[170] + $hh; echo "<text fill='#000000' font-size='$LineFST[170]' font-family='Verdana' x='$LineXT[170]' y='$yy' >".$LineT[170]."</text>"; 
    $yy =$LineYE[170] + $hh; echo "<text fill='#000000' font-size='$LineFSE[170]' font-family='Verdana' x='$LineXE[170]' y='$yy' >".$LineE[170]."</text>";  
    // Amount Box
    $yy =$LineYS[171] + $hh;  echo "<rect rect x=\"$LineXS[171]\" y=\"$yy\" rx=\"$LineXT[171]\" ry=\"$LineYT[171]\" width=\"$LineXE[171]\" height=\"$LineYE[171]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
  
    $yy =$LineYS[172] + $hh; echo "<text fill='#000000' font-size='$LineFSS[172]' font-family='Verdana' x='$LineXS[172]' y='$yy' >".$LineS[172]."</text>"; 
    $yy =$LineYT[172] + $hh; echo "<text fill='#000000' font-size='$LineFST[172]' font-family='Verdana' x='$LineXT[172]' y='$yy' >".$LineT[172]."</text>"; 
    $yy =$LineYE[172] + $hh; echo "<text fill='#000000' font-size='$LineFSE[172]' font-family='Verdana' x='$LineXE[172]' y='$yy' >".$LineE[172]."</text>";  
    $tax1 =number_format($sd, 2, '.', ',');
    $yy =$LineYS[173] + $hh; echo "<text fill='#000000' font-size='$LineFSS[173]' font-family='Verdana' x='$LineXS[173]' y='$yy' >".$tax1."</text>"; 
    // Amount in Words
    $yy =$LineYS[174] + $hh; echo "<text fill='#000000' font-size='$LineFSS[174]' font-family='Verdana' x='$LineXS[174]' y='$yy' >".$LineS[174]."</text>"; 
    $yy =$LineYT[174] + $hh; echo "<text fill='#000000' font-size='$LineFST[174]' font-family='Verdana' x='$LineXT[174]' y='$yy' >".$LineT[174]."</text>"; 
    $yy =$LineYE[174] + $hh; echo "<text fill='#000000' font-size='$LineFSE[174]' font-family='Verdana' x='$LineXE[174]' y='$yy' >".$LineE[174]."</text>";  
  
    $xx = $LineXS[175] - 20;
    $yy = $LineYS[175] + $hh +7;
    $fs = $LineFSS[175]+5;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    
    
       /* $yy =$LineYS[176]; $co_x =$LineXS[176]; $fs = $LineFSS[176]; $taxpayadd11 =''; $taxpayadd12=''; $taxpayadd12='';
        if ($bramed = 'si' || $bramed = 'ta' ) {
            $sdlet = "+ ".$sdlet;
            $sdlet = str_replace(" ","   ",$sdlet);
            $temp_s=mb_convert_encoding($sdlet,'UTF-8','UTF-8');
            $charlist=str_split($temp_s,3);
            $temp_a_len=count($charlist);
            for($i=0;$i<$temp_a_len;$i++){
                $charlist[$i]=mb_convert_encoding($charlist[$i],'UTF-8','UTF-8');
            }
            
            $lenbranch = strlen($sdlet);
        
            if ($temp_a_len <40 ){
                $taxpayadd11 = $sdlet; }
            else {
                for($i=0;$i<40;$i++){
                   $taxpayadd11 .=$charlist[$i];
                }
                for($i=40;$i<$temp_a_len;$i++){
                   $taxpayadd12 .=$charlist[$i];
                }
            }
            
            $taxname1X = $co_x;
            $taxname1Y = $yy + $hh;
            if ($taxpayadd11 <> '' && $taxpayadd12 =='' ){ $taxname1Y = $taxname1Y + 15;}
        
            if ($taxpayadd11 <> ''){ 
                $taxname1Y = $taxname1Y;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >$taxpayadd11</text>"; 
            }
            if ($taxpayadd12 <> ''){ 
                $taxname1Y = $taxname1Y + $fs;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' > -".$taxpayadd12."</text>"; 
            }
        }
        
        else {
            $lenbranch = strlen($sdlet);
        
            if ($lenbranch <20 ){
                $taxpayadd11 = $sdlet; }
            else {
                $taxpayadd11 = substr($sdlet, 0, 20);
                $taxpayadd12 = substr($sdlet, 21, $lenbranch-21);
            }
            
            $taxname1X = $co_x;
            $taxname1Y = $yy + $hh;
            if ($taxpayadd11 <> '' && $taxpayadd12 =='' ){ $taxname1Y = $taxname1Y + 15;}
        
            if ($taxpayadd11 <> ''){ 
                $taxname1Y = $taxname1Y;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >$taxpayadd11</text>"; 
            }
            if ($taxpayadd12 <> ''){ 
                $taxname1Y = $taxname1Y + $fs;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >- $taxpayadd12 </text>"; 
            }
        }
    */
    
    
    
    $na1 = $sdlet[2]; 
    $na2 = $sdlet[5]; 
    $na3 = $sdlet[8];
     $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z'  ) {
        $medium ='E';
    }
    if ( $na2 =='A' || $na2 =='B' || $na2 =='C' || $na2 =='D' || $na2 =='E' || $na2 =='F' || $na2 =='G' || $na2 =='H' || $na2 =='I' ||  $na2 =='J' || $na2 =='K' || $na2 =='L' || $na2 =='M' || $na2 =='N' || $na2 =='O' || $na2 =='P' || $na2 =='Q' || $na2 =='R' || $na2 =='S' || $na2 =='T' || $na2 =='U' || $na2 =='V' || $na2 =='W' || $na2 =='X' || $na2 =='Y' || $na2 =='Z'  || $na2 =='a' || $na2 =='b' || $na2 =='c' || $na2 =='d' || $na2 =='e' || $na2 =='f' || $na2 =='g' || $na2 =='h' || $na2 =='i' ||  $na2 =='j' || $na2 =='k' || $na2 =='l' || $na2 =='m' || $na2 =='n' || $na2 =='o' || $na2 =='p' || $na2 =='q' || $na2 =='r' || $na2 =='s' || $na2 =='t' || $na2 =='u' || $na2 =='v' || $na2 =='w' || $na2 =='x' || $na2 =='y' || $na2 =='z' ) {
        $medium ='E';
    }
    if ( $na3 =='A' || $na3 =='B' || $na3 =='C' || $na3 =='D' || $na3 =='E' || $na3 =='F' || $na3 =='G' || $na3 =='H' || $na3 =='I' ||  $na3 =='J' || $na3 =='K' || $na3 =='L' || $na3 =='M' || $na3 =='N' || $na3 =='O' || $na3 =='P' || $na3 =='Q' || $na3 =='R' || $na3 =='S' || $na3 =='T' || $na3 =='U' || $na3 =='V' || $na3 =='W' || $na3 =='X' || $na3 =='Y' || $na3 =='Z'  || $na3 =='a' || $na3 =='b' || $na3 =='c' || $na3 =='d' || $na3 =='e' || $na3 =='f' || $na3 =='g' || $na3 =='h' || $na3 =='i' ||  $na3 =='j' || $na3 =='k' || $na3 =='l' || $na3 =='m' || $na3 =='n' || $na3 =='o' || $na3 =='p' || $na3 =='q' || $na3 =='r' || $na3 =='s' || $na3 =='t' || $na3 =='u' || $na3 =='v' || $na3 =='w' || $na3 =='x' || $na3 =='y' || $na3 =='z' ) {
        $medium ='E';
    }
    
    $inwords=$sdlet;
    if ($medium =='S' || $medium =='T'  ) {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpayadd14 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <100 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=100 and $taxpadd1l1 <200 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=200 ){//and $taxpadd1l1 <300 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
            //if ($taxpadd1l1 >=300 ){
             //   $taxpayadd14 = $taxpayadd14." ".$taxpadd1[$xx]; }
        }
        
        $taxname1X = $LineXS[175] - 5;
        $taxname1Y = $LineYS[175] + $hh;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 05;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' > $taxpayadd11 </text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
        if ($taxpayadd14 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd14."</text>"; 
        }
    }
    
    else {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpayadd14 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <35 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=35 and $taxpadd1l1 <70 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=70 ){ //and $taxpadd1l1 <100 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
           // if ($taxpadd1l1 >=100 ){
             //   $taxpayadd14 = $taxpayadd14." ".$taxpadd1[$xx]; }
        }
        
        $taxname1X = $LineXE[175] -5;
        $taxname1Y = $LineYE[175] + $hh;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 05;}
    
        if ($taxpayadd11 <> ''){ 
            echo "<text fill='#000000' font-size='$LineFSE[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSE[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
    
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSE[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    
        if ($taxpayadd14 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSE[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd14."</text>"; 
        }
    }

    
   // $yy =$LineYS[176] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$LineXS[176]' y='$yy' >".$sdlet."</text>"; 
  
    // 6th Row 1st box Amount
    $yy =$LineYS[176] + $hh;  echo "<rect rect x=\"$LineXS[176]\" y=\"$yy\" rx=\"$LineXT[176]\" ry=\"$LineYT[176]\" width=\"$LineXE[176]\" height=\"$LineYE[176]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
  
    $yy =$LineYS[177] + $hh; echo "<text fill='#000000' font-size='$LineFSS[177]' font-family='Verdana' x='$LineXS[177]' y='$yy' >".$LineS[177]."</text>"; 
    $yy =$LineYT[177] + $hh; echo "<text fill='#000000' font-size='$LineFST[177]' font-family='Verdana' x='$LineXT[177]' y='$yy' >".$LineT[177]."</text>"; 
    $yy =$LineYE[177] + $hh; echo "<text fill='#000000' font-size='$LineFSE[177]' font-family='Verdana' x='$LineXE[177]' y='$yy' >".$LineE[177]."</text>";  
  
    $yy =$LineYS[178] + $hh; echo "<text fill='#000000' font-size='$LineFSS[178]' font-family='Verdana' x='$LineXS[178]' y='$yy' >".$LineS[178]."</text>"; 
    $yy =$LineYT[178] + $hh; echo "<text fill='#000000' font-size='$LineFST[178]' font-family='Verdana' x='$LineXT[178]' y='$yy' >".$LineT[178]."</text>"; 
    $yy =$LineYE[178] + $hh; echo "<text fill='#000000' font-size='$LineFSE[178]' font-family='Verdana' x='$LineXE[178]' y='$yy' >".$LineE[178]."</text>";  
    // Notary No
    $yy =$LineYS[179] + $hh; echo "<text fill='#000000' font-size='$LineFSS[179]' font-family='Verdana' x='$LineXS[179]' y='$yy' > $LineS[179] </text>"; 
    $yy =$LineYT[179] + $hh; echo "<text fill='#000000' font-size='$LineFST[179]' font-family='Verdana' x='$LineXT[179]' y='$yy' > $LineT[179] </text>"; 
    $yy =$LineYE[179] + $hh; echo "<text fill='#000000' font-size='$LineFSE[179]' font-family='Verdana' x='$LineXE[179]' y='$yy' > $LineE[179] </text>";  
  
    $yy =$LineYS[180] + $hh + 2; echo "<text fill='#000000' font-size='$LineFSS[180]' font-family='Verdana' x='$LineXS[180]' y='$yy' > $LineS[180] $notcode </text>"; 
    // Notary Name
    $yy =$LineYS[181] + $hh; echo "<text fill='#000000' font-size='$LineFSS[181]' font-family='Verdana' x='$LineXS[181]' y='$yy' > $LineS[181] </text>"; 
    $yy =$LineYT[181] + $hh; echo "<text fill='#000000' font-size='$LineFST[181]' font-family='Verdana' x='$LineXT[181]' y='$yy' > $LineT[181] </text>"; 
    $yy =$LineYE[181] + $hh; echo "<text fill='#000000' font-size='$LineFSE[181]' font-family='Verdana' x='$LineXE[181]' y='$yy' > $LineE[181] </text>";  
  
    $xx = $LineXS[182] - 20;
    $yy = $LineYS[182] + $hh + 7;
    $fs = $LineFSS[182] + 5;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy = $yy - 3;
    echo "<text fill='#000000' font-size='$LineFSS[182]' font-family='Verdana' x='$LineXS[182]' y='$yy' > $notna </text>"; 
    // Notary Address
    $yy =$LineYS[183] + $hh; echo "<text fill='#000000' font-size='$LineFSS[183]' font-family='Verdana' x='$LineXS[183]' y='$yy' > $LineS[183] </text>"; 
    $yy =$LineYT[183] + $hh; echo "<text fill='#000000' font-size='$LineFST[183]' font-family='Verdana' x='$LineXT[183]' y='$yy' > $LineT[183] </text>"; 
    $yy =$LineYE[183] + $hh; echo "<text fill='#000000' font-size='$LineFSE[183]' font-family='Verdana' x='$LineXE[183]' y='$yy' > $LineE[183] </text>";  
  
    $xx = $LineXS[184] - 20;
    $fs = $LineFSS[184] + 5;
    if ($notadd1 <> '' && $notadd2 <> '' && $notadd3 <> '' ) {
        $yy = $LineYS[184] + $hh + 7;
        echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
        $yy = $yy - 7;
        echo "<text fill='#000000' font-size='$LineFSS[184]' font-family='Verdana' x='$LineXS[184]' y='$yy' >$notadd1, $notadd2</text>"; 
        $yy = $yy + $LineFSS[184];
        echo "<text fill='#000000' font-size='$LineFSS[184]' font-family='Verdana' x='$LineXS[184]' y='$yy' >$notadd3 </text>"; 
    }
    else {
        $yy = $LineYS[184] + $hh + 7;
        echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
        $yy = $yy - 3;
        $yy =$LineYS[184] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[184]' font-family='Verdana' x='$LineXS[184]' y='$yy' > $notadd1, $notadd2, $notadd3 </text>"; 
    }
    /*
    $xx = $LineXS[185] - 20;
    $yy = $LineYS[185] + $hh + 7;
    $fs = $LineFSS[185] + 5;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    
    
    $na1 = substr($notadd,0,1);
    $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z' ) {
        $medium ='E';
    }
    
    $inwords=$notadd;
    if ($medium =='S' || $medium =='T'  ) {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <140 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            else {
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
        }
        
        $taxname1X = $LineXS[185] - 5;
        $taxname1Y = $LineYS[185] + $hh;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' ){ $taxname1Y = $taxname1Y + 05;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$LineFSS[185]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' > $taxpayadd11 </text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSS[185]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' > $taxpayadd12 </text>"; 
        }
    }
    
    else {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = '';  $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <40 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            else {
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
        }
        
        $taxname1X = $LineXE[185];
        $taxname1Y = $LineYE[185] + $hh;
        if ($taxpayadd11 <> '' && $taxpayadd12 ==''){ $taxname1Y = $taxname1Y + 05;}
    
        if ($taxpayadd11 <> ''){ 
            echo "<text fill='#000000' font-size='$LineFSE[185]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSE[185]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
    }

    */
    
    
   // $yy =$LineYS[185] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[185]' font-family='Verdana' x='$LineXS[185]' y='$yy' >".$notadd."</text>"; 
  
    // 7th Row 1st box Signature
    $yy =$LineYS[185] + $hh;  echo "<rect rect x=\"$LineXS[185]\" y=\"$yy\" rx=\"$LineXT[185]\" ry=\"$LineYT[185]\" width=\"$LineXE[185]\" height=\"$LineYE[185]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    $yy =$LineYS[186] + $hh; echo "<text fill='#000000' font-size='$LineFSS[186]' font-family='Verdana' x='$LineXS[186]' y='$yy' >".$LineS[186]."</text>"; 
    $yy =$LineYT[186] + $hh; echo "<text fill='#000000' font-size='$LineFST[186]' font-family='Verdana' x='$LineXT[186]' y='$yy' >".$LineT[186]."</text>"; 
    $yy =$LineYE[186] + $hh; echo "<text fill='#000000' font-size='$LineFSE[186]' font-family='Verdana' x='$LineXE[186]' y='$yy' >".$LineE[186]."</text>";  
    
    $yy =$LineYS[187] + $hh; echo "<text fill='#000000' font-size='$LineFSS[187]' font-family='Verdana' x='$LineXS[187]' y='$yy' >".$LineS[187]."</text>"; 
    $yy =$LineYT[187] + $hh; echo "<text fill='#000000' font-size='$LineFST[187]' font-family='Verdana' x='$LineXT[187]' y='$yy' >".$LineT[187]."</text>"; 
    $yy =$LineYE[187] + $hh; echo "<text fill='#000000' font-size='$LineFSE[187]' font-family='Verdana' x='$LineXE[187]' y='$yy' >".$LineE[187]."</text>";  
  
    $yy =$LineYS[188] + $hh; echo "<text fill='#000000' font-size='$LineFSS[188]' font-family='Verdana' x='$LineXS[188]' y='$yy' >".$LineS[188]."</text>"; 
    $yy =$LineYT[188] + $hh; echo "<text fill='#000000' font-size='$LineFST[188]' font-family='Verdana' x='$LineXT[188]' y='$yy' >".$LineT[188]."</text>"; 
    $yy =$LineYE[188] + $hh; echo "<text fill='#000000' font-size='$LineFSE[188]' font-family='Verdana' x='$LineXE[188]' y='$yy' >".$LineE[188]."</text>";  
  
    // Bank Officer Signature
    $yy =$LineYS[189] + $hh; echo "<text fill='#000000' font-size='$LineFSS[189]' font-family='Verdana' x='$LineXS[189]' y='$yy' >".$LineS[189]."</text>"; 
    $yy =$LineYT[189] + $hh; echo "<text fill='#000000' font-size='$LineFST[189]' font-family='Verdana' x='$LineXT[189]' y='$yy' >".$LineT[189]."</text>"; 
    $yy =$LineYE[189] + $hh; echo "<text fill='#000000' font-size='$LineFSE[189]' font-family='Verdana' x='$LineXE[189]' y='$yy' >".$LineE[189]."</text>";  
    
    $yy =$LineYS[190] + $hh; echo "<text fill='#000000' font-size='$LineFSS[190]' font-family='Verdana' x='$LineXS[190]' y='$yy' >".$LineS[190]."</text>"; 
    $yy =$LineYT[190] + $hh; echo "<text fill='#000000' font-size='$LineFST[190]' font-family='Verdana' x='$LineXT[190]' y='$yy' >".$LineT[190]."</text>"; 
    $yy =$LineYE[190] + $hh; echo "<text fill='#000000' font-size='$LineFSE[190]' font-family='Verdana' x='$LineXE[190]' y='$yy' >".$LineE[190]."</text>";  
  
    $yy =$LineYS[191] + $hh; echo "<text fill='#000000' font-size='$LineFSS[191]' font-family='Verdana' x='$LineXS[191]' y='$yy' >".$LineS[191]."</text>"; 
    $yy =$LineYT[191] + $hh; echo "<text fill='#000000' font-size='$LineFST[191]' font-family='Verdana' x='$LineXT[191]' y='$yy' >".$LineT[191]."</text>"; 
    $yy =$LineYE[191] + $hh; echo "<text fill='#000000' font-size='$LineFSE[191]' font-family='Verdana' x='$LineXE[191]' y='$yy' >".$LineE[191]."</text>";  
  
    // 8th Row 1st box Bank Use
    $yy =$LineYS[192] + $hh;  echo "<rect rect x=\"$LineXS[192]\" y=\"$yy\" rx=\"$LineXT[192]\" ry=\"$LineYT[192]\" width=\"$LineXE[192]\" height=\"$LineYE[192]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
  
  
    
    // GovPay
   // $yy =$LineYS[89] + $hh; echo "<text fill='#000000' font-size='$LineFSS[89]' font-family='Verdana' x='$LineXS[89]' y='$yy' >".$LineS[89]."</text>"; 
    
    $yy =$LineYS[254] + $hh; echo "<image x='$LineXS[254]' y=$yy width='60' height='50' xlink:href='http://spprd.lk/Web/Online/BC/Icon/Logo/govpay_logo.png' />";
    $govpay = $LineS[255] ." ". $LineS[256]." ".$payslipserial." ".$LineS[257]."".$tax1." ".$LineS[258];
   //if ($medium =='Si' || $medium =='Ta' ) {
       
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $govpay);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpayadd14 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <200 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=200 and $taxpadd1l1 <360 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=360 and $taxpadd1l1 <565 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
            if ($taxpadd1l1 >=565 ){
                $taxpayadd14 = $taxpayadd14." ".$taxpadd1[$xx]; }
        }
        
        $taxname1X = $LineXS[255];
        $taxname1Y = $LineYS[255] + $hh;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 15;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$LineFSS[256]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' textLength='670' lengthAdjust='spacingAndGlyphs' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y +14;
            echo "<text fill='#000000' font-size='$LineFSS[256]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' textLength='670' lengthAdjust='spacingAndGlyphs'>".$taxpayadd12."</text>"; 
        }
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y +14;
            echo "<text fill='#000000' font-size='$LineFSS[256]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' textLength='670' lengthAdjust='spacingAndGlyphs'>".$taxpayadd13."</text>"; 
        }
        if ($taxpayadd14 <> ''){ 
            $taxname1Y = $taxname1Y +14;
            echo "<text fill='#000000' font-size='$LineFSS[256]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd14."</text>"; 
        }    
    
  /*  
echo" <div class=\"1a\">..................................................................................................................................................................................................................................</div> ";
echo" <div class=\"1b\">.................. $LineS[78] .. $LineT[78] .. $LineE[78] .. $LineS[78] .................. </div> ";
echo" <div class=\"1a\">..................................................................................................................................................................................................................................</div> ";
*/
    //////////////////////// Customer Copy ///////////////////////////////////////////////////////////
    
     $hh = 560;
     //Depositor's Copy
     
    $yy =$LineYS[101] + $hh;
    echo " <rect rect x=\"$LineXS[101]\" y=$yy rx=\"$LineXT[101]\" ry=\"$LineYT[101]\" width=\"$LineXE[101]\" height=\"$LineYE[101]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    $xx =$LineXS[102] -$hh; $yy =$LineYS[102]; echo "<text x=$xx y=$yy font-size='$LineFSS[102]' transform='rotate(270 45 25)'>".$LineS[102]."</text>";
    $xx =$LineXT[102] -$hh; $yy =$LineYT[102]; echo "<text x=$xx y=$yy font-size='$LineFST[102]' transform='rotate(270 45 25)'>".$LineT[102]."</text>";
    $xx =$LineXE[102] -$hh; $yy =$LineYE[102]; echo "<text x=$xx y=$yy font-size='$LineFSE[102]' transform='rotate(270 45 25)'>".$LineE[102]."</text>";
    
    $xx =$LineXS[106] -$hh; $yy =$LineYS[106]; echo "<text x=$xx y=$yy font-size='$LineFSS[106]' transform='rotate(270 45 25)'>".$LineS[106]."</text>";
    $xx =$LineXT[106] -$hh; $yy =$LineYT[106]; echo "<text x=$xx y=$yy font-size='$LineFST[106]' transform='rotate(270 45 25)'>".$LineT[106]."</text>";
    $xx =$LineXE[106] -$hh; $yy =$LineYE[106]; echo "<text x=$xx y=$yy font-size='$LineFSE[106]' transform='rotate(270 45 25)'>".$LineE[106]."</text>";
    
    $xx =$LineXS[107] -$hh; $yy =$LineYS[107]; echo "<text x=$xx y=$yy font-size='$LineFSS[107]' transform='rotate(270 45 25)'>".$LineS[107]."</text>";
   
    //1st raw box - with Logo
    $yy =$LineYS[111] + $hh; echo "<rect rect x=\"$LineXS[111]\" y=$yy rx=\"$LineXT[111]\" ry=\"$LineYT[111]\" width=\"$LineXE[111]\" height=\"$LineYE[111]\" style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' />";
    $yy =$LineYS[112] + $hh; echo "<image x='$LineXS[112]' y=$yy width='60' height='45' xlink:href='http://spprd.lk/Web/Online/BC/Icon/Logo/Gov_Logo_L.png' />";

    $yy =$LineYS[113] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[113]' font-family='Verdana' x='$LineXS[113]' y=$yy >".$LineS[113]."</text>"; 
    $yy =$LineYT[113] + $hh; echo "<text fill='#000000' font-size='$LineFST[113]' font-family='Verdana' x='$LineXT[113]' y=$yy >".$LineT[113]."</text>"; 
    $yy =$LineYE[113] + $hh; echo "<text fill='#000000' font-size='$LineFSE[113]' font-family='Verdana' x='$LineXE[113]' y=$yy >".$LineE[113]."</text>"; 

    $yy =$LineYS[114] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[114]' font-family='Verdana' x='$LineXS[114]' y=$yy >".$LineS[114]."</text>"; 
    $yy =$LineYT[114] + $hh; echo "<text fill='#000000' font-size='$LineFST[114]' font-family='Verdana' x='$LineXT[114]' y=$yy >".$LineT[114]."</text>"; 
    $yy =$LineYE[114] + $hh; echo "<text fill='#000000' font-size='$LineFSE[114]' font-family='Verdana' x='$LineXE[114]' y=$yy >".$LineE[114]."</text>"; 

    //1st raw box - with Date and Branch
    $yy =$LineYS[115] + $hh; echo "<rect rect x=\"$LineXS[115]\" y=$yy rx=\"$LineXT[115]\" ry=\"$LineYT[115]\" width=\"$LineXE[115]\" height=\"$LineYE[115]\" style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' />";
    // Date
    $yy =$LineYS[116] + $hh; echo "<text fill='#000000' font-size='$LineFSS[116]' font-family='Verdana' x='$LineXS[116]' y='$yy' >".$LineS[116]."</text>"; 
    $yy =$LineYT[116] + $hh; echo "<text fill='#000000' font-size='$LineFST[116]' font-family='Verdana' x='$LineXT[116]' y='$yy' >".$LineT[116]."</text>"; 
    $yy =$LineYE[116] + $hh; echo "<text fill='#000000' font-size='$LineFSE[116]' font-family='Verdana' x='$LineXE[116]' y='$yy' >".$LineE[116]."</text>"; 
    $fs = $LineFSS[116]+2;
    $xx = $LineXE[116] +40;
    $yy = $LineYS[116] + $hh + 2;
    
    if ($adddate <= $paiddate) {
        echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > : ".$paiddate."</text>";
    }
    else {
        if ($adddate <> '0000-00-00' && $adddate <> ''   ){
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > : ".$adddate."</text>"; }
        else {
            if ($nowday =='0000-00-00' ||  $nowday ==''){
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > : .................. </text>"; }
            else {
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > : ".$nowday."</text>"; }
        }   
    }
    /*
    if ($nowday =='0000-00-00' ||  $nowday ==''){
        echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > : .................. </text>"; }
    else {
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > : ".$nowday."</text>"; }*/

    // Branch
    $yy =$LineYS[117] + $hh; echo "<text fill='#000000' font-size='$LineFSS[117]' font-family='Verdana' x='$LineXS[117]' y='$yy' >".$LineS[117]."</text>"; 
    $yy =$LineYT[117] + $hh;echo "<text fill='#000000' font-size='$LineFST[117]' font-family='Verdana' x='$LineXT[117]' y='$yy' >".$LineT[117]."</text>"; 
    $yy =$LineYE[117] + $hh; echo "<text fill='#000000' font-size='$LineFSE[117]' font-family='Verdana' x='$LineXE[117]' y='$yy' >".$LineE[117]."</text>"; 
    
    $xx = $LineXS[118] - 20;
    $yy = $LineYS[118] + $hh +12;
    $fs = $LineFSS[118]+12;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    if ($branch == '') {
        $yy =$LineYS[118] + $hh + $LineFSS[117]; echo "<text fill='#000000' font-size='$LineFSS[118]' font-family='Verdana' x='$LineXS[118]' y='$yy' >..................</text>"; }
    else {
        //$yy =$LineYS[118] + $hh + $LineFSS[117]; echo "<text fill='#000000' font-size='$LineFSS[118]' font-family='Verdana' x='$LineXS[118]' y='$yy' > ".$branch."</text>";  
       /* $yy =$LineYS[118]; $co_x =$LineXS[118]; $fs = $LineFSS[118]; $taxpayadd11 =''; $taxpayadd12='';
        if ($bramed = 'si' || $bramed = 'ta' ) {
            
            $temp_s=mb_convert_encoding($branch,'UTF-8','UTF-8');
            $charlist=str_split($temp_s,3);
            $temp_a_len=count($charlist);
            for($i=0;$i<$temp_a_len;$i++){
                $charlist[$i]=mb_convert_encoding($charlist[$i],'UTF-8','UTF-8');
            }
            
            $lenbranch = strlen($branch);
        
            if ($temp_a_len <12 ){
                $taxpayadd11 = $branch; }
            else {
                for($i=0;$i<12;$i++){
                   $taxpayadd11 .=$charlist[$i];
                }
                for($i=12;$i<$temp_a_len;$i++){
                   $taxpayadd12 .=$charlist[$i];
                }
            }
            
            $taxname1X = $co_x;
            $taxname1Y = $yy + $hh;
            if ($taxpayadd11 <> '' && $taxpayadd12 =='' ){ $taxname1Y = $taxname1Y + 15;}
        
            if ($taxpayadd11 <> ''){ 
                $taxname1Y = $taxname1Y;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >$taxpayadd11</text>"; 
            }
            if ($taxpayadd12 <> ''){ 
                $taxname1Y = $taxname1Y + $fs;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' > -".$taxpayadd12."</text>"; 
            }
        }
        
        else {
            $lenbranch = strlen($branch);
        
            if ($lenbranch <20 ){
                $taxpayadd11 = $branch; }
            else {
                $taxpayadd11 = substr($branch, 0, 20);
                $taxpayadd12 = substr($branch, 21, $lenbranch-21);
            }
            
            $taxname1X = $co_x;
            $taxname1Y = $yy + $hh;
            if ($taxpayadd11 <> '' && $taxpayadd12 =='' ){ $taxname1Y = $taxname1Y + 15;}
        
            if ($taxpayadd11 <> ''){ 
                $taxname1Y = $taxname1Y;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >$taxpayadd11</text>"; 
            }
            if ($taxpayadd12 <> ''){ 
                $taxname1Y = $taxname1Y + $fs;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >- $taxpayadd12 </text>"; 
            }
        }*/
        
        
        $yy =$LineYS[118]; $co_x =$LineXS[118]; $fs = $LineFSS[118]; 
        $inwords=$branch;
        if ($bramed =='si' || $bramed =='ta' ) {
            $taxpadd1[0] =''; $taxpadd1l[0] ='';
            $taxpadd1 = preg_split("/[\s]+/", $inwords);
        
            for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
                $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
            }
        
            $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpadd1l1 =0; 
            for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
                $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                if ($taxpadd1l1 <52 ){
                    $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
                if ($taxpadd1l1 >=52 and $taxpadd1l1 <200 ){
                    $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
                if ($taxpadd1l1 >=200 ){
                    $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
            }
            
            $taxname1X = $co_x;
            $taxname1Y = $yy + $hh;
            if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 15;}
        
            if ($taxpayadd11 <> ''){ 
                $taxname1Y = $taxname1Y;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
            }
            if ($taxpayadd12 <> ''){ 
                $taxname1Y = $taxname1Y + $fs;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
            }
            if ($taxpayadd13 <> ''){ 
                $taxname1Y = $taxname1Y + $fs;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
            }
        }
        
        else {
            $taxpadd1[0] =''; $taxpadd1l[0] ='';
            $taxpadd1 = preg_split("/[\s]+/", $inwords);
        
            for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
                $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
            }
        
            $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 =0; 
            for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
                $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                if ($taxpadd1l1 <25 ){
                    $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
                if ($taxpadd1l1 >=25 and $taxpadd1l1 <70 ){
                    $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
                if ($taxpadd1l1 >=70 ){
                    $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
            }
            
            $taxname1X = $co_x;
            $taxname1Y = $yy + $hh;
            if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 15;}
        
            if ($taxpayadd11 <> ''){ 
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
            }
        
            if ($taxpayadd12 <> ''){ 
                $taxname1Y = $taxname1Y + $fs;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
            }
        
            if ($taxpayadd13 <> ''){ 
                $taxname1Y = $taxname1Y + $fs;
                echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
            }
        }

    }
   
    //2nd raw 1st box 
    $yy =$LineYS[119] + $hh; echo "<rect rect x=\"$LineXS[119]\" y=\"$yy\" rx=\"$LineXT[119]\" ry=\"$LineYT[119]\" width=\"$LineXE[119]\" height=\"$LineYE[119]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    // Acount No
    $yy =$LineYS[120] + $hh; echo "<text fill='#000000' font-size='$LineFSS[120]' font-family='Verdana' x='$LineXS[120]' y='$yy' >".$LineS[120]."</text>"; 
    $yy =$LineYT[120] + $hh; echo "<text fill='#000000' font-size='$LineFST[120]' font-family='Verdana' x='$LineXT[120]' y='$yy' >".$LineT[120]."</text>"; 
    $yy =$LineYE[120] + $hh; echo "<text fill='#000000' font-size='$LineFSE[120]' font-family='Verdana' x='$LineXE[120]' y='$yy' >".$LineE[120]."</text>"; 


     //2nd raw 2nd box 
    $yy =$LineYS[121] + $hh;  echo "<rect rect x=\"$LineXS[121]\" y=\"$yy\" rx=\"$LineXT[121]\" ry=\"$LineYT[121]\" width=\"$LineXE[121]\" height=\"$LineYE[121]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    // BOC-Acc No 402478
    $yy =$LineYS[122] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[122]' font-family='Verdana' x='$LineXS[122]' y='$yy' >".$LineS[122]."</text>"; 
    $yy =$LineYT[122] + $hh;  echo "<text fill='#000000' font-size='$LineFST[122]' font-family='Verdana' x='$LineXT[122]' y='$yy' >".$LineT[122]."</text>"; 
    $yy =$LineYE[122] + $hh;  echo "<text fill='#000000' font-size='$LineFSE[122]' font-family='Verdana' x='$LineXE[122]' y='$yy' >".$LineE[122]."</text>";
    
    $xx = $LineXS[123] - 27;
    $yy = $LineYS[123] + $hh +1;
    $fs = $LineFSS[123]+13;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[123] + $hh;   echo "<text fill='#000000' font-size='$LineFSS[123]' font-family='Verdana' x='$LineXS[123]' y='$yy' >".$LineS[123]."</text>"; 
    
     //2nd raw 3rd box 
    $yy =$LineYS[124] + $hh;   echo "<rect rect x=\"$LineXS[124]\" y=\"$yy\" rx=\"$LineXT[124]\" ry=\"$LineYT[124]\" width=\"$LineXE[124]\" height=\"$LineYE[124]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    // PB-Acc No 21541
    $yy =$LineYS[125] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[125]' font-family='Verdana' x='$LineXS[125]' y='$yy' >".$LineS[125]."</text>"; 
    $yy =$LineYT[125] + $hh;  echo "<text fill='#000000' font-size='$LineFST[125]' font-family='Verdana' x='$LineXT[125]' y='$yy' >".$LineT[125]."</text>"; 
    $yy =$LineYE[125] + $hh;  echo "<text fill='#000000' font-size='$LineFSE[125]' font-family='Verdana' x='$LineXE[125]' y='$yy' >".$LineE[125]."</text>";  
    
    $xx = $LineXS[126] - 27;
    $yy = $LineYS[126] + $hh +1;
    $fs = $LineFSS[126]+13;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[126] + $hh;   echo "<text fill='#000000' font-size='$LineFSS[126]' font-family='Verdana' x='$LineXS[126]' y='$yy' >".$LineS[126]."</text>"; 
    
    
     //3rd raw 1st box
    $yy =$LineYS[127] + $hh;   echo "<rect rect x=\"$LineXS[127]\" y=\"$yy\" rx=\"$LineXT[127]\" ry=\"$LineYT[127]\" width=\"$LineXE[127]\" height=\"$LineYE[127]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    // PB-Acc No 21541
    $yy =$LineYS[128] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[128]' font-family='Verdana' x='$LineXS[128]' y='$yy' >".$LineS[128]."</text>"; 
    $yy =$LineYS[129] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[129]' font-family='Verdana' x='$LineXS[129]' y='$yy' >".$LineS[129]."</text>"; 
    $yy =$LineYT[128] + $hh;  echo "<text fill='#000000' font-size='$LineFST[128]' font-family='Verdana' x='$LineXT[128]' y='$yy' >".$LineT[128]."</text>"; 
    $yy =$LineYT[129] + $hh;  echo "<text fill='#000000' font-size='$LineFST[129]' font-family='Verdana' x='$LineXT[129]' y='$yy' >".$LineT[129]."</text>"; 
    $yy =$LineYE[128] + $hh;  echo "<text fill='#000000' font-size='$LineFSE[128]' font-family='Verdana' x='$LineXE[128]' y='$yy' >".$LineE[128]."</text>"; 
    $yy =$LineYE[129] + $hh;  echo "<text fill='#000000' font-size='$LineFSE[129]' font-family='Verdana' x='$LineXE[129]' y='$yy' >".$LineE[129]."</text>";  
  
    //4th raw 1st box - Payment Metord
    $yy =$LineYS[130] + $hh; echo "<rect rect x=\"$LineXS[130]\" y=\"$yy\" rx=\"$LineXT[130]\" ry=\"$LineYT[130]\" width=\"$LineXE[130]\" height=\"$LineYE[130]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
  
    $yy =$LineYS[131] + $hh; echo "<text fill='#000000' font-size='$LineFSS[131]' font-family='Verdana' x='$LineXS[131]' y='$yy' >".$LineS[131]."</text>"; 
    $yy =$LineYT[131] + $hh; echo "<text fill='#000000' font-size='$LineFST[131]' font-family='Verdana' x='$LineXT[131]' y='$yy' >".$LineT[131]."</text>"; 
    $yy =$LineYE[131] + $hh; echo "<text fill='#000000' font-size='$LineFSE[131]' font-family='Verdana' x='$LineXE[131]' y='$yy' >".$LineE[131]."</text>";  
    
    // Cashe Box
    $yy =$LineYS[132] + $hh; echo "<rect rect x=\"$LineXS[132]\" y=\"$yy\" rx=\"$LineXT[132]\" ry=\"$LineYT[132]\" width=\"$LineXE[132]\" height=\"$LineYE[132]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    $yy =$LineYS[133] + $hh; echo "<text fill='#000000' font-size='$LineFSS[133]' font-family='Verdana' x='$LineXS[133]' y='$yy' >".$LineS[133]."</text>"; 
    $yy =$LineYT[133] + $hh; echo "<text fill='#000000' font-size='$LineFST[133]' font-family='Verdana' x='$LineXT[133]' y='$yy' >".$LineT[133]."</text>"; 
    $yy =$LineYE[133] + $hh; echo "<text fill='#000000' font-size='$LineFSE[133]' font-family='Verdana' x='$LineXE[133]' y='$yy' >".$LineE[133]."</text>";  
    
     // Bank Draft Box
    $yy =$LineYS[134] + $hh; echo "<rect rect x=\"$LineXS[134]\" y=\"$yy\" rx=\"$LineXT[134]\" ry=\"$LineYT[134]\" width=\"$LineXE[134]\" height=\"$LineYE[134]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    $yy =$LineYS[135] + $hh; echo "<text fill='#000000' font-size='$LineFSS[135]' font-family='Verdana' x='$LineXS[135]' y='$yy' >".$LineS[135]."</text>"; 
    $yy =$LineYT[135] + $hh; echo "<text fill='#000000' font-size='$LineFST[135]' font-family='Verdana' x='$LineXT[135]' y='$yy' >".$LineT[135]."</text>"; 
    $yy =$LineYE[135] + $hh; echo "<text fill='#000000' font-size='$LineFSE[135]' font-family='Verdana' x='$LineXE[135]' y='$yy' >".$LineE[135]."</text>";  
    
     // Payment Order Box
    $yy =$LineYS[136] + $hh; echo "<rect rect x=\"$LineXS[136]\" y=\"$yy\" rx=\"$LineXT[136]\" ry=\"$LineYT[136]\" width=\"$LineXE[136]\" height=\"$LineYE[136]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    $yy =$LineYS[137] + $hh; echo "<text fill='#000000' font-size='$LineFSS[137]' font-family='Verdana' x='$LineXS[137]' y='$yy' >".$LineS[137]."</text>"; 
    $yy =$LineYT[137] + $hh; echo "<text fill='#000000' font-size='$LineFST[137]' font-family='Verdana' x='$LineXT[137]' y='$yy' >".$LineT[137]."</text>"; 
    $yy =$LineYE[137] + $hh; echo "<text fill='#000000' font-size='$LineFSE[137]' font-family='Verdana' x='$LineXE[137]' y='$yy' >".$LineE[137]."</text>";  
    
     // Internet Bank Box
    $yy =$LineYS[138] + $hh; echo "<rect rect x=\"$LineXS[138]\" y=\"$yy\" rx=\"$LineXT[138]\" ry=\"$LineYT[138]\" width=\"$LineXE[138]\" height=\"$LineYE[138]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    $yy =$LineYS[139] + $hh; echo "<text fill='#000000' font-size='$LineFSS[139]' font-family='Verdana' x='$LineXS[139]' y='$yy' >".$LineS[139]."</text>"; 
    $yy =$LineYT[139] + $hh; echo "<text fill='#000000' font-size='$LineFST[139]' font-family='Verdana' x='$LineXT[139]' y='$yy' >".$LineT[139]."</text>"; 
    $yy =$LineYE[139] + $hh; echo "<text fill='#000000' font-size='$LineFSE[139]' font-family='Verdana' x='$LineXE[139]' y='$yy' >".$LineE[139]."</text>";  
    
    // Bank Draft Pay Order No
    $yy =$LineYS[140] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[140]' font-family='Verdana' x='$LineXS[140]' y='$yy' >".$LineS[140]."</text>"; 
    $yy =$LineYT[140] + $hh;  echo "<text fill='#000000' font-size='$LineFST[140]' font-family='Verdana' x='$LineXT[140]' y='$yy' >".$LineT[140]."</text>"; 
    $yy =$LineYE[140] + $hh;  echo "<text fill='#000000' font-size='$LineFSE[140]' font-family='Verdana' x='$LineXE[140]' y='$yy' >".$LineE[140]."</text>";
    
    $xx = $LineXS[141] - 27;
    $yy = $LineYS[141] + $hh +1;
    $fs = $LineFSS[141]+13;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[141] + $hh;   echo "<text fill='#000000' font-size='$LineFSS[141]' font-family='Verdana' x='$LineXS[141]' y='$yy' >".$LineS[141]."</text>"; 
    
    // Cant be use Cheques
    $yy =$LineYS[142] + $hh; echo "<text fill='#000000' font-size='$LineFSS[142]' font-family='Verdana' x='$LineXS[142]' y='$yy' >".$LineS[142]."</text>"; 
    $yy =$LineYT[142] + $hh; echo "<text fill='#000000' font-size='$LineFST[142]' font-family='Verdana' x='$LineXT[142]' y='$yy' >".$LineT[142]."</text>"; 
    $yy =$LineYE[142] + $hh; echo "<text fill='#000000' font-size='$LineFSE[142]' font-family='Verdana' x='$LineXE[142]' y='$yy' >".$LineE[142]."</text>";  
    
    $yy =$LineYS[143] + $hh; echo "<text fill='#000000' font-size='$LineFSS[143]' font-family='Verdana' x='$LineXS[143]' y='$yy' >".$LineS[143]."</text>"; 
    $yy =$LineYT[143] + $hh; echo "<text fill='#000000' font-size='$LineFST[143]' font-family='Verdana' x='$LineXT[143]' y='$yy' >".$LineT[143]."</text>"; 
    $yy =$LineYE[143] + $hh; echo "<text fill='#000000' font-size='$LineFSE[143]' font-family='Verdana' x='$LineXE[143]' y='$yy' >".$LineE[143]."</text>";  
    
    // Serial No
    $yy =$LineYS[145] + $hh; echo "<rect rect x=\"$LineXS[145]\" y=\"$yy\" rx=\"$LineXT[145]\" ry=\"$LineYT[145]\" width=\"$LineXE[145]\" height=\"$LineYE[145]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    $yy =$LineYS[146] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[146]' font-family='Verdana' x='$LineXS[146]' y='$yy' >".$LineS[146]."</text>"; 
    $yy =$LineYT[146] + $hh;  echo "<text fill='#000000' font-size='$LineFST[146]' font-family='Verdana' x='$LineXT[146]' y='$yy' >".$LineT[146]."</text>"; 
    $yy =$LineYE[146] + $hh;  echo "<text fill='#000000' font-size='$LineFSE[146]' font-family='Verdana' x='$LineXE[146]' y='$yy' >".$LineE[146]."</text>";
    
    $xx = $LineXS[147] - 20;
    $yy = $LineYS[147] + $hh + 0;
    $fs = $LineFSS[147]+ 1;
    //echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[147] + $hh;   echo "<text fill='#000000' font-size='$LineFSS[147]' font-family='Verdana' x='$LineXS[147]' y='$yy' >".$payslipserial."</text>"; 
    
    // Bar Code ////////////////////////
    $fnodir = str_replace("/","_", $opno);
    $fnodir = str_replace(" ","_", $opno);
        
    $filenoyear = substr($fnodir,0,2);
    $paysliptype = substr($fnodir,2,1);
    // Set Directory    
    $target_dir = $pathspprd. "/notary/images/History/PaySlip/20".$filenoyear."/".$paysliptype."/".$fnodir."/";
    
    $dirfilebc = "".$target_dir."BC_".$fnodir.".png";
    $dirfile_bc = str_replace("/home/u654537059/domains/spprd.lk/public_html/notary","",$dirfilebc);
         
    if(file_exists("/home/u654537059/domains/spprd.lk/public_html/notary".$dirfile_bc)){
        $ALX = $LineXS[147] +173;
        $ALY = $LineYS[147]-40;
        $ALY = $ALY + $hh +6;
        
        echo "<image x='$ALX' y='$ALY' width='180' height='42' xlink:href='$dirfile_bc' />";
    }

    // 4th Row 3rd box Grantors Name and Address
    $yy =$LineYS[148] + $hh;  echo "<rect rect x=\"$LineXS[148]\" y=\"$yy\" rx=\"$LineXT[148]\" ry=\"$LineYT[148]\" width=\"$LineXE[148]\" height=\"$LineYE[148]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    $yy =$LineYS[149] + $hh; echo "<text fill='#000000' font-size='$LineFSS[149]' font-family='Verdana' x='$LineXS[149]' y='$yy' >".$LineS[149]."</text>"; 
    $yy =$LineYT[149] + $hh; echo "<text fill='#000000' font-size='$LineFST[149]' font-family='Verdana' x='$LineXT[149]' y='$yy' >".$LineT[149]."</text>"; 
    $yy =$LineYE[149] + $hh; echo "<text fill='#000000' font-size='$LineFSE[149]' font-family='Verdana' x='$LineXE[149]' y='$yy' >".$LineE[149]."</text>";  
  
    $yy =$LineYS[150] + $hh; echo "<text fill='#000000' font-size='$LineFSS[150]' font-family='Verdana' x='$LineXS[150]' y='$yy' >".$LineS[150]."</text>"; 
    $yy =$LineYT[150] + $hh; echo "<text fill='#000000' font-size='$LineFST[150]' font-family='Verdana' x='$LineXT[150]' y='$yy' >".$LineT[150]."</text>"; 
    $yy =$LineYE[150] + $hh; echo "<text fill='#000000' font-size='$LineFSE[150]' font-family='Verdana' x='$LineXE[150]' y='$yy' >".$LineE[150]."</text>";  
    
  /*  $xx = $LineXS[151] - 20;
    $yy = $LineYS[151] + $hh +7; 
    $fs = $LineFSS[151]+7;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[151] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[151]' font-family='Verdana' x='$LineXS[151]' y='$yy' >".$gtorname."</text>"; */
    
    $xx = $LineXS[151] - 20;
    $yy = $LineYS[151] + $hh +7; 
    $fs = $LineFSS[151]+7;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    // $yy =$LineYS[151] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[151]' font-family='Verdana' x='$LineXS[151]' y='$yy' >".$gtorname."</text>"; 
    
    $na1 = $gtorname[2]; 
    $na2 = $gtorname[5]; 
    $na3 = $gtorname[8];
     $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z'  ) {
        $medium ='E';
    }
    if ( $na2 =='A' || $na2 =='B' || $na2 =='C' || $na2 =='D' || $na2 =='E' || $na2 =='F' || $na2 =='G' || $na2 =='H' || $na2 =='I' ||  $na2 =='J' || $na2 =='K' || $na2 =='L' || $na2 =='M' || $na2 =='N' || $na2 =='O' || $na2 =='P' || $na2 =='Q' || $na2 =='R' || $na2 =='S' || $na2 =='T' || $na2 =='U' || $na2 =='V' || $na2 =='W' || $na2 =='X' || $na2 =='Y' || $na2 =='Z'  || $na2 =='a' || $na2 =='b' || $na2 =='c' || $na2 =='d' || $na2 =='e' || $na2 =='f' || $na2 =='g' || $na2 =='h' || $na2 =='i' ||  $na2 =='j' || $na2 =='k' || $na2 =='l' || $na2 =='m' || $na2 =='n' || $na2 =='o' || $na2 =='p' || $na2 =='q' || $na2 =='r' || $na2 =='s' || $na2 =='t' || $na2 =='u' || $na2 =='v' || $na2 =='w' || $na2 =='x' || $na2 =='y' || $na2 =='z' ) {
        $medium ='E';
    }
    if ( $na3 =='A' || $na3 =='B' || $na3 =='C' || $na3 =='D' || $na3 =='E' || $na3 =='F' || $na3 =='G' || $na3 =='H' || $na3 =='I' ||  $na3 =='J' || $na3 =='K' || $na3 =='L' || $na3 =='M' || $na3 =='N' || $na3 =='O' || $na3 =='P' || $na3 =='Q' || $na3 =='R' || $na3 =='S' || $na3 =='T' || $na3 =='U' || $na3 =='V' || $na3 =='W' || $na3 =='X' || $na3 =='Y' || $na3 =='Z'  || $na3 =='a' || $na3 =='b' || $na3 =='c' || $na3 =='d' || $na3 =='e' || $na3 =='f' || $na3 =='g' || $na3 =='h' || $na3 =='i' ||  $na3 =='j' || $na3 =='k' || $na3 =='l' || $na3 =='m' || $na3 =='n' || $na3 =='o' || $na3 =='p' || $na3 =='q' || $na3 =='r' || $na3 =='s' || $na3 =='t' || $na3 =='u' || $na3 =='v' || $na3 =='w' || $na3 =='x' || $na3 =='y' || $na3 =='z' ) {
        $medium ='E';
    }
    
    $yy =$LineYS[151] + 6; $co_x =$LineXS[151] + 5; $fs = $LineFSS[151]; 
    $inwords = $gtorname;
    if ($medium =='S' || $medium =='T' ) {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <202 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=200 and $taxpadd1l1 <400 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=400 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x - 5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 5;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }
    
    else {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <40 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=40 and $taxpadd1l1 <80 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=80 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x -5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 5;}
    
        if ($taxpayadd11 <> ''){ 
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
    
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }
   
    $yy =$LineYS[152] + $hh; echo "<text fill='#000000' font-size='$LineFSS[152]' font-family='Verdana' x='$LineXS[152]' y='$yy' >".$LineS[152]."</text>"; 
    $yy =$LineYT[152] + $hh; echo "<text fill='#000000' font-size='$LineFST[152]' font-family='Verdana' x='$LineXT[152]' y='$yy' >".$LineT[152]."</text>"; 
    $yy =$LineYE[152] + $hh; echo "<text fill='#000000' font-size='$LineFSE[152]' font-family='Verdana' x='$LineXE[152]' y='$yy' >".$LineE[152]."</text>";  
    
    $xx = $LineXS[153] - 20;
    $yy = $LineYS[153] + $hh +15;
    $fs = $LineFSS[153]+15;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[153] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[153]' font-family='Verdana' x='$LineXS[153]' y='$yy' >".$gtoradd1."</text>"; 
    $yy =$LineYS[153] + $hh + $LineFSS[153]- 1;  echo "<text fill='#000000' font-size='$LineFSS[153]' font-family='Verdana' x='$LineXS[153]' y='$yy' >".$gtoradd2."</text>"; 
    $yy =$LineYS[153] + $hh + $LineFSS[153] + $LineFSS[153] - 2;  echo "<text fill='#000000' font-size='$LineFSS[153]' font-family='Verdana' x='$LineXS[153]' y='$yy' >".$gtoradd3."</text>"; 
  
    // 5th Row 1st box Deed No Date and .....
    $yy =$LineYS[154] + $hh;  echo "<rect rect x=\"$LineXS[154]\" y=\"$yy\" rx=\"$LineXT[154]\" ry=\"$LineYT[154]\" width=\"$LineXE[154]\" height=\"$LineYE[154]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    // Deed No
    $yy =$LineYS[155] + $hh; echo "<text fill='#000000' font-size='$LineFSS[155]' font-family='Verdana' x='$LineXS[155]' y='$yy' >".$LineS[155]."</text>"; 
    $yy =$LineYT[155] + $hh; echo "<text fill='#000000' font-size='$LineFST[155]' font-family='Verdana' x='$LineXT[155]' y='$yy' >".$LineT[155]."</text>"; 
    $yy =$LineYE[155] + $hh; echo "<text fill='#000000' font-size='$LineFSE[155]' font-family='Verdana' x='$LineXE[155]' y='$yy' >".$LineE[155]."</text>";  
    
    $yy =$LineYS[156] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[156]' font-family='Verdana' x='$LineXS[156]' y='$yy' >".$LineS[156]." ". $deedno."</text>"; 
    // Deed Date
    $yy =$LineYS[157] + $hh; echo "<text fill='#000000' font-size='$LineFSS[157]' font-family='Verdana' x='$LineXS[157]' y='$yy' >".$LineS[157]."</text>"; 
    $yy =$LineYT[157] + $hh; echo "<text fill='#000000' font-size='$LineFST[157]' font-family='Verdana' x='$LineXT[157]' y='$yy' >".$LineT[157]."</text>"; 
    $yy =$LineYE[157] + $hh; echo "<text fill='#000000' font-size='$LineFSE[157]' font-family='Verdana' x='$LineXE[157]' y='$yy' >".$LineE[157]."</text>";  
    
    $yy =$LineYS[158] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[158]' font-family='Verdana' x='$LineXS[158]' y='$yy' >".$LineS[158]." ". $deeddate."</text>"; 
    // Opinion No
    $yy =$LineYS[159] + $hh; echo "<text fill='#000000' font-size='$LineFSS[159]' font-family='Verdana' x='$LineXS[159]' y='$yy' >".$LineS[159]."</text>"; 
    $yy =$LineYT[159] + $hh; echo "<text fill='#000000' font-size='$LineFST[159]' font-family='Verdana' x='$LineXT[159]' y='$yy' >".$LineT[159]."</text>"; 
    $yy =$LineYE[159] + $hh; echo "<text fill='#000000' font-size='$LineFSE[159]' font-family='Verdana' x='$LineXE[159]' y='$yy' >".$LineE[159]."</text>";  
    
    $yy =$LineYS[160] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[160]' font-family='Verdana' x='$LineXS[160]' y='$yy' >".$LineS[160]." ". $fno."</text>"; 
     // LGA
    $yy =$LineYS[161] + $hh; echo "<text fill='#000000' font-size='$LineFSS[161]' font-family='Verdana' x='$LineXS[161]' y='$yy' >".$LineS[161]."</text>"; 
    $yy =$LineYT[161] + $hh; echo "<text fill='#000000' font-size='$LineFST[161]' font-family='Verdana' x='$LineXT[161]' y='$yy' >".$LineT[161]."</text>"; 
    $yy =$LineYE[161] + $hh; echo "<text fill='#000000' font-size='$LineFSE[161]' font-family='Verdana' x='$LineXE[161]' y='$yy' >".$LineE[161]."</text>";  
    
    $yy =$LineYS[162] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[162]' font-family='Verdana' x='$LineXS[162]' y='$yy' >$LineS[162] </text>"; 
    
    $yy =$LineYS[162]; $co_x =$LineXS[162] + 20; $fs = $LineFSS[162] - 8; 
    
    $na1 = $lgcna[2]; 
    $na2 = $lgcna[5]; 
    $na3 = $lgcna[8];
     $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z'  ) {
        $medium ='E';
    }
    if ( $na2 =='A' || $na2 =='B' || $na2 =='C' || $na2 =='D' || $na2 =='E' || $na2 =='F' || $na2 =='G' || $na2 =='H' || $na2 =='I' ||  $na2 =='J' || $na2 =='K' || $na2 =='L' || $na2 =='M' || $na2 =='N' || $na2 =='O' || $na2 =='P' || $na2 =='Q' || $na2 =='R' || $na2 =='S' || $na2 =='T' || $na2 =='U' || $na2 =='V' || $na2 =='W' || $na2 =='X' || $na2 =='Y' || $na2 =='Z'  || $na2 =='a' || $na2 =='b' || $na2 =='c' || $na2 =='d' || $na2 =='e' || $na2 =='f' || $na2 =='g' || $na2 =='h' || $na2 =='i' ||  $na2 =='j' || $na2 =='k' || $na2 =='l' || $na2 =='m' || $na2 =='n' || $na2 =='o' || $na2 =='p' || $na2 =='q' || $na2 =='r' || $na2 =='s' || $na2 =='t' || $na2 =='u' || $na2 =='v' || $na2 =='w' || $na2 =='x' || $na2 =='y' || $na2 =='z' ) {
        $medium ='E';
    }
    if ( $na3 =='A' || $na3 =='B' || $na3 =='C' || $na3 =='D' || $na3 =='E' || $na3 =='F' || $na3 =='G' || $na3 =='H' || $na3 =='I' ||  $na3 =='J' || $na3 =='K' || $na3 =='L' || $na3 =='M' || $na3 =='N' || $na3 =='O' || $na3 =='P' || $na3 =='Q' || $na3 =='R' || $na3 =='S' || $na3 =='T' || $na3 =='U' || $na3 =='V' || $na3 =='W' || $na3 =='X' || $na3 =='Y' || $na3 =='Z'  || $na3 =='a' || $na3 =='b' || $na3 =='c' || $na3 =='d' || $na3 =='e' || $na3 =='f' || $na3 =='g' || $na3 =='h' || $na3 =='i' ||  $na3 =='j' || $na3 =='k' || $na3 =='l' || $na3 =='m' || $na3 =='n' || $na3 =='o' || $na3 =='p' || $na3 =='q' || $na3 =='r' || $na3 =='s' || $na3 =='t' || $na3 =='u' || $na3 =='v' || $na3 =='w' || $na3 =='x' || $na3 =='y' || $na3 =='z' ) {
        $medium ='E';
    }
    
    $inwords=$lgcna;
    if ($medium =='S' || $medium =='T' ) {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <52 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=52 and $taxpadd1l1 <200 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=200 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x - 5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 05;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }
    
    else {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <25 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=25 and $taxpadd1l1 <70 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=70 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x -5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 05;}
    
        if ($taxpayadd11 <> ''){ 
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
    
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }


  
    // 5th Row 2nd box Grantees Name and Address
    $yy =$LineYS[163] + $hh;  echo "<rect rect x=\"$LineXS[163]\" y=\"$yy\" rx=\"$LineXT[163]\" ry=\"$LineYT[163]\" width=\"$LineXE[163]\" height=\"$LineYE[163]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    $yy =$LineYS[164] + $hh; echo "<text fill='#000000' font-size='$LineFSS[164]' font-family='Verdana' x='$LineXS[164]' y='$yy' >".$LineS[164]."</text>"; 
    $yy =$LineYT[164] + $hh; echo "<text fill='#000000' font-size='$LineFST[164]' font-family='Verdana' x='$LineXT[164]' y='$yy' >".$LineT[164]."</text>"; 
    $yy =$LineYE[164] + $hh; echo "<text fill='#000000' font-size='$LineFSE[164]' font-family='Verdana' x='$LineXE[164]' y='$yy' >".$LineE[164]."</text>";  
  
    $yy =$LineYS[165] + $hh; echo "<text fill='#000000' font-size='$LineFSS[165]' font-family='Verdana' x='$LineXS[165]' y='$yy' >".$LineS[165]."</text>"; 
    $yy =$LineYT[165] + $hh; echo "<text fill='#000000' font-size='$LineFST[165]' font-family='Verdana' x='$LineXT[165]' y='$yy' >".$LineT[165]."</text>"; 
    $yy =$LineYE[165] + $hh; echo "<text fill='#000000' font-size='$LineFSE[165]' font-family='Verdana' x='$LineXE[165]' y='$yy' >".$LineE[165]."</text>";  
    
    /*$xx = $LineXS[166] - 20;
    $yy = $LineYS[166] + $hh +7; 
    $fs = $LineFSS[166]+7;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[166] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[166]' font-family='Verdana' x='$LineXS[166]' y='$yy' >".$gteename."</text>"; */
    
    $xx = $LineXS[166] - 20;
    $yy = $LineYS[166] + $hh +7; 
    $fs = $LineFSS[166]+7;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    
    $na1 = $gteename[2]; 
    $na2 = $gteename[5]; 
    $na3 = $gteename[8];
     $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z'  ) {
        $medium ='E';
    }
    if ( $na2 =='A' || $na2 =='B' || $na2 =='C' || $na2 =='D' || $na2 =='E' || $na2 =='F' || $na2 =='G' || $na2 =='H' || $na2 =='I' ||  $na2 =='J' || $na2 =='K' || $na2 =='L' || $na2 =='M' || $na2 =='N' || $na2 =='O' || $na2 =='P' || $na2 =='Q' || $na2 =='R' || $na2 =='S' || $na2 =='T' || $na2 =='U' || $na2 =='V' || $na2 =='W' || $na2 =='X' || $na2 =='Y' || $na2 =='Z'  || $na2 =='a' || $na2 =='b' || $na2 =='c' || $na2 =='d' || $na2 =='e' || $na2 =='f' || $na2 =='g' || $na2 =='h' || $na2 =='i' ||  $na2 =='j' || $na2 =='k' || $na2 =='l' || $na2 =='m' || $na2 =='n' || $na2 =='o' || $na2 =='p' || $na2 =='q' || $na2 =='r' || $na2 =='s' || $na2 =='t' || $na2 =='u' || $na2 =='v' || $na2 =='w' || $na2 =='x' || $na2 =='y' || $na2 =='z' ) {
        $medium ='E';
    }
    if ( $na3 =='A' || $na3 =='B' || $na3 =='C' || $na3 =='D' || $na3 =='E' || $na3 =='F' || $na3 =='G' || $na3 =='H' || $na3 =='I' ||  $na3 =='J' || $na3 =='K' || $na3 =='L' || $na3 =='M' || $na3 =='N' || $na3 =='O' || $na3 =='P' || $na3 =='Q' || $na3 =='R' || $na3 =='S' || $na3 =='T' || $na3 =='U' || $na3 =='V' || $na3 =='W' || $na3 =='X' || $na3 =='Y' || $na3 =='Z'  || $na3 =='a' || $na3 =='b' || $na3 =='c' || $na3 =='d' || $na3 =='e' || $na3 =='f' || $na3 =='g' || $na3 =='h' || $na3 =='i' ||  $na3 =='j' || $na3 =='k' || $na3 =='l' || $na3 =='m' || $na3 =='n' || $na3 =='o' || $na3 =='p' || $na3 =='q' || $na3 =='r' || $na3 =='s' || $na3 =='t' || $na3 =='u' || $na3 =='v' || $na3 =='w' || $na3 =='x' || $na3 =='y' || $na3 =='z' ) {
        $medium ='E';
    }
    
    $yy =$LineYS[166] + 6; $co_x =$LineXS[166] + 5; $fs = $LineFSS[166]; 
    $inwords = $gteename;
    if ($medium =='S' || $medium =='T' ) {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <202 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=200 and $taxpadd1l1 <400 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=400 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x - 5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 8;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }
    
    else {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <40 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=40 and $taxpadd1l1 <80 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=80 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
        }
        
        $taxname1X = $co_x -5;
        $taxname1Y = $yy + $hh-8;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 8;}
    
        if ($taxpayadd11 <> ''){ 
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
    
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y + $fs;
            echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    }
   
   
    $yy =$LineYS[167] + $hh; echo "<text fill='#000000' font-size='$LineFSS[167]' font-family='Verdana' x='$LineXS[167]' y='$yy' >".$LineS[167]."</text>"; 
    $yy =$LineYT[167] + $hh; echo "<text fill='#000000' font-size='$LineFST[167]' font-family='Verdana' x='$LineXT[167]' y='$yy' >".$LineT[167]."</text>"; 
    $yy =$LineYE[167] + $hh; echo "<text fill='#000000' font-size='$LineFSE[167]' font-family='Verdana' x='$LineXE[167]' y='$yy' >".$LineE[167]."</text>";  
    
    $xx = $LineXS[168] - 20;
    $yy = $LineYS[168] + $hh +15;
    $fs = $LineFSS[168]+15;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy =$LineYS[168] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[168]' font-family='Verdana' x='$LineXS[168]' y='$yy' >".$gteeadd1."</text>"; 
    $yy =$LineYS[168] + $hh + $LineFSS[168]- 1;  echo "<text fill='#000000' font-size='$LineFSS[168]' font-family='Verdana' x='$LineXS[168]' y='$yy' >".$gteeadd2."</text>"; 
    $yy =$LineYS[168] + $hh + $LineFSS[168] + $LineFSS[168] - 2;  echo "<text fill='#000000' font-size='$LineFSS[168]' font-family='Verdana' x='$LineXS[168]' y='$yy' >".$gteeadd3."</text>"; 
  
  // 6th Row 1st box Amount
    $yy =$LineYS[170] + $hh;  echo "<rect rect x=\"$LineXS[170]\" y=\"$yy\" rx=\"$LineXT[170]\" ry=\"$LineYT[170]\" width=\"$LineXE[170]\" height=\"$LineYE[170]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
  
    $yy =$LineYS[171] + $hh; echo "<text fill='#000000' font-size='$LineFSS[171]' font-family='Verdana' x='$LineXS[171]' y='$yy' >".$LineS[171]."</text>"; 
    $yy =$LineYT[171] + $hh; echo "<text fill='#000000' font-size='$LineFST[171]' font-family='Verdana' x='$LineXT[171]' y='$yy' >".$LineT[171]."</text>"; 
    $yy =$LineYE[171] + $hh; echo "<text fill='#000000' font-size='$LineFSE[171]' font-family='Verdana' x='$LineXE[171]' y='$yy' >".$LineE[171]."</text>";  
    // Amount Box
    $yy =$LineYS[172] + $hh;  echo "<rect rect x=\"$LineXS[172]\" y=\"$yy\" rx=\"$LineXT[172]\" ry=\"$LineYT[172]\" width=\"$LineXE[172]\" height=\"$LineYE[172]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
  
    $yy =$LineYS[173] + $hh; echo "<text fill='#000000' font-size='$LineFSS[173]' font-family='Verdana' x='$LineXS[173]' y='$yy' >".$LineS[173]."</text>"; 
    $yy =$LineYT[173] + $hh; echo "<text fill='#000000' font-size='$LineFST[173]' font-family='Verdana' x='$LineXT[173]' y='$yy' >".$LineT[173]."</text>"; 
    $yy =$LineYE[173] + $hh; echo "<text fill='#000000' font-size='$LineFSE[173]' font-family='Verdana' x='$LineXE[173]' y='$yy' >".$LineE[173]."</text>";  
    $tax1 =number_format($sd, 2, '.', ',');
    $yy =$LineYS[174] + $hh; echo "<text fill='#000000' font-size='$LineFSS[174]' font-family='Verdana' x='$LineXS[174]' y='$yy' >".$tax1."</text>"; 
    // Amount in Words
    $yy =$LineYS[175] + $hh; echo "<text fill='#000000' font-size='$LineFSS[175]' font-family='Verdana' x='$LineXS[175]' y='$yy' >".$LineS[175]."</text>"; 
    $yy =$LineYT[175] + $hh; echo "<text fill='#000000' font-size='$LineFST[175]' font-family='Verdana' x='$LineXT[175]' y='$yy' >".$LineT[175]."</text>"; 
    $yy =$LineYE[175] + $hh; echo "<text fill='#000000' font-size='$LineFSE[175]' font-family='Verdana' x='$LineXE[175]' y='$yy' >".$LineE[175]."</text>";  
  
    $xx = $LineXS[176] - 20;
    $yy = $LineYS[176] + $hh +7;
    $fs = $LineFSS[176]+5;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    
    $na1 = $sdlet[2]; 
    $na2 = $sdlet[5]; 
    $na3 = $sdlet[8];
     $medium ='S';
    if ( $na1 =='A' || $na1 =='B' || $na1 =='C' || $na1 =='D' || $na1 =='E' || $na1 =='F' || $na1 =='G' || $na1 =='H' || $na1 =='I' ||  $na1 =='J' || $na1 =='K' || $na1 =='L' || $na1 =='M' || $na1 =='N' || $na1 =='O' || $na1 =='P' || $na1 =='Q' || $na1 =='R' || $na1 =='S' || $na1 =='T' || $na1 =='U' || $na1 =='V' || $na1 =='W' || $na1 =='X' || $na1 =='Y' || $na1 =='Z' || $na1 =='a' || $na1 =='b' || $na1 =='c' || $na1 =='d' || $na1 =='e' || $na1 =='f' || $na1 =='g' || $na1 =='h' || $na1 =='i' ||  $na1 =='j' || $na1 =='k' || $na1 =='l' || $na1 =='m' || $na1 =='n' || $na1 =='o' || $na1 =='p' || $na1 =='q' || $na1 =='r' || $na1 =='s' || $na1 =='t' || $na1 =='u' || $na1 =='v' || $na1 =='w' || $na1 =='x' || $na1 =='y' || $na1 =='z'  ) {
        $medium ='E';
    }
    if ( $na2 =='A' || $na2 =='B' || $na2 =='C' || $na2 =='D' || $na2 =='E' || $na2 =='F' || $na2 =='G' || $na2 =='H' || $na2 =='I' ||  $na2 =='J' || $na2 =='K' || $na2 =='L' || $na2 =='M' || $na2 =='N' || $na2 =='O' || $na2 =='P' || $na2 =='Q' || $na2 =='R' || $na2 =='S' || $na2 =='T' || $na2 =='U' || $na2 =='V' || $na2 =='W' || $na2 =='X' || $na2 =='Y' || $na2 =='Z'  || $na2 =='a' || $na2 =='b' || $na2 =='c' || $na2 =='d' || $na2 =='e' || $na2 =='f' || $na2 =='g' || $na2 =='h' || $na2 =='i' ||  $na2 =='j' || $na2 =='k' || $na2 =='l' || $na2 =='m' || $na2 =='n' || $na2 =='o' || $na2 =='p' || $na2 =='q' || $na2 =='r' || $na2 =='s' || $na2 =='t' || $na2 =='u' || $na2 =='v' || $na2 =='w' || $na2 =='x' || $na2 =='y' || $na2 =='z' ) {
        $medium ='E';
    }
    if ( $na3 =='A' || $na3 =='B' || $na3 =='C' || $na3 =='D' || $na3 =='E' || $na3 =='F' || $na3 =='G' || $na3 =='H' || $na3 =='I' ||  $na3 =='J' || $na3 =='K' || $na3 =='L' || $na3 =='M' || $na3 =='N' || $na3 =='O' || $na3 =='P' || $na3 =='Q' || $na3 =='R' || $na3 =='S' || $na3 =='T' || $na3 =='U' || $na3 =='V' || $na3 =='W' || $na3 =='X' || $na3 =='Y' || $na3 =='Z'  || $na3 =='a' || $na3 =='b' || $na3 =='c' || $na3 =='d' || $na3 =='e' || $na3 =='f' || $na3 =='g' || $na3 =='h' || $na3 =='i' ||  $na3 =='j' || $na3 =='k' || $na3 =='l' || $na3 =='m' || $na3 =='n' || $na3 =='o' || $na3 =='p' || $na3 =='q' || $na3 =='r' || $na3 =='s' || $na3 =='t' || $na3 =='u' || $na3 =='v' || $na3 =='w' || $na3 =='x' || $na3 =='y' || $na3 =='z' ) {
        $medium ='E';
    }
    
    
    $inwords=$sdlet;
    if ($medium =='S' || $medium =='T' ) {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpayadd14 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <100 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=100 and $taxpadd1l1 <200 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=200){// and $taxpadd1l1 <300 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
           // if ($taxpadd1l1 >=300 ){
           //     $taxpayadd14 = $taxpayadd14." ".$taxpadd1[$xx]; }
        }
        
        $taxname1X = $LineXS[176] - 5;
        $taxname1Y = $LineYS[176] + $hh;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 05;}
    
        if ($taxpayadd11 <> ''){ 
            $taxname1Y = $taxname1Y;
            echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
        if ($taxpayadd14 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd14."</text>"; 
        }
    }
    
    else {
        $taxpadd1[0] =''; $taxpadd1l[0] ='';
        $taxpadd1 = preg_split("/[\s]+/", $inwords);
    
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l[$xx] = strlen($taxpadd1[$xx]);
        }
    
        $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = ''; $taxpayadd14 = ''; $taxpadd1l1 =0; 
        for ($xx =0; $xx <= sizeof($taxpadd1)-1; $xx++) {
            $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
            if ($taxpadd1l1 <35 ){
                $taxpayadd11 = $taxpayadd11." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=35 and $taxpadd1l1 <70 ){
                $taxpayadd12 = $taxpayadd12." ".$taxpadd1[$xx]; }
            if ($taxpadd1l1 >=70 ){//and $taxpadd1l1 <100 ){
                $taxpayadd13 = $taxpayadd13." ".$taxpadd1[$xx]; }  
           // if ($taxpadd1l1 >=100 ){
            //    $taxpayadd14 = $taxpayadd14." ".$taxpadd1[$xx]; }
        }
        
        $taxname1X = $LineXE[176] -5;
        $taxname1Y = $LineYE[176] + $hh;
        if ($taxpayadd11 <> '' && $taxpayadd12 =='' && $taxpayadd13 == ''){ $taxname1Y = $taxname1Y + 05;}
    
        if ($taxpayadd11 <> ''){ 
            echo "<text fill='#000000' font-size='$LineFSE[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd11."</text>"; 
        }
    
        if ($taxpayadd12 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSE[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd12."</text>"; 
        }
    
        if ($taxpayadd13 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSE[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd13."</text>"; 
        }
    
        if ($taxpayadd14 <> ''){ 
            $taxname1Y = $taxname1Y +10;
            echo "<text fill='#000000' font-size='$LineFSE[176]' font-family='Verdana' x='$taxname1X' y='$taxname1Y' >".$taxpayadd14."</text>"; 
        }
    }

    
   // $yy =$LineYS[176] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[176]' font-family='Verdana' x='$LineXS[176]' y='$yy' >".$sdlet."</text>"; 
  
    // 6th Row 1st box Amount
    $yy =$LineYS[177] + $hh;  echo "<rect rect x=\"$LineXS[177]\" y=\"$yy\" rx=\"$LineXT[177]\" ry=\"$LineYT[177]\" width=\"$LineXE[177]\" height=\"$LineYE[177]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
  
    $yy =$LineYS[178] + $hh; echo "<text fill='#000000' font-size='$LineFSS[178]' font-family='Verdana' x='$LineXS[178]' y='$yy' >".$LineS[178]."</text>"; 
    $yy =$LineYT[178] + $hh; echo "<text fill='#000000' font-size='$LineFST[178]' font-family='Verdana' x='$LineXT[178]' y='$yy' >".$LineT[178]."</text>"; 
    $yy =$LineYE[178] + $hh; echo "<text fill='#000000' font-size='$LineFSE[178]' font-family='Verdana' x='$LineXE[178]' y='$yy' >".$LineE[178]."</text>";  
  
    $yy =$LineYS[179] + $hh; echo "<text fill='#000000' font-size='$LineFSS[179]' font-family='Verdana' x='$LineXS[179]' y='$yy' >".$LineS[179]."</text>"; 
    $yy =$LineYT[179] + $hh; echo "<text fill='#000000' font-size='$LineFST[179]' font-family='Verdana' x='$LineXT[179]' y='$yy' >".$LineT[179]."</text>"; 
    $yy =$LineYE[179] + $hh; echo "<text fill='#000000' font-size='$LineFSE[179]' font-family='Verdana' x='$LineXE[179]' y='$yy' >".$LineE[179]."</text>";  
    // Notary No
    $yy =$LineYS[180] + $hh; echo "<text fill='#000000' font-size='$LineFSS[180]' font-family='Verdana' x='$LineXS[180]' y='$yy' >".$LineS[180]."</text>"; 
    $yy =$LineYT[180] + $hh; echo "<text fill='#000000' font-size='$LineFST[180]' font-family='Verdana' x='$LineXT[180]' y='$yy' >".$LineT[180]."</text>"; 
    $yy =$LineYE[180] + $hh; echo "<text fill='#000000' font-size='$LineFSE[180]' font-family='Verdana' x='$LineXE[180]' y='$yy' >".$LineE[180]."</text>";  
  
    $yy =$LineYS[181] + $hh + 2 ; echo "<text fill='#000000' font-size='$LineFSS[181]' font-family='Verdana' x='$LineXS[181]' y='$yy' > $LineS[181] $notcode </text>"; 
    // Notary Name
    $yy =$LineYS[182] + $hh; echo "<text fill='#000000' font-size='$LineFSS[182]' font-family='Verdana' x='$LineXS[182]' y='$yy' > $LineS[182] </text>"; 
    $yy =$LineYT[182] + $hh; echo "<text fill='#000000' font-size='$LineFST[182]' font-family='Verdana' x='$LineXT[182]' y='$yy' > $LineT[182] </text>"; 
    $yy =$LineYE[182] + $hh; echo "<text fill='#000000' font-size='$LineFSE[182]' font-family='Verdana' x='$LineXE[182]' y='$yy' > $LineE[182] </text>";  
  
    $xx = $LineXS[183] - 20;
    $yy = $LineYS[183] + $hh + 7;
    $fs = $LineFSS[183] + 5;
    echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
    $yy = $yy - 3;
    echo "<text fill='#000000' font-size='$LineFSS[183]' font-family='Verdana' x='$LineXS[183]' y='$yy' > $notna </text>"; 
    // Notary Address
    $yy =$LineYS[184] + $hh; echo "<text fill='#000000' font-size='$LineFSS[184]' font-family='Verdana' x='$LineXS[184]' y='$yy' > $LineS[184] </text>"; 
    $yy =$LineYT[184] + $hh; echo "<text fill='#000000' font-size='$LineFST[184]' font-family='Verdana' x='$LineXT[184]' y='$yy' > $LineT[184] </text>"; 
    $yy =$LineYE[184] + $hh; echo "<text fill='#000000' font-size='$LineFSE[184]' font-family='Verdana' x='$LineXE[184]' y='$yy' > $LineE[184] </text>";  
  
    $xx = $LineXS[185] - 20;
    $fs = $LineFSS[185] + 5;
    if ($notadd1 <> '' && $notadd2 <> '' && $notadd3 <> '' ) {
        $yy = $LineYS[185] + $hh + 7;
        echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
        $yy = $yy - 7;
        echo "<text fill='#000000' font-size='$LineFSS[185]' font-family='Verdana' x='$LineXS[185]' y='$yy' >$notadd1, $notadd2</text>"; 
        $yy = $yy + $LineFSS[185];
        echo "<text fill='#000000' font-size='$LineFSS[185]' font-family='Verdana' x='$LineXS[185]' y='$yy' >$notadd3 </text>"; 
    }
    else {
        $yy = $LineYS[185] + $hh + 7;
        echo "<text fill='#000000' font-size='$fs' font-family='Verdana' x='$xx' y='$yy' > }</text>";
        $yy = $yy - 3;
        $yy =$LineYS[185] + $hh;  echo "<text fill='#000000' font-size='$LineFSS[185]' font-family='Verdana' x='$LineXS[185]' y='$yy' > $notadd1, $notadd2, $notadd3 </text>"; 
    }
    
  
    // 7th Row 1st box Signature
    $yy =$LineYS[186] + $hh;  echo "<rect rect x=\"$LineXS[186]\" y=\"$yy\" rx=\"$LineXT[186]\" ry=\"$LineYT[186]\" width=\"$LineXE[186]\" height=\"$LineYE[186]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    $yy =$LineYS[187] + $hh; echo "<text fill='#000000' font-size='$LineFSS[187]' font-family='Verdana' x='$LineXS[187]' y='$yy' >".$LineS[187]."</text>"; 
    $yy =$LineYT[187] + $hh; echo "<text fill='#000000' font-size='$LineFST[187]' font-family='Verdana' x='$LineXT[187]' y='$yy' >".$LineT[187]."</text>"; 
    $yy =$LineYE[187] + $hh; echo "<text fill='#000000' font-size='$LineFSE[187]' font-family='Verdana' x='$LineXE[187]' y='$yy' >".$LineE[187]."</text>";  
    
    $yy =$LineYS[188] + $hh; echo "<text fill='#000000' font-size='$LineFSS[188]' font-family='Verdana' x='$LineXS[188]' y='$yy' >".$LineS[188]."</text>"; 
    $yy =$LineYT[188] + $hh; echo "<text fill='#000000' font-size='$LineFST[188]' font-family='Verdana' x='$LineXT[188]' y='$yy' >".$LineT[188]."</text>"; 
    $yy =$LineYE[188] + $hh; echo "<text fill='#000000' font-size='$LineFSE[188]' font-family='Verdana' x='$LineXE[188]' y='$yy' >".$LineE[188]."</text>";  
  
    $yy =$LineYS[189] + $hh; echo "<text fill='#000000' font-size='$LineFSS[189]' font-family='Verdana' x='$LineXS[189]' y='$yy' >".$LineS[189]."</text>"; 
    $yy =$LineYT[189] + $hh; echo "<text fill='#000000' font-size='$LineFST[189]' font-family='Verdana' x='$LineXT[189]' y='$yy' >".$LineT[189]."</text>"; 
    $yy =$LineYE[189] + $hh; echo "<text fill='#000000' font-size='$LineFSE[189]' font-family='Verdana' x='$LineXE[189]' y='$yy' >".$LineE[189]."</text>";  
  
    // Bank Officer Signature
    $yy =$LineYS[190] + $hh; echo "<text fill='#000000' font-size='$LineFSS[190]' font-family='Verdana' x='$LineXS[190]' y='$yy' >".$LineS[190]."</text>"; 
    $yy =$LineYT[190] + $hh; echo "<text fill='#000000' font-size='$LineFST[190]' font-family='Verdana' x='$LineXT[190]' y='$yy' >".$LineT[190]."</text>"; 
    $yy =$LineYE[190] + $hh; echo "<text fill='#000000' font-size='$LineFSE[190]' font-family='Verdana' x='$LineXE[190]' y='$yy' >".$LineE[190]."</text>";  
    
    $yy =$LineYS[191] + $hh; echo "<text fill='#000000' font-size='$LineFSS[191]' font-family='Verdana' x='$LineXS[191]' y='$yy' >".$LineS[191]."</text>"; 
    $yy =$LineYT[191] + $hh; echo "<text fill='#000000' font-size='$LineFST[191]' font-family='Verdana' x='$LineXT[191]' y='$yy' >".$LineT[191]."</text>"; 
    $yy =$LineYE[191] + $hh; echo "<text fill='#000000' font-size='$LineFSE[191]' font-family='Verdana' x='$LineXE[191]' y='$yy' >".$LineE[191]."</text>";  
  
    $yy =$LineYS[192] + $hh; echo "<text fill='#000000' font-size='$LineFSS[192]' font-family='Verdana' x='$LineXS[192]' y='$yy' >".$LineS[192]."</text>"; 
    $yy =$LineYT[192] + $hh; echo "<text fill='#000000' font-size='$LineFST[192]' font-family='Verdana' x='$LineXT[192]' y='$yy' >".$LineT[192]."</text>"; 
    $yy =$LineYE[192] + $hh; echo "<text fill='#000000' font-size='$LineFSE[192]' font-family='Verdana' x='$LineXE[192]' y='$yy' >".$LineE[192]."</text>";  
  
    // 8th Row 1st box Bank Use
    $yy =$LineYS[193] + $hh;  echo "<rect rect x=\"$LineXS[193]\" y=\"$yy\" rx=\"$LineXT[193]\" ry=\"$LineYT[193]\" width=\"$LineXE[193]\" height=\"$LineYE[193]\" style='fill:rgb(255,255,255);stroke-width:1; stroke:rgb(0,0,0)' />";
    
    
  
    // Bar Code ////////////////////////
    $fnodir = str_replace("/","_", $opno);
    $fnodir = str_replace(" ","_", $opno);
        
    $filenoyear = substr($fnodir,0,2);
    $paysliptype = substr($fnodir,2,1);
    // Set Directory    
    $target_dir = $pathspprd. "/notary/images/History/PaySlip/20".$filenoyear."/".$paysliptype."/".$fnodir."/";
    
    $dirfilebc = "".$target_dir."".$fnodir.".png";
    $dirfile_bc = str_replace("/home/u654537059/domains/spprd.lk/public_html/notary","",$dirfilebc);
         
    if(file_exists("/home/u654537059/domains/spprd.lk/public_html/notary".$dirfile_bc)){
        $ALX = $LineXE[198] -50;
        $ALY = $LineYS[198];
        $ALY = $ALY + $hh +6;
        
        echo "<image x='$ALX' y='$ALY' width='190' height='57' xlink:href='$dirfile_bc' />";
    }

echo "</svg> </div> </div>";

//echo "</div>";    


}
mysqli_close($conn_prd);
mysqli_close($connPaySlipIssue);

?>    
    

<!--</form>-->
</body>
</html>
    