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
$inactivity_time = $logofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

$user = $_SESSION['notuse_notsl'] ?? '';
$notuser = $_SESSION['notuse_notsl'] ?? '';
if ($user == '') { 
    header("Location: ".$provwebhttp); 
    exit;
}

$notper = $_SESSION['notper_notsl'] ?? '';
$per = $_SESSION['per_notsl'] ?? '';
$notpro = $_SESSION['notprovince'] ?? '';
$today = $_SESSION['today'] ?? '';
$pswin = $_SESSION['pswin'] ?? '';
$ipadd = $_SESSION['ipadd'] ?? '';
$clientna = $_SESSION['clientna'] ?? '';
$conna = $_SESSION['conna'] ?? '';
$notlang = $_SESSION['notlang'] ?? 'en';
$cityna = $_SESSION['cityna'] ?? '';
$pathspcom = $_SESSION['pathspcom'] ?? '';
$pathsplk = $_SESSION['pathsplk'] ?? '';
$pathspprd = $_SESSION['pathspprd'] ?? '';
$subwebsite = $_SESSION["SubWebSite"] ?? '';
$lang = $notlang; 

$writehistory = $_SESSION['writehistory'] ?? 0;
$weblang = $_SESSION['weblang'] ?? '';

if (isset($_GET['lang'])) { 
    $notlang = test_input($_GET['lang']);
}

if ($notlang == '') { 
    $notlang = 'en';
}

$forms = $provwebhttp.'/Login/home_not.php';

$draftdeed_op_onlineA = ''; $draftdeed_op_online = '';
$appstatus_op_onlineA = ''; $appstatus_op_online = '';
$legalperson_op_onlineA = ''; $legalperson_op_online = '';
$deedtype_op_onlineA = ''; $deedtype_op_online = '';
$level = $_SESSION['landlevel'] ?? ''; 

date_default_timezone_set("Asia/Colombo");
$add_Year = date("Y");
$add_date = date("Y-m-d");
$add_time = date("H:i:s");
$writehistory=0;
// History Writing Logic
if ($writehistory == 0 || $writehistory == '' || $weblang <> $notlang){
    if(!is_dir(ROOT_PATH_NOT ."History/Web/".$add_Year)){
        mkdir(ROOT_PATH_NOT ."History/Web/".$add_Year, 0755, true);
    } 

    $target_dir = ROOT_PATH_NOT ."History/Web/".$add_Year."/";
    $ip_address = $_SERVER['REMOTE_ADDR'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_address = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
    }

    $clientDetails = @json_decode(file_get_contents("http://ipinfo.io/$ip_address/json"));
    $contry_name = $clientDetails->country ?? 'Unknown';
    $city_name = $clientDetails->city ?? 'Unknown';
    $client_name = gethostbyname(gethostname());

    $_SESSION['webip'] = $ip_address;
    $_SESSION['webcn'] = $client_name;
    $_SESSION['webcon'] = $contry_name;
    $_SESSION['webcity'] = $city_name;

    $log_file_path = $target_dir ."Online_Service.txt";
    $txt = "\nLog to Online Service ".$notlang. " by : ".$user." - IP: ".$ip_address." - CN - ".$client_name." - Con - ".$contry_name."-".$city_name."- DT: ".$add_date." - ".$add_time;
    file_put_contents($log_file_path, $txt, FILE_APPEND);

    $writehistory++;
    $_SESSION['writehistory'] = $writehistory;
    $_SESSION['weblang'] = $notlang;

    $formlang = "Online_Service-".$notlang;
    $ipdate = $ip_address."-".$add_date."-".$formlang;
    
    // PDO
    include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";
    $sqlweb = "INSERT INTO WebSite (IPDateForm, IP , CN , Con, City, LogDate, LogTime, LogPage) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    try {
        $stmtWebIns = $pdo_notsl->prepare($sqlweb);
        $stmtWebIns->execute([
            $ipdate, 
            $ip_address, 
            $client_name, 
            $contry_name, 
            $city_name,
    $add_date, 
            $add_time, 
            $formlang
        ]);
        
    } catch (PDOException $e) {
        error_log("Database Error: " . $e->getMessage());
    }
}

