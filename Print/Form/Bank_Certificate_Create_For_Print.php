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
      

$offuser = $_SESSION['offuse_sd'] ?? '';
if ($offuser == '') { 
    header("Location: ".$provwebhttp); 
    exit;
}
      
$offper = $_SESSION['offper_sd'] ?? '';

    $arrivaltime = $_SESSION['totime'] ?? '';
    $arrivaldate = $_SESSION['today'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    $offlang = $_SESSION['offlang_sd'] ?? '';
    $marq = $_SESSION['marq'] ?? '';
    
    $NID =''; $mediam='';

    include_once ROOT_PATH_NOT ."DBPath/Conn_notspprd.php";
    
    $writehistory=''; $weblang=''; $ipcon ='';
    
    $writehistory = $_SESSION['writehistory'] ?? '';
    $weblang = $_SESSION['weblang'] ?? '';

    if (empty($offlang)){
		$offlang = $_SESSION['weblang']?? 'si';}
    if ($offlang == '') { $offlang = 'si'; }
    $_SESSION['offlang'] = $offlang;
    
    $gen ='';
    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."";
    $add_time="".date("H:i:s")."";
    $todays = "".date("Y-m-d")."";
    $add_timeF="".date("H:I:S")."";
    $add_timeH="".date("H")."";
    $add_timeM="".date("i")."";
    $add_day="".date("l")."";
    $ampm = substr($add_timeF, -2);
    $add_Year="".date("Y")."";
	
    if ($writehistory =='0' || $writehistory =='' || $weblang <> $offlang){
        
        $target_dir = ROOT_PATH_NOT . "History/Web/" . $add_Year . "/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        } 
        
        $file_path = $target_dir . "Online_Print_SD_Bank_Certificate.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to Online Print SD Bank_Certificate: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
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
        $_SESSION['weblang']=$offlang;
        
        // Save View to Data base
        $formlang = "Online_Print_Bank_Certificate-".$offlang;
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
    $formlang = "Online_Print_Bank_Certificate-".$offlang;
    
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
			if ($offlang == 'en' ) { $LineP[]  = $row["WordE"]; }
			elseif ($offlang == 'ta' ) { $LineP[]  = $row["WordT"]; }
			else { $LineP[]  = $row["WordS"]; }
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
            shape-rendering: crispEdges;
        }
    }
</style>
</head>
<body>


<!--<form action=""> -->

