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
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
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
    
$offid     = $_SESSION['offuseid_sd'] ?? '';
$offper    = $_SESSION['offper_sd'] ?? '';
$offoffno  = $_SESSION['offno_sd'] ?? ''; 
$lang      = $_SESSION['offlang_sd'] ?? 'en';

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';
$writehistory = $_SESSION['writehistory'] ?? '';
    
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d");
    $nowtime = date("H:i:s");
    $PaySlipYear = date("Y");
    
    $_SESSION['totime'] = $nowtime;
    $_SESSION['today'] = $nowday;
  
	$titlehead = "Setting - Comman - Province And Department";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH FROM Province_Details_Dept_Prog ORDER BY No";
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
            
            if ($lang === 'si') {
                $LineP[] = $row["WordS"];
            } elseif ($lang === 'ta') {
                $LineP[] = $row["WordT"];
            } else {
                $LineP[] = $row["WordE"];
            }
        }
    } else {
        echo "0 results - Province Details";
    }
    
	// Login Details Log
	$ref = $_SESSION['RefToolDS'] ?? '';
	$addyear = date("Y");
	if (empty($ref)) {
		$target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
		if (!is_dir($target_dir)) {
			mkdir($target_dir, 0755, true);
		} 
		
		$file_path = $target_dir . "Tools_Divisional_Secretariat_Division.txt";
		
		if ($myfile = @fopen($file_path, "a")) {
			$txt = PHP_EOL . "Log to Insert Divisional Secretariat Division: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
				   " by :  - IP: " . ($ipadd ?? 'No IP') . 
				   " - CN - " . ($clientna ?? '') . 
				   " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
				   " - DT: " . $nowday . " - " . $nowtime;
				
			fwrite($myfile, $txt);
			fclose($myfile);
		}
	}

?>
 

<html>
<head>
<?php
    echo "<title> $LineP[14] </title>"; 
?>

<script>

function showDSDetails(str) {
    document.getElementById("txtdsdetails").innerHTML = str;
if (str == "") {
document.getElementById("txtdsdetails").innerHTML = str;
return;
} else {

if (window.XMLHttpRequest) {
xmlhttp = new XMLHttpRequest();
} else {
xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
}
xmlhttp.onreadystatechange = function() {
if (this.readyState == 4 && this.status == 200) {
document.getElementById("txtdsdetails").innerHTML = this.responseText;
}
};

xmlhttp.open("GET","/Tools/Search/DS_Details.php?dsno="+str,true); 
xmlhttp.send();
}
}


let myWindow;
function closeWin() {
  close();
}
</script>