// Views Counter
$formlang = "Online_Service-" . $notlang;
$sqlViewDaily = "SELECT COUNT(*) as total FROM WebSite WHERE LogPage = ?";
try {
    $stmtView = $pdo_notsl->prepare($sqlViewDaily);
    $stmtView->execute([$formlang]);
    $rowView = $stmtView->fetch(PDO::FETCH_ASSOC);
    $ViewDaily = $rowView ? $rowView['total'] : 0;
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    $ViewDaily = 0;
}

// Update Handler (POST Request)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["fieldname"])) {
    $fieldid     = test_input($_POST["fieldid"] ?? '');
    $fieldvalue  = test_input($_POST["fieldvalue"] ?? '');
    $fieldname   = test_input($_POST["fieldname"]);

    $allowed_fields = [
        'NotaryFullNameE', 'NotaryFullNameS', 'NotaryFullNameT', 'NICNo', 'EmailAdd', 
        'NotaryAdd1E', 'NotaryAdd1S', 'NotaryAdd1T', 'NotaryAdd2E', 'NotaryAdd2S', 'NotaryAdd2T', 
        'NotaryAdd3E', 'NotaryAdd3S', 'NotaryAdd3T', 'TelNo', 'MobNo'
    ];

    if (in_array($fieldname, $allowed_fields)) {
        try {
            $sqlnot = "SELECT NotaryFullNameS, NotaryFullNameT, NotaryFullNameE FROM Notary_Details WHERE ID = ?";
            $stmtNot = $pdo_notsl->prepare($sqlnot);
            $stmtNot->execute([$fieldid]);
            
            $rownot = $stmtNot->fetch(PDO::FETCH_ASSOC);

            if ($rownot) {
                $notnas = $rownot['NotaryFullNameS'] ?? '';
                $notnat = $rownot['NotaryFullNameT'] ?? '';
                $notnae = $rownot['NotaryFullNameE'] ?? '';

                if ($fieldname == 'NotaryFullNameE') { 
                    $notna = $fieldvalue . " " . $notnas . " " . $notnat; 
                } elseif ($fieldname == 'NotaryFullNameT') { 
                    $notna = $notnae . " " . $notnas . " " . $fieldvalue; 
                } elseif ($fieldname == 'NotaryFullNameS') { 
                    $notna = $notnae . " " . $fieldvalue . " " . $notnat; 
                } else { 
                    $notna = $notnae . " " . $notnas . " " . $notnat; 
                }

                $sqlUp = "UPDATE Notary_Details SET NotaryName = ?, $fieldname = ? WHERE ID = ?";
                $stmtUp = $pdo_notsl->prepare($sqlUp);
                
                if ($stmtUp->execute([$notna, $fieldvalue, $fieldid])) {
                    
                    $notusera = str_replace("/", "_", $notuser);
                    $target_dir_user = ROOT_PATH_NOT . "History/User/20" . substr(date("Y"), 2, 2) . "/";
                    
                    if (!is_dir($target_dir_user)) { 
                        mkdir($target_dir_user, 0755, true); 
                    }

                    $log_text = "\n\nNotary ID : " . $fieldid . "\nEdit notary " . $fieldname . " by : " . $notuser . " - IP: " . $ipadd . " - DT: " . date("Y-m-d") . " - " . date("H:i:s");
                    file_put_contents($target_dir_user . $notusera . ".txt", $log_text, FILE_APPEND);
                }
            }
        } catch (PDOException $e) {
            error_log("Database Error in Update: " . $e->getMessage());
        }
        
    }
}

?>

<!DOCTYPE html>

