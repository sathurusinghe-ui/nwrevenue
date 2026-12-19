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
    header("Location: ".$provwebhttp); 
    exit;
}
      
$offid = $_SESSION['offuseid_sd'] ?? '';
$offper = $_SESSION['offper_sd'] ?? '';
$offoffno = $_SESSION['offoffno_sd'] ?? ''; 
$lang = $_SESSION['offlang_sd'] ?? 'en';

$ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    $writehistory = $_SESSION['writehistory'] ?? '';
    
    
    date_default_timezone_set("Asia/Colombo");
    $add_date = date("Y-m-d");
    $add_time = date("H:i:s");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $add_Year = date("Y");
    $_SESSION['totime'] = $nowtime;
    $_SESSION['today'] = $nowday;
    
    // Check Permission/////////////////////
    if ($offper == 'DeptSup' || $offper =='DeptAdm') { }
    else {  header("Location: ".$provwebhttp);  exit; }    
   
    //////// Login Details
	
    $ref = $_SESSION['M_D_S_ref'] ?? '';
    if ($ref == ''){        
        $target_dir = ROOT_PATH_NOT . "History/Program/" . $add_Year . "/Setting/Add/Land/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        } 
        
        $file_path = $target_dir . "Setting_Monthly_Deed_Summary.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to Monthly Deed Summary Setting: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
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
        $formlang = "Setting_Monthly_Deed_Summary-".$lang;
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
           // echo "Database Error: " . $e->getMessage();
          //  exit();
        }
        
    }
    
    ////////////////////////////////////Views .........................
    $formlang = "Setting_Monthly_Deed_Summary-".$lang;
    
    $sqlViewDaily = "SELECT COUNT(*) FROM WebSite WHERE LogPage = :formlang";
    if ($stmtViewDaily = $pdo_notsl->prepare($sqlViewDaily)) {
        $stmtViewDaily->bindParam(':formlang', $formlang, PDO::PARAM_STR);
        
        if ($stmtViewDaily->execute()) {
            $ViewDaily = $stmtViewDaily->fetchColumn();
        }
    }
    ///// End Login Details
    $titlehead = "Setting - Land Reg -> Monthly Deed Summary";
     
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
	$LineFSE = []; $LineFSS = []; $LineFST = []; $LineFBE = []; $LineFBS = []; $LineFBT = [];
	$LineXE = []; $LineXS = []; $LineXT = []; $LineYE = []; $LineYS = []; $LineYT = [];
    $DeptWebRaw = 0;
    
    $sql = "SELECT * FROM Monthly_Deed_Summary_Dept_Prog ORDER BY No";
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
            
            if ($lang === 'si') {
                $LineP[] = $row["WordS"];
            } elseif ($lang === 'ta') {
                $LineP[] = $row["WordT"];
            } else {
                $LineP[] = $row["WordE"];
            }
        }
    } else {
        echo "0 results - Monthly Deed Summary Dept Prog";
    }

    

    
    
    
    
    
?>

<style type="text/css">
<!--

.container1 {
  padding: 1px;
  width: 80%;
  max-width: 950px;
  margin: auto;
}

.style3 {
font-family: Georgia, "Times New Roman", Times, serif;
font-size: 24px;
font-weight: bold;
color: #660050;
}


.style6 {
font-family: Geneva, Arial, Helvetica, sans-serif;
font-size: 24px;
font-weight: bold;
color: #660000;
}

.style4M {
font-family: Georgia, "Times New Roman", Times, serif;
font-size: 35px;
color: #C71585;
align:left;"
}

.columnB {
  text-align: left;
  margin: 2px 0 2px 0;  
  float: left;
  width: 100%;
  padding: 1px;
  height: 150px; /* Should be removed. Only for demonstration */
}

