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
	
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /Self/Add/Bank_Certificate_Check_For_First_Copy.php");
    exit();
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '',$_POST['csrf_token'])) {
    die("Security Error: Invalid CSRF Token.");
}

// Auto Log Off සැකසුම්
$inactivity_time = $logofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 
      
    $notuser = $_SESSION['offuse_sd'] ?? '';
    if ($notuser == '') { 
        header("Location: ".$provwebhttp); 
        exit;
    }
    $notper = $_SESSION['offper_sd'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    $my_id = $_SESSION['my_id'] ?? '';
    
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $PaySlipYear = date("Y");
    
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['gsdiv1'])) {
    	
        $sqlUpdate = "UPDATE Pay_Slip_Temp SET 
                        PC = :pc, Dist = :dist, LGA = :lgc, 
                        GSDiv = :gs, Village = :village, LandName = :landname, AssetNo = :assetno, LandSizeA = :a1, 
                        LandSizeR = :r1, LandSizeP = :p1, LandSizeH = :h1, LandSizeO = :o1,  
                        LandSizeU = :u1, LandDet = :od1, 
                        SurName = :surveyor, SurDate = :plandate, SurPlanNo = :planno, LotNo = :lotno,
                        MapNo = :mapno, ZoneNo = :zoneno, ParcelNo = :parcelno, CadasterLotNo = :cadasterlotno,
                        North = :north, East = :east, South = :south, West = :west, Zenith = :zenith, Nadir =:nadir
                      WHERE ID = :temp_id";
    
        $sqlInsert = "INSERT INTO Pay_Slip_Temp (
                        PaySlipSerial, PC, Dist, LGA, GSDiv, Village, 
                        LandName, AssetNo, LandSizeA, LandSizeR, LandSizeP, LandSizeH, LandSizeO,
                        LandSizeU, LandDet, SurName, SurDate, SurPlanNo, LotNo, 
                        MapNo, ZoneNo, ParcelNo, CadasterLotNo,
                        North, East, South, West, Zenith, Nadir 
                        
                      ) VALUES (
                        :temp_id, :pc, :dist, :lgc, :gs, :village, 
                        :landname, :assetno, :a1, :r1, :p1, :h1, :o1,
                        :u1, :od1, :surveyor, :plandate, :planno, :lotno,
                        :mapno, :zoneno, :parcelno, :cadasterlotno,
                        :north, :east, :south, :west, :zenith, :nadir
                      )";                   
				   
        $stmtUpdate = $pdo_notsl->prepare($sqlUpdate);
        $stmtInsert = $pdo_notsl->prepare($sqlInsert);
    
    
        // Array Data
        $gs_array       = $_POST['gsdiv1'];
        $pc_array       = $_POST['pc_1'] ?? [];
        $dist_array     = $_POST['dist_1'] ?? [];
        $lgc_array      = $_POST['lgc_1'] ?? [];
        $village_array  = $_POST['Village_1'] ?? [];
        $landname_array = $_POST['landname_1'] ?? [];
        $assetno_array  = $_POST['assetno_1'] ?? [];
        $surveyor_array = $_POST['surveyor_1'] ?? [];
        $planno_array   = $_POST['surplanno_1'] ?? [];
        $plandate_array = $_POST['surplandate_1'] ?? [];
        $lotno_array    = $_POST['lotno_1'] ?? [];
        $mapno_array    = $_POST['mapno_1'] ?? [];
        $zoneno_array   = $_POST['zoneno_1'] ?? [];
        $parcelno_array = $_POST['parcelno_1'] ?? [];
        $cadasterlotno_array    = $_POST['cadasterlotno_1'] ?? [];
        $a1_array       = $_POST['a1'] ?? [];
        $r1_array       = $_POST['r1'] ?? [];
        $p1_array       = $_POST['p1'] ?? [];
        $h1_array       = $_POST['h1'] ?? [];
        $o1_array       = $_POST['o1'] ?? [];
        $u1_array       = $_POST['u1'] ?? [];
        $north_array    = $_POST['north1'] ?? [];
        $east_array     = $_POST['east1'] ?? [];
        $south_array    = $_POST['south1'] ?? [];
        $west_array     = $_POST['west1'] ?? [];
        $nadir_array    = $_POST['nadir_1'] ?? [];
        $zenith_array    = $_POST['zenith_1'] ?? [];
        $od_array       = $_POST['od_1'] ?? [];

    foreach ($gs_array as $index => $gs_val) {
        if (trim($gs_val) === "") continue;

        $pc_val       = $pc_array[$index] ?? '';
        $dist_val     = $dist_array[$index] ?? '';
        $lgc_val      = $lgc_array[$index] ?? '';
        $village_val  = $village_array[$index] ?? '';
        $landname_val = $landname_array[$index] ?? '';
        $assetno_val = $assetno_array[$index] ?? '';
        $surveyor_val = $surveyor_array[$index] ?? '';
        $planno_val   = $planno_array[$index] ?? '';
        $plandate_val = !empty($plandate_array[$index]) ? $plandate_array[$index] : null;
        $lotno_val    = $lotno_array[$index] ?? '';
        $mapno_val    = $mapno_array[$index] ?? '';
        $zoneno_val   = $zoneno_array[$index] ?? '';
        $parcelno_val = $parcelno_array[$index] ?? '';
        $cadasterlotno_val   = $cadasterlotno_array[$index] ?? '';
        $a1_val       = $a1_array[$index] ?? '';
	$a1_val = !empty($a1_array[$index]) ? $a1_array[$index] : null;
        $r1_val       = $r1_array[$index] ?? '0';
	$r1_val = !empty($r1_array[$index]) ? $r1_array[$index] : null;
        $p1_val       = $p1_array[$index] ?? '0';
	$p1_val = !empty($p1_array[$index]) ? $p1_array[$index] : null;
        $h1_val       = $h1_array[$index] ?? '0';
	$h1_val = !empty($h1_array[$index]) ? $h1_array[$index] : null;
        $o1_val       = $o1_array[$index] ?? '0';
	$o1_val = !empty($o1_array[$index]) ? $o1_array[$index] : null;
        $u1_val       = $u1_array[$index] ?? '';
        $north_val    = $north_array[$index] ?? '';
        $east_val     = $east_array[$index] ?? '';
        $south_val    = $south_array[$index] ?? '';
        $west_val     = $west_array[$index] ?? '';
        $zenith_val    = $zenith_array[$index] ?? '';
        $nadir_val    = $nadir_array[$index] ?? '';
        $od_val       = $od_array[$index] ?? '';

        $dataParams = ['temp_id'  => $my_id,
            'gs'       => $gs_val,
            'pc'       => $pc_val,
            'dist'     => $dist_val,
            'lgc'      => $lgc_val,
            'village'  => $village_val,
            'landname' => $landname_val,
            'assetno' => $assetno_val,
            'a1'       => $a1_val,
            'r1'       => $r1_val,
            'p1'       => $p1_val,
            'h1'       => $h1_val,
            'o1'       => $o1_val,
            'u1'       => $u1_val,
            'od1'       => $od_val,
            'surveyor' => $surveyor_val,
            'plandate' => $plandate_val,
            'planno'   => $planno_val,
            'lotno'    => $lotno_val,
            'mapno' => $mapno_val,
            'zoneno' => $zoneno_val,
            'parcelno' => $parcelno_val,
            'cadasterlotno' => $cadasterlotno_val,
            'north'    => $north_val,
            'east'     => $east_val,
            'south'    => $south_val,
            'west'     => $west_val,
            'zenith'     => $zenith_val,
            'nadir'    => $nadir_val
        ];
        
            // Get GS Name -
             $sqlGS = "SELECT GSCode, GSDivNoName FROM GS_Div WHERE GSCode = :gscode"; 
                                    
            $stmtGS = $pdo_notsl->prepare($sqlGS);
            $stmtGS->execute(['gscode' => $gs_val]);
                                
            while ($rowGS = $stmtGS->fetch(PDO::FETCH_ASSOC)) {
                $gsdivname = $rowGS['GSDivNoName']; 
            }
        
            // Get PC Name -
             $sqlPC = "SELECT PC, PCName FROM GS_Div WHERE PC = :pccode Limit 1"; 
                                    
            $stmtPC = $pdo_notsl->prepare($sqlPC);
            $stmtPC->execute(['pccode' => $pc_val]);
                                
            while ($rowPC = $stmtPC->fetch(PDO::FETCH_ASSOC)) {
                $pcname = $rowPC['PCName']; 
            }
            
            // Get Dist Name -
             $sqlDist = "SELECT DistNo, DistName FROM GS_Div WHERE DistNo = :distcode Limit 1"; 
                                    
            $stmtDist = $pdo_notsl->prepare($sqlDist);
            $stmtDist->execute(['distcode' => $dist_val]);
                                
            while ($rowDist = $stmtDist->fetch(PDO::FETCH_ASSOC)) {
                $distname = $rowDist['DistName']; 
            }
            
            // Get LGC Name -
             $sqlLGC = "SELECT LGCNo, LGCName FROM GS_Div WHERE LGCNo = :lgccode Limit 1"; 
                                    
            $stmtLGC = $pdo_notsl->prepare($sqlLGC);
            $stmtLGC->execute(['lgccode' => $lgc_val]);
                                
            while ($rowLGC = $stmtLGC->fetch(PDO::FETCH_ASSOC)) {
                $lgcname = $rowLGC['LGCName']; 
            }
            
            try {
                if ($index === 0) {
                    $stmtUpdate->execute($dataParams);
                } else {
                    $stmtInsert->execute($dataParams);
                }
            } catch (PDOException $e) {
                die("Database Error: " . $e->getMessage());
            }
            
        // Write Page History
            $PaySlipYear = date("Y");
            $PayMonth = date("F");
            $filenoyear = substr($PaySlipYear, 2, 2);
                
            $target_dir = ROOT_PATH_NOT . "History/PaySlip/Temp/20" . $filenoyear . "/".$PayMonth."/";
            $target_dir_user = ROOT_PATH_NOT . "History/User/20" . $filenoyear . "/";
            
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true); 
            }
            if (!is_dir($target_dir_user)) {
                mkdir($target_dir_user, 0755, true); 
            }
                
            // Write Page History
            $myfile = fopen($target_dir . "history.txt", "a") or die("Unable to open Page History File!");
             
            $txt = "\n\nPay-in-Certificate ID : " . ($my_id ?? '');
            $txt .= "\nCreate Pay-in-Slip by : " . ($notuser ?? '') . " - IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
            if (!empty($gs_val)) { $txt = $txt."\nGS Div : ".$gs_val." - ".$gsdivname;}
            if (!empty($pc_val)) { $txt = $txt."\nPC : ".$pc_val." - ".$pcname;}
            if (!empty($dist_val)) { $txt = $txt."\nDist : ".$dist_val." - ".$distname;}
            if (!empty($lgc_val)) { $txt = $txt."\nLGA : ".$lgc_val." - ".$lgcname;}
            if (!empty($village_val)) { $txt = $txt."\nVillage : ".$village_val;}
            if (!empty($landname_val)) { $txt = $txt."\nLand Name : ".$landname_val;}
            if (!empty($surveyor_val)) { $txt = $txt."\nSur Name : ".$surveyor_val;}
            if (!empty($plandate_val)) { $txt = $txt."\nSur Date : ".$plandate_val;}
            if (!empty($planno_val)) { $txt = $txt."\nSur Plan No : ".$planno_val;}
            if (!empty($lotno_val)) { $txt = $txt."\nLot No : ".$lotno_val;}
            if (!empty($mapno_val)) { $txt = $txt."\nMap No : ".$mapno_val;}
            if (!empty($parcelno_val)) { $txt = $txt."\nParcel No : ".$parcelno_val;}
            if (!empty($zoneno_val)) { $txt = $txt."\nZone No : ".$zoneno_val;}
            if (!empty($lotno_val)) { $txt = $txt."\nLot No : ".$lotno_val;}
            if (!empty($cadasterlotno_val)) { $txt = $txt."\nCadaster Lot No : ".$cadasterlotno_val;}
            if (!empty($a1_val)) { $txt = $txt."\nLand Size A : ".$a1_val;}
            if (!empty($r1_val)) { $txt = $txt."\nLand Size R : ".$r1_val;}
            if (!empty($p1_val)) { $txt = $txt."\nLand Size P : ".$p1_val;}
            if (!empty($h1_val)) { $txt = $txt."\nLand Size H : ".$h1_val;}
            if (!empty($o1_val)) { $txt = $txt."\nLand Size O : ".$o1_val;}
            if (!empty($u1_val)) { $txt = $txt."\nLand Size U : ".$u1_val;}
            if (!empty($od_val)) { $txt = $txt."\nLand Det : ".$od_val;}
            if (!empty($north1_val)) { $txt = $txt."\nNorth : ".$north1_val;}
            if (!empty($east1_val)) { $txt = $txt."\nEast : ".$east1_val;}
            if (!empty($south1_val)) { $txt = $txt."\nSouth : ".$south1_val;}
            if (!empty($west1_val)) { $txt = $txt."\nWest : ".$west1_val;}
            if (!empty($zenith1_val)) { $txt = $txt."\nZenith : ".$zenith1_val;}
            if (!empty($nadir1_val)) { $txt = $txt."\nNadir : ".$nadir1_val;}
                
            fwrite($myfile, $txt);
            fclose($myfile);
            
            // Write User History
            $notusera = str_replace("/", "_", $notuser);
            
            $myfile_user = fopen($target_dir_user . $notusera . ".txt", "a") or die("Unable to open User History File!");
            $txt_user = "\nCreate Bank Certificate With : " . ($my_id ?? '') . "- IP: " . ($ipadd ?? '') . " - CN - " . ($clientna ?? '') . " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . "- DT: " . ($nowday ?? '') . " - " . ($nowtime ?? '');
            
            fwrite($myfile_user, $txt_user);
            fclose($myfile_user);
            // End - Logging Details
                
            $_SESSION['my_id'] = $my_id;
        }
    
        header("location:/Self/Add/Online_PaySlip_SD_Details.php");
        exit;
        
    }
?>