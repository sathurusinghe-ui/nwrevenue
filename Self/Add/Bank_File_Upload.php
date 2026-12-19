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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
    session_write_close();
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
$_SESSION['today']  = $nowday;

$titlehead = "Setting - Department - Control Account";

$LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; 
$DeptWebRaw = 0;

$sql = "SELECT No, WordE, WordS, WordT, WordH FROM Control_Account_Dept_Prog ORDER BY No";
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
}

// Login Details Log
$ref = $_GET['ref'] ?? '';
if (empty($ref)) {
    $add_Year = date("Y");
    $target_dir = ROOT_PATH_NOT . "History/Dept/" . $add_Year . "/Self/Add/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "Bank_File_Upload.txt";
    
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Bank File Upload: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($LineP[1] ?? 'Bank File Upload', ENT_QUOTES, 'UTF-8'); ?></title>

    <style>
        body {
            background-image: linear-gradient(#d27979, white);
            background-repeat: no-repeat;
            background-attachment: fixed;  
            background-size: cover;
            font-family: Verdana, sans-serif;
            margin: 0;
        }

        * { box-sizing: border-box; }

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

        .style4 {
            font-family: Georgia, "Times New Roman", Times, serif;
            font-size: 18px;
            font-weight: bold;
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
            padding: 10px 20px;
            font-size: 18px;
            border: none;
            cursor: pointer;
            border-radius: 4px;
            margin-top: 15px;
            width: 45%;
        }

        .btn-custom:hover {
            background-color: #45a049;
        }

        .form-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .form-table td {
            padding: 8px;
            vertical-align: middle;
        }
    </style>

    <script>
    function CheckDataPreReg(str, str1){
        let text = document.getElementById(str1).value;
        let index = text.indexOf("<script>");
        let index_1 = text.indexOf(">");
        let index_2 = text.indexOf("<");
        let index_3 = text.indexOf("</");
        
        if (index >= 0 || index_1 >= 0 || index_2 >= 0 || index_3 >= 0) {
            document.getElementById(str1).value = ''; 
            alert("Hi\nPl. Insert Correct Data\n" + text);
        }
    }

    function showPaySlipDetails(str) {
        let container = document.getElementById("txtpayslipdetails");
        if (!container) return;

        if (str === "") {
            container.innerHTML = "";
            return;
        }

        let xmlhttp = window.XMLHttpRequest ? new XMLHttpRequest() : new ActiveXObject("Microsoft.XMLHTTP");
        
        xmlhttp.onreadystatechange = function() {
            if (this.readyState === 4 && this.status === 200) {
                container.innerHTML = this.responseText;
            }
        };

        xmlhttp.open("GET", "/Self/Search/Bank_Certificate_Details_Checked_For_1st_Copy.php?bcserial=" + encodeURIComponent(str), true); 
        xmlhttp.send();
    }

    function closeWin() {
        window.close();
    }
    </script>
</head>
<body>

<?php
include ROOT_PATH_NOT . "Login/header.php";
include ROOT_PATH_NOT . "Login/menuEn.php";
?>

<div id="StafSi" class="container1">
    <div class="columnB">
        <?php if (($marq ?? '') === 'Y'): ?>
            <marquee style="font-family:Cursive; font-size:26pt; color:#ffcc00;" behavior="right" height="50px">
                <?php echo htmlspecialchars(($LineS[1] ?? '') . ' ' . ($LineT[1] ?? '') . ' ' . ($LineE[1] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
            </marquee>
        <?php else: ?>
            <br/>
            <label id="MarqPaththu">
                <span class="style4M"><?php echo htmlspecialchars($LineP[1] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            </label>
        <?php endif; ?>
    </div>

    <form action="/Self/Insert/Bank_File_Upload_Insert.php" method="post" enctype="multipart/form-data" name="Bank_File_Upload">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        
        <table class="form-table">  
            <tr> 
                <td style="width: 20%;" title="<?php echo htmlspecialchars(($LineP[2] ?? '') . ' -> ' . $titlehead . ' - Line 2', ENT_QUOTES, 'UTF-8'); ?>">
                    <label id="FileNoL"><span class="style4"><?php echo htmlspecialchars($LineP[2] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></label> 
                </td> 
                <td style="width: 80%;"> 
                    <input list="accno" name="accno" class="form-control" id="districts" value="" placeholder="<?php echo htmlspecialchars($LineP[3] ?? '', ENT_QUOTES, 'UTF-8'); ?>" style="font-size: 18px; width: 80%;" autocomplete="off">
                    <datalist id="accno">
                        <?php 
                        for ($i = 4; $i <= 9; $i++) {
                            if (!empty($LineP[$i])) {
                                echo "<option value=\"" . htmlspecialchars($LineP[$i], ENT_QUOTES, 'UTF-8') . "\">" . htmlspecialchars($LineP[$i], ENT_QUOTES, 'UTF-8') . "</option>";
                            }
                        }
                        ?>
                    </datalist>
                </td>
            </tr> 

            <?php
            $maxdatea = date("Y-m-d");
            $mdate = date_create($maxdatea);
            date_sub($mdate, date_interval_create_from_date_string("1 days"));
            $maxdate = date_format($mdate, "Y-m-d");
            ?>

            <tr>
                <td> 
                    <label id="bDateL"><span class="style4"><?php echo htmlspecialchars($LineP[10] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></label> 
                </td>
                <td> 
                    <input type="date" name="bdate" id="bdate" max="<?php echo $maxdate; ?>" style="font-size: 18px; width: 80%;" /> 
                </td>
            </tr> 

            <tr>
                <td> 
                    <label id="ImageL"><span class="style4"><?php echo htmlspecialchars($LineP[11] ?? '', ENT_QUOTES, 'UTF-8'); ?></span></label> 
                </td>
                <td> 
                    <input type="file" name="bank_file" id="bank_file" /> 
                </td>
            </tr>
        </table>

        <input type="submit" name="submit" value="Save File" class="btn-custom">
    </form>
</div>

</body>
</html>