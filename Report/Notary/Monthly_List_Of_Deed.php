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
$_SESSION['totime'] = $nowtime;
$_SESSION['today'] = $nowday;
$_SESSION['Monthly_List_SNO']    = 0;
$_SESSION['Monthly_List_cumbaldeed'] = 0;  
$_SESSION['Monthly_List_cumbalsdpc'] = 0;  
$_SESSION['Monthly_List_cumbalsdcg'] = 0;  

// Login Details Log
$ref = $_GET['ref'] ?? '';
if (empty($ref)) {
    $add_Year = date("Y");
    $target_dir = ROOT_PATH_NOT . "History/Dept/" . $add_Year . "/Report/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "Monthly_List_Of_Deed.txt";
    
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to Monthly List Of Deed: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
               " by :  - IP: " . ($ipadd ?? 'No IP') . 
               " - CN - " . ($clientna ?? '') . 
               " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
               " - DT: " . $nowday . " - " . $nowtime;
            
        fwrite($myfile, $txt);
        fclose($myfile);
    }
}

// Form Submission Handling
if (isset($_POST['btnSubmit'])) {
    $_SESSION['Monthly_List_not']          = test_input($_POST['not'] ?? '');
    $_SESSION['Monthly_List_sdeeddate']    = test_input($_POST['sdeeddate'] ?? '');
    $_SESSION['Monthly_List_edeeddate']    = test_input($_POST['edeeddate'] ?? '');
    $_SESSION['Monthly_List_slandregdate'] = test_input($_POST['slandregdate'] ?? '');
    $_SESSION['Monthly_List_elandregdate'] = test_input($_POST['elandregdate'] ?? '');
    $_SESSION['Monthly_List_noofraw']      = test_input($_POST['noofraw'] ?? 0);
    $_SESSION['Monthly_List_pageno']       = 0;
    $_SESSION['Monthly_List_SNO']          = 0;
    $_SESSION['Monthly_List_cumbaldeed']   = 0;
    $_SESSION['Monthly_List_cumbalsdpc']   = 0;
    $_SESSION['Monthly_List_cumbalsdcg']   = 0;
    
    header("Location: /Report/Notary/Notary_Monthly_List.php");
    exit();
}

$titlehead = "Setting - Notary - Monthly List Of Deed";

$LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineA = []; $LineP = []; 