<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta charset="UTF-8">
    <?php 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/Index_CSS.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/font-awesome.min.css'>";     
    ?>

    <title><?php echo $LineP[2] ?? 'Online Service'; ?></title>

    <style>
        .button { background-color: #04AA6D; border: none; color: white; padding: 1px 1px; text-align: center; text-decoration: none; display: inline-block; font-size: 18px; margin: 1px 1px; cursor: pointer; }
        .button1 { width: 250px; } .button2 { width: 50%; } .button3 { width: 100%; }
        .open-button { background-color: #555; color: white; padding: 5px 10px; border: none; cursor: pointer; opacity: 0.8; font-size: 14px; margin-left: 10px; border-radius: 3px; }
        .form-popup { display: none; position: fixed; top: 150px; left: 50%; transform: translateX(-50%); border: 3px solid #f1f1f1; z-index: 9; width: 450px; }
        .form-container { max-width: 450px; padding: 15px; background-color: #555; color: white; }
        .form-container input[type=text] { width: 100%; padding: 10px; margin: 5px 0 10px 0; border: none; background: #f1f1f1; box-sizing: border-box; }
        .form-container .btn { background-color: #04AA6D; color: white; padding: 10px; border: none; cursor: pointer; width: 100%; margin-bottom:10px; font-size: 16px; }
        .form-container .cancel { background-color: red; }
        .buttona { background-color: #CCAC50; border: none; color: white; padding: 5px 10px; text-align: center; font-family: Georgia, serif; font-size: 20px; cursor: pointer; width: 100%; }

        .clickable-field {
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .clickable-field:hover {
            background-color: #f1f5f9;
            color: #04AA6D;       
            text-decoration: underline dotted; 
        }

    </style>
</head>
<body>

<?php
// Load Web Content

$LineNo = array(""); $LineE = array(""); $LineS = array(""); $LineT = array(""); $LineH = array(""); $LineP = array(""); $LineA = array(""); 

$sql = "SELECT * FROM Web_Online_Service_Notary_Login_Page ORDER BY No";

try {
    $result = $pdo_notsl->query($sql);

    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        array_push($LineNo, $row["No"]);
        array_push($LineE, $row["NameE"]);
        array_push($LineS, $row["NameS"]);
        array_push($LineT, $row["NameT"]);
        array_push($LineH, $row["NameH"]);
        array_push($LineA, $row["LinkA"]);
        
        if ($notlang == 'en') { 
            array_push($LineP, $row["NameE"]); 
        } elseif ($notlang == 'ta') { 
            array_push($LineP, $row["NameT"]); 
        } else { 
            array_push($LineP, $row["NameS"]); 
        }
    }
} catch (PDOException $e) {
    error_log("Database Error in Web_Online_Service_Notary_Login_Page: " . $e->getMessage());
}




echo "<div class='content'>";

echo "<h2 style='text-align: center;'>".($LineP[3] ?? '')."</h2>";

$sql = "SELECT * FROM Notary_Details WHERE UserName = ?";

try {
    $stmtPrd = $pdo_notsl->prepare($sql);
    $stmtPrd->execute([$user]);
    $row = $stmtPrd->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $notid   = $row["ID"];
        $notcode = $row["NotaryCode"];
        $notnic  = $row["NICNo"];
        
        $notna = ($notlang == 'en') ? $row["NotaryFullNameE"] : (($notlang == 'ta') ? $row["NotaryFullNameT"] : $row["NotaryFullNameS"]);
        if ($notna == '') { 
            $notna = $row["NotaryName"]; 
        }
        
        $notadd1 = ($notlang == 'en') ? $row["NotaryAdd1E"] : (($notlang == 'ta') ? $row["NotaryAdd1T"] : $row["NotaryAdd1S"]);
        $notadd2 = ($notlang == 'en') ? $row["NotaryAdd2E"] : (($notlang == 'ta') ? $row["NotaryAdd2T"] : $row["NotaryAdd2S"]);
        $notadd3 = ($notlang == 'en') ? $row["NotaryAdd3E"] : (($notlang == 'ta') ? $row["NotaryAdd3T"] : $row["NotaryAdd3S"]);
        
        $nottel   = $row["TelNo"] ?? '';
        $notmob   = $row["MobNo"] ?? '';
        $notemail = $row["EmailAdd"] ?? '';
    }
} catch (PDOException $e) {
    error_log("Database Error in Notary Fetch: " . $e->getMessage());
}

?>



<table style='width: 80%; margin-left: auto; margin-right: auto; text-align: left; color: black; font-size: 18px;'>
    <tr>
        <td style='width: 25%; font-weight: bold;'>Code:</td> 
        <td><?php echo $notcode; ?></td>
    </tr>
    
    <tr>
        <td style='font-weight: bold;'>NIC:</td> 
        <td class="<?php echo ($notper !== 'Dept') ? 'clickable-field' : ''; ?>" 
            <?php if($notper !== 'Dept') { echo "onclick=\"openForm('$notid', '$notnic', 'NICNo', '', '')\""; } ?>>
            <?php echo $notnic; ?>
        </td>

    </tr>

    <tr>
        <td style='font-weight: bold;'>Name:</td> 
        <td class="<?php echo ($notper !== 'Dept') ? 'clickable-field' : ''; ?>" 
            <?php if($notper !== 'Dept') { 
                $fld = ($notlang=='en') ? 'NotaryFullNameE' : (($notlang=='ta') ? 'NotaryFullNameT' : 'NotaryFullNameS'); 
                echo "onclick=\"openForm('$notid', '$notna', '$fld', '', '')\""; 
            } ?>>
            <?php echo $notna; ?>
        </td>
    </tr>

    <tr>
        <td style='font-weight: bold;'>Address:</td> 
        <td class="<?php echo ($notper !== 'Dept') ? 'clickable-field' : ''; ?>" 
            <?php if($notper !== 'Dept') { 
                $fld = ($notlang=='en') ? 'NotaryAdd1E' : (($notlang=='ta') ? 'NotaryAdd1T' : 'NotaryAdd1S'); 
                echo "onclick=\"openForm('$notid', '$notadd1', '$fld', '', '')\"";
            } ?>>
            <?php echo $notadd1; ?>
        </td>
    </tr>

    <tr>
        <td></td> 
        <td class="<?php echo ($notper !== 'Dept') ? 'clickable-field' : ''; ?>" 
            <?php if($notper !== 'Dept') { 
                $fld = ($notlang=='en') ? 'NotaryAdd2E' : (($notlang=='ta') ? 'NotaryAdd2T' : 'NotaryAdd2S'); 
                echo "onclick=\"openForm('$notid', '$notadd2', '$fld', '', '')\""; 
            } ?>>
            <?php echo $notadd2; ?>
        </td>
    </tr>

    <tr>
        <td></td> 
        <td class="<?php echo ($notper !== 'Dept') ? 'clickable-field' : ''; ?>" 
            <?php if($notper !== 'Dept') { 
                $fld = ($notlang=='en') ? 'NotaryAdd3E' : (($notlang=='ta') ? 'NotaryAdd3T' : 'NotaryAdd3S'); 
                echo "onclick=\"openForm('$notid', '$notadd3', '$fld', '', '')\""; 
            } ?>>
            <?php echo $notadd3; ?>
        </td>
    </tr>

    <tr>
        <td style='font-weight: bold;'>Email:</td> 
        <td class="<?php echo ($notper !== 'Dept') ? 'clickable-field' : ''; ?>" 
            <?php if($notper !== 'Dept') { echo "onclick=\"openForm('$notid', '$notemail', 'EmailAdd', '', '')\""; } ?>>
            <?php echo $notemail; ?>
        </td>
    </tr>

    <tr>
        <td style='font-weight: bold;'>Tel No (Fixed):</td> 
        <td class="<?php echo ($notper !== 'Dept') ? 'clickable-field' : ''; ?>" 
            <?php if($notper !== 'Dept') { echo "onclick=\"openForm('$notid', '$nottel', 'TelNo', '', '')\""; } ?>>
            <?php echo $nottel; ?>
        </td>
    </tr>

    <tr>
        <td style='font-weight: bold;'>Tel No (Mob):</td> 
        <td class="<?php echo ($notper !== 'Dept') ? 'clickable-field' : ''; ?>" 
            <?php if($notper !== 'Dept') { echo "onclick=\"openForm('$notid', '$notmob', 'MobNo', '', '')\""; } ?>>
            <?php echo $notmob; ?>
        </td>
    </tr>

</table>

<table style='width:100%; margin-top:20px;'>
    <tr><td><button class='button button3'><form action='/Self/Add/index.php?lang=<?php echo $notlang; ?>' method='post' target='_blank'><input type='submit' value='<?php echo $LineP[5] ?? 'Add'; ?>' class='buttona'></form></button></td></tr>
    <tr><td><button class='button button3'><form action='/Self/With_Opinion.php?lang=<?php echo $notlang; ?>' method='post' target='_blank'><input type='submit' value='<?php echo $LineP[6] ?? 'Opinion'; ?>' class='buttona'></form></button></td></tr>
    <tr><td><button class='button button3'><form action='/Self/Edit/index.php?lang=<?php echo $notlang; ?>' method='post' target='_blank'><input type='submit' value='<?php echo $LineP[7] ?? 'Edit'; ?>' class='buttona'></form></button></td></tr>
    <tr><td><button class='button button3'><form action='/Self/Print/index.php?lang=<?php echo $notlang; ?>' method='post' target='_blank'><input type='submit' value='<?php echo $LineP[8] ?? 'Print'; ?>' class='buttona'></form></button></td></tr>
    <tr><td><button class='button button3'><form action='/opinion/index.php?lang=<?php echo $notlang; ?>' method='post' target='_blank'><input type='submit' value='<?php echo $LineP[9] ?? 'Print'; ?>' class='buttona'></form></button></td></tr>
    <tr><td><button class='button button3'><form action='/Report/Add/index.php?lang=<?php echo $notlang; ?>' method='post' target='_blank'><input type='submit' value='<?php echo $LineP[10] ?? 'Print'; ?>' class='buttona'></form></button></td></tr>
    <tr><td><button class='button button3'><form action='/Report/Monthly_List.php?lang=<?php echo $notlang; ?>' method='post' target='_blank'><input type='submit' value='<?php echo $LineP[11] ?? 'Print'; ?>' class='buttona'></form></button></td></tr>
</table>

<table style='width: 70%; margin-left: auto; margin-right: auto; margin-top: 20px;'>
    <form action='' method='post'>
        <tr><td style='text-align: center; color: black;'>Your System Auto Logoff After <input type='number' name='logofftime' value='<?php echo $logofftime; ?>' min='10' max='60'> Min. <input type='submit' name='send' value='Set Auto Logoff Time'></td></tr>
    </form>

    <tr><td style='text-align: center; padding: 20px;'><a href='/Login/Logout.php'><img src='/Icon/Logout/logout.jpg' alt='Logout' style='width:50px;'><br>Logout</a></td></tr>
</table>
</div>

<?php 
/*if ($notlang == 'en') { include ROOT_PATH_NOT ."Web/FooterEn.php"; }
elseif ($notlang == 'ta') { include ROOT_PATH_NOT ."Web/FooterTa.php"; }
else { include ROOT_PATH_NOT ."Web/FooterSi.php"; }*/
?>

<div class="form-popup" id="myForm">
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="form-container">
        <h3>Edit Details</h3>
        <input type="hidden" name="fieldid" id="fieldid">
        <input type="hidden" name="fieldname" id="fieldname">
        <label id="fieldlabel"></label>
        <input type="text" name="fieldvalue" id="fieldvalue">
        <button type="submit" class="btn">Save Changes</button>
        <button type="button" class="btn cancel" onclick="closeForm()">Close</button>
    </form>

</div>


<script>
function openForm(id, val, name, str3, str4) {
    document.getElementById("myForm").style.display = "block";
    document.getElementById("fieldid").value = id;
    document.getElementById("fieldname").value = name;
    document.getElementById("fieldvalue").value = val;
    document.getElementById("fieldlabel").innerHTML = "Editing " + name;
}

function closeForm() {
    document.getElementById("myForm").style.display = "none";
}

</script>
</body>
</html>