body {
  /*background-image: url('/images/Logo/top.jpg');*/
  background-image: linear-gradient(#d27979, white);
  background-repeat: no-repeat;
  background-attachment: fixed;  
  background-size: cover;
}

#StafSi {background-image: linear-gradient(#144faa, #ff6006);}
-->
</style>

<style>
        .table-container {
            max-height: 600px; 
            overflow-y: auto; 
            width: 100%;
            margin: 20px auto;
            border: 1px solid #ccc;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif;
        }

        /* -------------------------------------------
            Top Row Freeze 
        ------------------------------------------- */
        table thead th {
            position: sticky;
            top: 1;         
            background-color: #0056b3; 
            color: white;
            z-index: 1;   
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #003366;
        }

        table td {
            padding: 2px;
            border-bottom: 1px solid #ddd;
        }

        /* Alternate Row color */
        table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        table tbody tr:hover {
            background-color: #f1f1f1;
        }
    </style>
 
 
<!DOCTYPE html>
<html>
    
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" charset="UTF-8">
    <link rel="stylesheet" href="<?php echo $provwebhttp; ?>/CSS/Index_CSS.css">
    <link rel="stylesheet" href="<?php echo $provwebhttp; ?>/CSS/font-awesome.min.css">

<?php
    if (isset($_GET['lang']) ) { $lang= $_GET['lang'];}
    $_SESSION['lang'] = $lang;
    if ($lang == 'si') { echo "<title> $LineS[0] </title>"; }
    else if ($lang == 'ta') { echo "<title> $LineT[0] </title>"; }
    else  { echo "<title> $LineE[0] </title>"; }
?>
</head>
<body>
    
<?php
    $forms = $provwebhttp.'Setting/Add/Monthly_List_Of_Deed.php';
    
    if ($lang == 'si') {
        include ROOT_PATH_NOT . "Login/header.php";
        include ROOT_PATH_NOT . "Login/menuEn.php";

    }
   else if ($lang == 'ta') {
        include ROOT_PATH_NOT . "Login/header.php";
        include ROOT_PATH_NOT . "Login/menuEn.php";

    }
    else {
        include ROOT_PATH_NOT . "Login/header.php";
        include ROOT_PATH_NOT . "Login/menuEn.php";
    }
    
  //  echo "111.ASD"; exit;
    
    echo "<div  id='StafSi' class ='container1'>";
       
        echo "<form action='/Setting/Insert/Land/Monthly_Deed_Summary.php' method='post'>"; ?>

            <h2 style="text-align: center;"> <?php echo "$LineS[0] $LineT[0] $LineE[0]"; ?> </h2>

            <div class="table-container">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th colspan ='5' style="width: 25%; font-size: 12px;" >සිංහල</th>							
                            <th colspan ='5' style="width: 25%; font-size: 12px;" >தமிழ்</th>
                            <th colspan ='5' style="width: 25%; font-size: 12px;" >English</th>
                            <th rowspan ='2' style="width: 13%; font-size: 12px;" >Row No and Description</th>
                            <th rowspan ='2' style="width: 12%; font-size: 12px;" >Link</th>
                        </tr>
                        <tr>
                            <th style="width: 17%; font-size: 12px;">වචනය</th>
							<th style="width: 2%; font-size: 12px;">FS</th>
							<th style="width: 2%; font-size: 12px;">B</th>
							<th style="width: 2%; font-size: 12px;">X</th>
							<th style="width: 2%; font-size: 12px;">Y</th>
                            <th style="width: 17%; font-size: 12px;">Word</th>
							<th style="width: 2%; font-size: 12px;">FS</th>
							<th style="width: 2%; font-size: 12px;">B</th>
							<th style="width: 2%; font-size: 12px;">X</th>
							<th style="width: 2%; font-size: 12px;">Y</th>
                            <th style="width: 17%; font-size: 12px;">Word</th>
							<th style="width: 2%; font-size: 12px;">FS</th>
							<th style="width: 2%; font-size: 12px;">B</th>
							<th style="width: 2%; font-size: 12px;">X</th>
							<th style="width: 2%; font-size: 12px;">Y</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
							$xend = 500; 

							for ($x = 0; $x <= $xend; $x++) {
								$valS = $LineS[$x] ?? '';
								$valFSS = $LineFSS[$x] ?? '';
								$valFBS = $LineFBS[$x] ?? '';
								$valXS = $LineXS[$x] ?? '';
								$valYS = $LineYS[$x] ?? '';
								$valT = $LineT[$x] ?? '';
								$valFST = $LineFST[$x] ?? '';
								$valFBT = $LineFBT[$x] ?? '';
								$valXT = $LineXT[$x] ?? '';
								$valYT = $LineYT[$x] ?? '';
								$valE = $LineE[$x] ?? '';
								$valFSE = $LineFSE[$x] ?? '';
								$valFBE = $LineFBE[$x] ?? '';
								$valXE = $LineXE[$x] ?? '';
								$valYE = $LineYE[$x] ?? '';
								$valH = $LineH[$x] ?? '';
								$valA = $LineA[$x] ?? '';
								$valNo      = $LineNo[$x] ?? '';

								if ($valS !== '' || $valT !== '' || $valE !== '' || $valH !== '') {
									$xend = $x + 10;
								}

								$style = "STYLE='color: #FFFFFF; font-size: 12px; background-color: #C71585; width: 100%;'";
								$disabled = ($offper !== 'DeptSup') ? 'disabled' : '';

								echo "<tr>";
								echo "<td><textarea rows='4' cols='20' name='LS$x' placeholder='" . htmlspecialchars($langs) . "' $style >" . $valS . "</textarea></td>";
								echo "<td><input type='text' name='LFSS$x' value='" . htmlspecialchars($valFSS) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LFBS$x' value='" . htmlspecialchars($valFBS) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LXS$x' value='" . htmlspecialchars($valXS) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LYS$x' value='" . htmlspecialchars($valYS) . "' placeholder='' $style $disabled/></td>";
								echo "<td><textarea rows='4' cols='20' name='LT$x' placeholder='" . htmlspecialchars($langt) . "' $style >" . $valT . "</textarea></td>";
								echo "<td><input type='text' name='LFST$x' value='" . htmlspecialchars($valFST) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LFBT$x' value='" . htmlspecialchars($valFBT) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LXT$x' value='" . htmlspecialchars($valXT) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LYT$x' value='" . htmlspecialchars($valYT) . "' placeholder='' $style $disabled/></td>";
								echo "<td><textarea rows='4' cols='20' name='LE$x' placeholder='" . htmlspecialchars($lange) . "' $style >" . $valE . "</textarea></td>";
								echo "<td><input type='text' name='LFSE$x' value='" . htmlspecialchars($valFSE) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LFBE$x' value='" . htmlspecialchars($valFBE) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LXE$x' value='" . htmlspecialchars($valXE) . "' placeholder='' $style $disabled/></td>";
								echo "<td><input type='text' name='LYE$x' value='" . htmlspecialchars($valYE) . "' placeholder='' $style $disabled/></td>";

								if ($offper == 'DeptSup') {
									echo "<td><input type='text' name='LH$x' value='" . htmlspecialchars($valH) . "' placeholder='" . htmlspecialchars($lange) . "' $style /></td>";
								} else {
									echo "<td><input type='text' name='LH$x' value='" . htmlspecialchars($valNo) . "' placeholder='" . htmlspecialchars($lange) . "' $style disabled /></td>";
								}

								echo "<td><textarea rows='4' cols='20' name='LK$x' placeholder='" . htmlspecialchars($lange) . "' $style $disabled>" . htmlspecialchars($valA) . "</textarea></td>";
								echo "</tr>";
							}
						?>

                    </tbody>
				</table>
			</div>







			<?php
        
			echo "<input type='submit' name='submit' value='Save'>";
		echo "</form>";

        	$_SESSION['AddFolder'] = 'Setting/Add/Land';
        	$_SESSION['AddSearch'] = 'Setting_Monthly_Deed_Summary';
        	echo "<button <a href='javascript:void(0);' onClick= 
        	window.open('/Search_Text_File/Add_Search.php?','Ratting','width=1200,height=1000,left=10,top=10,toolbar=0,status=1,');> This Year History </a></button>";

        	echo "<button <a href='javascript:void(0);' onClick= 
        	window.open('/Search_Text_File/Add_Search_All.php?','Ratting','width=1200,height=1000,left=10,top=10,toolbar=0,status=1,');>History </a></button>";
    	?>
    </div>
</body>

</html> 