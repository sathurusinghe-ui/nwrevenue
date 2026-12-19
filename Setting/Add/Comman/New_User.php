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
    header("Location: ".$provwebhttp); 
    exit;
}
      
$offid = $_SESSION['offuseid_sd'] ?? '';
$offper = $_SESSION['offper_sd'] ?? '';
$offoffno = $_SESSION['offoffno_sd'] ?? ''; 
$lang = $_SESSION['lang_sd'] ?? 'en';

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
    $ref='';
    if (isset($_GET['ref']) ) { $ref= $_GET['ref'];}
    
    if ($ref == ''){
        
        $target_dir = ROOT_PATH_NOT . "History/Dept/" . $add_Year . "/Setting/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        } 
        
        $file_path = $target_dir . "Setting_New_User.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to New User Setting: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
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
        $formlang = "Setting_New_User-".$lang;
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
    $formlang = "Setting_New_User-".$lang;
    
    $sqlViewDaily = "SELECT COUNT(*) FROM WebSite WHERE LogPage = :formlang";
    if ($stmtViewDaily = $pdo_notsl->prepare($sqlViewDaily)) {
        $stmtViewDaily->bindParam(':formlang', $formlang, PDO::PARAM_STR);
        
        if ($stmtViewDaily->execute()) {
            $ViewDaily = $stmtViewDaily->fetchColumn();
        }
    }
    ///// End Login Details
    $titlehead = "Setting - Online New_User";
     
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT * FROM New_User_Dept_Prog ORDER BY No";
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();
    
    $DeptWebRaw = $stmt->rowCount();
    
    if ($DeptWebRaw > 0) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $LineNo[] = $row["No"];
            $LineE[]  = $row["WordE"];
            $LineS[]  = $row["WordS"];
            $LineT[]  = $row["WordT"];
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
        echo "0 results - New user Dept Prog";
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
        /* Table එක Container එකක් ඇතුලට දමා Height එක සහ Scrollbar එක සකසන්න */
        .table-container {
            max-height: 700px; /* Scrollbar එක එන්න ඕන උස */
            overflow-y: auto;  /* Vertical Scrollbar එක සක්‍රීය කරයි */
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
           මෙතනින් තමයි Top Row එක Freeze කරන්නේ 
        ------------------------------------------- */
        table thead th {
            position: sticky; /* Sticky position එක ලබාදීම */
            top: 1;          /* Container එකේ ඉහලින්ම නතර කරගැනීම */
            background-color: #0056b3; /* Header එක පසුපසින් දත්ත නොපෙනීමට Solid Color එකක් දෙන්න */
            color: white;
            z-index: 1;      /* Table Data වලට උඩින් පෙනීමට */
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #003366;
        }

        table td {
            padding: 2px;
            border-bottom: 1px solid #ddd;
        }

        /* Alternate Row color (කියවීමට පහසු වීමට) */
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
    $forms = $provwebhttp.'Setting/Add/Comman/New_User.php';
    include ROOT_PATH_NOT . "Login/header.php";
    include ROOT_PATH_NOT . "Login/menuEn.php";
    
    echo "<div  id='StafSi' class ='container1'>";
       
        echo "<form action='/Setting/Insert/Comman/New_User.php' method='post'>"; ?>

            <h2 style="text-align: center;"> <?php echo "$LineS[0] $LineT[0] $LineE[0]"; ?> </h2>

            <div class="table-container">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th colspan ='3' style="width: 45%; font-size: 12px;" >Langauge</th>
                            <th rowspan ='2' style="width: 16%; font-size: 12px;" >Row No and Description</th>
                            <th rowspan ='2' style="width: 15%; font-size: 12px;" >Link</th>
                        </tr>
                        <tr>
                            <th style="width: 15%; font-size: 12px;">සිංහල</th>
                            <th style="width: 15%; font-size: 12px;">தமிழ்</th>
                            <th style="width: 15%; font-size: 12px;">English</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
$xend = 500; 

    for ($x = 0; $x <= $xend; $x++) {
		$valS = $LineS[$x] ?? '';
		$valT = $LineT[$x] ?? '';
		$valE = $LineE[$x] ?? '';
		$valH = $LineH[$x] ?? '';
		$valA = $LineA[$x] ?? '';
		$valNo      = $LineNo[$x] ?? '';

		if ($valS !== '' || $valT !== '' || $valE !== '' || $valH !== '') {
			$xend = $x + 10;
		}

		$style = "STYLE='color: #FFFFFF; font-size: 12px; background-color: #C71585; width: 100%;'";
		$disabled = ($offper !== 'DeptSup') ? 'disabled' : '';

		echo "<tr>";
		echo "<td><input type='text' name='LS$x' value='$valS' placeholder='" . htmlspecialchars($langs) . "' $style /></td>";
		echo "<td><input type='text' name='LT$x' value='$valT' placeholder='" . htmlspecialchars($langt) . "' $style /></td>";
		echo "<td><input type='text' name='LE$x' value='$valE' placeholder='" . htmlspecialchars($lange) . "' $style /></td>";

		if ($offper == 'DeptSup') {
			echo "<td><input type='text' name='LH$x' value='$valH' placeholder='" . htmlspecialchars($lange) . "' $style /></td>";
		} else {
			echo "<td><input type='text' name='LH$x' value='$valNo' placeholder='" . htmlspecialchars($lange) . "' $style disabled /></td>";
		}

		echo "<td><textarea rows='4' cols='20' name='LK$x' placeholder='$lange' $style $disabled>" . htmlspecialchars($valA) . "</textarea></td>";
		echo "</tr>";
	}
?>

                    </tbody>
            </table>
        </div>







	<?php
        
        	echo "<input type='submit' name='submit' value='Save'>";
        	echo "</form>";

        	$_SESSION['AddFolder'] = 'Setting';
        	$_SESSION['AddSearch'] = 'Setting_New_User';
        	echo "<button <a href='javascript:void(0);' onClick= 
        	window.open('/Search_Text_File/Add_Search.php?','Ratting','width=1200,height=1000,left=10,top=10,toolbar=0,status=1,');> This Year History </a></button>";

        	echo "<button <a href='javascript:void(0);' onClick= 
        	window.open('/Search_Text_File/Add_Search_All.php?','Ratting','width=1200,height=1000,left=10,top=10,toolbar=0,status=1,');>History </a></button>";
    	?>
    </div>
</body>

</html> 