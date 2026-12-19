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
    
$offid       = $_SESSION['offuseid_sd'] ?? '';
$offper      = $_SESSION['offper_sd'] ?? '';
$offoffno    = $_SESSION['offno_sd'] ?? ''; 
$lang        = $_SESSION['offlang_sd'] ?? 'en';
//$provinceno  = $_SESSION['offpc_sd'] ?? $_SESSION['provinceno'] ?? ''; // Fixed Undefined Variable

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';
$writehistory  = $_SESSION['writehistory'] ?? '';
    
date_default_timezone_set("Asia/Colombo");
$nowday      = date("Y-m-d");
$nowtime     = date("H:i:s");
$PaySlipYear = date("Y");
    
$_SESSION['totime'] = $nowtime;
$_SESSION['today']  = $nowday;

$titlehead = "Setting - Comman - Notary And Surveyor";
    
$LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
$DeptWebRaw = 0;
    
$sql = "SELECT No, WordE, WordS, WordT, WordH FROM Notary_And_Surveyor_Dept_Prog ORDER BY No";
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
    echo "0 results - Notary And Surveyor";
}
    
// Login Details Log
	$ref = $_SESSION['RefToolNotary'] ?? '';
	$addyear = date("Y");
	
if (empty($ref)) {
    $target_dir = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "Tools_Notary.txt";
    
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Insert Notary: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
               " by :  - IP: " . ($ipadd ?? 'No IP') . 
               " - CN - " . ($clientna ?? '') . 
               " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
               " - DT: " . $nowday . " - " . $nowtime;
            
        fwrite($myfile, $txt);
        fclose($myfile);
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($lang, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <title>
    <?php
        echo htmlspecialchars($LineP[14] ?? '', ENT_QUOTES, 'UTF-8'); 
    ?>
    </title>

    <script>
	
    function showNotaryDetails(str) {
        if (str == "") {
            document.getElementById("txtnotary").innerHTML = "";
            return;
        } 
        
        var xmlhttp = window.XMLHttpRequest ? new XMLHttpRequest() : new ActiveXObject("Microsoft.XMLHTTP");
        
        xmlhttp.onreadystatechange = function() {
            if (this.readyState == 4 && this.status == 200) {
                document.getElementById("txtnotary").innerHTML = this.responseText;
            }
        };

        xmlhttp.open("GET", "/Tools/Search/Notary.php?notno=" + encodeURIComponent(str), true); 
        xmlhttp.send();
    }

    function closeWin() {
        window.close();
    }
    </script>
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
		
		#selnotno {
			width: 100% !important; 
			min-width: 450px;      
			font-size: 16px;
			padding: 8px 12px;
		}

		.input-container {
			width: 95%;           
			max-width: 700px;
		}
    </style>
</head>

<body>

<?php
if (empty($offuser)) { header("Location: /index.php"); exit; }

$forms = $provwebhttp . 'Tools/Add/Notary.php';

include ROOT_PATH_NOT . "Login/header.php";
include ROOT_PATH_NOT . "Login/menuEn.php";

echo "<div id='StafSi' class='container1'>";
    echo "<div class='columnB'>";
        if (($marq ?? '') == 'Y') {
            echo "<marquee style='font-family:Cursive;font-size:26pt;color:#ffcc00;' behavior='right' height='50px'>";
            echo " " . ($LineS[14] ?? '') . " " . ($LineT[14] ?? '') . " " . ($LineE[14] ?? '');
            echo "</marquee>";
        } else {
            echo "<br/>";
            echo "<label id='MarqPaththu'><span class='style4M'>" . htmlspecialchars($LineP[14] ?? '', ENT_QUOTES, 'UTF-8') . "</span></label>";
        }
    echo "</div>";
?>

    <form action="/Tools/Insert/Notary.php" method="post" name="Notary">
        <div class="form-group">
            <div class="label-cell" title="<?php echo htmlspecialchars(($LineP[15] ?? '') . " -> " . ($titlehead ?? '') . " - Line 15", ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($LineP[15] ?? 'Notary Name', ENT_QUOTES, 'UTF-8'); ?> <span class='error'>*</span> :
            </div>
            <div class="input-container">
                <div class="input-cell">
                    <input list="selnotno_list" name="selnotno" class="form-control" id="selnotno" onChange="showNotaryDetails(this.value)" onBlur="showNotaryDetails(this.value)" required>
                    <datalist id="selnotno_list">
                        <option value="00"><?php echo htmlspecialchars($LineP[4] ?? 'Select', ENT_QUOTES, 'UTF-8'); ?></option>
                        <option value="<?php echo htmlspecialchars($LineP[16] ?? 'Enter New', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[16] ?? 'Enter New', ENT_QUOTES, 'UTF-8'); ?></option>
                        
                        <?php 
                        $sqlds = "SELECT NotaryCode, NotaryName, NotaryNameS, NotaryNameE, NotaryNameT 
                                    FROM Notary_Details 
                                    WHERE  Active <> 'C' AND (NotaryName <> '' OR NotaryNameS <> '' OR NotaryNameE <> '' OR NotaryNameT <> '')
                                    GROUP BY NotaryCode, NotaryName, NotaryNameS, NotaryNameE, NotaryNameT 
                                    ORDER BY NotaryName";

                        $stmtds = $pdo_notsl->prepare($sqlds);
                        $stmtds->execute();

                        while ($rowds = $stmtds->fetch(PDO::FETCH_ASSOC)) {
                            $dsno = htmlspecialchars($rowds['NotaryCode'], ENT_QUOTES, 'UTF-8');
                            
                            // Language fallback selection
                            if ($lang === 'si' && !empty($rowds['NotaryNameS'])) {
                                $dsname = $rowds['NotaryNameS'];
                            } elseif ($lang === 'ta' && !empty($rowds['NotaryNameT'])) {
                                $dsname = $rowds['NotaryNameT'];
                            } else {
                                $dsname = !empty($rowds['NotaryName']) ? $rowds['NotaryName'] : $rowds['NotaryNameE'];
                            }
                            
                            $dsname_clean = htmlspecialchars($dsname, ENT_QUOTES, 'UTF-8');
                            echo "<option value='{$dsname_clean}'>{$dsname_clean} ({$dsno})</option>\n";
                        } 
                        ?>
                    </datalist>
                    
                </div>
            </div>
        </div>

        <div id="txtnotary"></div> 
    </form>

<?php
$_SESSION['AddFolder'] = 'Tools';
$_SESSION['AddSearch'] = 'Tools_Notary';
$file_download_path = "/History/Program/" . $addyear . "/Tools/Tools_Notary.txt";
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

        <form action="/Tools/Export/CSV/Notary.php" method="POST">
            <button type="submit" name="export_btn" class="btn-custom">
                <i class="fa fa-file-excel-o"></i> Download CSV
            </button>
        </form>
<!--
        <form action="/Tools/Export/TEXT/Notary.php" method="POST">
            <button type="submit" name="export_btn" class="btn-custom">
                <i class="fa fa-file-text-o"></i> Download TXT
            </button>
        </form>
-->
        <form action="/Tools/Export/SQL/Notary.php" method="POST">
            <button type="submit" name="export_btn" class="btn-custom">
                <i class="fa fa-database"></i> Download SQL File
            </button>
        </form>
		<?php } ?>
    </div>
</div>

</body>
</html>