<?php

	$PaySlipYear = substr($opno, 4, 2);
	$params = [];

	if (in_array($offper, ['DeptSup', 'DeptAdm', 'DeptOff'], true)) {	
		$sql = "SELECT * FROM Pay_Slip_20" . $PaySlipYear . " WHERE PaySlip_SerialNo = :opno";		
		$params[':opno'] = trim($opno);
	} elseif ($offper === 'LAW') {
		$sql = "SELECT * FROM Pay_Slip_20" . $PaySlipYear . " WHERE PaySlip_SerialNo = :opno AND AddLoger = :username";			
		$params[':opno']     = trim($opno);
		$params[':username'] = $offuser;
	} else { 
		exit; 
	}

	try {
		$stmt = $pdo_notsl->prepare($sql);
		
		$stmt->execute($params);
		
		$row = $stmt->fetch(PDO::FETCH_ASSOC);

		if ($row) {
			$payslipserial = $row['PaySlipSerial'] ?? '';
			$fno           = $row['FileNo'] ?? '';
			
			$gtornic      = $row['GtorNIC'] ?? '';
			$gtorname      = $row['GtorName'] ?? '';
			$gtoradd1      = $row['GtorAdd1'] ?? '';
			$gtoradd2      = $row['GtorAdd2'] ?? '';
			$gtoradd3      = $row['GtorAdd3'] ?? '';
			   
			$gteenic      = $row['GteeNIC'] ?? '';
			$gteename      = $row['GteeName'] ?? '';
			$gteeadd1      = $row['GteeAdd1'] ?? '';
			$gteeadd2      = $row['GteeAdd2'] ?? '';
			$gteeadd3      = $row['GteeAdd3'] ?? '';
			   
			$rbank         = $row['PaidBank'] ?? '';
			$rbranch       = $row['PaidBranch'] ?? '';
			$dist          = $row['Dist'] ?? '';
			$lgcno         = $row['LGA'] ?? '';
			$gsdivno       = $row['GSDiv'] ?? '';
			$deedno        = $row['DeedNo'] ?? '';
			$deeddate      = $row['DeedDate'] ?? '';
			$notno         = $row['NotaryCode'] ?? '';
			$notna         = $row['DeedNotary'] ?? '';
			$notadd        = $row['DeedNotaryAddress'] ?? '';
			$sd            = $row['StampDuty'] ?? '';
			$sdlet         = $row['StampDutyLetter'] ?? '';
			
			$psnodept      = $row['PaySlipNo_Dept'] ?? '';
			$paiddate      = $row['PaidDate'] ?? '';
			$paidamt      = $row['PaidSD'] ?? '';
			$paidbank      = $row['PaidBank'] ?? '';
			$paidbankbranch      = $row['PaidBranch'] ?? '';
			$adddate       = $row['AddDate'] ?? '';
		}
		else {
			$titleAttrS = htmlspecialchars(($LineP[264] ?? '') . " -> " . ($titlehead ?? '') . " - Line 264", ENT_QUOTES, 'UTF-8');

			echo htmlspecialchars($LineP[264] ?? '', ENT_QUOTES, 'UTF-8') . " <title>{$titleAttrS}</title>"; 
			exit;
		}

	} catch (PDOException $e) {
		// Error Logging 
		// error_log("Database Error: " . $e->getMessage());
	}


    // Get Notary notary_details
    if ($notno !== '') {
        $sqlnot = "SELECT * FROM Notary_Details 
                   WHERE NotaryCode = :notno 
                      OR NotaryName = :notno"; 
        
        try {
            $stmtnot = $pdo_notsl->prepare($sqlnot);
            $stmtnot->execute([':notno' => trim($notno)]);
            
            $rownot = $stmtnot->fetch(PDO::FETCH_ASSOC);
           
            if ($rownot) {
                $notcode = $rownot['NotaryCode'];                
				
                $notna = '';
                if ($offlang === 'en') {
                    $notna = !empty($rownot['NotaryNameE']) ? $rownot['NotaryNameE'] : (!empty($rownot['NotaryNameS']) ? $rownot['NotaryNameS'] : ($rownot['NotaryNameT'] ?? ''));
                } elseif ($offlang === 'ta') {
                    $notna = !empty($rownot['NotaryNameT']) ? $rownot['NotaryNameT'] : (!empty($rownot['NotaryNameE']) ? $rownot['NotaryNameE'] : ($rownot['NotaryNameS'] ?? ''));
                } else { 
                    $notna = !empty($rownot['NotaryNameS']) ? $rownot['NotaryNameS'] : (!empty($rownot['NotaryNameE']) ? $rownot['NotaryNameE'] : ($rownot['NotaryNameT'] ?? ''));
                }
                
                if (empty($notna)) { $notna = $rownot['NotaryFullNameE'] ?? ''; }
                if (empty($notna)) { $notna = $rownot['NotaryFullNameS'] ?? ''; }
                
                
                $notadd1 = $notadd2 = $notadd3 = '';
                
                if ($offlang === 'en') {
                    if (!empty($rownot['NotaryAdd1E']) || !empty($rownot['NotaryAdd2E']) || !empty($rownot['NotaryAdd3E'])) {
                        $notadd1 = $rownot['NotaryAdd1E']; $notadd2 = $rownot['NotaryAdd2E']; $notadd3 = $rownot['NotaryAdd3E'];
                    } elseif (!empty($rownot['NotaryAdd1S']) || !empty($rownot['NotaryAdd2S']) || !empty($rownot['NotaryAdd3S'])) {
                        $notadd1 = $rownot['NotaryAdd1S']; $notadd2 = $rownot['NotaryAdd2S']; $notadd3 = $rownot['NotaryAdd3S'];
                    } else {
                        $notadd1 = $rownot['NotaryAdd1T']; $notadd2 = $rownot['NotaryAdd2T']; $notadd3 = $rownot['NotaryAdd3T'];
                    }
                } elseif ($offlang === 'ta') {
                    if (!empty($rownot['NotaryAdd1T']) || !empty($rownot['NotaryAdd2T']) || !empty($rownot['NotaryAdd3T'])) {
                        $notadd1 = $rownot['NotaryAdd1T']; $notadd2 = $rownot['NotaryAdd2T']; $notadd3 = $rownot['NotaryAdd3T'];
                    } elseif (!empty($rownot['NotaryAdd1E']) || !empty($rownot['NotaryAdd2E']) || !empty($rownot['NotaryAdd3E'])) {
                        $notadd1 = $rownot['NotaryAdd1E']; $notadd2 = $rownot['NotaryAdd2E']; $notadd3 = $rownot['NotaryAdd3E'];
                    } else {
                        $notadd1 = $rownot['NotaryAdd1S']; $notadd2 = $rownot['NotaryAdd2S']; $notadd3 = $rownot['NotaryAdd3S'];
                    }
                } else { 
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
             die("Database Error: " . $e->getMessage());
        }
    }
    
    // Get LGC Name
    $lgcna = ''; 
    
    $sql = "";
    $params = [];
    
    if (!empty($lgcno)) {
        $sql = "SELECT * FROM GS_Div WHERE LGCNo = :val AND LGCNameS != '' Limit 1";
        $params = [':val' => trim($lgcno)];
    } elseif (!empty($gsdivno)) {
        $sql = "SELECT * FROM GS_Div WHERE GSDivNo = :val OR GSCode = :val Limit 1";
        $params = [':val' => trim($gsdivno)];
    }
    
    if ($sql !== "") {
        try {
            $stmt = $pdo_notsl->prepare($sql);
            $stmt->execute($params);
            $rowlgc = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($rowlgc) {
                if ($offlang === 'en') {
                    $lgcna = !empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : (!empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : ($rowlgc['LGCNameT'] ?? ''));
                } elseif ($offlang === 'ta') {
                    $lgcna = !empty($rowlgc['LGCNameT']) ? $rowlgc['LGCNameT'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : ($rowlgc['LGCNameS'] ?? ''));
                } else { 
                    $lgcna = !empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : ($rowlgc['LGCNameT'] ?? ''));
                }
            }
        } catch (PDOException $e) {
        }
    }
   // echo $lgcno."AA".$lgcna."GS-".$gsdivno ;
    // Get Bank Name
    if ($rbank !== '') {
        $sqlbank = "SELECT * FROM bank_name 
                    WHERE BankNameE LIKE :bank_search 
                       OR BankNameS LIKE :bank_search 
                       OR BankNameT LIKE :bank_search 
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
        $bramed = ($offlang === 'ta') ? 'ta' : (($offlang === 'en') ? 'en' : 'si');

        if ($rowbank) {
            if ($offlang === 'en') {
                if (!empty($rowbank['BranchNameE'])) { $branch = $rowbank['BranchNameE']; $bramed = 'en'; }
                elseif (!empty($rowbank['BranchNameS'])) { $branch = $rowbank['BranchNameS']; $bramed = 'si'; }
                else { $branch = $rowbank['BranchNameT'] ?? ''; $bramed = 'ta'; }
            } 
            elseif ($offlang === 'ta') {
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
    

    
  // echo"<link rel='stylesheet' type='text/css' href='/Web/Online/BC/CSS/style_PaySlip.css' />";
   $html = '';
   $pdf1 ='';
    
if ($LineYS[99] == ''){ }
else{
    echo "<div id='printableArea'> <div id='page-wrap'>";
	
		$html = " 
					<svg width='{$LineXS[99]}' height='{$LineYS[99]}'>";
				
		$pdf1 = " <svg width='{$LineXS[99]}' height='{$LineYS[99]}'>";
				
                $hh = 0;
                $yy = $LineYS[100] + $hh;
                
				// Side Box Bank Copy
                $html .= "
                    <!-- Side Box -->
                    <rect x='{$LineXS[100]}' y='{$LineYS[100]}' rx='{$LineXT[100]}' ry='{$LineYT[100]}' width='{$LineXE[100]}' height='{$LineYE[100]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                $pdf1 .= "<rect x='{$LineXS[100]}' y='{$LineYS[100]}' rx='{$LineXT[100]}' ry='{$LineYT[100]}' width='{$LineXE[100]}' height='{$LineYE[100]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
                $yys =$LineYS[102] + $hh; $yyt =$LineYT[102] + $hh; $yye =$LineYE[102] + $hh; $fs = $LineFSS[102]; $fspdf = $LineFSS[102]-2;     
				$titleAttrS = htmlspecialchars(($LineS[102] ?? '') . " -> " . ($titlehead ?? '') . " - Line 102", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[102] ?? '') . " -> " . ($titlehead ?? '') . " - Line 102", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[102] ?? '') . " -> " . ($titlehead ?? '') . " - Line 102", ENT_QUOTES, 'UTF-8');
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[102]}' y='{$yys}' transform='rotate(270 45 25)' > <title>{$titleAttrS}</title> {$LineS[102]} </text>
                    <text fill='#000000' font-size='{$LineFST[102]}' font-family='iskpota' x='{$LineXT[102]}' y='{$yyt}' transform='rotate(270 45 25)'> <title>{$titleAttrT}</title> {$LineT[102]} </text>
                    <text fill='#000000' font-size='{$LineFSE[102]}' font-family='sans-serif' x='{$LineXE[102]}' y='{$yye}' transform='rotate(270 45 25)'> <title>{$titleAttrE}</title> {$LineE[102]} </text>";
                
				$pdf1 .= "<text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[102]}' y='{$yys}' transform='rotate(270 45 25)' > {$LineS[102]} </text>
                    <text fill='#000000' font-size='{$LineFST[102]}' font-family='iskpota' x='{$LineXT[102]}' y='{$yyt}' transform='rotate(270 45 25)'> {$LineT[102]} </text>
                    <text fill='#000000' font-size='{$LineFSE[102]}' font-family='sans-serif' x='{$LineXE[102]}' y='{$yye}' transform='rotate(270 45 25)'> {$LineE[102]} </text>";
					
				// Side Box Bank Copy
                $yys =$LineYS[105] + $hh; $yyt =$LineYT[105] + $hh; $yye =$LineYE[105] + $hh; $fs = $LineFSS[105]; $fspdf = $LineFSS[105]-2;  
				$titleAttrS = htmlspecialchars(($LineS[105] ?? '') . " -> " . ($titlehead ?? '') . " - Line 105", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[105] ?? '') . " -> " . ($titlehead ?? '') . " - Line 105", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[105] ?? '') . " -> " . ($titlehead ?? '') . " - Line 105", ENT_QUOTES, 'UTF-8');  
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[105]}' y='{$yys}' transform='rotate(270 45 25)'> <title>{$titleAttrS}</title> {$LineS[105]} </text>
                    <text fill='#000000' font-size='{$LineFST[105]}' font-family='iskpota' x='{$LineXT[105]}' y='{$yyt}' transform='rotate(270 45 25)'> <title>{$titleAttrT}</title> {$LineT[105]} </text>
                    <text fill='#000000' font-size='{$LineFSE[105]}' font-family='sans-serif' x='{$LineXE[105]}' y='{$yye}' transform='rotate(270 45 25)'> <title>{$titleAttrE}</title> {$LineE[105]} </text>";
				
				$pdf1 .=" <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[105]}' y='{$yys}' transform='rotate(270 45 25)'> {$LineS[105]} </text>
                    <text fill='#000000' font-size='{$LineFST[105]}' font-family='iskpota' x='{$LineXT[105]}' y='{$yyt}' transform='rotate(270 45 25)'> {$LineT[105]} </text>
                    <text fill='#000000' font-size='{$LineFSE[105]}' font-family='sans-serif' x='{$LineXE[105]}' y='{$yye}' transform='rotate(270 45 25)'> {$LineE[105]} </text>";
				
				// 04
                $yys =$LineYS[109] + $hh; 
				$titleAttrS = htmlspecialchars(($LineS[109] ?? '') . " -> " . ($titlehead ?? '') . " - Line 109", ENT_QUOTES, 'UTF-8'); $fs = $LineFSS[109]; $fspdf = $LineFSS[109]-2;  
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[109]}' y='{$yys}' transform='rotate(270 45 25)'> <title>{$titleAttrS}</title>{$LineS[109]} </text>";
				
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[109]}' y='{$yys}' transform='rotate(270 45 25)'> {$LineS[109]} </text>";
				
                //1st raw box - with Logo
                $yys =$LineYS[110] + $hh; 
                $html .= " <rect x='{$LineXS[110]}' y='{$yys}' rx='{$LineXT[110]}' ry='{$LineYT[110]}' width='{$LineXE[110]}' height='{$LineYE[110]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                $pdf1 .= " <rect x='{$LineXS[110]}' y='{$yys}' rx='{$LineXT[110]}' ry='{$LineYT[110]}' width='{$LineXE[110]}' height='{$LineYE[110]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                
				$logoPath = $_SERVER['DOCUMENT_ROOT'] . "/Icon/Logo/Gov_Logo_L.png";

				if (file_exists($logoPath)) {
					$imgData = base64_encode(file_get_contents($logoPath));
					$base64Image = 'data:image/png;base64,' . $imgData;

					$yys = $LineYS[111] + $hh;
					$html .= "<image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' href='{$base64Image}' xlink:href='{$base64Image}' />";
					$pdf1 .= "<image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' href='{$base64Image}' xlink:href='{$base64Image}' />";
				}

               // $yys =$LineYS[111] + $hh; 
              //  $html .= " <image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' xlink:href='" . $provwebhttp . "/Icon/Logo/Gov_Logo_L.png' />";
                
                //Slip Heading
                $yys =$LineYS[112] + $hh; $yyt =$LineYT[112] + $hh; $yye =$LineYE[112] + $hh; $fs = $LineFSS[112]; $fspdf = $LineFSS[112]-1;  
				$titleAttrS = htmlspecialchars(($LineS[112] ?? '') . " -> " . ($titlehead ?? '') . " - Line 112", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[112] ?? '') . " -> " . ($titlehead ?? '') . " - Line 112", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[112] ?? '') . " -> " . ($titlehead ?? '') . " - Line 112", ENT_QUOTES, 'UTF-8');     
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[112]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[112]} </text>
                    <text fill='#000000' font-size='{$LineFST[112]}' font-family='iskpota' x='{$LineXT[112]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[112]} </text>
                    <text fill='#000000' font-size='{$LineFSE[112]}' font-family='sans-serif' x='{$LineXE[112]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[112]} </text>";
					
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[112]}' y='{$yys}'> {$LineS[112]} </text>
                    <text fill='#000000' font-size='{$LineFST[112]}' font-family='iskpota' x='{$LineXT[112]}' y='{$yyt}'> {$LineT[112]} </text>
                    <text fill='#000000' font-size='{$LineFSE[112]}' font-family='sans-serif' x='{$LineXE[112]}' y='{$yye}'> {$LineE[112]} </text>";
                    
                $yys =$LineYS[113] + $hh; $yyt =$LineYT[113] + $hh; $yye =$LineYE[113] + $hh;  $fs = $LineFSS[113]; $fspdf = $LineFSS[113]-1;  
				$titleAttrS = htmlspecialchars(($LineS[113] ?? '') . " -> " . ($titlehead ?? '') . " - Line 113", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[113] ?? '') . " -> " . ($titlehead ?? '') . " - Line 113", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[113] ?? '') . " -> " . ($titlehead ?? '') . " - Line 113", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[113]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[113]} </text>
                    <text fill='#000000' font-size='{$LineFST[113]}' font-family='iskpota' x='{$LineXT[113]}' y='{$yyt}'> <title>{$titleAttrT}</title>  {$LineT[113]} </text>
                    <text fill='#000000' font-size='{$LineFSE[113]}' font-family='sans-serif' x='{$LineXE[113]}' y='{$yye}'> <title>{$titleAttrE}</title>  {$LineE[113]} </text>";
                
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[113]}' y='{$yys}'> {$LineS[113]} </text>
                    <text fill='#000000' font-size='{$LineFST[113]}' font-family='iskpota' x='{$LineXT[113]}' y='{$yyt}'> {$LineT[113]} </text>
                    <text fill='#000000' font-size='{$LineFSE[113]}' font-family='sans-serif' x='{$LineXE[113]}' y='{$yye}'> {$LineE[113]} </text>";
                
                //1st raw box - with Date and Branch
                $yys =$LineYS[114] + $hh; 
                $html .= " <rect x='{$LineXS[114]}' y='{$yys}' rx='{$LineXT[114]}' ry='{$LineYT[114]}' width='{$LineXE[114]}' height='{$LineYE[114]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                $pdf1 .= " <rect x='{$LineXS[114]}' y='{$yys}' rx='{$LineXT[114]}' ry='{$LineYT[114]}' width='{$LineXE[114]}' height='{$LineYE[114]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                
                // Date
                $yys =$LineYS[115] + $hh; $yyt =$LineYT[115] + $hh; $yye =$LineYE[115] + $hh; $fs = $LineFSS[115]; $fspdf = $LineFSS[115]-1;  			
				$titleAttrS = htmlspecialchars(($LineS[115] ?? '') . " -> " . ($titlehead ?? '') . " - Line 115", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[115] ?? '') . " -> " . ($titlehead ?? '') . " - Line 115", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[115] ?? '') . " -> " . ($titlehead ?? '') . " - Line 115", ENT_QUOTES, 'UTF-8');   
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[115]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[115]} </text>
                    <text fill='#000000' font-size='{$LineFST[115]}' font-family='iskpota' x='{$LineXT[115]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[115]} </text>
                    <text fill='#000000' font-size='{$LineFSE[115]}' font-family='sans-serif' x='{$LineXE[115]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[115]} </text>";
                    
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[115]}' y='{$yys}'> {$LineS[115]} </text>
                    <text fill='#000000' font-size='{$LineFST[115]}' font-family='iskpota' x='{$LineXT[115]}' y='{$yyt}'> {$LineT[115]} </text>
                    <text fill='#000000' font-size='{$LineFSE[115]}' font-family='sans-serif' x='{$LineXE[115]}' y='{$yye}'> {$LineE[115]} </text>";
					
                $fs = $LineFSS[115]+2; $xx = $LineXE[115] +40;  $yys = $LineYS[115] + $hh + 2; $fspdf = $LineFSS[115];  
    
                if ($adddate <= $paiddate) {
                    $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$paiddate} </text>"; 
                    $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$paiddate} </text>"; }
                else {
                    if ($adddate <> '0000-00-00' && $adddate <> ''   ){
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$adddate} </text>"; 
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$adddate} </text>"; }
                    else {
                        if ($nowday =='0000-00-00' ||  $nowday ==''){
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : .............. </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xx}' y='{$yys}'> : .............. </text>"; }
                        else {
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$nowday} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$nowday} </text>";}
                    }   
                }
    
                // Branch
                $yys = $LineYS[116] + $hh; $yyt = $LineYT[116] + $hh; $yye = $LineYE[116] + $hh; $fs = $LineFSS[116]; $fspdf = $LineFSS[116]-2;   
                
				$titleAttrS = htmlspecialchars(($LineS[116] ?? '') . " -> " . ($titlehead ?? '') . " - Line 116", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[116] ?? '') . " -> " . ($titlehead ?? '') . " - Line 116", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[116] ?? '') . " -> " . ($titlehead ?? '') . " - Line 116", ENT_QUOTES, 'UTF-8');   
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[116]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[116]} </text>
                            <text fill='#000000' font-size='{$LineFST[116]}' font-family='iskpota' x='{$LineXT[116]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[116]} </text>
                            <text fill='#000000' font-size='{$LineFSE[116]}' font-family='iskpota' x='{$LineXE[116]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[116]} </text>";
                        
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[116]}' y='{$yys}'> {$LineS[116]} </text>
                            <text fill='#000000' font-size='{$LineFST[116]}' font-family='iskpota' x='{$LineXT[116]}' y='{$yyt}'> {$LineT[116]} </text>
                            <text fill='#000000' font-size='{$LineFSE[116]}' font-family='iskpota' x='{$LineXE[116]}' y='{$yye}'> {$LineE[116]} </text>";
							
                $xx = $LineXS[117] - 18; $yys = $LineYS[117] + $hh + 12; $fs = $LineFSS[117] + 12;
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> } </text>";
                        
                if ($rbranch == '') {
                    $yys = $LineYS[117] + $hh + $LineFSS[116]; 
                    $html .= " <text fill='#000000' font-size='{$LineFSS[117]}' font-family='iskpota' x='{$LineXS[117]}' y='{$yys}'> .................. </text>";
                    $pdf1 .= " <text fill='#000000' font-size='{$LineFSS[117]}' font-family='iskpota' x='{$LineXS[117]}' y='{$yys}'> .................. </text>";
                }
                else {
                    $yys = $LineYS[117]; $co_x = $LineXS[117]; $fs = $LineFSS[117]; $fspdf = $LineFSS[117]-1;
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
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        }
                        if ($taxpayadd12 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        }
                        if ($taxpayadd13 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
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
                            $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        }
                    
                        if ($taxpayadd12 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        }
                    
                        if ($taxpayadd13 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        }
                    }
                }
       
                //2nd raw 1st box 
                $yys =$LineYS[118] + $hh; 
                $html .= " <rect x='{$LineXS[118]}' y='{$yys}' rx='{$LineXT[118]}' ry='{$LineYT[118]}' width='{$LineXE[118]}' height='{$LineYE[118]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                $pdf1 .= " <rect x='{$LineXS[118]}' y='{$yys}' rx='{$LineXT[118]}' ry='{$LineYT[118]}' width='{$LineXE[118]}' height='{$LineYE[118]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // Acount No
                $yys = $LineYS[119] + $hh; $yyt = $LineYT[119] + $hh; $yye = $LineYE[119] + $hh; $fs = $LineFSS[119]; $fspdf = $LineFSS[119]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[119] ?? '') . " -> " . ($titlehead ?? '') . " - Line 119", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[119] ?? '') . " -> " . ($titlehead ?? '') . " - Line 119", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[119] ?? '') . " -> " . ($titlehead ?? '') . " - Line 119", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[119]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[119]} </text>
                            <text fill='#000000' font-size='{$LineFST[119]}' font-family='iskpota' x='{$LineXT[119]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[119]} </text>
                            <text fill='#000000' font-size='{$LineFSE[119]}' font-family='sans-serif' x='{$LineXE[119]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[119]} </text>";
               
			    $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[119]}' y='{$yys}'> {$LineS[119]} </text>
                            <text fill='#000000' font-size='{$LineFST[119]}' font-family='iskpota' x='{$LineXT[119]}' y='{$yyt}'> {$LineT[119]} </text>
                            <text fill='#000000' font-size='{$LineFSE[119]}' font-family='sans-serif' x='{$LineXE[119]}' y='{$yye}'> {$LineE[119]} </text>";
    
				//2nd raw 2nd box 
                $yys =$LineYS[120] + $hh; 
                $html .= " <rect x='{$LineXS[120]}' y='{$yys}' rx='{$LineXT[120]}' ry='{$LineYT[120]}' width='{$LineXE[120]}' height='{$LineYE[120]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $pdf1 .= " <rect x='{$LineXS[120]}' y='{$yys}' rx='{$LineXT[120]}' ry='{$LineYT[120]}' width='{$LineXE[120]}' height='{$LineYE[120]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // BOC-Acc No 402478
                $yys = $LineYS[121] + $hh; $yyt = $LineYT[121] + $hh; $yye = $LineYE[121] + $hh; $fs = $LineFSS[121]; $fspdf = $LineFSS[121]-2;   
                
				$titleAttrS = htmlspecialchars(($LineS[121] ?? '') . " -> " . ($titlehead ?? '') . " - Line 121", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[121] ?? '') . " -> " . ($titlehead ?? '') . " - Line 121", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[121] ?? '') . " -> " . ($titlehead ?? '') . " - Line 121", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[121]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[121]} </text>
                            <text fill='#000000' font-size='{$LineFST[121]}' font-family='iskpota' x='{$LineXT[121]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[121]} </text>
                            <text fill='#000000' font-size='{$LineFSE[121]}' font-family='sans-serif' x='{$LineXE[121]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[121]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[121]}' y='{$yys}'> {$LineS[121]} </text>
                            <text fill='#000000' font-size='{$LineFST[121]}' font-family='iskpota' x='{$LineXT[121]}' y='{$yyt}'> {$LineT[121]} </text>
                            <text fill='#000000' font-size='{$LineFSE[121]}' font-family='sans-serif' x='{$LineXE[121]}' y='{$yye}'> {$LineE[121]} </text>";
							
				$xx = $LineXS[122] - 27;
				$yys = $LineYS[122] + $hh +1;
				$fs = $LineFSS[122]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[122];
				$yys = $LineYS[122] + $hh;
				$fs = $LineFSS[122];
				$titleAttrS = htmlspecialchars(($LineS[122] ?? '') . " -> " . ($titlehead ?? '') . " - Line 122", ENT_QUOTES, 'UTF-8');
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[122]} </text>	";	
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[122]} </text>	";	
							
				//2nd raw 3rd box 
                $yys =$LineYS[123] + $hh; 
                $html .= " <rect x='{$LineXS[123]}' y='{$yys}' rx='{$LineXT[123]}' ry='{$LineYT[123]}' width='{$LineXE[123]}' height='{$LineYE[123]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[123]}' y='{$yys}' rx='{$LineXT[123]}' ry='{$LineYT[123]}' width='{$LineXE[123]}' height='{$LineYE[123]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // PB-Acc No 21541
                $yys = $LineYS[124] + $hh; $yyt = $LineYT[124] + $hh; $yye = $LineYE[124] + $hh; $fs = $LineFSS[124]; $fspdf = $LineFSS[124]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[124] ?? '') . " -> " . ($titlehead ?? '') . " - Line 124", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[124] ?? '') . " -> " . ($titlehead ?? '') . " - Line 124", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[124] ?? '') . " -> " . ($titlehead ?? '') . " - Line 124", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[124]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[124]} </text>
                            <text fill='#000000' font-size='{$LineFST[124]}' font-family='iskpota' x='{$LineXT[124]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[124]} </text>
                            <text fill='#000000' font-size='{$LineFSE[124]}' font-family='sans-serif' x='{$LineXE[124]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[124]} </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[124]}' y='{$yys}'> {$LineS[124]} </text>
                            <text fill='#000000' font-size='{$LineFST[124]}' font-family='iskpota' x='{$LineXT[124]}' y='{$yyt}'> {$LineT[124]} </text>
                            <text fill='#000000' font-size='{$LineFSE[124]}' font-family='sans-serif' x='{$LineXE[124]}' y='{$yye}'> {$LineE[124]} </text>";
							
				$xx = $LineXS[125] - 27;
				$yys = $LineYS[125] + $hh +1;
				$fs = $LineFSS[125]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[125];
				$yys = $LineYS[125] + $hh;
				$fs = $LineFSS[125];
				$titleAttrS = htmlspecialchars(($LineS[125] ?? '') . " -> " . ($titlehead ?? '') . " - Line 125", ENT_QUOTES, 'UTF-8');
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[125]} </text>	";	
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[125]} </text>	";	
							
				//3rd raw 1st box Bank Payment
                $yys =$LineYS[126] + $hh; 
				$html .= " <rect x='{$LineXS[126]}' y='{$yys}' rx='{$LineXT[126]}' ry='{$LineYT[126]}' width='{$LineXE[126]}' height='{$LineYE[126]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[126]}' y='{$yys}' rx='{$LineXT[126]}' ry='{$LineYT[126]}' width='{$LineXE[126]}' height='{$LineYE[126]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[127] + $hh; $yyt = $LineYT[127] + $hh; $yye = $LineYE[127] + $hh; $fs = $LineFSS[127]; $fspdf = $LineFSS[127]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[127] ?? '') . " -> " . ($titlehead ?? '') . " - Line 127", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[127] ?? '') . " -> " . ($titlehead ?? '') . " - Line 127", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[127] ?? '') . " -> " . ($titlehead ?? '') . " - Line 127", ENT_QUOTES, 'UTF-8');   
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[127]}' y='{$yys}' width='655' textLength='660' lengthAdjust='spacingAndGlyphs'> <title>{$titleAttrS}</title> {$LineS[127]} </text>
                            <text fill='#000000' font-size='{$LineFST[127]}' font-family='iskpota' x='{$LineXT[127]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[127]} </text>
                            <text fill='#000000' font-size='{$LineFSE[127]}' font-family='sans-serif' x='{$LineXE[127]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[127]} </text>";
							
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[127]}' y='{$yys}' width='655' textLength='660' lengthAdjust='spacingAndGlyphs'> {$LineS[127]} </text>
                            <text fill='#000000' font-size='{$LineFST[127]}' font-family='iskpota' x='{$LineXT[127]}' y='{$yyt}'> {$LineT[127]} </text>
                            <text fill='#000000' font-size='{$LineFSE[127]}' font-family='sans-serif' x='{$LineXE[127]}' y='{$yye}'> {$LineE[127]} </text>";
				
							
				$yys = $LineYS[128] + $hh; $yyt = $LineYT[128] + $hh; $yye = $LineYE[128] + $hh; $fs = $LineFSS[128]; $fspdf = $LineFSS[128]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[128] ?? '') . " -> " . ($titlehead ?? '') . " - Line 128", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[128] ?? '') . " -> " . ($titlehead ?? '') . " - Line 128", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[128] ?? '') . " -> " . ($titlehead ?? '') . " - Line 128", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[128]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[128]} </text>
                            <text fill='#000000' font-size='{$LineFST[128]}' font-family='iskpota' x='{$LineXT[128]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[128]} </text>
                            <text fill='#000000' font-size='{$LineFSE[128]}' font-family='sans-serif' x='{$LineXE[128]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[128]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[128]}' y='{$yys}'> {$LineS[128]} </text>
                            <text fill='#000000' font-size='{$LineFST[128]}' font-family='iskpota' x='{$LineXT[128]}' y='{$yyt}'> {$LineT[128]} </text>
                            <text fill='#000000' font-size='{$LineFSE[128]}' font-family='sans-serif' x='{$LineXE[128]}' y='{$yye}'> {$LineE[128]} </text>";
							
				//4th raw 1st box - Payment Metord
                $yys =$LineYS[129] + $hh; 
				$html .= " <rect x='{$LineXS[129]}' y='{$yys}' rx='{$LineXT[129]}' ry='{$LineYT[129]}' width='{$LineXE[129]}' height='{$LineYE[129]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[129]}' y='{$yys}' rx='{$LineXT[129]}' ry='{$LineYT[129]}' width='{$LineXE[129]}' height='{$LineYE[129]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[130] + $hh; $yyt = $LineYT[130] + $hh; $yye = $LineYE[130] + $hh; $fs = $LineFSS[130]; $fspdf = $LineFSS[130]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[130] ?? '') . " -> " . ($titlehead ?? '') . " - Line 130", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[130] ?? '') . " -> " . ($titlehead ?? '') . " - Line 130", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[130] ?? '') . " -> " . ($titlehead ?? '') . " - Line 130", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[130]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[130]} </text>
                            <text fill='#000000' font-size='{$LineFST[130]}' font-family='iskpota' x='{$LineXT[130]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[130]} </text>
                            <text fill='#000000' font-size='{$LineFSE[130]}' font-family='sans-serif' x='{$LineXE[130]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[130]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[130]}' y='{$yys}'> {$LineS[130]} </text>
                            <text fill='#000000' font-size='{$LineFST[130]}' font-family='iskpota' x='{$LineXT[130]}' y='{$yyt}'> {$LineT[130]} </text>
                            <text fill='#000000' font-size='{$LineFSE[130]}' font-family='sans-serif' x='{$LineXE[130]}' y='{$yye}'> {$LineE[130]} </text>";
				//Cash Box
                $yys =$LineYS[131] + $hh; 
				$html .= " <rect x='{$LineXS[131]}' y='{$yys}' rx='{$LineXT[131]}' ry='{$LineYT[131]}' width='{$LineXE[131]}' height='{$LineYE[131]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[131]}' y='{$yys}' rx='{$LineXT[131]}' ry='{$LineYT[131]}' width='{$LineXE[131]}' height='{$LineYE[131]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[132] + $hh; $yyt = $LineYT[132] + $hh; $yye = $LineYE[132] + $hh; $fs = $LineFSS[132]; $fspdf = $LineFSS[132]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[132] ?? '') . " -> " . ($titlehead ?? '') . " - Line 132", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[132] ?? '') . " -> " . ($titlehead ?? '') . " - Line 132", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[132] ?? '') . " -> " . ($titlehead ?? '') . " - Line 132", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[132]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[132]} </text>
                            <text fill='#000000' font-size='{$LineFST[132]}' font-family='iskpota' x='{$LineXT[132]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[132]} </text>
                            <text fill='#000000' font-size='{$LineFSE[132]}' font-family='sans-serif' x='{$LineXE[132]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[132]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[132]}' y='{$yys}'> {$LineS[132]} </text>
                            <text fill='#000000' font-size='{$LineFST[132]}' font-family='iskpota' x='{$LineXT[132]}' y='{$yyt}'> {$LineT[132]} </text>
                            <text fill='#000000' font-size='{$LineFSE[132]}' font-family='sans-serif' x='{$LineXE[132]}' y='{$yye}'> {$LineE[132]} </text>";
													
				//Bank Draft
                $yys =$LineYS[133] + $hh; 
				$html .= " <rect x='{$LineXS[133]}' y='{$yys}' rx='{$LineXT[133]}' ry='{$LineYT[133]}' width='{$LineXE[133]}' height='{$LineYE[133]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[133]}' y='{$yys}' rx='{$LineXT[133]}' ry='{$LineYT[133]}' width='{$LineXE[133]}' height='{$LineYE[133]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[134] + $hh; $yyt = $LineYT[134] + $hh; $yye = $LineYE[134] + $hh; $fs = $LineFSS[134]; $fspdf = $LineFSS[134]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[134] ?? '') . " -> " . ($titlehead ?? '') . " - Line 134", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[134] ?? '') . " -> " . ($titlehead ?? '') . " - Line 134", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[134] ?? '') . " -> " . ($titlehead ?? '') . " - Line 134", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[134]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[134]} </text>
                            <text fill='#000000' font-size='{$LineFST[134]}' font-family='iskpota' x='{$LineXT[134]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[134]} </text>
                            <text fill='#000000' font-size='{$LineFSE[134]}' font-family='sans-serif' x='{$LineXE[134]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[134]} </text>";
					
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[134]}' y='{$yys}'> {$LineS[134]} </text>
                            <text fill='#000000' font-size='{$LineFST[134]}' font-family='iskpota' x='{$LineXT[134]}' y='{$yyt}'> {$LineT[134]} </text>
                            <text fill='#000000' font-size='{$LineFSE[134]}' font-family='sans-serif' x='{$LineXE[134]}' y='{$yye}'> {$LineE[134]} </text>";
						
				//Payment Order Box
                $yys =$LineYS[135] + $hh; 
				$html .= " <rect x='{$LineXS[135]}' y='{$yys}' rx='{$LineXT[135]}' ry='{$LineYT[135]}' width='{$LineXE[135]}' height='{$LineYE[135]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[135]}' y='{$yys}' rx='{$LineXT[135]}' ry='{$LineYT[135]}' width='{$LineXE[135]}' height='{$LineYE[135]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[136] + $hh; $yyt = $LineYT[136] + $hh; $yye = $LineYE[136] + $hh; $fs = $LineFSS[136]; $fspdf = $LineFSS[136]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[136] ?? '') . " -> " . ($titlehead ?? '') . " - Line 136", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[136] ?? '') . " -> " . ($titlehead ?? '') . " - Line 136", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[136] ?? '') . " -> " . ($titlehead ?? '') . " - Line 136", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[136]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[136]} </text>
                            <text fill='#000000' font-size='{$LineFST[136]}' font-family='iskpota' x='{$LineXT[136]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[136]} </text>
                            <text fill='#000000' font-size='{$LineFSE[136]}' font-family='sans-serif' x='{$LineXE[136]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[136]} </text>";
					
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[136]}' y='{$yys}'> {$LineS[136]} </text>
                            <text fill='#000000' font-size='{$LineFST[136]}' font-family='iskpota' x='{$LineXT[136]}' y='{$yyt}'> {$LineT[136]} </text>
                            <text fill='#000000' font-size='{$LineFSE[136]}' font-family='sans-serif' x='{$LineXE[136]}' y='{$yye}'> {$LineE[136]} </text>";
							
				//Internet Bank Box
                $yys =$LineYS[137] + $hh; 
				$html .= " <rect x='{$LineXS[137]}' y='{$yys}' rx='{$LineXT[137]}' ry='{$LineYT[137]}' width='{$LineXE[137]}' height='{$LineYE[137]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[137]}' y='{$yys}' rx='{$LineXT[137]}' ry='{$LineYT[137]}' width='{$LineXE[137]}' height='{$LineYE[137]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[138] + $hh; $yyt = $LineYT[138] + $hh; $yye = $LineYE[138] + $hh; $fs = $LineFSS[138]; $fspdf = $LineFSS[138]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[138] ?? '') . " -> " . ($titlehead ?? '') . " - Line 138", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[138] ?? '') . " -> " . ($titlehead ?? '') . " - Line 138", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[138] ?? '') . " -> " . ($titlehead ?? '') . " - Line 138", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[138]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[138]} </text>
                            <text fill='#000000' font-size='{$LineFST[138]}' font-family='iskpota' x='{$LineXT[138]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[138]} </text>
                            <text fill='#000000' font-size='{$LineFSE[138]}' font-family='sans-serif' x='{$LineXE[138]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[138]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[138]}' y='{$yys}'> {$LineS[138]} </text>
                            <text fill='#000000' font-size='{$LineFST[138]}' font-family='iskpota' x='{$LineXT[138]}' y='{$yyt}'> {$LineT[138]} </text>
                            <text fill='#000000' font-size='{$LineFSE[138]}' font-family='sans-serif' x='{$LineXE[138]}' y='{$yye}'> {$LineE[138]} </text>";
							
                // Bank Draft Pay Order No
                $yys = $LineYS[139] + $hh; $yyt = $LineYT[139] + $hh; $yye = $LineYE[139] + $hh; $fs = $LineFSS[139]; $fspdf = $LineFSS[139]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[139] ?? '') . " -> " . ($titlehead ?? '') . " - Line 139", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[139] ?? '') . " -> " . ($titlehead ?? '') . " - Line 139", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[139] ?? '') . " -> " . ($titlehead ?? '') . " - Line 139", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[139]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[139]} </text>
                            <text fill='#000000' font-size='{$LineFST[139]}' font-family='iskpota' x='{$LineXT[139]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[139]} </text>
                            <text fill='#000000' font-size='{$LineFSE[139]}' font-family='sans-serif' x='{$LineXE[139]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[139]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[139]}' y='{$yys}'> {$LineS[139]} </text>
                            <text fill='#000000' font-size='{$LineFST[139]}' font-family='iskpota' x='{$LineXT[139]}' y='{$yyt}'> {$LineT[139]} </text>
                            <text fill='#000000' font-size='{$LineFSE[139]}' font-family='sans-serif' x='{$LineXE[139]}' y='{$yye}'> {$LineE[139]} </text>";
							
				$xx = $LineXS[140] - 27;
				$yys = $LineYS[140] + $hh +1;
				$fs = $LineFSS[140]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[140];
				$yys = $LineYS[140] + $hh;
				$fs = $LineFSS[140];
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[140]} </text>";	
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[140]} </text>";	
									
				//Cant be use Cheques
				$yys = $LineYS[141] + $hh; $yyt = $LineYT[141] + $hh; $yye = $LineYE[141] + $hh; $fs = $LineFSS[141]; $fspdf = $LineFSS[141]-2;  
                
				$titleAttrS = htmlspecialchars(($LineS[141] ?? '') . " -> " . ($titlehead ?? '') . " - Line 141", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[141] ?? '') . " -> " . ($titlehead ?? '') . " - Line 141", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[141] ?? '') . " -> " . ($titlehead ?? '') . " - Line 141", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[141]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[141]} </text>
                            <text fill='#000000' font-size='{$LineFST[141]}' font-family='iskpota' x='{$LineXT[141]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[141]} </text>
                            <text fill='#000000' font-size='{$LineFSE[141]}' font-family='sans-serif' x='{$LineXE[141]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[141]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[141]}' y='{$yys}'> {$LineS[141]} </text>
                            <text fill='#000000' font-size='{$LineFST[141]}' font-family='iskpota' x='{$LineXT[141]}' y='{$yyt}'> {$LineT[141]} </text>
                            <text fill='#000000' font-size='{$LineFSE[141]}' font-family='sans-serif' x='{$LineXE[141]}' y='{$yye}'> {$LineE[141]} </text>";
							
				$yys = $LineYS[142] + $hh; $yyt = $LineYT[142] + $hh; $yye = $LineYE[142] + $hh; $fs = $LineFSS[142]; $fspdf = $LineFSS[142]-2;      
                
				$titleAttrS = htmlspecialchars(($LineS[142] ?? '') . " -> " . ($titlehead ?? '') . " - Line 142", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[142] ?? '') . " -> " . ($titlehead ?? '') . " - Line 142", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[142] ?? '') . " -> " . ($titlehead ?? '') . " - Line 142", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[142]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[142]} </text>
                            <text fill='#000000' font-size='{$LineFST[142]}' font-family='iskpota' x='{$LineXT[142]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[142]} </text>
                            <text fill='#000000' font-size='{$LineFSE[142]}' font-family='sans-serif' x='{$LineXE[142]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[142]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[142]}' y='{$yys}'> {$LineS[142]} </text>
                            <text fill='#000000' font-size='{$LineFST[142]}' font-family='iskpota' x='{$LineXT[142]}' y='{$yyt}'> {$LineT[142]} </text>
                            <text fill='#000000' font-size='{$LineFSE[142]}' font-family='sans-serif' x='{$LineXE[142]}' y='{$yye}'> {$LineE[142]} </text>";
							
				//Serial No - Box
                $yys =$LineYS[144] + $hh; 
                $html .= " <rect x='{$LineXS[144]}' y='{$yys}' rx='{$LineXT[144]}' ry='{$LineYT[144]}' width='{$LineXE[144]}' height='{$LineYE[144]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[144]}' y='{$yys}' rx='{$LineXT[144]}' ry='{$LineYT[144]}' width='{$LineXE[144]}' height='{$LineYE[144]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $yys = $LineYS[145] + $hh; $yyt = $LineYT[145] + $hh; $yye = $LineYE[145] + $hh; $fs = $LineFSS[145]; $fspdf = $LineFSS[145]-2;            

				$titleAttrS = htmlspecialchars(($LineS[145] ?? '') . " -> " . ($titlehead ?? '') . " - Line 145", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[145] ?? '') . " -> " . ($titlehead ?? '') . " - Line 145", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[145] ?? '') . " -> " . ($titlehead ?? '') . " - Line 145", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[145]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[145]} </text>
                            <text fill='#000000' font-size='{$LineFST[145]}' font-family='iskpota' x='{$LineXT[145]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[145]} </text>
                            <text fill='#000000' font-size='{$LineFSE[145]}' font-family='sans-serif' x='{$LineXE[145]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[145]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[145]}' y='{$yys}'> {$LineS[145]} </text>
                            <text fill='#000000' font-size='{$LineFST[145]}' font-family='iskpota' x='{$LineXT[145]}' y='{$yyt}'> {$LineT[145]} </text>
                            <text fill='#000000' font-size='{$LineFSE[145]}' font-family='sans-serif' x='{$LineXE[145]}' y='{$yye}'> {$LineE[145]} </text>";	
							
				$xx = $LineXS[146] + 5;
				$yys = $LineYS[146] + $hh +0;
				$fs = $LineFSS[146]+1; $fspdf = $LineFSS[146];
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$payslipserial} </text>";	
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$payslipserial} </text>";	
								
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

					$html .= "<image x='{$ALX}' y='{$ALY}' width='176' height='45' href='{$base64Src}' xlink:href='{$base64Src}'/>";
					$pdf1 .= "<image x='{$ALX}' y='{$ALY}' width='176' height='45' href='{$base64Src}' xlink:href='{$base64Src}'/>";
				}
				
				/*
				$logoPath = $_SERVER['DOCUMENT_ROOT'] . "/Icon/Logo/Gov_Logo_L.png";

				if (file_exists($logoPath)) {
					$imgData = base64_encode(file_get_contents($logoPath));
					$base64Image = 'data:image/png;base64,' . $imgData;

					$yys = $LineYS[111] + $hh;
					$html .= "<image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' href='{$base64Image}' xlink:href='{$base64Image}' />";
					$pdf1 .= "<image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' href='{$base64Image}' xlink:href='{$base64Image}' />";
				}*/
				
				
				//4th Row 3rd box Grantors Name and Address
                $yys =$LineYS[147] + $hh; 
                $html .= " <rect x='{$LineXS[147]}' y='{$yys}' rx='{$LineXT[147]}' ry='{$LineYT[147]}' width='{$LineXE[147]}' height='{$LineYE[147]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[147]}' y='{$yys}' rx='{$LineXT[147]}' ry='{$LineYT[147]}' width='{$LineXE[147]}' height='{$LineYE[147]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[148] + $hh; $yyt = $LineYT[148] + $hh; $yye = $LineYE[148] + $hh; $fs = $LineFSS[148]; $fspdf = $LineFSS[148]-2;    

				$titleAttrS = htmlspecialchars(($LineS[148] ?? '') . " -> " . ($titlehead ?? '') . " - Line 148", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[148] ?? '') . " -> " . ($titlehead ?? '') . " - Line 148", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[148] ?? '') . " -> " . ($titlehead ?? '') . " - Line 148", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[148]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[148]} </text>
                            <text fill='#000000' font-size='{$LineFST[148]}' font-family='iskpota' x='{$LineXT[148]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[148]} </text>
                            <text fill='#000000' font-size='{$LineFSE[148]}' font-family='sans-serif' x='{$LineXE[148]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[148]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[148]}' y='{$yys}'> {$LineS[148]} </text>
                            <text fill='#000000' font-size='{$LineFST[148]}' font-family='iskpota' x='{$LineXT[148]}' y='{$yyt}'> {$LineT[148]} </text>
                            <text fill='#000000' font-size='{$LineFSE[148]}' font-family='sans-serif' x='{$LineXE[148]}' y='{$yye}'> {$LineE[148]} </text>";
				
				// Grantor NIC No										
                $yys = $LineYS[260] + $hh; $yyt = $LineYT[260] + $hh; $yye = $LineYE[260] + $hh; $fs = $LineFSS[260]; $fspdf = $LineFSS[260]-2;        

				$titleAttrS = htmlspecialchars(($LineS[260] ?? '') . " -> " . ($titlehead ?? '') . " - Line 260", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[260] ?? '') . " -> " . ($titlehead ?? '') . " - Line 260", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[260] ?? '') . " -> " . ($titlehead ?? '') . " - Line 260", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[260]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[260]} </text>
                            <text fill='#000000' font-size='{$LineFST[260]}' font-family='iskpota' x='{$LineXT[260]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[260]} </text>
                            <text fill='#000000' font-size='{$LineFSE[260]}' font-family='sans-serif' x='{$LineXE[260]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[260]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[260]}' y='{$yys}'> {$LineS[260]} </text>
                            <text fill='#000000' font-size='{$LineFST[260]}' font-family='iskpota' x='{$LineXT[260]}' y='{$yyt}'> {$LineT[260]} </text>
                            <text fill='#000000' font-size='{$LineFSE[260]}' font-family='sans-serif' x='{$LineXE[260]}' y='{$yye}'> {$LineE[260]} </text>";
										
				$xx = $LineXS[261]; $yys = $LineYS[261] + $hh; $fs = $LineFSS[261];                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : {$gtornic} </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : {$gtornic} </text>";
							
							
                $yys = $LineYS[149] + $hh; $yyt = $LineYT[149] + $hh; $yye = $LineYE[149] + $hh; $fs = $LineFSS[149]; $fspdf = $LineFSS[149]-2;        

				$titleAttrS = htmlspecialchars(($LineS[149] ?? '') . " -> " . ($titlehead ?? '') . " - Line 149", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[149] ?? '') . " -> " . ($titlehead ?? '') . " - Line 149", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[149] ?? '') . " -> " . ($titlehead ?? '') . " - Line 149", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[149]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[149]} </text>
                            <text fill='#000000' font-size='{$LineFST[149]}' font-family='iskpota' x='{$LineXT[149]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[149]} </text>
                            <text fill='#000000' font-size='{$LineFSE[149]}' font-family='sans-serif' x='{$LineXE[149]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[149]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[149]}' y='{$yys}'> {$LineS[149]} </text>
                            <text fill='#000000' font-size='{$LineFST[149]}' font-family='iskpota' x='{$LineXT[149]}' y='{$yyt}'> {$LineT[149]} </text>
                            <text fill='#000000' font-size='{$LineFSE[149]}' font-family='sans-serif' x='{$LineXE[149]}' y='{$yye}'> {$LineE[149]} </text>";
							
				$xx = $LineXS[150] - 5; $yys = $LineYS[150] + $hh; $fs = $LineFSS[150];                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : </text>";
				
				$na1 = $gtorname[2] ?? ''; 
				$na2 = $gtorname[5] ?? ''; 
				$na3 = $gtorname[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[150]+ $hh; $co_x = $LineXS[150]; $fs = $LineFSS[150]; $fspdf = $LineFSS[150]-2; 
                $inwords = $gtorname;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 50 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;                    
					if ($taxpayadd11 != '' && $taxpayadd12 == ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd11 != '' &&  $taxpayadd12 != ''){
											
                        $fs= $fs/2; $fspdf = $fspdf/2; $taxname1Y = $taxname1Y - $fs + 1;	
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
						
						$taxname1Y = $taxname1Y + $fs; 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 50 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                    }
                        
                    $taxname1X = $co_x;
                    $taxname1Y = $yys + $hh;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' ){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
                    if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
                
				// Address				
                $yys = $LineYS[151] + $hh; $yyt = $LineYT[151] + $hh; $yye = $LineYE[151] + $hh; $fs = $LineFSS[151]; $fspdf = $LineFSS[151]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[151] ?? '') . " -> " . ($titlehead ?? '') . " - Line 151", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[151] ?? '') . " -> " . ($titlehead ?? '') . " - Line 151", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[151] ?? '') . " -> " . ($titlehead ?? '') . " - Line 151", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[151]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[151]} </text>
                            <text fill='#000000' font-size='{$LineFST[151]}' font-family='iskpota' x='{$LineXT[151]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[151]} </text>
                            <text fill='#000000' font-size='{$LineFSE[151]}' font-family='sans-serif' x='{$LineXE[151]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[151]} </text>";

                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[151]}' y='{$yys}'> {$LineS[151]} </text>
                            <text fill='#000000' font-size='{$LineFST[151]}' font-family='iskpota' x='{$LineXT[151]}' y='{$yyt}'> {$LineT[151]} </text>
                            <text fill='#000000' font-size='{$LineFSE[151]}' font-family='sans-serif' x='{$LineXE[151]}' y='{$yye}'> {$LineE[151]} </text>";
							
				$xx = $LineXS[152] - 20; $yys = $LineYS[152] + $hh + 12; $fs = $LineFSS[152] + 12;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
						
				$na1 = $gtoradd1[2] ?? ''; 
				$na2 = $gtoradd1[5] ?? ''; 
				$na3 = $gtoradd1[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh; $co_x = $LineXS[152]; $fs = $LineFSS[152]; $fs = $LineFSS[152]; $fspdf = $LineFSS[152]-2;  
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";}
					
				$na1 = $gtoradd2[2] ?? ''; 
				$na2 = $gtoradd2[5] ?? ''; 
				$na3 = $gtoradd2[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh + $LineFSS[152] - 1; $co_x = $LineXS[152]; $fs = $LineFSS[152]; $fspdf = $LineFSS[152]-2;   
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";}
					
				$na1 = $gtoradd3[2] ?? ''; 
				$na2 = $gtoradd3[5] ?? ''; 
				$na3 = $gtoradd3[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh + $LineFSS[152] + $LineFSS[152] - 2; $co_x = $LineXS[152]; $fs = $LineFSS[152]; $fspdf = $LineFSS[152]-2;   
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>"; }
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>"; }
					
					
				//5th Row 1st box Deed No Date and .....
                $yys =$LineYS[153] + $hh; 
                $html .= " <rect x='{$LineXS[153]}' y='{$yys}' rx='{$LineXT[153]}' ry='{$LineYT[153]}' width='{$LineXE[153]}' height='{$LineYE[153]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $pdf1 .= " <rect x='{$LineXS[153]}' y='{$yys}' rx='{$LineXT[153]}' ry='{$LineYT[153]}' width='{$LineXE[153]}' height='{$LineYE[153]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $yys = $LineYS[154] + $hh; $yyt = $LineYT[154] + $hh; $yye = $LineYE[154] + $hh; $fs = $LineFSS[154]; $fspdf = $LineFSS[154]-2;        
				
				$titleAttrS = htmlspecialchars(($LineS[154] ?? '') . " -> " . ($titlehead ?? '') . " - Line 154", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[154] ?? '') . " -> " . ($titlehead ?? '') . " - Line 154", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[154] ?? '') . " -> " . ($titlehead ?? '') . " - Line 154", ENT_QUOTES, 'UTF-8');             
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[154]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[154]} </text>
                            <text fill='#000000' font-size='{$LineFST[154]}' font-family='iskpota' x='{$LineXT[154]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[154]} </text>
                            <text fill='#000000' font-size='{$LineFSE[154]}' font-family='sans-serif' x='{$LineXE[154]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[154]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[154]}' y='{$yys}'> {$LineS[154]} </text>
                            <text fill='#000000' font-size='{$LineFST[154]}' font-family='iskpota' x='{$LineXT[154]}' y='{$yyt}'> {$LineT[154]} </text>
                            <text fill='#000000' font-size='{$LineFSE[154]}' font-family='sans-serif' x='{$LineXE[154]}' y='{$yye}'> {$LineE[154]} </text>";
							
				$yys =$LineYS[155] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[155]}' font-family='iskpota' x='{$LineXS[155]}' y='{$yys}'> {$LineS[155]}  {$deedno} </text>";					
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[155]}' font-family='iskpota' x='{$LineXS[155]}' y='{$yys}'> {$LineS[155]}  {$deedno} </text>";
				
				// Deed Date
                $yys = $LineYS[156] + $hh; $yyt = $LineYT[156] + $hh; $yye = $LineYE[156] + $hh; $fs = $LineFSS[156]; $fspdf = $LineFSS[156]-2;    

				$titleAttrS = htmlspecialchars(($LineS[156] ?? '') . " -> " . ($titlehead ?? '') . " - Line 156", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[156] ?? '') . " -> " . ($titlehead ?? '') . " - Line 156", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[156] ?? '') . " -> " . ($titlehead ?? '') . " - Line 156", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[156]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[156]} </text>
                            <text fill='#000000' font-size='{$LineFST[156]}' font-family='iskpota' x='{$LineXT[156]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[156]} </text>
                            <text fill='#000000' font-size='{$LineFSE[156]}' font-family='sans-serif' x='{$LineXE[156]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[156]} </text>";				
                
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[156]}' y='{$yys}'> {$LineS[156]} </text>
                            <text fill='#000000' font-size='{$LineFST[156]}' font-family='iskpota' x='{$LineXT[156]}' y='{$yyt}'> {$LineT[156]} </text>
                            <text fill='#000000' font-size='{$LineFSE[156]}' font-family='sans-serif' x='{$LineXE[156]}' y='{$yye}'> {$LineE[156]} </text>";
							
				$yys =$LineYS[157] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[157]}' font-family='iskpota' x='{$LineXS[157]}' y='{$yys}'> {$LineS[157]}  {$deeddate} </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[157]}' font-family='iskpota' x='{$LineXS[157]}' y='{$yys}'> {$LineS[157]}  {$deeddate} </text>";
				
				// Opinion No
                $yys = $LineYS[158] + $hh; $yyt = $LineYT[158] + $hh; $yye = $LineYE[158] + $hh; $fs = $LineFSS[158]; $fspdf = $LineFSS[158]-2;    

				$titleAttrS = htmlspecialchars(($LineS[158] ?? '') . " -> " . ($titlehead ?? '') . " - Line 158", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[158] ?? '') . " -> " . ($titlehead ?? '') . " - Line 158", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[158] ?? '') . " -> " . ($titlehead ?? '') . " - Line 158", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[158]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[158]} </text>
                            <text fill='#000000' font-size='{$LineFST[158]}' font-family='iskpota' x='{$LineXT[158]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[158]} </text>
                            <text fill='#000000' font-size='{$LineFSE[158]}' font-family='sans-serif' x='{$LineXE[158]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[158]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[158]}' y='{$yys}'> {$LineS[158]} </text>
                            <text fill='#000000' font-size='{$LineFST[158]}' font-family='iskpota' x='{$LineXT[158]}' y='{$yyt}'> {$LineT[158]} </text>
                            <text fill='#000000' font-size='{$LineFSE[158]}' font-family='sans-serif' x='{$LineXE[158]}' y='{$yye}'> {$LineE[158]} </text>";
							
				$yys =$LineYS[159] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[159]}' font-family='iskpota' x='{$LineXS[159]}' y='{$yys}'> {$LineS[159]}  {$fno} </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[159]}' font-family='iskpota' x='{$LineXS[159]}' y='{$yys}'> {$LineS[159]}  {$fno} </text>";
				
				// LGA Name
                $yys = $LineYS[160] + $hh; $yyt = $LineYT[160] + $hh; $yye = $LineYE[160] + $hh; $fs = $LineFSS[160]; $fspdf = $LineFSS[160]-2;      

				$titleAttrS = htmlspecialchars(($LineS[160] ?? '') . " -> " . ($titlehead ?? '') . " - Line 160", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[160] ?? '') . " -> " . ($titlehead ?? '') . " - Line 160", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[160] ?? '') . " -> " . ($titlehead ?? '') . " - Line 160", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[160]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[160]} </text>
                            <text fill='#000000' font-size='{$LineFST[160]}' font-family='iskpota' x='{$LineXT[160]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[160]} </text>
                            <text fill='#000000' font-size='{$LineFSE[160]}' font-family='sans-serif' x='{$LineXE[160]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[160]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[160]}' y='{$yys}'> {$LineS[160]} </text>
                            <text fill='#000000' font-size='{$LineFST[160]}' font-family='iskpota' x='{$LineXT[160]}' y='{$yyt}'> {$LineT[160]} </text>
                            <text fill='#000000' font-size='{$LineFSE[160]}' font-family='sans-serif' x='{$LineXE[160]}' y='{$yye}'> {$LineE[160]} </text>";
							
				$yys =$LineYS[161] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[161]}' font-family='iskpota' x='{$LineXS[161]}' y='{$yys}'> {$LineS[161]} </text>";	
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[161]}' font-family='iskpota' x='{$LineXS[161]}' y='{$yys}'> {$LineS[161]} </text>";	
					
				$na1 = $lgcna[2] ?? ''; 
				$na2 = $lgcna[5] ?? ''; 
				$na3 = $lgcna[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[161]+ $hh; $co_x = $LineXS[161] + 20; $fs = $LineFSS[161] - 8; $fspdf = $LineFSS[161]-10;  
                $inwords = $lgcna;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 24 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 24 && $taxpadd1l1 < 48 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 48 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys + $hh-10;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 25 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 25 && $taxpadd1l1 < 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x;
                    $taxname1Y = $yys + $hh - 10;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
                    if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
					
				// 5th Row 2nd box Grantees Name and Address	
					$yys =$LineYS[162] + $hh; 
                $html .= " <rect x='{$LineXS[162]}' y='{$yys}' rx='{$LineXT[162]}' ry='{$LineYT[162]}' width='{$LineXE[162]}' height='{$LineYE[162]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[162]}' y='{$yys}' rx='{$LineXT[162]}' ry='{$LineYT[162]}' width='{$LineXE[162]}' height='{$LineYE[162]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[163] + $hh; $yyt = $LineYT[163] + $hh; $yye = $LineYE[163] + $hh; $fs = $LineFSS[163]; $fspdf = $LineFSS[163]-2;      

				$titleAttrS = htmlspecialchars(($LineS[163] ?? '') . " -> " . ($titlehead ?? '') . " - Line 163", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[163] ?? '') . " -> " . ($titlehead ?? '') . " - Line 163", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[163] ?? '') . " -> " . ($titlehead ?? '') . " - Line 163", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[163]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[163]} </text>
                            <text fill='#000000' font-size='{$LineFST[163]}' font-family='iskpota' x='{$LineXT[163]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[163]} </text>
                            <text fill='#000000' font-size='{$LineFSE[163]}' font-family='sans-serif' x='{$LineXE[163]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[163]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[163]}' y='{$yys}'> {$LineS[163]} </text>
                            <text fill='#000000' font-size='{$LineFST[163]}' font-family='iskpota' x='{$LineXT[163]}' y='{$yyt}'> {$LineT[163]} </text>
                            <text fill='#000000' font-size='{$LineFSE[163]}' font-family='sans-serif' x='{$LineXE[163]}' y='{$yye}'> {$LineE[163]} </text>";
							
				// Grantee NIC No										
                $yys = $LineYS[262] + $hh; $yyt = $LineYT[262] + $hh; $yye = $LineYE[262] + $hh; $fs = $LineFSS[262]; $fspdf = $LineFSS[262]-2;        

				$titleAttrS = htmlspecialchars(($LineS[262] ?? '') . " -> " . ($titlehead ?? '') . " - Line 262", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[262] ?? '') . " -> " . ($titlehead ?? '') . " - Line 262", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[262] ?? '') . " -> " . ($titlehead ?? '') . " - Line 262", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[262]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[262]} </text>
                            <text fill='#000000' font-size='{$LineFST[262]}' font-family='iskpota' x='{$LineXT[262]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[262]} </text>
                            <text fill='#000000' font-size='{$LineFSE[262]}' font-family='sans-serif' x='{$LineXE[262]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[262]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[262]}' y='{$yys}'> {$LineS[262]} </text>
                            <text fill='#000000' font-size='{$LineFST[262]}' font-family='iskpota' x='{$LineXT[262]}' y='{$yyt}'> {$LineT[262]} </text>
                            <text fill='#000000' font-size='{$LineFSE[262]}' font-family='sans-serif' x='{$LineXE[262]}' y='{$yye}'> {$LineE[262]} </text>";
										
				$xx = $LineXS[263]; $yys = $LineYS[263] + $hh; $fs = $LineFSS[263];                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : {$gteenic} </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : {$gteenic} </text>";
							
							
                $yys = $LineYS[164] + $hh; $yyt = $LineYT[164] + $hh; $yye = $LineYE[164] + $hh; $fs = $LineFSS[164]; $fspdf = $LineFSS[164]-2;         

				$titleAttrS = htmlspecialchars(($LineS[164] ?? '') . " -> " . ($titlehead ?? '') . " - Line 164", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[164] ?? '') . " -> " . ($titlehead ?? '') . " - Line 164", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[164] ?? '') . " -> " . ($titlehead ?? '') . " - Line 164", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[164]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[164]} </text>
                            <text fill='#000000' font-size='{$LineFST[164]}' font-family='iskpota' x='{$LineXT[164]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[164]} </text>
                            <text fill='#000000' font-size='{$LineFSE[164]}' font-family='sans-serif' x='{$LineXE[164]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[164]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[164]}' y='{$yys}'> {$LineS[164]} </text>
                            <text fill='#000000' font-size='{$LineFST[164]}' font-family='iskpota' x='{$LineXT[164]}' y='{$yyt}'> {$LineT[164]} </text>
                            <text fill='#000000' font-size='{$LineFSE[164]}' font-family='sans-serif' x='{$LineXE[164]}' y='{$yye}'> {$LineE[164]} </text>";
							
				$xx = $LineXS[165] - 20; $yys = $LineYS[165] + $hh + 7; $fs = $LineFSS[165];                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : </text>";
				
				$na1 = $gteename[2] ?? ''; 
				$na2 = $gteename[5] ?? ''; 
				$na3 = $gteename[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[165]+ $hh; $co_x = $LineXS[165]; $fs = $LineFSS[165]; $fspdf = $LineFSS[165]-2;  
                $inwords = $gteename;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 50 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50  ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys + $hh;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != '' && $taxpayadd12 == ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd11 != '' &&  $taxpayadd12 != ''){
											
                        $fs= $fs/2; $fspdf = $fspdf/2; $taxname1Y = $taxname1Y - $fs + 1;	
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
						
						$taxname1Y = $taxname1Y + $fs; 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";						
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 50 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                    }

                    $taxname1X = $co_x; $taxname1Y = $yys;                    
					if ($taxpayadd11 != '' && $taxpayadd12 == ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd11 != '' &&  $taxpayadd12 != ''){
											
                        $fs= $fs/2; $fspdf = $fspdf/2; $taxname1Y = $taxname1Y - $fs + 1;	
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
						
						$taxname1Y = $taxname1Y + $fs; 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
				}
					
				// Address				
                $yys = $LineYS[166] + $hh; $yyt = $LineYT[166] + $hh; $yye = $LineYE[166] + $hh; $fs = $LineFSS[166]; $fspdf = $LineFSS[166]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[166] ?? '') . " -> " . ($titlehead ?? '') . " - Line 166", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[166] ?? '') . " -> " . ($titlehead ?? '') . " - Line 166", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[166] ?? '') . " -> " . ($titlehead ?? '') . " - Line 166", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[166]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[166]} </text>
                            <text fill='#000000' font-size='{$LineFST[166]}' font-family='iskpota' x='{$LineXT[166]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[166]} </text>
                            <text fill='#000000' font-size='{$LineFSE[166]}' font-family='sans-serif' x='{$LineXE[166]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[166]} </text>";

                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[166]}' y='{$yys}'> {$LineS[166]} </text>
                            <text fill='#000000' font-size='{$LineFST[166]}' font-family='iskpota' x='{$LineXT[166]}' y='{$yyt}'> {$LineT[166]} </text>
                            <text fill='#000000' font-size='{$LineFSE[166]}' font-family='sans-serif' x='{$LineXE[166]}' y='{$yye}'> {$LineE[166]} </text>";
							
				$xx = $LineXS[167] - 20; $yys = $LineYS[167] + $hh + 12; $fs = $LineFSS[167] + 12;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
						
				$na1 = $gteeadd1[2] ?? ''; 
				$na2 = $gteeadd1[5] ?? ''; 
				$na3 = $gteeadd1[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[167]+ $hh; $co_x = $LineXS[167]; $fs = $LineFSS[167]; $fspdf = $LineFSS[167]-2;
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd1} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd1} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd1} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd1} </text>";}
					
				$na1 = $gteeadd2[2] ?? ''; 
				$na2 = $gteeadd2[5] ?? ''; 
				$na3 = $gteeadd2[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[167]+ $hh + $LineFSS[167] - 1; $co_x = $LineXS[167]; $fs = $LineFSS[167]; $fspdf = $LineFSS[167]-2;
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd2} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd2} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd2} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd2} </text>";}
					
				$na1 = $gteeadd3[2] ?? ''; 
				$na2 = $gteeadd3[5] ?? ''; 
				$na3 = $gteeadd3[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[167]+ $hh + $LineFSS[167] + $LineFSS[167] - 2; $co_x = $LineXS[167]; $fs = $LineFSS[167]; $fspdf = $LineFSS[167]-2;
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd3} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd3} </text>"; }
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd3} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd3} </text>"; }
					
					
				// 6th Row 1st box Amount	
				$yys =$LineYS[169] + $hh; 
                $html .= " <rect x='{$LineXS[169]}' y='{$yys}' rx='{$LineXT[169]}' ry='{$LineYT[169]}' width='{$LineXE[169]}' height='{$LineYE[169]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[169]}' y='{$yys}' rx='{$LineXT[169]}' ry='{$LineYT[169]}' width='{$LineXE[169]}' height='{$LineYE[169]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[170] + $hh; $yyt = $LineYT[170] + $hh; $yye = $LineYE[170] + $hh; $fs = $LineFSS[170]; $fspdf = $LineFSS[170]-2;    

				$titleAttrS = htmlspecialchars(($LineS[170] ?? '') . " -> " . ($titlehead ?? '') . " - Line 170", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[170] ?? '') . " -> " . ($titlehead ?? '') . " - Line 170", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[170] ?? '') . " -> " . ($titlehead ?? '') . " - Line 170", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[170]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[170]} </text>
                            <text fill='#000000' font-size='{$LineFST[170]}' font-family='iskpota' x='{$LineXT[170]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[170]} </text>
                            <text fill='#000000' font-size='{$LineFSE[170]}' font-family='sans-serif' x='{$LineXE[170]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[170]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[170]}' y='{$yys}'> {$LineS[170]} </text>
                            <text fill='#000000' font-size='{$LineFST[170]}' font-family='iskpota' x='{$LineXT[170]}' y='{$yyt}'> {$LineT[170]} </text>
                            <text fill='#000000' font-size='{$LineFSE[170]}' font-family='sans-serif' x='{$LineXE[170]}' y='{$yye}'> {$LineE[170]} </text>";
										
				// Amount box	
					$yys =$LineYS[171] + $hh; 
                $html .= " <rect x='{$LineXS[171]}' y='{$yys}' rx='{$LineXT[171]}' ry='{$LineYT[171]}' width='{$LineXE[171]}' height='{$LineYE[171]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[171]}' y='{$yys}' rx='{$LineXT[171]}' ry='{$LineYT[171]}' width='{$LineXE[171]}' height='{$LineYE[171]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[172] + $hh; $yyt = $LineYT[172] + $hh; $yye = $LineYE[172] + $hh; $fs = $LineFSS[172]; $fspdf = $LineFSS[172]-2;    

				$titleAttrS = htmlspecialchars(($LineS[172] ?? '') . " -> " . ($titlehead ?? '') . " - Line 172", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[172] ?? '') . " -> " . ($titlehead ?? '') . " - Line 172", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[172] ?? '') . " -> " . ($titlehead ?? '') . " - Line 172", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[172]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[172]} </text>
                            <text fill='#000000' font-size='{$LineFST[172]}' font-family='iskpota' x='{$LineXT[172]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[172]} </text>
                            <text fill='#000000' font-size='{$LineFSE[172]}' font-family='sans-serif' x='{$LineXE[172]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[172]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[172]}' y='{$yys}'> {$LineS[172]} </text>
                            <text fill='#000000' font-size='{$LineFST[172]}' font-family='iskpota' x='{$LineXT[172]}' y='{$yyt}'> {$LineT[172]} </text>
                            <text fill='#000000' font-size='{$LineFSE[172]}' font-family='sans-serif' x='{$LineXE[172]}' y='{$yye}'> {$LineE[172]} </text>";
				
				// Amount				
				$tax1 =number_format($sd, 2, '.', ',');
				$yys = $LineYS[173] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[173]}' font-family='sans-serif' x='{$LineXS[173]}' y='{$yys}'> {$tax1} </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[173]}' font-family='sans-serif' x='{$LineXS[173]}' y='{$yys}'> {$tax1} </text>";
				
				// Amount in Words
                $yys = $LineYS[174] + $hh; $yyt = $LineYT[174] + $hh; $yye = $LineYE[174] + $hh; $fs = $LineFSS[174]; $fspdf = $LineFSS[174]-2;    

				$titleAttrS = htmlspecialchars(($LineS[174] ?? '') . " -> " . ($titlehead ?? '') . " - Line 174", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[174] ?? '') . " -> " . ($titlehead ?? '') . " - Line 174", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[174] ?? '') . " -> " . ($titlehead ?? '') . " - Line 174", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[174]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[174]} </text>
                            <text fill='#000000' font-size='{$LineFST[174]}' font-family='iskpota' x='{$LineXT[174]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[174]} </text>
                            <text fill='#000000' font-size='{$LineFSE[174]}' font-family='sans-serif' x='{$LineXE[174]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[174]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[174]}' y='{$yys}'> {$LineS[174]} </text>
                            <text fill='#000000' font-size='{$LineFST[174]}' font-family='iskpota' x='{$LineXT[174]}' y='{$yyt}'> {$LineT[174]} </text>
                            <text fill='#000000' font-size='{$LineFSE[174]}' font-family='sans-serif' x='{$LineXE[174]}' y='{$yye}'> {$LineE[174]} </text>";
					
				$xx = $LineXS[175] - 20; $yys = $LineYS[175] + $hh + 7; $fs = $LineFSS[175] + 7;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$na1 = $sdlet[2] ?? ''; 
				$na2 = $sdlet[5] ?? ''; 
				$na3 = $sdlet[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[175]+ $hh; $co_x = $LineXS[175]; $fs = $LineFSS[175]; $fspdf = $LineFSS[175]-2;   
                $inwords = $sdlet;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 30 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 30 && $taxpadd1l1 < 60 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 60 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys + $hh;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 30 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 30 && $taxpadd1l1 < 60 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 60 ){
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
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
					
				// 6th Row 2nd box Notary
				$yys =$LineYS[176] + $hh; 
                $html .= " <rect x='{$LineXS[176]}' y='{$yys}' rx='{$LineXT[176]}' ry='{$LineYT[176]}' width='{$LineXE[176]}' height='{$LineYE[176]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[176]}' y='{$yys}' rx='{$LineXT[176]}' ry='{$LineYT[176]}' width='{$LineXE[176]}' height='{$LineYE[176]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[177] + $hh; $yyt = $LineYT[177] + $hh; $yye = $LineYE[177] + $hh; $fs = $LineFSS[177]; $fspdf = $LineFSS[177]-2;       

				$titleAttrS = htmlspecialchars(($LineS[177] ?? '') . " -> " . ($titlehead ?? '') . " - Line 177", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[177] ?? '') . " -> " . ($titlehead ?? '') . " - Line 177", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[177] ?? '') . " -> " . ($titlehead ?? '') . " - Line 177", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[177]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[177]} </text>
                            <text fill='#000000' font-size='{$LineFST[177]}' font-family='iskpota' x='{$LineXT[177]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[177]} </text>
                            <text fill='#000000' font-size='{$LineFSE[177]}' font-family='sans-serif' x='{$LineXE[177]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[177]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[177]}' y='{$yys}'> {$LineS[177]} </text>
                            <text fill='#000000' font-size='{$LineFST[177]}' font-family='iskpota' x='{$LineXT[177]}' y='{$yyt}'> {$LineT[177]} </text>
                            <text fill='#000000' font-size='{$LineFSE[177]}' font-family='sans-serif' x='{$LineXE[177]}' y='{$yye}'> {$LineE[177]} </text>";
							
                $yys = $LineYS[178] + $hh; $yyt = $LineYT[178] + $hh; $yye = $LineYE[178] + $hh; $fs = $LineFSS[176]; $fspdf = $LineFSS[176]-2;       

				$titleAttrS = htmlspecialchars(($LineS[178] ?? '') . " -> " . ($titlehead ?? '') . " - Line 178", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[178] ?? '') . " -> " . ($titlehead ?? '') . " - Line 178", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[178] ?? '') . " -> " . ($titlehead ?? '') . " - Line 178", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[178]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[178]} </text>
                            <text fill='#000000' font-size='{$LineFST[178]}' font-family='iskpota' x='{$LineXT[178]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[178]} </text>
                            <text fill='#000000' font-size='{$LineFSE[178]}' font-family='sans-serif' x='{$LineXE[178]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[178]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[178]}' y='{$yys}'> {$LineS[178]} </text>
                            <text fill='#000000' font-size='{$LineFST[178]}' font-family='iskpota' x='{$LineXT[178]}' y='{$yyt}'> {$LineT[178]} </text>
                            <text fill='#000000' font-size='{$LineFSE[178]}' font-family='sans-serif' x='{$LineXE[178]}' y='{$yye}'> {$LineE[178]} </text>";
				
				// Notary Code				
                $yys = $LineYS[179] + $hh; $yyt = $LineYT[179] + $hh; $yye = $LineYE[179] + $hh; $fs = $LineFSS[179]; $fspdf = $LineFSS[179]-2;      

				$titleAttrS = htmlspecialchars(($LineS[179] ?? '') . " -> " . ($titlehead ?? '') . " - Line 179", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[179] ?? '') . " -> " . ($titlehead ?? '') . " - Line 179", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[179] ?? '') . " -> " . ($titlehead ?? '') . " - Line 179", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[179]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[179]} </text>
                            <text fill='#000000' font-size='{$LineFST[179]}' font-family='iskpota' x='{$LineXT[179]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[179]} </text>
                            <text fill='#000000' font-size='{$LineFSE[179]}' font-family='sans-serif' x='{$LineXE[179]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[179]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[179]}' y='{$yys}'> {$LineS[179]} </text>
                            <text fill='#000000' font-size='{$LineFST[179]}' font-family='iskpota' x='{$LineXT[179]}' y='{$yyt}'> {$LineT[179]} </text>
                            <text fill='#000000' font-size='{$LineFSE[179]}' font-family='sans-serif' x='{$LineXE[179]}' y='{$yye}'> {$LineE[179]} </text>";
					
				$yys = $LineYS[180] + $hh;
				$html .= " <text fill='#000000' font-size='{$LineFSS[180]}' font-family='sans-serif' x='{$LineXS[180]}' y='{$yys}'> {$LineS[180]}  {$notcode} </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[180]}' font-family='sans-serif' x='{$LineXS[180]}' y='{$yys}'> {$LineS[180]}  {$notcode} </text>";
				
				//Notary Name
                $yys = $LineYS[181] + $hh; $yyt = $LineYT[181] + $hh; $yye = $LineYE[181] + $hh; $fs = $LineFSS[181]; $fspdf = $LineFSS[181]-2;     

				$titleAttrS = htmlspecialchars(($LineS[181] ?? '') . " -> " . ($titlehead ?? '') . " - Line 181", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[181] ?? '') . " -> " . ($titlehead ?? '') . " - Line 181", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[181] ?? '') . " -> " . ($titlehead ?? '') . " - Line 181", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[181]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[181]} </text>
                            <text fill='#000000' font-size='{$LineFST[181]}' font-family='iskpota' x='{$LineXT[181]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[181]} </text>
                            <text fill='#000000' font-size='{$LineFSE[181]}' font-family='sans-serif' x='{$LineXE[181]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[181]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[181]}' y='{$yys}'> {$LineS[181]} </text>
                            <text fill='#000000' font-size='{$LineFST[181]}' font-family='iskpota' x='{$LineXT[181]}' y='{$yyt}'> {$LineT[181]} </text>
                            <text fill='#000000' font-size='{$LineFSE[181]}' font-family='sans-serif' x='{$LineXE[181]}' y='{$yye}'> {$LineE[181]} </text>";
							
				$xx = $LineXS[182] - 20; $yys = $LineYS[182] + $hh + 7; $fs = $LineFSS[182] + 7;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$na1 = $notna[2] ?? ''; 
				$na2 = $notna[5] ?? ''; 
				$na3 = $notna[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[182]+ $hh; $co_x = $LineXS[182]; $fs = $LineFSS[182]; $fspdf = $LineFSS[182]-2;      
                $inwords = $notna;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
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
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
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
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
				
				//Notary Address
                $yys = $LineYS[183] + $hh; $yyt = $LineYT[183] + $hh; $yye = $LineYE[183] + $hh; $fs = $LineFSS[183]; $fspdf = $LineFSS[183]-2;     

				$titleAttrS = htmlspecialchars(($LineS[183] ?? '') . " -> " . ($titlehead ?? '') . " - Line 183", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[183] ?? '') . " -> " . ($titlehead ?? '') . " - Line 183", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[183] ?? '') . " -> " . ($titlehead ?? '') . " - Line 183", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[183]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[183]} </text>
                            <text fill='#000000' font-size='{$LineFST[183]}' font-family='iskpota' x='{$LineXT[183]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[183]} </text>
                            <text fill='#000000' font-size='{$LineFSE[183]}' font-family='sans-serif' x='{$LineXE[183]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[183]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[183]}' y='{$yys}'> {$LineS[183]} </text>
                            <text fill='#000000' font-size='{$LineFST[183]}' font-family='iskpota' x='{$LineXT[183]}' y='{$yyt}'> {$LineT[183]} </text>
                            <text fill='#000000' font-size='{$LineFSE[183]}' font-family='sans-serif' x='{$LineXE[183]}' y='{$yye}'> {$LineE[183]} </text>";
							
				$xx = $LineXS[184] - 20; $yys = $LineYS[184] + $hh + 7; $fs = $LineFSS[184] + 7;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$na1 = $notadd1[2] ?? ''; 
				$na2 = $notadd1[5] ?? ''; 
				$na3 = $notadd1[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[184]+ $hh; $co_x = $LineXS[184]; $fs = $LineFSS[184]; $fspdf = $LineFSS[184]-2;      
                $inwords = $notadd1.", ".$notadd2.", ".$notadd3.", ";
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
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
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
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
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
				
				// 7th Row 1st box Signature
				$yys =$LineYS[185] + $hh; 
                $html .= " <rect x='{$LineXS[185]}' y='{$yys}' rx='{$LineXT[185]}' ry='{$LineYT[185]}' width='{$LineXE[185]}' height='{$LineYE[185]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[185]}' y='{$yys}' rx='{$LineXT[185]}' ry='{$LineYT[185]}' width='{$LineXE[185]}' height='{$LineYE[185]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[186] + $hh; $yyt = $LineYT[186] + $hh; $yye = $LineYE[186] + $hh; $fs = $LineFSS[186]; $fspdf = $LineFSS[186]-2;    

				$titleAttrS = htmlspecialchars(($LineS[186] ?? '') . " -> " . ($titlehead ?? '') . " - Line 186", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[186] ?? '') . " -> " . ($titlehead ?? '') . " - Line 186", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[186] ?? '') . " -> " . ($titlehead ?? '') . " - Line 186", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[186]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[186]} </text>
                            <text fill='#000000' font-size='{$LineFST[186]}' font-family='iskpota' x='{$LineXT[186]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[186]} </text>
                            <text fill='#000000' font-size='{$LineFSE[186]}' font-family='sans-serif' x='{$LineXE[186]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[186]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[186]}' y='{$yys}'> {$LineS[186]} </text>
                            <text fill='#000000' font-size='{$LineFST[186]}' font-family='iskpota' x='{$LineXT[186]}' y='{$yyt}'> {$LineT[186]} </text>
                            <text fill='#000000' font-size='{$LineFSE[186]}' font-family='sans-serif' x='{$LineXE[186]}' y='{$yye}'> {$LineE[186]} </text>";
			
                $yys = $LineYS[187] + $hh; $yyt = $LineYT[187] + $hh; $yye = $LineYE[187] + $hh; $fs = $LineFSS[187]; $fspdf = $LineFSS[187]-2;    

				$titleAttrS = htmlspecialchars(($LineS[187] ?? '') . " -> " . ($titlehead ?? '') . " - Line 187", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[187] ?? '') . " -> " . ($titlehead ?? '') . " - Line 187", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[187] ?? '') . " -> " . ($titlehead ?? '') . " - Line 187", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[187]} </text>
                            <text fill='#000000' font-size='{$LineFST[187]}' font-family='iskpota' x='{$LineXT[187]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[187]} </text>
                            <text fill='#000000' font-size='{$LineFSE[187]}' font-family='sans-serif' x='{$LineXE[187]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[187]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> {$LineS[187]} </text>
                            <text fill='#000000' font-size='{$LineFST[187]}' font-family='iskpota' x='{$LineXT[187]}' y='{$yyt}'> {$LineT[187]} </text>
                            <text fill='#000000' font-size='{$LineFSE[187]}' font-family='sans-serif' x='{$LineXE[187]}' y='{$yye}'> {$LineE[187]} </text>";
								
                $yys = $LineYS[188] + $hh; $yyt = $LineYT[188] + $hh; $yye = $LineYE[188] + $hh; $fs = $LineFSS[188]; $fspdf = $LineFSS[188]-2;    

				$titleAttrS = htmlspecialchars(($LineS[188] ?? '') . " -> " . ($titlehead ?? '') . " - Line 188", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[188] ?? '') . " -> " . ($titlehead ?? '') . " - Line 188", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[188] ?? '') . " -> " . ($titlehead ?? '') . " - Line 188", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[188]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[188]} </text>
                            <text fill='#000000' font-size='{$LineFST[188]}' font-family='iskpota' x='{$LineXT[188]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[188]} </text>
                            <text fill='#000000' font-size='{$LineFSE[188]}' font-family='sans-serif' x='{$LineXE[188]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[188]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[188]}' y='{$yys}'> {$LineS[188]} </text>
                            <text fill='#000000' font-size='{$LineFST[188]}' font-family='iskpota' x='{$LineXT[188]}' y='{$yyt}'> {$LineT[188]} </text>
                            <text fill='#000000' font-size='{$LineFSE[188]}' font-family='sans-serif' x='{$LineXE[188]}' y='{$yye}'> {$LineE[188]} </text>";	
					
				// Bank Officer Signature				
                $yys = $LineYS[189] + $hh; $yyt = $LineYT[189] + $hh; $yye = $LineYE[189] + $hh; $fs = $LineFSS[189]; $fspdf = $LineFSS[189]-2;    

				$titleAttrS = htmlspecialchars(($LineS[189] ?? '') . " -> " . ($titlehead ?? '') . " - Line 189", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[189] ?? '') . " -> " . ($titlehead ?? '') . " - Line 189", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[189] ?? '') . " -> " . ($titlehead ?? '') . " - Line 189", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[189]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[189]} </text>
                            <text fill='#000000' font-size='{$LineFST[189]}' font-family='iskpota' x='{$LineXT[189]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[189]} </text>
                            <text fill='#000000' font-size='{$LineFSE[189]}' font-family='sans-serif' x='{$LineXE[189]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[189]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[189]}' y='{$yys}'> {$LineS[189]} </text>
                            <text fill='#000000' font-size='{$LineFST[189]}' font-family='iskpota' x='{$LineXT[189]}' y='{$yyt}'> {$LineT[189]} </text>
                            <text fill='#000000' font-size='{$LineFSE[189]}' font-family='sans-serif' x='{$LineXE[189]}' y='{$yye}'> {$LineE[189]} </text>";	
									
                $yys = $LineYS[190] + $hh; $yyt = $LineYT[190] + $hh; $yye = $LineYE[190] + $hh; $fs = $LineFSS[190]; $fspdf = $LineFSS[190]-2;    

				$titleAttrS = htmlspecialchars(($LineS[190] ?? '') . " -> " . ($titlehead ?? '') . " - Line 190", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[190] ?? '') . " -> " . ($titlehead ?? '') . " - Line 190", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[190] ?? '') . " -> " . ($titlehead ?? '') . " - Line 190", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[190]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[190]} </text>
                            <text fill='#000000' font-size='{$LineFST[190]}' font-family='iskpota' x='{$LineXT[190]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[190]} </text>
                            <text fill='#000000' font-size='{$LineFSE[190]}' font-family='sans-serif' x='{$LineXE[190]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[190]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[190]}' y='{$yys}'> {$LineS[190]} </text>
                            <text fill='#000000' font-size='{$LineFST[190]}' font-family='iskpota' x='{$LineXT[190]}' y='{$yyt}'> {$LineT[190]} </text>
                            <text fill='#000000' font-size='{$LineFSE[190]}' font-family='sans-serif' x='{$LineXE[190]}' y='{$yye}'> {$LineE[190]} </text>";	
				
                $yys = $LineYS[191] + $hh; $yyt = $LineYT[191] + $hh; $yye = $LineYE[191] + $hh; $fs = $LineFSS[191]; $fspdf = $LineFSS[191]-2;    

				$titleAttrS = htmlspecialchars(($LineS[191] ?? '') . " -> " . ($titlehead ?? '') . " - Line 191", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[191] ?? '') . " -> " . ($titlehead ?? '') . " - Line 191", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[191] ?? '') . " -> " . ($titlehead ?? '') . " - Line 191", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[191]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[191]} </text>
                            <text fill='#000000' font-size='{$LineFST[191]}' font-family='iskpota' x='{$LineXT[191]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[191]} </text>
                            <text fill='#000000' font-size='{$LineFSE[191]}' font-family='sans-serif' x='{$LineXE[191]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[191]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[191]}' y='{$yys}'> {$LineS[191]} </text>
                            <text fill='#000000' font-size='{$LineFST[191]}' font-family='iskpota' x='{$LineXT[191]}' y='{$yyt}'> {$LineT[191]} </text>
                            <text fill='#000000' font-size='{$LineFSE[191]}' font-family='sans-serif' x='{$LineXE[191]}' y='{$yye}'> {$LineE[191]} </text>";

				// 8th Row 1st box Bank Use
				$yys =$LineYS[192] + $hh; 
                $html .= " <rect x='{$LineXS[192]}' y='{$yys}' rx='{$LineXT[192]}' ry='{$LineYT[192]}' width='{$LineXE[192]}' height='{$LineYE[192]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[192]}' y='{$yys}' rx='{$LineXT[192]}' ry='{$LineYT[192]}' width='{$LineXE[192]}' height='{$LineYE[192]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
				// Payment Details
				$yys = $LineYS[187] + $hh+10; $yyt = $LineYT[187] + $hh; $yye = $LineYE[187] + $hh; $fs = $LineFSS[187]; $fspdf = $LineFSS[187]-2;    
				
				if (!empty($psnodept)) {
					$yys = $LineYS[187] + $hh + $fs + $fs;
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Bank and Branch : {$paidbank} {$paidbankbranch}</text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Bank and Branch : {$paidbank} {$paidbankbranch} </text>";
					
					$yys = $yys+$fs;
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Amount : Rs. {$paidamt} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Amount : Rs. {$paidamt} </text>";
					
					$yys = $yys +$fs;
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Date :  {$paiddate} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Date :  {$paiddate} </text>";
					
					$yys = $yys +$fs;
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Dept. Ref. : {$psnodept} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Dept. Ref. : {$psnodept} </text>";
				}

			  
			  
			  
			  
			  
				/////////////********************************//////////////////////////////////
   
   
				//////////////*******************************///////////////////////////////
				// Second Page
				$hh = 560;
				$xxs =$LineXS[100]; $yy = $LineYS[100] + $hh;
                
				// Side Box Depositor Copy
                $html .= "<rect x='{$xxs}' y='{$yy}' rx='{$LineXT[100]}' ry='{$LineYT[100]}' width='{$LineXE[100]}' height='{$LineYE[100]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                $pdf1 .= "<rect x='{$xxs}' y='{$yy}' rx='{$LineXT[100]}' ry='{$LineYT[100]}' width='{$LineXE[100]}' height='{$LineYE[100]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$xxs =$LineXS[101] - $hh; $xxt =$LineXT[101] - $hh; $xxe =$LineXE[101] - $hh;
                $yys =$LineYS[101]; $yyt =$LineYT[101]; $yye =$LineYE[101]; $fs = $LineFSS[101]; $fspdf = $LineFSS[101]-2;     
				$titleAttrS = htmlspecialchars(($LineS[101] ?? '') . " -> " . ($titlehead ?? '') . " - Line 101", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[101] ?? '') . " -> " . ($titlehead ?? '') . " - Line 101", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[101] ?? '') . " -> " . ($titlehead ?? '') . " - Line 101", ENT_QUOTES, 'UTF-8');
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xxs}' y='{$yys}' transform='rotate(270 45 25)' > <title>{$titleAttrS}</title> {$LineS[101]} </text>
                    <text fill='#000000' font-size='{$LineFST[101]}' font-family='iskpota' x='{$xxt}' y='{$yyt}' transform='rotate(270 45 25)'> <title>{$titleAttrT}</title> {$LineT[101]} </text>
                    <text fill='#000000' font-size='{$LineFSE[101]}' font-family='sans-serif' x='{$xxe}' y='{$yye}' transform='rotate(270 45 25)'> <title>{$titleAttrE}</title> {$LineE[101]} </text>";
                
				$pdf1 .= "<text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xxs}' y='{$yys}' transform='rotate(270 45 25)' > {$LineS[101]} </text>
                    <text fill='#000000' font-size='{$LineFST[101]}' font-family='iskpota' x='{$xxt}' y='{$yyt}' transform='rotate(270 45 25)'> {$LineT[101]} </text>
                    <text fill='#000000' font-size='{$LineFSE[101]}' font-family='sans-serif' x='{$xxe}' y='{$yye}' transform='rotate(270 45 25)'> {$LineE[101]} </text>";
					
				// Side Box Depositor Copy
				$xxs =$LineXS[105] - $hh; $xxt =$LineXT[105] - $hh; $xxe =$LineXE[105] - $hh;
                $yys =$LineYS[105]; $yyt =$LineYT[105]; $yye =$LineYE[105]; $fs = $LineFSS[105]; $fspdf = $LineFSS[105]-2;  
				$titleAttrS = htmlspecialchars(($LineS[105] ?? '') . " -> " . ($titlehead ?? '') . " - Line 105", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[105] ?? '') . " -> " . ($titlehead ?? '') . " - Line 105", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[105] ?? '') . " -> " . ($titlehead ?? '') . " - Line 105", ENT_QUOTES, 'UTF-8');  
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xxs}' y='{$yys}' transform='rotate(270 45 25)'> <title>{$titleAttrS}</title> {$LineS[105]} </text>
                    <text fill='#000000' font-size='{$LineFST[105]}' font-family='iskpota' x='{$xxt}' y='{$yyt}' transform='rotate(270 45 25)'> <title>{$titleAttrT}</title> {$LineT[105]} </text>
                    <text fill='#000000' font-size='{$LineFSE[105]}' font-family='sans-serif' x='{$xxe}' y='{$yye}' transform='rotate(270 45 25)'> <title>{$titleAttrE}</title> {$LineE[105]} </text>";
				
				$pdf1 .=" <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xxs}' y='{$yys}' transform='rotate(270 45 25)'> {$LineS[105]} </text>
                    <text fill='#000000' font-size='{$LineFST[105]}' font-family='iskpota' x='{$xxt}' y='{$yyt}' transform='rotate(270 45 25)'> {$LineT[105]} </text>
                    <text fill='#000000' font-size='{$LineFSE[105]}' font-family='sans-serif' x='{$xxe}' y='{$yye}' transform='rotate(270 45 25)'> {$LineE[105]} </text>";
				
				// 02
                $xxs =$LineXS[106] - $hh; $yys =$LineYS[106]; 
				$titleAttrS = htmlspecialchars(($LineS[106] ?? '') . " -> " . ($titlehead ?? '') . " - Line 106", ENT_QUOTES, 'UTF-8'); $fs = $LineFSS[106]; $fspdf = $LineFSS[106]-2;  
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xxs}' y='{$yys}' transform='rotate(270 45 25)'> <title>{$titleAttrS}</title>{$LineS[106]} </text>";
				
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xxs}' y='{$yys}' transform='rotate(270 45 25)'> {$LineS[106]} </text>";
				
                //1st raw box - with Logo
                $yys =$LineYS[110] + $hh; 
                $html .= " <rect x='{$LineXS[110]}' y='{$yys}' rx='{$LineXT[110]}' ry='{$LineYT[110]}' width='{$LineXE[110]}' height='{$LineYE[110]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                $pdf1 .= " <rect x='{$LineXS[110]}' y='{$yys}' rx='{$LineXT[110]}' ry='{$LineYT[110]}' width='{$LineXE[110]}' height='{$LineYE[110]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                
				$logoPath = $_SERVER['DOCUMENT_ROOT'] . "/Icon/Logo/Gov_Logo_L.png";

				if (file_exists($logoPath)) {
					$imgData = base64_encode(file_get_contents($logoPath));
					$base64Image = 'data:image/png;base64,' . $imgData;

					$yys = $LineYS[111] + $hh;
					$html .= "<image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' href='{$base64Image}' xlink:href='{$base64Image}' />";
					$pdf1 .= "<image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' href='{$base64Image}' xlink:href='{$base64Image}' />";
				}

               // $yys =$LineYS[111] + $hh; 
              //  $html .= " <image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' xlink:href='" . $provwebhttp . "/Icon/Logo/Gov_Logo_L.png' />";
                
                //Slip Heading
                $yys =$LineYS[112] + $hh; $yyt =$LineYT[112] + $hh; $yye =$LineYE[112] + $hh; $fs = $LineFSS[112]; $fspdf = $LineFSS[112]-1;  
				$titleAttrS = htmlspecialchars(($LineS[112] ?? '') . " -> " . ($titlehead ?? '') . " - Line 112", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[112] ?? '') . " -> " . ($titlehead ?? '') . " - Line 112", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[112] ?? '') . " -> " . ($titlehead ?? '') . " - Line 112", ENT_QUOTES, 'UTF-8');     
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[112]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[112]} </text>
                    <text fill='#000000' font-size='{$LineFST[112]}' font-family='iskpota' x='{$LineXT[112]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[112]} </text>
                    <text fill='#000000' font-size='{$LineFSE[112]}' font-family='sans-serif' x='{$LineXE[112]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[112]} </text>";
					
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[112]}' y='{$yys}'> {$LineS[112]} </text>
                    <text fill='#000000' font-size='{$LineFST[112]}' font-family='iskpota' x='{$LineXT[112]}' y='{$yyt}'> {$LineT[112]} </text>
                    <text fill='#000000' font-size='{$LineFSE[112]}' font-family='sans-serif' x='{$LineXE[112]}' y='{$yye}'> {$LineE[112]} </text>";
                    
                $yys =$LineYS[113] + $hh; $yyt =$LineYT[113] + $hh; $yye =$LineYE[113] + $hh;  $fs = $LineFSS[113]; $fspdf = $LineFSS[113]-1;  
				$titleAttrS = htmlspecialchars(($LineS[113] ?? '') . " -> " . ($titlehead ?? '') . " - Line 113", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[113] ?? '') . " -> " . ($titlehead ?? '') . " - Line 113", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[113] ?? '') . " -> " . ($titlehead ?? '') . " - Line 113", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[113]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[113]} </text>
                    <text fill='#000000' font-size='{$LineFST[113]}' font-family='iskpota' x='{$LineXT[113]}' y='{$yyt}'> <title>{$titleAttrT}</title>  {$LineT[113]} </text>
                    <text fill='#000000' font-size='{$LineFSE[113]}' font-family='sans-serif' x='{$LineXE[113]}' y='{$yye}'> <title>{$titleAttrE}</title>  {$LineE[113]} </text>";
                
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[113]}' y='{$yys}'> {$LineS[113]} </text>
                    <text fill='#000000' font-size='{$LineFST[113]}' font-family='iskpota' x='{$LineXT[113]}' y='{$yyt}'> {$LineT[113]} </text>
                    <text fill='#000000' font-size='{$LineFSE[113]}' font-family='sans-serif' x='{$LineXE[113]}' y='{$yye}'> {$LineE[113]} </text>";
                
                //1st raw box - with Date and Branch
                $yys =$LineYS[114] + $hh; 
                $html .= " <rect x='{$LineXS[114]}' y='{$yys}' rx='{$LineXT[114]}' ry='{$LineYT[114]}' width='{$LineXE[114]}' height='{$LineYE[114]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                $pdf1 .= " <rect x='{$LineXS[114]}' y='{$yys}' rx='{$LineXT[114]}' ry='{$LineYT[114]}' width='{$LineXE[114]}' height='{$LineYE[114]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                
                // Date
                $yys =$LineYS[115] + $hh; $yyt =$LineYT[115] + $hh; $yye =$LineYE[115] + $hh; $fs = $LineFSS[115]; $fspdf = $LineFSS[115]-1;  			
				$titleAttrS = htmlspecialchars(($LineS[115] ?? '') . " -> " . ($titlehead ?? '') . " - Line 115", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[115] ?? '') . " -> " . ($titlehead ?? '') . " - Line 115", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[115] ?? '') . " -> " . ($titlehead ?? '') . " - Line 115", ENT_QUOTES, 'UTF-8');   
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[115]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[115]} </text>
                    <text fill='#000000' font-size='{$LineFST[115]}' font-family='iskpota' x='{$LineXT[115]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[115]} </text>
                    <text fill='#000000' font-size='{$LineFSE[115]}' font-family='sans-serif' x='{$LineXE[115]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[115]} </text>";
                    
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[115]}' y='{$yys}'> {$LineS[115]} </text>
                    <text fill='#000000' font-size='{$LineFST[115]}' font-family='iskpota' x='{$LineXT[115]}' y='{$yyt}'> {$LineT[115]} </text>
                    <text fill='#000000' font-size='{$LineFSE[115]}' font-family='sans-serif' x='{$LineXE[115]}' y='{$yye}'> {$LineE[115]} </text>";
					
                $fs = $LineFSS[115]+2; $xx = $LineXE[115] +40;  $yys = $LineYS[115] + $hh + 2; $fspdf = $LineFSS[115];  
    
                if ($adddate <= $paiddate) {
                    $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$paiddate} </text>"; 
                    $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$paiddate} </text>"; }
                else {
                    if ($adddate <> '0000-00-00' && $adddate <> ''   ){
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$adddate} </text>"; 
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$adddate} </text>"; }
                    else {
                        if ($nowday =='0000-00-00' ||  $nowday ==''){
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : .............. </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xx}' y='{$yys}'> : .............. </text>"; }
                        else {
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$nowday} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$xx}' y='{$yys}'> : {$nowday} </text>";}
                    }   
                }
    
                // Branch
                $yys = $LineYS[116] + $hh; $yyt = $LineYT[116] + $hh; $yye = $LineYE[116] + $hh; $fs = $LineFSS[116]; $fspdf = $LineFSS[116]-2;   
                
				$titleAttrS = htmlspecialchars(($LineS[116] ?? '') . " -> " . ($titlehead ?? '') . " - Line 116", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[116] ?? '') . " -> " . ($titlehead ?? '') . " - Line 116", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[116] ?? '') . " -> " . ($titlehead ?? '') . " - Line 116", ENT_QUOTES, 'UTF-8');   
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[116]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[116]} </text>
                            <text fill='#000000' font-size='{$LineFST[116]}' font-family='iskpota' x='{$LineXT[116]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[116]} </text>
                            <text fill='#000000' font-size='{$LineFSE[116]}' font-family='iskpota' x='{$LineXE[116]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[116]} </text>";
                        
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[116]}' y='{$yys}'> {$LineS[116]} </text>
                            <text fill='#000000' font-size='{$LineFST[116]}' font-family='iskpota' x='{$LineXT[116]}' y='{$yyt}'> {$LineT[116]} </text>
                            <text fill='#000000' font-size='{$LineFSE[116]}' font-family='iskpota' x='{$LineXE[116]}' y='{$yye}'> {$LineE[116]} </text>";
							
                $xx = $LineXS[117] - 18; $yys = $LineYS[117] + $hh + 12; $fs = $LineFSS[117] + 12;
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$xx}' y='{$yys}'> } </text>";
                        
                if ($rbranch == '') {
                    $yys = $LineYS[117] + $hh + $LineFSS[116]; 
                    $html .= " <text fill='#000000' font-size='{$LineFSS[117]}' font-family='iskpota' x='{$LineXS[117]}' y='{$yys}'> .................. </text>";
                    $pdf1 .= " <text fill='#000000' font-size='{$LineFSS[117]}' font-family='iskpota' x='{$LineXS[117]}' y='{$yys}'> .................. </text>";
                }
                else {
                    $yys = $LineYS[117]; $co_x = $LineXS[117]; $fs = $LineFSS[117]; $fspdf = $LineFSS[117]-1;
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
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        }
                        if ($taxpayadd12 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        }
                        if ($taxpayadd13 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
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
                            $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        }
                    
                        if ($taxpayadd12 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        }
                    
                        if ($taxpayadd13 != ''){ 
                            $taxname1Y = $taxname1Y + $fs;
                            $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                            $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        }
                    }
                }
       
                //2nd raw 1st box 
                $yys =$LineYS[118] + $hh; 
                $html .= " <rect x='{$LineXS[118]}' y='{$yys}' rx='{$LineXT[118]}' ry='{$LineYT[118]}' width='{$LineXE[118]}' height='{$LineYE[118]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
                $pdf1 .= " <rect x='{$LineXS[118]}' y='{$yys}' rx='{$LineXT[118]}' ry='{$LineYT[118]}' width='{$LineXE[118]}' height='{$LineYE[118]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // Acount No
                $yys = $LineYS[119] + $hh; $yyt = $LineYT[119] + $hh; $yye = $LineYE[119] + $hh; $fs = $LineFSS[119]; $fspdf = $LineFSS[119]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[119] ?? '') . " -> " . ($titlehead ?? '') . " - Line 119", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[119] ?? '') . " -> " . ($titlehead ?? '') . " - Line 119", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[119] ?? '') . " -> " . ($titlehead ?? '') . " - Line 119", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[119]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[119]} </text>
                            <text fill='#000000' font-size='{$LineFST[119]}' font-family='iskpota' x='{$LineXT[119]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[119]} </text>
                            <text fill='#000000' font-size='{$LineFSE[119]}' font-family='sans-serif' x='{$LineXE[119]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[119]} </text>";
               
			    $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[119]}' y='{$yys}'> {$LineS[119]} </text>
                            <text fill='#000000' font-size='{$LineFST[119]}' font-family='iskpota' x='{$LineXT[119]}' y='{$yyt}'> {$LineT[119]} </text>
                            <text fill='#000000' font-size='{$LineFSE[119]}' font-family='sans-serif' x='{$LineXE[119]}' y='{$yye}'> {$LineE[119]} </text>";
    
				//2nd raw 2nd box 
                $yys =$LineYS[120] + $hh; 
                $html .= " <rect x='{$LineXS[120]}' y='{$yys}' rx='{$LineXT[120]}' ry='{$LineYT[120]}' width='{$LineXE[120]}' height='{$LineYE[120]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $pdf1 .= " <rect x='{$LineXS[120]}' y='{$yys}' rx='{$LineXT[120]}' ry='{$LineYT[120]}' width='{$LineXE[120]}' height='{$LineYE[120]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // BOC-Acc No 402478
                $yys = $LineYS[121] + $hh; $yyt = $LineYT[121] + $hh; $yye = $LineYE[121] + $hh; $fs = $LineFSS[121]; $fspdf = $LineFSS[121]-2;   
                
				$titleAttrS = htmlspecialchars(($LineS[121] ?? '') . " -> " . ($titlehead ?? '') . " - Line 121", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[121] ?? '') . " -> " . ($titlehead ?? '') . " - Line 121", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[121] ?? '') . " -> " . ($titlehead ?? '') . " - Line 121", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[121]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[121]} </text>
                            <text fill='#000000' font-size='{$LineFST[121]}' font-family='iskpota' x='{$LineXT[121]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[121]} </text>
                            <text fill='#000000' font-size='{$LineFSE[121]}' font-family='sans-serif' x='{$LineXE[121]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[121]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[121]}' y='{$yys}'> {$LineS[121]} </text>
                            <text fill='#000000' font-size='{$LineFST[121]}' font-family='iskpota' x='{$LineXT[121]}' y='{$yyt}'> {$LineT[121]} </text>
                            <text fill='#000000' font-size='{$LineFSE[121]}' font-family='sans-serif' x='{$LineXE[121]}' y='{$yye}'> {$LineE[121]} </text>";
							
				$xx = $LineXS[122] - 27;
				$yys = $LineYS[122] + $hh +1;
				$fs = $LineFSS[122]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[122];
				$yys = $LineYS[122] + $hh;
				$fs = $LineFSS[122];
				$titleAttrS = htmlspecialchars(($LineS[122] ?? '') . " -> " . ($titlehead ?? '') . " - Line 122", ENT_QUOTES, 'UTF-8');
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[122]} </text>	";	
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[122]} </text>	";	
							
				//2nd raw 3rd box 
                $yys =$LineYS[123] + $hh; 
                $html .= " <rect x='{$LineXS[123]}' y='{$yys}' rx='{$LineXT[123]}' ry='{$LineYT[123]}' width='{$LineXE[123]}' height='{$LineYE[123]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[123]}' y='{$yys}' rx='{$LineXT[123]}' ry='{$LineYT[123]}' width='{$LineXE[123]}' height='{$LineYE[123]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                // PB-Acc No 21541
                $yys = $LineYS[124] + $hh; $yyt = $LineYT[124] + $hh; $yye = $LineYE[124] + $hh; $fs = $LineFSS[124]; $fspdf = $LineFSS[124]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[124] ?? '') . " -> " . ($titlehead ?? '') . " - Line 124", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[124] ?? '') . " -> " . ($titlehead ?? '') . " - Line 124", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[124] ?? '') . " -> " . ($titlehead ?? '') . " - Line 124", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[124]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[124]} </text>
                            <text fill='#000000' font-size='{$LineFST[124]}' font-family='iskpota' x='{$LineXT[124]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[124]} </text>
                            <text fill='#000000' font-size='{$LineFSE[124]}' font-family='sans-serif' x='{$LineXE[124]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[124]} </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[124]}' y='{$yys}'> {$LineS[124]} </text>
                            <text fill='#000000' font-size='{$LineFST[124]}' font-family='iskpota' x='{$LineXT[124]}' y='{$yyt}'> {$LineT[124]} </text>
                            <text fill='#000000' font-size='{$LineFSE[124]}' font-family='sans-serif' x='{$LineXE[124]}' y='{$yye}'> {$LineE[124]} </text>";
							
				$xx = $LineXS[125] - 27;
				$yys = $LineYS[125] + $hh +1;
				$fs = $LineFSS[125]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[125];
				$yys = $LineYS[125] + $hh;
				$fs = $LineFSS[125];
				$titleAttrS = htmlspecialchars(($LineS[125] ?? '') . " -> " . ($titlehead ?? '') . " - Line 125", ENT_QUOTES, 'UTF-8');
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[125]} </text>	";	
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[125]} </text>	";	
							
				//3rd raw 1st box Bank Payment
                $yys =$LineYS[126] + $hh; 
				$html .= " <rect x='{$LineXS[126]}' y='{$yys}' rx='{$LineXT[126]}' ry='{$LineYT[126]}' width='{$LineXE[126]}' height='{$LineYE[126]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[126]}' y='{$yys}' rx='{$LineXT[126]}' ry='{$LineYT[126]}' width='{$LineXE[126]}' height='{$LineYE[126]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[127] + $hh; $yyt = $LineYT[127] + $hh; $yye = $LineYE[127] + $hh; $fs = $LineFSS[127]; $fspdf = $LineFSS[127]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[127] ?? '') . " -> " . ($titlehead ?? '') . " - Line 127", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[127] ?? '') . " -> " . ($titlehead ?? '') . " - Line 127", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[127] ?? '') . " -> " . ($titlehead ?? '') . " - Line 127", ENT_QUOTES, 'UTF-8');   
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[127]}' y='{$yys}' width='655' textLength='660' lengthAdjust='spacingAndGlyphs'> <title>{$titleAttrS}</title> {$LineS[127]} </text>
                            <text fill='#000000' font-size='{$LineFST[127]}' font-family='iskpota' x='{$LineXT[127]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[127]} </text>
                            <text fill='#000000' font-size='{$LineFSE[127]}' font-family='sans-serif' x='{$LineXE[127]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[127]} </text>";
							
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[127]}' y='{$yys}' width='655' textLength='660' lengthAdjust='spacingAndGlyphs'> {$LineS[127]} </text>
                            <text fill='#000000' font-size='{$LineFST[127]}' font-family='iskpota' x='{$LineXT[127]}' y='{$yyt}'> {$LineT[127]} </text>
                            <text fill='#000000' font-size='{$LineFSE[127]}' font-family='sans-serif' x='{$LineXE[127]}' y='{$yye}'> {$LineE[127]} </text>";
				
							
				$yys = $LineYS[128] + $hh; $yyt = $LineYT[128] + $hh; $yye = $LineYE[128] + $hh; $fs = $LineFSS[128]; $fspdf = $LineFSS[128]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[128] ?? '') . " -> " . ($titlehead ?? '') . " - Line 128", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[128] ?? '') . " -> " . ($titlehead ?? '') . " - Line 128", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[128] ?? '') . " -> " . ($titlehead ?? '') . " - Line 128", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[128]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[128]} </text>
                            <text fill='#000000' font-size='{$LineFST[128]}' font-family='iskpota' x='{$LineXT[128]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[128]} </text>
                            <text fill='#000000' font-size='{$LineFSE[128]}' font-family='sans-serif' x='{$LineXE[128]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[128]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[128]}' y='{$yys}'> {$LineS[128]} </text>
                            <text fill='#000000' font-size='{$LineFST[128]}' font-family='iskpota' x='{$LineXT[128]}' y='{$yyt}'> {$LineT[128]} </text>
                            <text fill='#000000' font-size='{$LineFSE[128]}' font-family='sans-serif' x='{$LineXE[128]}' y='{$yye}'> {$LineE[128]} </text>";
							
				//4th raw 1st box - Payment Metord
                $yys =$LineYS[129] + $hh; 
				$html .= " <rect x='{$LineXS[129]}' y='{$yys}' rx='{$LineXT[129]}' ry='{$LineYT[129]}' width='{$LineXE[129]}' height='{$LineYE[129]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[129]}' y='{$yys}' rx='{$LineXT[129]}' ry='{$LineYT[129]}' width='{$LineXE[129]}' height='{$LineYE[129]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[130] + $hh; $yyt = $LineYT[130] + $hh; $yye = $LineYE[130] + $hh; $fs = $LineFSS[130]; $fspdf = $LineFSS[130]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[130] ?? '') . " -> " . ($titlehead ?? '') . " - Line 130", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[130] ?? '') . " -> " . ($titlehead ?? '') . " - Line 130", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[130] ?? '') . " -> " . ($titlehead ?? '') . " - Line 130", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[130]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[130]} </text>
                            <text fill='#000000' font-size='{$LineFST[130]}' font-family='iskpota' x='{$LineXT[130]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[130]} </text>
                            <text fill='#000000' font-size='{$LineFSE[130]}' font-family='sans-serif' x='{$LineXE[130]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[130]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[130]}' y='{$yys}'> {$LineS[130]} </text>
                            <text fill='#000000' font-size='{$LineFST[130]}' font-family='iskpota' x='{$LineXT[130]}' y='{$yyt}'> {$LineT[130]} </text>
                            <text fill='#000000' font-size='{$LineFSE[130]}' font-family='sans-serif' x='{$LineXE[130]}' y='{$yye}'> {$LineE[130]} </text>";
				//Cash Box
                $yys =$LineYS[131] + $hh; 
				$html .= " <rect x='{$LineXS[131]}' y='{$yys}' rx='{$LineXT[131]}' ry='{$LineYT[131]}' width='{$LineXE[131]}' height='{$LineYE[131]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[131]}' y='{$yys}' rx='{$LineXT[131]}' ry='{$LineYT[131]}' width='{$LineXE[131]}' height='{$LineYE[131]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[132] + $hh; $yyt = $LineYT[132] + $hh; $yye = $LineYE[132] + $hh; $fs = $LineFSS[132]; $fspdf = $LineFSS[132]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[132] ?? '') . " -> " . ($titlehead ?? '') . " - Line 132", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[132] ?? '') . " -> " . ($titlehead ?? '') . " - Line 132", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[132] ?? '') . " -> " . ($titlehead ?? '') . " - Line 132", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[132]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[132]} </text>
                            <text fill='#000000' font-size='{$LineFST[132]}' font-family='iskpota' x='{$LineXT[132]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[132]} </text>
                            <text fill='#000000' font-size='{$LineFSE[132]}' font-family='sans-serif' x='{$LineXE[132]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[132]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[132]}' y='{$yys}'> {$LineS[132]} </text>
                            <text fill='#000000' font-size='{$LineFST[132]}' font-family='iskpota' x='{$LineXT[132]}' y='{$yyt}'> {$LineT[132]} </text>
                            <text fill='#000000' font-size='{$LineFSE[132]}' font-family='sans-serif' x='{$LineXE[132]}' y='{$yye}'> {$LineE[132]} </text>";
													
				//Bank Draft
                $yys =$LineYS[133] + $hh; 
				$html .= " <rect x='{$LineXS[133]}' y='{$yys}' rx='{$LineXT[133]}' ry='{$LineYT[133]}' width='{$LineXE[133]}' height='{$LineYE[133]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[133]}' y='{$yys}' rx='{$LineXT[133]}' ry='{$LineYT[133]}' width='{$LineXE[133]}' height='{$LineYE[133]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[134] + $hh; $yyt = $LineYT[134] + $hh; $yye = $LineYE[134] + $hh; $fs = $LineFSS[134]; $fspdf = $LineFSS[134]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[134] ?? '') . " -> " . ($titlehead ?? '') . " - Line 134", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[134] ?? '') . " -> " . ($titlehead ?? '') . " - Line 134", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[134] ?? '') . " -> " . ($titlehead ?? '') . " - Line 134", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[134]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[134]} </text>
                            <text fill='#000000' font-size='{$LineFST[134]}' font-family='iskpota' x='{$LineXT[134]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[134]} </text>
                            <text fill='#000000' font-size='{$LineFSE[134]}' font-family='sans-serif' x='{$LineXE[134]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[134]} </text>";
					
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[134]}' y='{$yys}'> {$LineS[134]} </text>
                            <text fill='#000000' font-size='{$LineFST[134]}' font-family='iskpota' x='{$LineXT[134]}' y='{$yyt}'> {$LineT[134]} </text>
                            <text fill='#000000' font-size='{$LineFSE[134]}' font-family='sans-serif' x='{$LineXE[134]}' y='{$yye}'> {$LineE[134]} </text>";
						
				//Payment Order Box
                $yys =$LineYS[135] + $hh; 
				$html .= " <rect x='{$LineXS[135]}' y='{$yys}' rx='{$LineXT[135]}' ry='{$LineYT[135]}' width='{$LineXE[135]}' height='{$LineYE[135]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[135]}' y='{$yys}' rx='{$LineXT[135]}' ry='{$LineYT[135]}' width='{$LineXE[135]}' height='{$LineYE[135]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[136] + $hh; $yyt = $LineYT[136] + $hh; $yye = $LineYE[136] + $hh; $fs = $LineFSS[136]; $fspdf = $LineFSS[136]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[136] ?? '') . " -> " . ($titlehead ?? '') . " - Line 136", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[136] ?? '') . " -> " . ($titlehead ?? '') . " - Line 136", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[136] ?? '') . " -> " . ($titlehead ?? '') . " - Line 136", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[136]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[136]} </text>
                            <text fill='#000000' font-size='{$LineFST[136]}' font-family='iskpota' x='{$LineXT[136]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[136]} </text>
                            <text fill='#000000' font-size='{$LineFSE[136]}' font-family='sans-serif' x='{$LineXE[136]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[136]} </text>";
					
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[136]}' y='{$yys}'> {$LineS[136]} </text>
                            <text fill='#000000' font-size='{$LineFST[136]}' font-family='iskpota' x='{$LineXT[136]}' y='{$yyt}'> {$LineT[136]} </text>
                            <text fill='#000000' font-size='{$LineFSE[136]}' font-family='sans-serif' x='{$LineXE[136]}' y='{$yye}'> {$LineE[136]} </text>";
							
				//Internet Bank Box
                $yys =$LineYS[137] + $hh; 
				$html .= " <rect x='{$LineXS[137]}' y='{$yys}' rx='{$LineXT[137]}' ry='{$LineYT[137]}' width='{$LineXE[137]}' height='{$LineYE[137]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[137]}' y='{$yys}' rx='{$LineXT[137]}' ry='{$LineYT[137]}' width='{$LineXE[137]}' height='{$LineYE[137]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				
				$yys = $LineYS[138] + $hh; $yyt = $LineYT[138] + $hh; $yye = $LineYE[138] + $hh; $fs = $LineFSS[138]; $fspdf = $LineFSS[138]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[138] ?? '') . " -> " . ($titlehead ?? '') . " - Line 138", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[138] ?? '') . " -> " . ($titlehead ?? '') . " - Line 138", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[138] ?? '') . " -> " . ($titlehead ?? '') . " - Line 138", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[138]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[138]} </text>
                            <text fill='#000000' font-size='{$LineFST[138]}' font-family='iskpota' x='{$LineXT[138]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[138]} </text>
                            <text fill='#000000' font-size='{$LineFSE[138]}' font-family='sans-serif' x='{$LineXE[138]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[138]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[138]}' y='{$yys}'> {$LineS[138]} </text>
                            <text fill='#000000' font-size='{$LineFST[138]}' font-family='iskpota' x='{$LineXT[138]}' y='{$yyt}'> {$LineT[138]} </text>
                            <text fill='#000000' font-size='{$LineFSE[138]}' font-family='sans-serif' x='{$LineXE[138]}' y='{$yye}'> {$LineE[138]} </text>";
							
                // Bank Draft Pay Order No
                $yys = $LineYS[139] + $hh; $yyt = $LineYT[139] + $hh; $yye = $LineYE[139] + $hh; $fs = $LineFSS[139]; $fspdf = $LineFSS[139]-2;    
                
				$titleAttrS = htmlspecialchars(($LineS[139] ?? '') . " -> " . ($titlehead ?? '') . " - Line 139", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[139] ?? '') . " -> " . ($titlehead ?? '') . " - Line 139", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[139] ?? '') . " -> " . ($titlehead ?? '') . " - Line 139", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[139]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[139]} </text>
                            <text fill='#000000' font-size='{$LineFST[139]}' font-family='iskpota' x='{$LineXT[139]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[139]} </text>
                            <text fill='#000000' font-size='{$LineFSE[139]}' font-family='sans-serif' x='{$LineXE[139]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[139]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[139]}' y='{$yys}'> {$LineS[139]} </text>
                            <text fill='#000000' font-size='{$LineFST[139]}' font-family='iskpota' x='{$LineXT[139]}' y='{$yyt}'> {$LineT[139]} </text>
                            <text fill='#000000' font-size='{$LineFSE[139]}' font-family='sans-serif' x='{$LineXE[139]}' y='{$yye}'> {$LineE[139]} </text>";
							
				$xx = $LineXS[140] - 27;
				$yys = $LineYS[140] + $hh +1;
				$fs = $LineFSS[140]+13;
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$xx = $LineXS[140];
				$yys = $LineYS[140] + $hh;
				$fs = $LineFSS[140];
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[140]} </text>";	
				$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$LineS[140]} </text>";	
									
				//Cant be use Cheques
				$yys = $LineYS[141] + $hh; $yyt = $LineYT[141] + $hh; $yye = $LineYE[141] + $hh; $fs = $LineFSS[141]; $fspdf = $LineFSS[141]-2;  
                
				$titleAttrS = htmlspecialchars(($LineS[141] ?? '') . " -> " . ($titlehead ?? '') . " - Line 141", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[141] ?? '') . " -> " . ($titlehead ?? '') . " - Line 141", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[141] ?? '') . " -> " . ($titlehead ?? '') . " - Line 141", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[141]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[141]} </text>
                            <text fill='#000000' font-size='{$LineFST[141]}' font-family='iskpota' x='{$LineXT[141]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[141]} </text>
                            <text fill='#000000' font-size='{$LineFSE[141]}' font-family='sans-serif' x='{$LineXE[141]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[141]} </text>";
							
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[141]}' y='{$yys}'> {$LineS[141]} </text>
                            <text fill='#000000' font-size='{$LineFST[141]}' font-family='iskpota' x='{$LineXT[141]}' y='{$yyt}'> {$LineT[141]} </text>
                            <text fill='#000000' font-size='{$LineFSE[141]}' font-family='sans-serif' x='{$LineXE[141]}' y='{$yye}'> {$LineE[141]} </text>";
							
				$yys = $LineYS[142] + $hh; $yyt = $LineYT[142] + $hh; $yye = $LineYE[142] + $hh; $fs = $LineFSS[142]; $fspdf = $LineFSS[142]-2;      
                
				$titleAttrS = htmlspecialchars(($LineS[142] ?? '') . " -> " . ($titlehead ?? '') . " - Line 142", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[142] ?? '') . " -> " . ($titlehead ?? '') . " - Line 142", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[142] ?? '') . " -> " . ($titlehead ?? '') . " - Line 142", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[142]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[142]} </text>
                            <text fill='#000000' font-size='{$LineFST[142]}' font-family='iskpota' x='{$LineXT[142]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[142]} </text>
                            <text fill='#000000' font-size='{$LineFSE[142]}' font-family='sans-serif' x='{$LineXE[142]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[142]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[142]}' y='{$yys}'> {$LineS[142]} </text>
                            <text fill='#000000' font-size='{$LineFST[142]}' font-family='iskpota' x='{$LineXT[142]}' y='{$yyt}'> {$LineT[142]} </text>
                            <text fill='#000000' font-size='{$LineFSE[142]}' font-family='sans-serif' x='{$LineXE[142]}' y='{$yye}'> {$LineE[142]} </text>";
							
				//Serial No - Box
                $yys =$LineYS[144] + $hh; 
                $html .= " <rect x='{$LineXS[144]}' y='{$yys}' rx='{$LineXT[144]}' ry='{$LineYT[144]}' width='{$LineXE[144]}' height='{$LineYE[144]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[144]}' y='{$yys}' rx='{$LineXT[144]}' ry='{$LineYT[144]}' width='{$LineXE[144]}' height='{$LineYE[144]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $yys = $LineYS[145] + $hh; $yyt = $LineYT[145] + $hh; $yye = $LineYE[145] + $hh; $fs = $LineFSS[145]; $fspdf = $LineFSS[145]-2;            

				$titleAttrS = htmlspecialchars(($LineS[145] ?? '') . " -> " . ($titlehead ?? '') . " - Line 145", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[145] ?? '') . " -> " . ($titlehead ?? '') . " - Line 145", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[145] ?? '') . " -> " . ($titlehead ?? '') . " - Line 145", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[145]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[145]} </text>
                            <text fill='#000000' font-size='{$LineFST[145]}' font-family='iskpota' x='{$LineXT[145]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[145]} </text>
                            <text fill='#000000' font-size='{$LineFSE[145]}' font-family='sans-serif' x='{$LineXE[145]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[145]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[145]}' y='{$yys}'> {$LineS[145]} </text>
                            <text fill='#000000' font-size='{$LineFST[145]}' font-family='iskpota' x='{$LineXT[145]}' y='{$yyt}'> {$LineT[145]} </text>
                            <text fill='#000000' font-size='{$LineFSE[145]}' font-family='sans-serif' x='{$LineXE[145]}' y='{$yye}'> {$LineE[145]} </text>";	
							
				$xx = $LineXS[146] + 5;
				$yys = $LineYS[146] + $hh +0;
				$fs = $LineFSS[146]+1; $fspdf = $LineFSS[146];
				$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$payslipserial} </text>";	
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='sans-serif' x='{$xx}' y='{$yys}'> {$payslipserial} </text>";	
								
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

					$html .= "<image x='{$ALX}' y='{$ALY}' width='176' height='45' href='{$base64Src}' xlink:href='{$base64Src}'/>";
					$pdf1 .= "<image x='{$ALX}' y='{$ALY}' width='176' height='45' href='{$base64Src}' xlink:href='{$base64Src}'/>";
				}
				
				/*
				$logoPath = $_SERVER['DOCUMENT_ROOT'] . "/Icon/Logo/Gov_Logo_L.png";

				if (file_exists($logoPath)) {
					$imgData = base64_encode(file_get_contents($logoPath));
					$base64Image = 'data:image/png;base64,' . $imgData;

					$yys = $LineYS[111] + $hh;
					$html .= "<image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' href='{$base64Image}' xlink:href='{$base64Image}' />";
					$pdf1 .= "<image x='{$LineXS[111]}' y='{$yys}' width='60' height='45' href='{$base64Image}' xlink:href='{$base64Image}' />";
				}*/
				
				
				//4th Row 3rd box Grantors Name and Address
                $yys =$LineYS[147] + $hh; 
                $html .= " <rect x='{$LineXS[147]}' y='{$yys}' rx='{$LineXT[147]}' ry='{$LineYT[147]}' width='{$LineXE[147]}' height='{$LineYE[147]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[147]}' y='{$yys}' rx='{$LineXT[147]}' ry='{$LineYT[147]}' width='{$LineXE[147]}' height='{$LineYE[147]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[148] + $hh; $yyt = $LineYT[148] + $hh; $yye = $LineYE[148] + $hh; $fs = $LineFSS[148]; $fspdf = $LineFSS[148]-2;    

				$titleAttrS = htmlspecialchars(($LineS[148] ?? '') . " -> " . ($titlehead ?? '') . " - Line 148", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[148] ?? '') . " -> " . ($titlehead ?? '') . " - Line 148", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[148] ?? '') . " -> " . ($titlehead ?? '') . " - Line 148", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[148]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[148]} </text>
                            <text fill='#000000' font-size='{$LineFST[148]}' font-family='iskpota' x='{$LineXT[148]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[148]} </text>
                            <text fill='#000000' font-size='{$LineFSE[148]}' font-family='sans-serif' x='{$LineXE[148]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[148]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[148]}' y='{$yys}'> {$LineS[148]} </text>
                            <text fill='#000000' font-size='{$LineFST[148]}' font-family='iskpota' x='{$LineXT[148]}' y='{$yyt}'> {$LineT[148]} </text>
                            <text fill='#000000' font-size='{$LineFSE[148]}' font-family='sans-serif' x='{$LineXE[148]}' y='{$yye}'> {$LineE[148]} </text>";
				
				// Grantor NIC No										
                $yys = $LineYS[260] + $hh; $yyt = $LineYT[260] + $hh; $yye = $LineYE[260] + $hh; $fs = $LineFSS[260]; $fspdf = $LineFSS[260]-2;        

				$titleAttrS = htmlspecialchars(($LineS[260] ?? '') . " -> " . ($titlehead ?? '') . " - Line 260", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[260] ?? '') . " -> " . ($titlehead ?? '') . " - Line 260", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[260] ?? '') . " -> " . ($titlehead ?? '') . " - Line 260", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[260]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[260]} </text>
                            <text fill='#000000' font-size='{$LineFST[260]}' font-family='iskpota' x='{$LineXT[260]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[260]} </text>
                            <text fill='#000000' font-size='{$LineFSE[260]}' font-family='sans-serif' x='{$LineXE[260]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[260]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[260]}' y='{$yys}'> {$LineS[260]} </text>
                            <text fill='#000000' font-size='{$LineFST[260]}' font-family='iskpota' x='{$LineXT[260]}' y='{$yyt}'> {$LineT[260]} </text>
                            <text fill='#000000' font-size='{$LineFSE[260]}' font-family='sans-serif' x='{$LineXE[260]}' y='{$yye}'> {$LineE[260]} </text>";
										
				$xx = $LineXS[261]; $yys = $LineYS[261] + $hh; $fs = $LineFSS[261];                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : {$gtornic} </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : {$gtornic} </text>";
							
							
                $yys = $LineYS[149] + $hh; $yyt = $LineYT[149] + $hh; $yye = $LineYE[149] + $hh; $fs = $LineFSS[149]; $fspdf = $LineFSS[149]-2;        

				$titleAttrS = htmlspecialchars(($LineS[149] ?? '') . " -> " . ($titlehead ?? '') . " - Line 149", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[149] ?? '') . " -> " . ($titlehead ?? '') . " - Line 149", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[149] ?? '') . " -> " . ($titlehead ?? '') . " - Line 149", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[149]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[149]} </text>
                            <text fill='#000000' font-size='{$LineFST[149]}' font-family='iskpota' x='{$LineXT[149]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[149]} </text>
                            <text fill='#000000' font-size='{$LineFSE[149]}' font-family='sans-serif' x='{$LineXE[149]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[149]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[149]}' y='{$yys}'> {$LineS[149]} </text>
                            <text fill='#000000' font-size='{$LineFST[149]}' font-family='iskpota' x='{$LineXT[149]}' y='{$yyt}'> {$LineT[149]} </text>
                            <text fill='#000000' font-size='{$LineFSE[149]}' font-family='sans-serif' x='{$LineXE[149]}' y='{$yye}'> {$LineE[149]} </text>";
							
				$xx = $LineXS[150] - 5; $yys = $LineYS[150] + $hh; $fs = $LineFSS[150];                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : </text>";
				
				$na1 = $gtorname[2] ?? ''; 
				$na2 = $gtorname[5] ?? ''; 
				$na3 = $gtorname[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[150]+ $hh; $co_x = $LineXS[150]; $fs = $LineFSS[150]; $fspdf = $LineFSS[150]-2; 
                $inwords = $gtorname;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 50 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;
                    if ($taxpayadd11 != '' && $taxpayadd12 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != '' && $taxpayadd12 == ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd11 != '' &&  $taxpayadd12 != ''){
											
                        $fs= $fs/2; $fspdf = $fspdf/2; $taxname1Y = $taxname1Y - $fs + 1;	
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
						
						$taxname1Y = $taxname1Y + $fs; 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";						
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 50 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                    }
                                            
                    $taxname1X = $co_x; $taxname1Y = $yys;                    
					if ($taxpayadd11 != '' && $taxpayadd12 == ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd11 != '' &&  $taxpayadd12 != ''){
											
                        $fs= $fs/2; $fspdf = $fspdf/2; $taxname1Y = $taxname1Y - $fs + 1;	
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
						
						$taxname1Y = $taxname1Y + $fs; 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
				}
                
				// Address				
                $yys = $LineYS[151] + $hh; $yyt = $LineYT[151] + $hh; $yye = $LineYE[151] + $hh; $fs = $LineFSS[151]; $fspdf = $LineFSS[151]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[151] ?? '') . " -> " . ($titlehead ?? '') . " - Line 151", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[151] ?? '') . " -> " . ($titlehead ?? '') . " - Line 151", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[151] ?? '') . " -> " . ($titlehead ?? '') . " - Line 151", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[151]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[151]} </text>
                            <text fill='#000000' font-size='{$LineFST[151]}' font-family='iskpota' x='{$LineXT[151]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[151]} </text>
                            <text fill='#000000' font-size='{$LineFSE[151]}' font-family='sans-serif' x='{$LineXE[151]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[151]} </text>";

                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[151]}' y='{$yys}'> {$LineS[151]} </text>
                            <text fill='#000000' font-size='{$LineFST[151]}' font-family='iskpota' x='{$LineXT[151]}' y='{$yyt}'> {$LineT[151]} </text>
                            <text fill='#000000' font-size='{$LineFSE[151]}' font-family='sans-serif' x='{$LineXE[151]}' y='{$yye}'> {$LineE[151]} </text>";
							
				$xx = $LineXS[152] - 20; $yys = $LineYS[152] + $hh + 12; $fs = $LineFSS[152] + 12;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
						
				$na1 = $gtoradd1[2] ?? ''; 
				$na2 = $gtoradd1[5] ?? ''; 
				$na3 = $gtoradd1[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh; $co_x = $LineXS[152]; $fs = $LineFSS[152]; $fs = $LineFSS[152]; $fspdf = $LineFSS[152]-2;  
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd1} </text>";}
					
				$na1 = $gtoradd2[2] ?? ''; 
				$na2 = $gtoradd2[5] ?? ''; 
				$na3 = $gtoradd2[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh + $LineFSS[152] - 1; $co_x = $LineXS[152]; $fs = $LineFSS[152]; $fspdf = $LineFSS[152]-2;   
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd2} </text>";}
					
				$na1 = $gtoradd3[2] ?? ''; 
				$na2 = $gtoradd3[5] ?? ''; 
				$na3 = $gtoradd3[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[152]+ $hh + $LineFSS[152] + $LineFSS[152] - 2; $co_x = $LineXS[152]; $fs = $LineFSS[152]; $fspdf = $LineFSS[152]-2;   
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>"; }
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gtoradd3} </text>"; }
					
					
				//5th Row 1st box Deed No Date and .....
                $yys =$LineYS[153] + $hh; 
                $html .= " <rect x='{$LineXS[153]}' y='{$yys}' rx='{$LineXT[153]}' ry='{$LineYT[153]}' width='{$LineXE[153]}' height='{$LineYE[153]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $pdf1 .= " <rect x='{$LineXS[153]}' y='{$yys}' rx='{$LineXT[153]}' ry='{$LineYT[153]}' width='{$LineXE[153]}' height='{$LineYE[153]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
               
                $yys = $LineYS[154] + $hh; $yyt = $LineYT[154] + $hh; $yye = $LineYE[154] + $hh; $fs = $LineFSS[154]; $fspdf = $LineFSS[154]-2;        
				
				$titleAttrS = htmlspecialchars(($LineS[154] ?? '') . " -> " . ($titlehead ?? '') . " - Line 154", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[154] ?? '') . " -> " . ($titlehead ?? '') . " - Line 154", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[154] ?? '') . " -> " . ($titlehead ?? '') . " - Line 154", ENT_QUOTES, 'UTF-8');             
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[154]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[154]} </text>
                            <text fill='#000000' font-size='{$LineFST[154]}' font-family='iskpota' x='{$LineXT[154]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[154]} </text>
                            <text fill='#000000' font-size='{$LineFSE[154]}' font-family='sans-serif' x='{$LineXE[154]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[154]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[154]}' y='{$yys}'> {$LineS[154]} </text>
                            <text fill='#000000' font-size='{$LineFST[154]}' font-family='iskpota' x='{$LineXT[154]}' y='{$yyt}'> {$LineT[154]} </text>
                            <text fill='#000000' font-size='{$LineFSE[154]}' font-family='sans-serif' x='{$LineXE[154]}' y='{$yye}'> {$LineE[154]} </text>";
							
				$yys =$LineYS[155] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[155]}' font-family='iskpota' x='{$LineXS[155]}' y='{$yys}'> {$LineS[155]}  {$deedno} </text>";					
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[155]}' font-family='iskpota' x='{$LineXS[155]}' y='{$yys}'> {$LineS[155]}  {$deedno} </text>";
				
				// Deed Date
                $yys = $LineYS[156] + $hh; $yyt = $LineYT[156] + $hh; $yye = $LineYE[156] + $hh; $fs = $LineFSS[156]; $fspdf = $LineFSS[156]-2;    

				$titleAttrS = htmlspecialchars(($LineS[156] ?? '') . " -> " . ($titlehead ?? '') . " - Line 156", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[156] ?? '') . " -> " . ($titlehead ?? '') . " - Line 156", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[156] ?? '') . " -> " . ($titlehead ?? '') . " - Line 156", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[156]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[156]} </text>
                            <text fill='#000000' font-size='{$LineFST[156]}' font-family='iskpota' x='{$LineXT[156]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[156]} </text>
                            <text fill='#000000' font-size='{$LineFSE[156]}' font-family='sans-serif' x='{$LineXE[156]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[156]} </text>";				
                
				$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[156]}' y='{$yys}'> {$LineS[156]} </text>
                            <text fill='#000000' font-size='{$LineFST[156]}' font-family='iskpota' x='{$LineXT[156]}' y='{$yyt}'> {$LineT[156]} </text>
                            <text fill='#000000' font-size='{$LineFSE[156]}' font-family='sans-serif' x='{$LineXE[156]}' y='{$yye}'> {$LineE[156]} </text>";
							
				$yys =$LineYS[157] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[157]}' font-family='iskpota' x='{$LineXS[157]}' y='{$yys}'> {$LineS[157]}  {$deeddate} </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[157]}' font-family='iskpota' x='{$LineXS[157]}' y='{$yys}'> {$LineS[157]}  {$deeddate} </text>";
				
				// Opinion No
                $yys = $LineYS[158] + $hh; $yyt = $LineYT[158] + $hh; $yye = $LineYE[158] + $hh; $fs = $LineFSS[158]; $fspdf = $LineFSS[158]-2;    

				$titleAttrS = htmlspecialchars(($LineS[158] ?? '') . " -> " . ($titlehead ?? '') . " - Line 158", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[158] ?? '') . " -> " . ($titlehead ?? '') . " - Line 158", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[158] ?? '') . " -> " . ($titlehead ?? '') . " - Line 158", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[158]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[158]} </text>
                            <text fill='#000000' font-size='{$LineFST[158]}' font-family='iskpota' x='{$LineXT[158]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[158]} </text>
                            <text fill='#000000' font-size='{$LineFSE[158]}' font-family='sans-serif' x='{$LineXE[158]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[158]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[158]}' y='{$yys}'> {$LineS[158]} </text>
                            <text fill='#000000' font-size='{$LineFST[158]}' font-family='iskpota' x='{$LineXT[158]}' y='{$yyt}'> {$LineT[158]} </text>
                            <text fill='#000000' font-size='{$LineFSE[158]}' font-family='sans-serif' x='{$LineXE[158]}' y='{$yye}'> {$LineE[158]} </text>";
							
				$yys =$LineYS[159] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[159]}' font-family='iskpota' x='{$LineXS[159]}' y='{$yys}'> {$LineS[159]}  {$fno} </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[159]}' font-family='iskpota' x='{$LineXS[159]}' y='{$yys}'> {$LineS[159]}  {$fno} </text>";
				
				// LGA Name
                $yys = $LineYS[160] + $hh; $yyt = $LineYT[160] + $hh; $yye = $LineYE[160] + $hh; $fs = $LineFSS[160]; $fspdf = $LineFSS[160]-2;      

				$titleAttrS = htmlspecialchars(($LineS[160] ?? '') . " -> " . ($titlehead ?? '') . " - Line 160", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[160] ?? '') . " -> " . ($titlehead ?? '') . " - Line 160", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[160] ?? '') . " -> " . ($titlehead ?? '') . " - Line 160", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[160]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[160]} </text>
                            <text fill='#000000' font-size='{$LineFST[160]}' font-family='iskpota' x='{$LineXT[160]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[160]} </text>
                            <text fill='#000000' font-size='{$LineFSE[160]}' font-family='sans-serif' x='{$LineXE[160]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[160]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[160]}' y='{$yys}'> {$LineS[160]} </text>
                            <text fill='#000000' font-size='{$LineFST[160]}' font-family='iskpota' x='{$LineXT[160]}' y='{$yyt}'> {$LineT[160]} </text>
                            <text fill='#000000' font-size='{$LineFSE[160]}' font-family='sans-serif' x='{$LineXE[160]}' y='{$yye}'> {$LineE[160]} </text>";
							
				$yys =$LineYS[161] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[161]}' font-family='iskpota' x='{$LineXS[161]}' y='{$yys}'> {$LineS[161]} </text>";	
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[161]}' font-family='iskpota' x='{$LineXS[161]}' y='{$yys}'> {$LineS[161]} </text>";	
					
				$na1 = $lgcna[2] ?? ''; 
				$na2 = $lgcna[5] ?? ''; 
				$na3 = $lgcna[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[161]+ $hh; $co_x = $LineXS[161] + 20; $fs = $LineFSS[161] - 8; $fspdf = $LineFSS[161]-10;  
                $inwords = $lgcna;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 24 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 24 && $taxpadd1l1 < 48 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 48 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys - 10;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 25 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 25 && $taxpadd1l1 < 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys-10;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
                    if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
					
				// 5th Row 2nd box Grantees Name and Address	
					$yys =$LineYS[162] + $hh; 
                $html .= " <rect x='{$LineXS[162]}' y='{$yys}' rx='{$LineXT[162]}' ry='{$LineYT[162]}' width='{$LineXE[162]}' height='{$LineYE[162]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[162]}' y='{$yys}' rx='{$LineXT[162]}' ry='{$LineYT[162]}' width='{$LineXE[162]}' height='{$LineYE[162]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[163] + $hh; $yyt = $LineYT[163] + $hh; $yye = $LineYE[163] + $hh; $fs = $LineFSS[163]; $fspdf = $LineFSS[163]-2;      

				$titleAttrS = htmlspecialchars(($LineS[163] ?? '') . " -> " . ($titlehead ?? '') . " - Line 163", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[163] ?? '') . " -> " . ($titlehead ?? '') . " - Line 163", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[163] ?? '') . " -> " . ($titlehead ?? '') . " - Line 163", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[163]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[163]} </text>
                            <text fill='#000000' font-size='{$LineFST[163]}' font-family='iskpota' x='{$LineXT[163]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[163]} </text>
                            <text fill='#000000' font-size='{$LineFSE[163]}' font-family='sans-serif' x='{$LineXE[163]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[163]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[163]}' y='{$yys}'> {$LineS[163]} </text>
                            <text fill='#000000' font-size='{$LineFST[163]}' font-family='iskpota' x='{$LineXT[163]}' y='{$yyt}'> {$LineT[163]} </text>
                            <text fill='#000000' font-size='{$LineFSE[163]}' font-family='sans-serif' x='{$LineXE[163]}' y='{$yye}'> {$LineE[163]} </text>";
				
				// Grantor NIC No										
                $yys = $LineYS[262] + $hh; $yyt = $LineYT[262] + $hh; $yye = $LineYE[262] + $hh; $fs = $LineFSS[262]; $fspdf = $LineFSS[262]-2;        

				$titleAttrS = htmlspecialchars(($LineS[262] ?? '') . " -> " . ($titlehead ?? '') . " - Line 262", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[262] ?? '') . " -> " . ($titlehead ?? '') . " - Line 262", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[262] ?? '') . " -> " . ($titlehead ?? '') . " - Line 262", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[262]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[262]} </text>
                            <text fill='#000000' font-size='{$LineFST[262]}' font-family='iskpota' x='{$LineXT[262]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[262]} </text>
                            <text fill='#000000' font-size='{$LineFSE[262]}' font-family='sans-serif' x='{$LineXE[262]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[262]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[262]}' y='{$yys}'> {$LineS[262]} </text>
                            <text fill='#000000' font-size='{$LineFST[262]}' font-family='iskpota' x='{$LineXT[262]}' y='{$yyt}'> {$LineT[262]} </text>
                            <text fill='#000000' font-size='{$LineFSE[262]}' font-family='sans-serif' x='{$LineXE[262]}' y='{$yye}'> {$LineE[262]} </text>";
										
				$xx = $LineXS[263]; $yys = $LineYS[263] + $hh; $fs = $LineFSS[263];                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : {$gteenic} </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : {$gteenic} </text>";
										
                $yys = $LineYS[164] + $hh; $yyt = $LineYT[164] + $hh; $yye = $LineYE[164] + $hh; $fs = $LineFSS[164]; $fspdf = $LineFSS[164]-2;         

				$titleAttrS = htmlspecialchars(($LineS[164] ?? '') . " -> " . ($titlehead ?? '') . " - Line 164", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[164] ?? '') . " -> " . ($titlehead ?? '') . " - Line 164", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[164] ?? '') . " -> " . ($titlehead ?? '') . " - Line 164", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[164]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[164]} </text>
                            <text fill='#000000' font-size='{$LineFST[164]}' font-family='iskpota' x='{$LineXT[164]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[164]} </text>
                            <text fill='#000000' font-size='{$LineFSE[164]}' font-family='sans-serif' x='{$LineXE[164]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[164]} </text>";
				
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[164]}' y='{$yys}'> {$LineS[164]} </text>
                            <text fill='#000000' font-size='{$LineFST[164]}' font-family='iskpota' x='{$LineXT[164]}' y='{$yyt}'> {$LineT[164]} </text>
                            <text fill='#000000' font-size='{$LineFSE[164]}' font-family='sans-serif' x='{$LineXE[164]}' y='{$yye}'> {$LineE[164]} </text>";
							
				$xx = $LineXS[165]-5; $yys = $LineYS[165] + $hh; $fs = $LineFSS[165];                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> : </text>";
				
				$na1 = $gteename[2] ?? ''; 
				$na2 = $gteename[5] ?? ''; 
				$na3 = $gteename[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[165]+ $hh; $co_x = $LineXS[165]; $fs = $LineFSS[165]; $fspdf = $LineFSS[165]-2;  
                $inwords = $gteename;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 50 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;
                    
					if ($taxpayadd11 != '' && $taxpayadd12 == ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd11 != '' &&  $taxpayadd12 != ''){
											
                        $fs= $fs/2; $fspdf = $fspdf/2; $taxname1Y = $taxname1Y - $fs + 1;	
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
						
						$taxname1Y = $taxname1Y + $fs; 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";						
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 50 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 50 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;                    
					if ($taxpayadd11 != '' && $taxpayadd12 == ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd11 != '' &&  $taxpayadd12 != ''){
											
                        $fs= $fs/2; $fspdf = $fspdf/2; $taxname1Y = $taxname1Y - $fs + 1;	
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
						
						$taxname1Y = $taxname1Y + $fs; 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
				}
					
				// Address				
                $yys = $LineYS[166] + $hh; $yyt = $LineYT[166] + $hh; $yye = $LineYE[166] + $hh; $fs = $LineFSS[166]; $fspdf = $LineFSS[166]-2;     
                
				$titleAttrS = htmlspecialchars(($LineS[166] ?? '') . " -> " . ($titlehead ?? '') . " - Line 166", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[166] ?? '') . " -> " . ($titlehead ?? '') . " - Line 166", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[166] ?? '') . " -> " . ($titlehead ?? '') . " - Line 166", ENT_QUOTES, 'UTF-8');   
				
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[166]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[166]} </text>
                            <text fill='#000000' font-size='{$LineFST[166]}' font-family='iskpota' x='{$LineXT[166]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[166]} </text>
                            <text fill='#000000' font-size='{$LineFSE[166]}' font-family='sans-serif' x='{$LineXE[166]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[166]} </text>";

                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[166]}' y='{$yys}'> {$LineS[166]} </text>
                            <text fill='#000000' font-size='{$LineFST[166]}' font-family='iskpota' x='{$LineXT[166]}' y='{$yyt}'> {$LineT[166]} </text>
                            <text fill='#000000' font-size='{$LineFSE[166]}' font-family='sans-serif' x='{$LineXE[166]}' y='{$yye}'> {$LineE[166]} </text>";
							
				$xx = $LineXS[167] - 20; $yys = $LineYS[167] + $hh + 12; $fs = $LineFSS[167] + 12;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
						
				$na1 = $gteeadd1[2] ?? ''; 
				$na2 = $gteeadd1[5] ?? ''; 
				$na3 = $gteeadd1[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[167]+ $hh; $co_x = $LineXS[167]; $fs = $LineFSS[167]; $fspdf = $LineFSS[167]-2;
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd1} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd1} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd1} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd1} </text>";}
					
				$na1 = $gteeadd2[2] ?? ''; 
				$na2 = $gteeadd2[5] ?? ''; 
				$na3 = $gteeadd2[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[167]+ $hh + $LineFSS[167] - 1; $co_x = $LineXS[167]; $fs = $LineFSS[167]; $fspdf = $LineFSS[167]-2;
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd2} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd2} </text>";}
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd2} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd2} </text>";}
					
				$na1 = $gteeadd3[2] ?? ''; 
				$na2 = $gteeadd3[5] ?? ''; 
				$na3 = $gteeadd3[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				$yys = $LineYS[167]+ $hh + $LineFSS[167] + $LineFSS[167] - 2; $co_x = $LineXS[167]; $fs = $LineFSS[167]; $fspdf = $LineFSS[167]-2;
                 
                if ($medium == 'S' || $medium == 'T') {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd3} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$co_x}' y='{$yys}'> {$gteeadd3} </text>"; }
				else {
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd3} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$co_x}' y='{$yys}'> {$gteeadd3} </text>"; }
					
					
				// 6th Row 1st box Amount	
				$yys =$LineYS[169] + $hh; 
                $html .= " <rect x='{$LineXS[169]}' y='{$yys}' rx='{$LineXT[169]}' ry='{$LineYT[169]}' width='{$LineXE[169]}' height='{$LineYE[169]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[169]}' y='{$yys}' rx='{$LineXT[169]}' ry='{$LineYT[169]}' width='{$LineXE[169]}' height='{$LineYE[169]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[170] + $hh; $yyt = $LineYT[170] + $hh; $yye = $LineYE[170] + $hh; $fs = $LineFSS[170]; $fspdf = $LineFSS[170]-2;    

				$titleAttrS = htmlspecialchars(($LineS[170] ?? '') . " -> " . ($titlehead ?? '') . " - Line 170", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[170] ?? '') . " -> " . ($titlehead ?? '') . " - Line 170", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[170] ?? '') . " -> " . ($titlehead ?? '') . " - Line 170", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[170]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[170]} </text>
                            <text fill='#000000' font-size='{$LineFST[170]}' font-family='iskpota' x='{$LineXT[170]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[170]} </text>
                            <text fill='#000000' font-size='{$LineFSE[170]}' font-family='sans-serif' x='{$LineXE[170]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[170]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[170]}' y='{$yys}'> {$LineS[170]} </text>
                            <text fill='#000000' font-size='{$LineFST[170]}' font-family='iskpota' x='{$LineXT[170]}' y='{$yyt}'> {$LineT[170]} </text>
                            <text fill='#000000' font-size='{$LineFSE[170]}' font-family='sans-serif' x='{$LineXE[170]}' y='{$yye}'> {$LineE[170]} </text>";
										
				// Amount box	
					$yys =$LineYS[171] + $hh; 
                $html .= " <rect x='{$LineXS[171]}' y='{$yys}' rx='{$LineXT[171]}' ry='{$LineYT[171]}' width='{$LineXE[171]}' height='{$LineYE[171]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[171]}' y='{$yys}' rx='{$LineXT[171]}' ry='{$LineYT[171]}' width='{$LineXE[171]}' height='{$LineYE[171]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[172] + $hh; $yyt = $LineYT[172] + $hh; $yye = $LineYE[172] + $hh; $fs = $LineFSS[172]; $fspdf = $LineFSS[172]-2;    

				$titleAttrS = htmlspecialchars(($LineS[172] ?? '') . " -> " . ($titlehead ?? '') . " - Line 172", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[172] ?? '') . " -> " . ($titlehead ?? '') . " - Line 172", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[172] ?? '') . " -> " . ($titlehead ?? '') . " - Line 172", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[172]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[172]} </text>
                            <text fill='#000000' font-size='{$LineFST[172]}' font-family='iskpota' x='{$LineXT[172]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[172]} </text>
                            <text fill='#000000' font-size='{$LineFSE[172]}' font-family='sans-serif' x='{$LineXE[172]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[172]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[172]}' y='{$yys}'> {$LineS[172]} </text>
                            <text fill='#000000' font-size='{$LineFST[172]}' font-family='iskpota' x='{$LineXT[172]}' y='{$yyt}'> {$LineT[172]} </text>
                            <text fill='#000000' font-size='{$LineFSE[172]}' font-family='sans-serif' x='{$LineXE[172]}' y='{$yye}'> {$LineE[172]} </text>";
				
				// Amount				
				$tax1 =number_format($sd, 2, '.', ',');
				$yys = $LineYS[173] + $hh; 
				$html .= " <text fill='#000000' font-size='{$LineFSS[173]}' font-family='sans-serif' x='{$LineXS[173]}' y='{$yys}'> {$tax1} </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[173]}' font-family='sans-serif' x='{$LineXS[173]}' y='{$yys}'> {$tax1} </text>";
				
				// Amount in Words
                $yys = $LineYS[174] + $hh; $yyt = $LineYT[174] + $hh; $yye = $LineYE[174] + $hh; $fs = $LineFSS[174]; $fspdf = $LineFSS[174]-2;    

				$titleAttrS = htmlspecialchars(($LineS[174] ?? '') . " -> " . ($titlehead ?? '') . " - Line 174", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[174] ?? '') . " -> " . ($titlehead ?? '') . " - Line 174", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[174] ?? '') . " -> " . ($titlehead ?? '') . " - Line 174", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[174]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[174]} </text>
                            <text fill='#000000' font-size='{$LineFST[174]}' font-family='iskpota' x='{$LineXT[174]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[174]} </text>
                            <text fill='#000000' font-size='{$LineFSE[174]}' font-family='sans-serif' x='{$LineXE[174]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[174]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[174]}' y='{$yys}'> {$LineS[174]} </text>
                            <text fill='#000000' font-size='{$LineFST[174]}' font-family='iskpota' x='{$LineXT[174]}' y='{$yyt}'> {$LineT[174]} </text>
                            <text fill='#000000' font-size='{$LineFSE[174]}' font-family='sans-serif' x='{$LineXE[174]}' y='{$yye}'> {$LineE[174]} </text>";
					
				$xx = $LineXS[175] - 20; $yys = $LineYS[175] + $hh + 7; $fs = $LineFSS[175] + 7;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$na1 = $sdlet[2] ?? ''; 
				$na2 = $sdlet[5] ?? ''; 
				$na3 = $sdlet[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[175]+ $hh; $co_x = $LineXS[175]; $fs = $LineFSS[175]; $fspdf = $LineFSS[175]-2;   
                $inwords = $sdlet;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 30 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 30 && $taxpadd1l1 < 60 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 60 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
                    $taxpadd1 = preg_split("/[\s]+/", $inwords);
                    
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l[$xx] = mb_strlen($taxpadd1[$xx], 'UTF-8');
                    }
                    
                    $taxpayadd11 = ''; $taxpayadd12 = ''; $taxpayadd13 = '';  $taxpadd1l1 = 0; 
                    for ($xx = 0; $xx <= sizeof($taxpadd1) - 1; $xx++) {
                        $taxpadd1l1 = $taxpadd1l1 + $taxpadd1l[$xx];
                        if ($taxpadd1l1 < 30 ){
                            $taxpayadd11 = $taxpayadd11 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 30 && $taxpadd1l1 < 60 ){
                            $taxpayadd12 = $taxpayadd12 . " " . $taxpadd1[$xx]; 
                        }
                        if ($taxpadd1l1 >= 60 ){
                            $taxpayadd13 = $taxpayadd13 . " " . $taxpadd1[$xx]; 
                        }  
                    }
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
                    if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
					
				// 6th Row 2nd box Notary
				$yys =$LineYS[176] + $hh; 
                $html .= " <rect x='{$LineXS[176]}' y='{$yys}' rx='{$LineXT[176]}' ry='{$LineYT[176]}' width='{$LineXE[176]}' height='{$LineYE[176]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[176]}' y='{$yys}' rx='{$LineXT[176]}' ry='{$LineYT[176]}' width='{$LineXE[176]}' height='{$LineYE[176]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[177] + $hh; $yyt = $LineYT[177] + $hh; $yye = $LineYE[177] + $hh; $fs = $LineFSS[177]; $fspdf = $LineFSS[177]-2;       

				$titleAttrS = htmlspecialchars(($LineS[177] ?? '') . " -> " . ($titlehead ?? '') . " - Line 177", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[177] ?? '') . " -> " . ($titlehead ?? '') . " - Line 177", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[177] ?? '') . " -> " . ($titlehead ?? '') . " - Line 177", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[177]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[177]} </text>
                            <text fill='#000000' font-size='{$LineFST[177]}' font-family='iskpota' x='{$LineXT[177]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[177]} </text>
                            <text fill='#000000' font-size='{$LineFSE[177]}' font-family='sans-serif' x='{$LineXE[177]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[177]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[177]}' y='{$yys}'> {$LineS[177]} </text>
                            <text fill='#000000' font-size='{$LineFST[177]}' font-family='iskpota' x='{$LineXT[177]}' y='{$yyt}'> {$LineT[177]} </text>
                            <text fill='#000000' font-size='{$LineFSE[177]}' font-family='sans-serif' x='{$LineXE[177]}' y='{$yye}'> {$LineE[177]} </text>";
							
                $yys = $LineYS[178] + $hh; $yyt = $LineYT[178] + $hh; $yye = $LineYE[178] + $hh; $fs = $LineFSS[176]; $fspdf = $LineFSS[176]-2;       

				$titleAttrS = htmlspecialchars(($LineS[178] ?? '') . " -> " . ($titlehead ?? '') . " - Line 178", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[178] ?? '') . " -> " . ($titlehead ?? '') . " - Line 178", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[178] ?? '') . " -> " . ($titlehead ?? '') . " - Line 178", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[178]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[178]} </text>
                            <text fill='#000000' font-size='{$LineFST[178]}' font-family='iskpota' x='{$LineXT[178]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[178]} </text>
                            <text fill='#000000' font-size='{$LineFSE[178]}' font-family='sans-serif' x='{$LineXE[178]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[178]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[178]}' y='{$yys}'> {$LineS[178]} </text>
                            <text fill='#000000' font-size='{$LineFST[178]}' font-family='iskpota' x='{$LineXT[178]}' y='{$yyt}'> {$LineT[178]} </text>
                            <text fill='#000000' font-size='{$LineFSE[178]}' font-family='sans-serif' x='{$LineXE[178]}' y='{$yye}'> {$LineE[178]} </text>";
				
				// Notary Code				
                $yys = $LineYS[179] + $hh; $yyt = $LineYT[179] + $hh; $yye = $LineYE[179] + $hh; $fs = $LineFSS[179]; $fspdf = $LineFSS[179]-2;      

				$titleAttrS = htmlspecialchars(($LineS[179] ?? '') . " -> " . ($titlehead ?? '') . " - Line 179", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[179] ?? '') . " -> " . ($titlehead ?? '') . " - Line 179", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[179] ?? '') . " -> " . ($titlehead ?? '') . " - Line 179", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[179]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[179]} </text>
                            <text fill='#000000' font-size='{$LineFST[179]}' font-family='iskpota' x='{$LineXT[179]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[179]} </text>
                            <text fill='#000000' font-size='{$LineFSE[179]}' font-family='sans-serif' x='{$LineXE[179]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[179]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[179]}' y='{$yys}'> {$LineS[179]} </text>
                            <text fill='#000000' font-size='{$LineFST[179]}' font-family='iskpota' x='{$LineXT[179]}' y='{$yyt}'> {$LineT[179]} </text>
                            <text fill='#000000' font-size='{$LineFSE[179]}' font-family='sans-serif' x='{$LineXE[179]}' y='{$yye}'> {$LineE[179]} </text>";
					
				$yys = $LineYS[180] + $hh;
				$html .= " <text fill='#000000' font-size='{$LineFSS[180]}' font-family='sans-serif' x='{$LineXS[180]}' y='{$yys}'> {$LineS[180]}  {$notcode} </text>";
				$pdf1 .= " <text fill='#000000' font-size='{$LineFSS[180]}' font-family='sans-serif' x='{$LineXS[180]}' y='{$yys}'> {$LineS[180]}  {$notcode} </text>";
				
				//Notary Name
                $yys = $LineYS[181] + $hh; $yyt = $LineYT[181] + $hh; $yye = $LineYE[181] + $hh; $fs = $LineFSS[181]; $fspdf = $LineFSS[181]-2;     

				$titleAttrS = htmlspecialchars(($LineS[181] ?? '') . " -> " . ($titlehead ?? '') . " - Line 181", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[181] ?? '') . " -> " . ($titlehead ?? '') . " - Line 181", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[181] ?? '') . " -> " . ($titlehead ?? '') . " - Line 181", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[181]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[181]} </text>
                            <text fill='#000000' font-size='{$LineFST[181]}' font-family='iskpota' x='{$LineXT[181]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[181]} </text>
                            <text fill='#000000' font-size='{$LineFSE[181]}' font-family='sans-serif' x='{$LineXE[181]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[181]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[181]}' y='{$yys}'> {$LineS[181]} </text>
                            <text fill='#000000' font-size='{$LineFST[181]}' font-family='iskpota' x='{$LineXT[181]}' y='{$yyt}'> {$LineT[181]} </text>
                            <text fill='#000000' font-size='{$LineFSE[181]}' font-family='sans-serif' x='{$LineXE[181]}' y='{$yye}'> {$LineE[181]} </text>";
							
				$xx = $LineXS[182] - 20; $yys = $LineYS[182] + $hh + 7; $fs = $LineFSS[182] + 7;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$na1 = $notna[2] ?? ''; 
				$na2 = $notna[5] ?? ''; 
				$na3 = $notna[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[182]+ $hh; $co_x = $LineXS[182]; $fs = $LineFSS[182]; $fspdf = $LineFSS[182]-2;      
                $inwords = $notna;
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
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
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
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
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
                    if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
				
				//Notary Address
                $yys = $LineYS[183] + $hh; $yyt = $LineYT[183] + $hh; $yye = $LineYE[183] + $hh; $fs = $LineFSS[183]; $fspdf = $LineFSS[183]-2;     

				$titleAttrS = htmlspecialchars(($LineS[183] ?? '') . " -> " . ($titlehead ?? '') . " - Line 183", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[183] ?? '') . " -> " . ($titlehead ?? '') . " - Line 183", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[183] ?? '') . " -> " . ($titlehead ?? '') . " - Line 183", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[183]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[183]} </text>
                            <text fill='#000000' font-size='{$LineFST[183]}' font-family='iskpota' x='{$LineXT[183]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[183]} </text>
                            <text fill='#000000' font-size='{$LineFSE[183]}' font-family='sans-serif' x='{$LineXE[183]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[183]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[183]}' y='{$yys}'> {$LineS[183]} </text>
                            <text fill='#000000' font-size='{$LineFST[183]}' font-family='iskpota' x='{$LineXT[183]}' y='{$yyt}'> {$LineT[183]} </text>
                            <text fill='#000000' font-size='{$LineFSE[183]}' font-family='sans-serif' x='{$LineXE[183]}' y='{$yye}'> {$LineE[183]} </text>";
							
				$xx = $LineXS[184] - 20; $yys = $LineYS[184] + $hh + 7; $fs = $LineFSS[184] + 7;                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
                $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$xx}' y='{$yys}'> } </text>";
				
				$na1 = $notadd1[2] ?? ''; 
				$na2 = $notadd1[5] ?? ''; 
				$na3 = $notadd1[8] ?? ''; 

				$medium = 'S';
				if (preg_match('/[a-zA-Z]/', $na1 . $na2 . $na3)) {
					$medium = 'E';
				}
				
				$yys = $LineYS[184]+ $hh; $co_x = $LineXS[184]; $fs = $LineFSS[184]; $fspdf = $LineFSS[184]-2;      
                $inwords = $notadd1.", ".$notadd2.", ".$notadd3.", ";
                
                if ($medium == 'S' || $medium == 'T') {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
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
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
					if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
                }
                
                else {
                    $taxpadd1 = []; 
                    $taxpadd1l = []; $taxpadd1l1 =0; $taxpayadd11 =''; $taxpayadd12 =''; $taxpayadd13 ='';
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
                        
                    $taxname1X = $co_x; $taxname1Y = $yys;
                    if ($taxpayadd11 != '' && $taxpayadd12 == '' && $taxpayadd13 == ''){ 
                        $taxname1Y = $taxname1Y;
                    }
                    
                    if ($taxpayadd11 != ''){ 
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd11} </text>";
                    }
                    
                    if ($taxpayadd12 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd12} </text>";
                    }
                    
                    if ($taxpayadd13 != ''){ 
                        $taxname1Y = $taxname1Y + $fs;
                        $html .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                        $pdf1 .= " <text fill='#000000' font-size='{$fs}' font-family='sans-serif' x='{$taxname1X}' y='{$taxname1Y}'> {$taxpayadd13} </text>";
                    }
				}
				
				// 7th Row 1st box Signature
				$yys =$LineYS[185] + $hh; 
                $html .= " <rect x='{$LineXS[185]}' y='{$yys}' rx='{$LineXT[185]}' ry='{$LineYT[185]}' width='{$LineXE[185]}' height='{$LineYE[185]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[185]}' y='{$yys}' rx='{$LineXT[185]}' ry='{$LineYT[185]}' width='{$LineXE[185]}' height='{$LineYE[185]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
                $yys = $LineYS[186] + $hh; $yyt = $LineYT[186] + $hh; $yye = $LineYE[186] + $hh; $fs = $LineFSS[186]; $fspdf = $LineFSS[186]-2;    

				$titleAttrS = htmlspecialchars(($LineS[186] ?? '') . " -> " . ($titlehead ?? '') . " - Line 186", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[186] ?? '') . " -> " . ($titlehead ?? '') . " - Line 186", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[186] ?? '') . " -> " . ($titlehead ?? '') . " - Line 186", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[186]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[186]} </text>
                            <text fill='#000000' font-size='{$LineFST[186]}' font-family='iskpota' x='{$LineXT[186]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[186]} </text>
                            <text fill='#000000' font-size='{$LineFSE[186]}' font-family='sans-serif' x='{$LineXE[186]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[186]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[186]}' y='{$yys}'> {$LineS[186]} </text>
                            <text fill='#000000' font-size='{$LineFST[186]}' font-family='iskpota' x='{$LineXT[186]}' y='{$yyt}'> {$LineT[186]} </text>
                            <text fill='#000000' font-size='{$LineFSE[186]}' font-family='sans-serif' x='{$LineXE[186]}' y='{$yye}'> {$LineE[186]} </text>";
			
                $yys = $LineYS[187] + $hh; $yyt = $LineYT[187] + $hh; $yye = $LineYE[187] + $hh; $fs = $LineFSS[187]; $fspdf = $LineFSS[187]-2;    

				$titleAttrS = htmlspecialchars(($LineS[187] ?? '') . " -> " . ($titlehead ?? '') . " - Line 187", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[187] ?? '') . " -> " . ($titlehead ?? '') . " - Line 187", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[187] ?? '') . " -> " . ($titlehead ?? '') . " - Line 187", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[187]} </text>
                            <text fill='#000000' font-size='{$LineFST[187]}' font-family='iskpota' x='{$LineXT[187]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[187]} </text>
                            <text fill='#000000' font-size='{$LineFSE[187]}' font-family='sans-serif' x='{$LineXE[187]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[187]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> {$LineS[187]} </text>
                            <text fill='#000000' font-size='{$LineFST[187]}' font-family='iskpota' x='{$LineXT[187]}' y='{$yyt}'> {$LineT[187]} </text>
                            <text fill='#000000' font-size='{$LineFSE[187]}' font-family='sans-serif' x='{$LineXE[187]}' y='{$yye}'> {$LineE[187]} </text>";
								
                $yys = $LineYS[188] + $hh; $yyt = $LineYT[188] + $hh; $yye = $LineYE[188] + $hh; $fs = $LineFSS[188]; $fspdf = $LineFSS[188]-2;    

				$titleAttrS = htmlspecialchars(($LineS[188] ?? '') . " -> " . ($titlehead ?? '') . " - Line 188", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[188] ?? '') . " -> " . ($titlehead ?? '') . " - Line 188", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[188] ?? '') . " -> " . ($titlehead ?? '') . " - Line 188", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[188]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[188]} </text>
                            <text fill='#000000' font-size='{$LineFST[188]}' font-family='iskpota' x='{$LineXT[188]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[188]} </text>
                            <text fill='#000000' font-size='{$LineFSE[188]}' font-family='sans-serif' x='{$LineXE[188]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[188]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[188]}' y='{$yys}'> {$LineS[188]} </text>
                            <text fill='#000000' font-size='{$LineFST[188]}' font-family='iskpota' x='{$LineXT[188]}' y='{$yyt}'> {$LineT[188]} </text>
                            <text fill='#000000' font-size='{$LineFSE[188]}' font-family='sans-serif' x='{$LineXE[188]}' y='{$yye}'> {$LineE[188]} </text>";	
					
				// Bank Officer Signature				
                $yys = $LineYS[189] + $hh; $yyt = $LineYT[189] + $hh; $yye = $LineYE[189] + $hh; $fs = $LineFSS[189]; $fspdf = $LineFSS[189]-2;    

				$titleAttrS = htmlspecialchars(($LineS[189] ?? '') . " -> " . ($titlehead ?? '') . " - Line 189", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[189] ?? '') . " -> " . ($titlehead ?? '') . " - Line 189", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[189] ?? '') . " -> " . ($titlehead ?? '') . " - Line 189", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[189]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[189]} </text>
                            <text fill='#000000' font-size='{$LineFST[189]}' font-family='iskpota' x='{$LineXT[189]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[189]} </text>
                            <text fill='#000000' font-size='{$LineFSE[189]}' font-family='sans-serif' x='{$LineXE[189]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[189]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[189]}' y='{$yys}'> {$LineS[189]} </text>
                            <text fill='#000000' font-size='{$LineFST[189]}' font-family='iskpota' x='{$LineXT[189]}' y='{$yyt}'> {$LineT[189]} </text>
                            <text fill='#000000' font-size='{$LineFSE[189]}' font-family='sans-serif' x='{$LineXE[189]}' y='{$yye}'> {$LineE[189]} </text>";	
									
                $yys = $LineYS[190] + $hh; $yyt = $LineYT[190] + $hh; $yye = $LineYE[190] + $hh; $fs = $LineFSS[190]; $fspdf = $LineFSS[190]-2;    

				$titleAttrS = htmlspecialchars(($LineS[190] ?? '') . " -> " . ($titlehead ?? '') . " - Line 190", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[190] ?? '') . " -> " . ($titlehead ?? '') . " - Line 190", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[190] ?? '') . " -> " . ($titlehead ?? '') . " - Line 190", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[190]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[190]} </text>
                            <text fill='#000000' font-size='{$LineFST[190]}' font-family='iskpota' x='{$LineXT[190]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[190]} </text>
                            <text fill='#000000' font-size='{$LineFSE[190]}' font-family='sans-serif' x='{$LineXE[190]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[190]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[190]}' y='{$yys}'> {$LineS[190]} </text>
                            <text fill='#000000' font-size='{$LineFST[190]}' font-family='iskpota' x='{$LineXT[190]}' y='{$yyt}'> {$LineT[190]} </text>
                            <text fill='#000000' font-size='{$LineFSE[190]}' font-family='sans-serif' x='{$LineXE[190]}' y='{$yye}'> {$LineE[190]} </text>";	
				
                $yys = $LineYS[191] + $hh; $yyt = $LineYT[191] + $hh; $yye = $LineYE[191] + $hh; $fs = $LineFSS[191]; $fspdf = $LineFSS[191]-2;    

				$titleAttrS = htmlspecialchars(($LineS[191] ?? '') . " -> " . ($titlehead ?? '') . " - Line 191", ENT_QUOTES, 'UTF-8');
				$titleAttrT = htmlspecialchars(($LineT[191] ?? '') . " -> " . ($titlehead ?? '') . " - Line 191", ENT_QUOTES, 'UTF-8');
				$titleAttrE = htmlspecialchars(($LineE[191] ?? '') . " -> " . ($titlehead ?? '') . " - Line 191", ENT_QUOTES, 'UTF-8');   
                
                $html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[191]}' y='{$yys}'> <title>{$titleAttrS}</title> {$LineS[191]} </text>
                            <text fill='#000000' font-size='{$LineFST[191]}' font-family='iskpota' x='{$LineXT[191]}' y='{$yyt}'> <title>{$titleAttrT}</title> {$LineT[191]} </text>
                            <text fill='#000000' font-size='{$LineFSE[191]}' font-family='sans-serif' x='{$LineXE[191]}' y='{$yye}'> <title>{$titleAttrE}</title> {$LineE[191]} </text>";
						
                $pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[191]}' y='{$yys}'> {$LineS[191]} </text>
                            <text fill='#000000' font-size='{$LineFST[191]}' font-family='iskpota' x='{$LineXT[191]}' y='{$yyt}'> {$LineT[191]} </text>
                            <text fill='#000000' font-size='{$LineFSE[191]}' font-family='sans-serif' x='{$LineXE[191]}' y='{$yye}'> {$LineE[191]} </text>";

				// 8th Row 1st box Bank Use
				$yys =$LineYS[192] + $hh; 
                $html .= " <rect x='{$LineXS[192]}' y='{$yys}' rx='{$LineXT[192]}' ry='{$LineYT[192]}' width='{$LineXE[192]}' height='{$LineYE[192]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
				$pdf1 .= " <rect x='{$LineXS[192]}' y='{$yys}' rx='{$LineXT[192]}' ry='{$LineYT[192]}' width='{$LineXE[192]}' height='{$LineYE[192]}' style='fill:rgb(255,255,255); stroke-width:1; stroke:rgb(0,0,0)' /> ";
              
				// Payment Details
				$yys = $LineYS[187] + $hh+10; $yyt = $LineYT[187] + $hh; $yye = $LineYE[187] + $hh; $fs = $LineFSS[187]; $fspdf = $LineFSS[187]-2;    
				
				if (!empty($psnodept)) {
					$yys = $LineYS[187] + $hh + $fs + $fs;
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Bank and Branch : {$paidbank} {$paidbankbranch}</text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Bank and Branch : {$paidbank} {$paidbankbranch} </text>";
					
					$yys = $yys+$fs;
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Amount : Rs. {$paidamt} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Amount : Rs. {$paidamt} </text>";
					
					$yys = $yys +$fs;
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Date :  {$paiddate} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Paid Date :  {$paiddate} </text>";
					
					$yys = $yys +$fs;
					$html .= " <text fill='#000000' font-size='{$fs}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Dept. Ref. : {$psnodept} </text>";
					$pdf1 .= " <text fill='#000000' font-size='{$fspdf}' font-family='iskpota' x='{$LineXS[187]}' y='{$yys}'> Dept. Ref. : {$psnodept} </text>";
				}

				// Get and Display QR
				$fnodir = str_replace("/", "_", $opno);
				$fnodir = str_replace(" ", "_", $fnodir);

				$payslipprepix = substr($fnodir, 0, 4); 
				$filenoyear    = substr($fnodir, 4, 2);

				$target_dir = ROOT_PATH_NOT . "/History/PaySlip/20" . $filenoyear . "/" . $payslipprepix . "/" . $fnodir . "/";
				$dirfilebc  = $target_dir . "" . $fnodir . ".png";

				$dirfile_bc = "History/PaySlip/20" . $filenoyear . "/" . $payslipprepix . "/" . $fnodir . "/" . $fnodir . ".png";

				if (file_exists($dirfilebc)) {
					$imageData = base64_encode(file_get_contents($dirfilebc));
					$base64Src = 'data:image/png;base64,' . $imageData;

					$ALX = ($LineXS[187] ?? 0) + 550;
					$ALY = ($LineYS[187] ?? 0) - 40 + ($hh ?? 0) + 48;

					$html .= "<image x='{$ALX}' y='{$ALY}' width='176' height='45' href='{$base64Src}' xlink:href='{$base64Src}'/>";
					$pdf1 .= "<image x='{$ALX}' y='{$ALY}' width='176' height='45' href='{$base64Src}' xlink:href='{$base64Src}'/>";
				}				
					
					
					
					
					
					
                $html .= "
            </svg>
        </div>";
    
	
	$pdf1 .= "</svg></div>";
	
	echo $html;
echo "</div>";

	// 2. HTML -PDF 
	$mpdf->WriteHTML($pdf1);

	// 3. Folder එකක Save කිරීම

	//"saved_pdfs/";
	$fileName = "BankCertificate_" . $opno . ".pdf";
	$fullPath = $folderPath . $fileName;
	$fromfilenodist='';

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


  

}

?>    
    

<!--</form>-->
</body>
</html>
    