$sql  = "SELECT * FROM Monthly_List_Of_Deed_Dept_Prog ORDER BY ID";
$stmt = $pdo_notsl->prepare($sql);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $LineE[] = $row["WordE"];
        $LineS[] = $row["WordS"];
        $LineT[] = $row["WordT"];
        $LineH[] = $row["WordH"];
        $LineA[] = $row["LinkA"];
        
        if ($lang === 'si') {
            $LineP[] = $row["WordS"];
        } elseif ($lang === 'ta') {
            $LineP[] = $row["WordT"];
        } else {
            $LineP[] = $row["WordE"];
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php
    if ($lang == 'si') { echo "<title>" . htmlspecialchars($LineS[1] ?? '') . "</title>"; }
    else if ($lang == 'ta') { echo "<title>" . htmlspecialchars($LineT[1] ?? '') . "</title>"; }
    else { echo "<title>" . htmlspecialchars($LineE[1] ?? '') . "</title>"; }
?>

<style type="text/css">
.container1 {
  padding: 15px;
  width: 80%;
  max-width: 950px;
  margin: auto;
}

.style3 {
  font-family: Georgia, "Times New Roman", Times, serif;
  font-size: 18px;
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

body {
  background-image: linear-gradient(#d27979, white);
  background-repeat: no-repeat;
  background-attachment: fixed;  
  background-size: cover;
  font-family: Verdana, sans-serif;
  margin: 0;
}

#StafSi { background-image: linear-gradient(#144faa, #ff6006); }

* { box-sizing: border-box; }

.btn-custom {
  background-color: #4CAF50;
  color: white;
  padding: 10px 20px;
  font-size: 16px;
  border: none;
  cursor: pointer;
  border-radius: 4px;
  margin-top: 15px;
}

.btn-custom:hover {
  background-color: #45a049;
}
</style>
</head>

<body>

<?php
if (empty($offuser)) { header("Location: /index.php"); exit; }

$forms = $provwebhttp . 'Report/Notary/Monthly_List_Of_Deed.php';
    
if ($lang == 'si' || $lang == 'ta') {
    include ROOT_PATH_NOT . "Login/header.php";
    include ROOT_PATH_NOT . "Login/menuEn.php";
} else {
    include ROOT_PATH_NOT . "Login/header.php";
    include ROOT_PATH_NOT . "Login/menuEn.php";
}

echo "<div id='StafSi' class='container1'>";
echo " <div class='columnB'>";
if (($marq ?? '') == 'Y') {
    echo "<marquee style='font-family:Cursive;font-size:26pt;color:#ffcc00;' behavior='right' height='50px'>";
    echo " " . ($LineS[1] ?? '') . " " . ($LineT[1] ?? '') . " " . ($LineE[1] ?? '');
    echo "</marquee>";
} else {
    echo "<br/>";
    echo "<label id='MarqPaththu'><span class='style4M'>" . htmlspecialchars($LineP[1] ?? '') . "</span></label>";
}
echo "</div>";
?>

<form action="" method="post" id="Monthly_List_Of_Deed" name="Monthly_List_Of_Deed" target="_blank">

    <table border="0" style="width: 100%;">
        <tr> 
            <td style="width: 20%;"> 
                <label id="officeL" title="<?php echo ($LineP[2] ?? '') ." -> ".$titlehead." - Line 2"; ?>" > <span class="style3"> <?php echo htmlspecialchars($LineP[2] ?? 'Notary Name'); ?></span></label> 
            </td>
            <?php if (in_array($offper, ['DeptSup', 'DeptAdm', 'DeptOff', 'LandAdm', 'LandOff'])): ?>
                <td colspan="2">
                    <input list="notnas" id="not" name="not" class="form-control" style="font-size: 16px; width: 95%; padding: 6px;" placeholder="<?php echo htmlspecialchars($LineP[3] ?? 'Search Notary...'); ?>">
                    <datalist id="notnas">
                        <?php
                        $sql = "SELECT NotaryName FROM Notary_Details WHERE NotaryCode <> '' ORDER BY NotaryNameE";
                        $stmt = $pdo_notsl->query($sql);
                        while ($row1 = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            if (!empty($row1['NotaryName'])) {
                                echo "<option value='" . htmlspecialchars($row1['NotaryName'], ENT_QUOTES, 'UTF-8') . "'></option>";
                            }
                        }
                        ?>
                    </datalist>
                </td>
            <?php else: ?>
                <?php
                $sqloff = "SELECT NotaryCode, NotaryName FROM Notary_Details WHERE UserName = :offuser";
                $stmt = $pdo_notsl->prepare($sqloff);
                $stmt->execute([':offuser' => $offuser]);
                $rowoff = $stmt->fetch(PDO::FETCH_ASSOC);

                $notno = $rowoff['NotaryCode'] ?? '';
                $notname = $rowoff['NotaryName'] ?? '';
                ?>
                <td colspan="2"> 
                    <select name="not" class="form-control" style="font-size: 15px; width: 95%; padding: 6px;">
                        <?php if (!empty($notno) && !empty($notname)): ?>
                            <option value="<?php echo htmlspecialchars($notno, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($notname, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php else: ?>
                            <option value="00"><?php echo htmlspecialchars($LineP[3] ?? 'Select', ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endif; ?>
                    </select> 
                </td>
            <?php endif; ?>
        </tr>

        <?php
        $syear = date("Y");
        $smon  = date("m");
        $mindate = '2023-11-01';
        $sdate   = $syear . '-' . $smon . '-01';
        $edate   = date("Y-m-d");
        ?>

        <tr> 
            <td style="width: 20%;"></td> 
            <td style="width: 40%;" title="<?php echo ($LineP[4] ?? '') ." -> ".$titlehead." - Line 4"; ?>"> <span class="style3"><?php echo htmlspecialchars($LineP[4] ?? 'Start Date'); ?></span></td> 
            <td style="width: 40%;" title="<?php echo ($LineP[5] ?? '') ." -> ".$titlehead." - Line 5"; ?>" ><span class="style3"><?php echo htmlspecialchars($LineP[5] ?? 'End Date'); ?></span></td> 
        </tr> 

        <tr> 
            <td><span class="style3" title="<?php echo ($LineP[6] ?? '') ." -> ".$titlehead." - Line 6"; ?>" ><?php echo htmlspecialchars($LineP[6] ?? 'Deed Date'); ?></span></td> 
            <td><input type="date" name="sdeeddate" id="sdeeddate" value="<?php echo $sdate; ?>" style="font-size: 16px; width: 90%;" min="<?php echo $mindate; ?>" required /></td>
            <td><input type="date" name="edeeddate" id="edeeddate" value="<?php echo $edate; ?>" style="font-size: 16px; width: 90%;" min="<?php echo $mindate; ?>" required /></td> 
        </tr> 

        <tr> 
            <td><span class="style3" title="<?php echo ($LineP[10] ?? '') ." -> ".$titlehead." - Line 10"; ?>" ><?php echo htmlspecialchars($LineP[10] ?? 'Rows Per Page'); ?></span></td> 
            <td colspan="2">
                <input type="number" step="1" name="noofraw" id="noofraw" value="<?php echo htmlspecialchars($LineP[11] ?? '25'); ?>" style="font-size: 16px; width: 30%;" />
            </td> 
        </tr> 
    </table>

    <br />
    <button type="submit" name="btnSubmit" class="btn-custom">Get Result</button>
</form>

</div>

</body>
</html>