</head>
<style>
        * { box-sizing: border-box; }
        body {
            background-image: linear-gradient(#d27979, white);
            background-repeat: no-repeat;
            background-attachment: fixed;  
            background-size: cover;
            font-family: Verdana, sans-serif;
            margin: 0;
        }
        .container1 {
            padding: 15px;
            width: 80%;
            max-width: 950px;
            margin: auto;
        }
        .style4M {
            font-family: Georgia, "Times New Roman", Times, serif;
            font-size: 28px;
            color: #C71585;
        }
        .columnB {
            text-align: left;
            margin: 2px 0;  
            float: left;
            width: 100%;
            padding: 1px;
        }
        #StafSi { background-image: linear-gradient(#144faa, #ff6006); }
        
        .btn-custom {
            background-color: #4CAF50;
            color: white;
            padding: 10px 18px;
            font-size: 15px;
            border: none;
            cursor: pointer;
            border-radius: 4px;
            margin-top: 10px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-custom:hover {
            background-color: #45a049;
        }
        .action-buttons-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 20px;
            align-items: center;
        }
        .action-buttons-group form {
            margin: 0;
        }
    </style>
<body>

<?php

    if (empty($offuser)) { header("Location: /index.php"); exit; }

	$forms = $provwebhttp . 'Tools/Add/Divisional_Secretariat_Division.php';
	
	include ROOT_PATH_NOT . "Login/header.php";
	include ROOT_PATH_NOT . "Login/menuEn.php";

	echo "<div id='StafSi' class='container1'>";
		echo " <div class='columnB'>";
			if (($marq ?? '') == 'Y') {
				echo "<marquee style='font-family:Cursive;font-size:26pt;color:#ffcc00;' behavior='right' height='50px'>";
				echo " " . ($LineS[14] ?? '') . " " . ($LineT[14] ?? '') . " " . ($LineE[14] ?? '');
				echo "</marquee>";
			} else {
				echo "<br/>";
				echo "<label id='MarqPaththu'><span class='style4M'>" . htmlspecialchars($LineP[14] ?? '') . "</span></label>";
			}
		echo "</div>";

?>


		<form action="/Tools/Insert/Divisional_Secretariat_Division.php" method="post" name="DS">

<?php
echo "<table style='width: 100%;' class='table table-borderless'>";
echo "<tr><td style='width: 25%;' title='" . htmlspecialchars(($LineP[15] ?? '') . " -> " . ($titlehead ?? '') . " - Line 15", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[15] ?? '', ENT_QUOTES, 'UTF-8') . "</td>";
echo "<td style='width: 75%;'>";

echo "<select name='seldsno' id='seldsno' style='font-size: 18px; width: 95%;' onChange='showDSDetails(this.value)'>"; 
?>
    <option value="00"><?php echo htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8'); ?></option>
    <option value="AA"><?php echo htmlspecialchars($LineP[16] ?? 'Enter New', ENT_QUOTES, 'UTF-8'); ?></option>

<?php
$sqlds = "SELECT DSDivCode, DSDivName, DSDivNameS, DSDivNameE, DSDivNameT 
            FROM GS_Div 
            WHERE PC = :provinceno 
              AND (DSDivName <> '' OR DSDivNameS <> '' OR DSDivNameE <> '' OR DSDivNameT <> '')
            GROUP BY DSDivCode, DSDivName, DSDivNameS, DSDivNameE, DSDivNameT 
            ORDER BY DSDivCode";

$stmtds = $pdo_notsl->prepare($sqlds);
$stmtds->execute([':provinceno' => $provinceno]);

while ($rowds = $stmtds->fetch(PDO::FETCH_ASSOC)) {
    $dsno = $rowds['DSDivCode'];
	$dsname = !empty($rowds['DSDivName']) ? $rowds['DSDivName'] : $rowds['DSDivNameE'];
	

    if (!empty($dsname)) {
        echo "<option value='" . htmlspecialchars($dsno, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($dsname, ENT_QUOTES, 'UTF-8') . "</option>\n";
    }
}

echo "</select>";
echo "</td></tr>"; 
echo "</table>";


echo "<div id=\"txtdsdetails\"></div>"; 

echo "</form>";


$_SESSION['AddFolder'] = 'Tools';
$_SESSION['AddSearch'] = 'Tools_Divisional_Secretariat_Division';

$file_download_path = "/History/Program/" . $addyear . "/Tools/Tools_Divisional_Secretariat_Division.txt";
?>

	<div class="action-buttons-group">
        <button type="button" class="btn-custom" onclick="window.open('/Search_Text_File/Add_Search.php','Ratting','width=1200,height=1000,left=10,top=10,toolbar=0,status=1');">
            This Year History
        </button>

        <button type="button" class="btn-custom" onclick="window.open('/Search_Text_File/Add_Search_All.php','Ratting','width=1200,height=1000,left=10,top=10,toolbar=0,status=1');">
            History
        </button>

		<?php 
			if ($offper == 'DeptSup' OR $offper == 'DeptAdm') { 
		?>
        <a href="<?php echo htmlspecialchars($file_download_path, ENT_QUOTES, 'UTF-8'); ?>" download class="btn-custom">
            <i class="fa fa-download"></i> Download History Text File
        </a>

        <form action="/Tools/Export/CSV/Divisional_Secretariat_Division.php" method="POST">
            <button type="submit" name="export_btn" class="btn-custom">
                <i class="fa fa-file-excel-o"></i> Download CSV
            </button>
        </form>
<!--
        <form action="/Tools/Export/TEXT/Divisional_Secretariat_Division.php" method="POST">
            <button type="submit" name="export_btn" class="btn-custom">
                <i class="fa fa-file-text-o"></i> Download TXT
            </button>
        </form>
-->
        <form action="/Tools/Export/SQL/Divisional_Secretariat_Division.php" method="POST">
            <button type="submit" name="export_btn" class="btn-custom">
                <i class="fa fa-database"></i> Download SQL File
            </button>
        </form>
		<?php } ?>
    </div>
</div>

</body>
</html>