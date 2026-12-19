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

$user = $_SESSION['offuse_sd'] ?? '';
$notuser = $_SESSION['offuse_sd'] ?? '';
if ($notuser == '') { 
    header("Location: ".$provwebhttp); 
    exit;
}
      
$notper = $_SESSION['offper_sd'] ?? '';


    $my_id = $_SESSION['my_id'] ?? '';
    $arrivaltime = $_SESSION['totime'] ?? '';
    $arrivaldate = $_SESSION['today'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
    $notlang = $_SESSION['offlang_sd'] ?? '';
    $marq = $_SESSION['marq'] ?? '';
    
    $tempno = $_SESSION['tempno'] ?? '';
    
    $NID =''; $mediam='';

    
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
        
        $file_path = $target_dir . "Online_SD_Pay_in_Slip.txt";
        $myfile = fopen($file_path, "a");
        
        if ($myfile) {
            $txt = PHP_EOL . "Log to Online SD Pay in Slip: " . ($notuser ?? 'Unknown') . " " . ($lang ?? '') . 
                   " by :  - IP: " . ($ipadd ?? 'No IP') . 
                   " - CN - " . ($clientna ?? '') . 
                   " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
                   " - DT: " . ($add_date ?? date("Y-m-d")) . " - " . ($add_time ?? date("H:i:s"));
                
            fwrite($myfile, $txt);
            fclose($myfile);
        } else {
            error_log("Unable to write web history log to: " . $file_path);
        }
        
        $writehistory = $writehistory +1;
        $_SESSION['writehistory']=$writehistory;
        $_SESSION['weblang']=$lang;
        
        // Save View to Data base
        $formlang = "Online_SD_Pay_in_Slip-".$lang;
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
    $formlang = "Online_SD_Pay_in_Slip-".$lang;
    
    $sqlViewDaily = "SELECT COUNT(*) FROM WebSite WHERE LogPage = :formlang";
    if ($stmtViewDaily = $pdo_notsl->prepare($sqlViewDaily)) {
        $stmtViewDaily->bindParam(':formlang', $formlang, PDO::PARAM_STR);
        
        if ($stmtViewDaily->execute()) {
            $ViewDaily = $stmtViewDaily->fetchColumn();
        }
    }

        
   /////////////////////////////////////////////////////////////////
    $titlehead = "Setting - Notary - Bank Certificate";
    
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $DeptWebRaw = 0;
    
    $sql = "SELECT No, WordE, WordS, WordT, WordH, LinkA FROM Bank_Certificate_Dept_Prog ORDER BY No";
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
        echo "0 results - Bank Certificate";
    }


  //Number Reader 
    $NumS = []; 
    $sql = "SELECT Word FROM number_reader_details_data_entry WHERE Lang='S' ORDER BY No";
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();
    
    $NumS = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($NumS)) {
        echo "0 results - S-Number_Reader_Details_Data_Entry";
    }
    
    $NumE = []; 
    $sql = "SELECT Word FROM number_reader_details_data_entry WHERE Lang='E' ORDER BY No";
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();
    
    $NumE = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($NumS)) {
        echo "0 results - E-Number_Reader_Details_Data_Entry";
    }
    
    $NumT = []; 
    $sql = "SELECT Word FROM number_reader_details_data_entry WHERE Lang='T' ORDER BY No";
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute();
    
    $NumT = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($NumS)) {
        echo "0 results - T-Number_Reader_Details_Data_Entry";
    }



// --- PHP Backend: AJAX ඉල්ලීමක් ලැබුණු විට ක්‍රියාත්මක වන කොටස ---
if (isset($_GET['action']) && $_GET['action'] == 'convert' && isset($_GET['number'])) {
    header('Content-Type: application/json');
    
    // විශාල ඉලක්කම් සඳහා float හෝ string ලෙස අගය ලබා ගැනීම (Int overflow මඟ හැරීමට)
    $number_str = filter_var($_GET['number'], FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    $number = floatval($number_str);
    
    $current_lang = $notlang ?? 'si'; 
   // $current_lang = 'en';
    $word_result = "";
    if ($current_lang == 'en') {
        $word_result = numToEnglish($number);
    } else if ($current_lang == 'ta') {
        $word_result = numToTamil($number);
    } else {
        $word_result = numToSinhala($number); // Default සිංහල
    }
    
    $response = [
        'result' => $word_result
    ];
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// ==========================================
// 1. ඕනෑම ඉලක්කමක් ඉංග්‍රීසි අකුරට හැරවීමේ ශ්‍රිතය (Up to Billions)
// ==========================================
function numToEnglish($num) {
    if ($num == 0) return "Zero";
    
    $num = floor($num); // පූර්ණ සංඛ්‍යාව පමණක් ගැනීම
    
    $ones = array("", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine", "Ten", 
                  "Eleven", "Twelve", "Thirteen", "Fourteen", "Fifteen", "Sixteen", "Seventeen", "Eighteen", "Nineteen");
    $tens = array("", "", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety");
    
    $words = "";
    
    if ($num >= 1000000000) {
        $words .= numToEnglish(floor($num / 1000000000)) . " Billion ";
        $num %= 1000000000;
    }
    if ($num >= 1000000) {
        $words .= numToEnglish(floor($num / 1000000)) . " Million ";
        $num %= 1000000;
    }
    if ($num >= 1000) {
        $words .= numToEnglish(floor($num / 1000)) . " Thousand ";
        $num %= 1000;
    }
    if ($num >= 100) {
        $words .= numToEnglish(floor($num / 100)) . " Hundred ";
        $num %= 100;
    }
    if ($num > 0) {
        if ($num < 20) {
            $words .= $ones[$num];
        } else {
            $words .= $tens[floor($num / 10)];
            if ($num % 10 > 0) {
                $words .= "-" . $ones[$num % 10];
            }
        }
    }
    return trim($words);
}

function numToSinhala($num) {
    if ($num == 0) return "බිංදුව";
    
    $num = floor($num);
    
    $ones = array("", "එක", "දෙක", "තුන", "හතර", "පහ", "හය", "හත", "අට", "නවය", "දහය", 
                  "එකොළහ", "දොළහ", "දහතුන", "දහහතර", "පහළොව", "දහසය", "දහහත", "දහඅට", "දහනවය");
    $tens_combined = array("", "", "විසි", "තිස්", "හතළිස්", "පනස්", "හැට", "හැත්තෑ", "අසූ", "අනූ");
    $tens_exact = array("", "", "විස්ස", "තිහ", "හතළිහ", "පනහ", "හැට", "හැත්තෑව", "අසූව", "අනූව");
    
    $words = "";
    
    if ($num >= 1000000000) {
        $billions = floor($num / 1000000000);
        // බිලියන වලට පෙර එන අගය විශේෂණ රූපයට හැරවීම
        $words .= numToSinhalaModifier($billions) . " බිලියන ";
        $num %= 1000000000;
    }
    if ($num >= 1000000) {
        $millions = floor($num / 1000000);
        // මිලියන වලට පෙර එන අගය විශේෂණ රූපයට හැරවීම
        $words .= numToSinhalaModifier($millions) . " මිලියන ";
        $num %= 1000000;
    }
    if ($num >= 1000) {
        $thousands = floor($num / 1000);
        // දහස් වලට පෙර එන අගය විශේෂණ රූපයට හැරවීම
        $words .= numToSinhalaModifier($thousands) . "දහස් ";
        $num %= 1000;
    }
    if ($num >= 100) {
        $hundreds = floor($num / 100);
        // සිය වලට පෙර එන අගය විශේෂණ රූපයට හැරවීම
        $words .= numToSinhalaModifier($hundreds) . "සිය ";
        $num %= 100;
    }
    if ($num > 0) {
        if ($num < 20) {
            $words .= $ones[$num];
        } else {
            if ($num % 10 == 0) {
                $words .= $tens_exact[floor($num / 10)];
            } else {
                $words .= $tens_combined[floor($num / 10)] . $ones[$num % 10];
            }
        }
    }
    return trim($words);
}

// =========================================================
// 2. සිංහල ව්‍යාකරණානුකූල විශේෂණ රූපය ලබාදෙන ශ්‍රිතය (Modifier)
// =========================================================
function numToSinhalaModifier($num) {
    $num = floor($num);
    
    // 1 සිට 19 දක්වා විශේෂණ රූප (Adjectival Forms)
    $modifiers_1_19 = array(
        0 => "", 1 => "එක්", 2 => "දෙ", 3 => "තුන්", 4 => "හතර", 5 => "පස්", 
        6 => "හය", 7 => "හත්", 8 => "අට", 9 => "නව", 10 => "දස", 
        11 => "එකොළොස්", 12 => "දොළොස්", 13 => "දහතුන්", 14 => "දහහතර", 
        15 => "පහළොස්", 16 => "දහසය", 17 => "දහහත්", 18 => "දහඅට", 19 => "දහනව"
    );
    
    if ($num < 20) {
        return $modifiers_1_19[$num] ?? "";
    }
    
    // 20 සිට 99 දක්වා විශේෂණ රූප
    if ($num >= 20 && $num < 100) {
        $tens_combined = array("", "", "විසි", "තිස්", "හතළිස්", "පනස්", "හැට", "හැත්තෑ", "අසූ", "අනූ");
        $t = floor($num / 10);
        $o = $num % 10;
        
        if ($o == 0) {
            return $tens_combined[$t];
        } else {
            return $tens_combined[$t] . " " . numToSinhalaModifier($o);
        }
    }
    
    // 100 ට වැඩි සංඛ්‍යා සඳහා නැවතත් මුල සිට විශේෂණ රූප සැකසීම
    return numToSinhala($num);
}

// සිංහලෙන් විශාල සංඛ්‍යා සඳහා උපකාරක ශ්‍රිතය (Base names)
function numToSinhalaBase($num) {
    $bases = array("", "එක්", "දෙක", "තුන්", "හාර", "පන්", "හය", "හත්", "අට", "නව");
    if ($num < 10) {
        return $bases[$num];
    }
    return numToSinhala($num);
}

// ==========================================
// 3. ඕනෑම ඉලක්කමක් දෙමළ අකුරට හැරවීමේ ශ්‍රිතය (මිලියන/බිලියන දක්වා)
// ==========================================
function numToTamil($num) {
    if ($num == 0) return "பூஜ்யம்";
    
    $num = floor($num);
    
    $ones = array("", "ஒன்று", "இரண்டு", "மூன்று", "நான்கு", "ஐந்து", "ஆறு", "ஏழு", "எட்டு", "ஒன்பது", "பத்து",
                  "பதினொன்று", "பன்னிரண்டு", "பதின்மூன்று", "பதினான்கு", "பதினைந்து", "பதினாறு", "பதினேழு", "பதினெட்டு", "பத்தொன்பது");
    $tens_combined = array("", "", "இருபத்து ", "முப்பத்து ", "நாற்பத்து ", "ஐம்பத்து ", "அறுபத்து ", "எழுபத்து ", "எண்பத்து ", "தொண்ணூற்று ");
    $tens_exact = array("", "", "இருபது", "முப்பது", "நாற்பது", "ஐம்பது", "அறுபது", "எழுபது", "எண்பது", "தொண்ணூறு");
    
    $words = "";
    
    if ($num >= 1000000000) {
        $billions = floor($num / 1000000000);
        $words .= numToTamil($billions) . " பில்லியன் ";
        $num %= 1000000000;
    }
    if ($num >= 1000000) {
        $millions = floor($num / 1000000);
        $words .= numToTamil($millions) . " மில்லியன் ";
        $num %= 1000000;
    }
    if ($num >= 1000) {
        $thousands = floor($num / 1000);
        $words .= ($thousands == 1 ? "ஆயிரத்து " : numToTamil($thousands) . " ஆயிரம் ");
        $num %= 1000;
    }
    if ($num >= 100) {
        $hundreds = floor($num / 100);
        $words .= ($hundreds == 1 ? "நூறு " : numToTamil($hundreds) . " நூறு ");
        $num %= 100;
    }
    if ($num > 0) {
        if ($num < 20) {
            $words .= $ones[$num];
        } else {
            if ($num % 10 == 0) {
                $words .= $tens_exact[floor($num / 10)];
            } else {
                $words .= $tens_combined[floor($num / 10)] . $ones[$num % 10];
            }
        }
    }
    return trim($words);
}
?>


<style type="text/css">
.container1 { padding: 1px; width: 80%; max-width: 950px; margin: auto; }
body { background-image: linear-gradient(#d27979, white); background-repeat: no-repeat; background-attachment: fixed; background-size: cover; }
#StafSi { background-image: linear-gradient(#144faa, #ff6006); }
.req_s { color: #FF0000; }
.collapsible { background-color: #cc00cc; color: white; cursor: pointer; padding: 18px; width: 100%; border: none; text-align: left; outline: none; font-size: 20px; }
.active, .collapsible:hover { background-color: #660066; }
.collapsible:after { content: '\002B'; color: white; font-weight: bold; float: right; margin-left: 5px; }
.active:after { content: "\2212"; }
.contentcol { padding: 0 18px; display: none; overflow: hidden; background-color: #f1f1f1; font-size: 18px; }
.buttonnext { display: block; width: 100%; padding: 12px 20px; font-size: 16px; font-weight: bold; border: none; border-radius: 5px; cursor: pointer; box-sizing: border-box; background-color: #007bff; color: white; transition: background 0.3s; margin-top: 15px; }
.buttonnext:hover { background-color: #0056b3; }
.buttonadd { display: inline-block; background-color: #28a745; width: 25%; color: white; padding: 10px 15px; font-size: 15px; font-weight: bold; border: none; border-radius: 4px; cursor: pointer; margin-bottom: 15px; }
.buttonadd:hover { background-color: #218838; }
.buttonremove { background-color: #dc3545; color: white; padding: 5px 10px; font-size: 12px; border: none; border-radius: 3px; cursor: pointer; float: right; }
.seller-block { background: rgba(255, 255, 255, 0.9); padding: 15px; border-radius: 5px; margin-bottom: 15px; border-left: 5px solid #660050; }
</style>



 
 
<!DOCTYPE html>
<html>
    
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" charset="UTF-8">

<?php
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/first.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/select2.min.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/chosen.min.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/Index_CSS.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/font-awesome.min.css'>"; 
    
    echo "<script src=\"" . $provwebhttp . "/CSS/jquery.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/chosen.jquery.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/select2.min.js\"></script>";
    
    if (isset($_GET['lang']) ) { $lang= $_GET['lang'];}
    $_SESSION['lang'] = $lang;
    echo "<title> $LineP[2] </title>"; 
?>


<script language="javascript">
  
    var message="This function is not allowed here.";
    function clickIE4(){
        if (event.button==2){
            alert(message);
            return false;
        }
    }
    function clickNS4(e){
        if (document.layers||document.getElementById&&!document.all){
            if (e.which==2||e.which==3){
                alert(message);
                return false;
            }
        }
    }
    if (document.layers){
        document.captureEvents(Event.MOUSEDOWN);
        document.onmousedown=clickNS4;
    }
    else if (document.all&&!document.getElementById){
        document.onmousedown=clickIE4;
    }
    document.oncontextmenu=new Function("alert(message);return false;")
    


function DisplayMultiLineMessage(str, str1, str2, str3) {
    if (str=='S') { var jj=<?php echo json_encode($LineS ); ?>; }
    if (str=='T') { var jj=<?php echo json_encode($LineT ); ?>; }
    if (str=='E') { var jj=<?php echo json_encode($LineE ); ?>; }

    var newLine = "\r\n"
    var message = jj[23];

    message += newLine;
    message += jj[27] + ' - ' + str1;

    message += newLine;
    message += jj[28] + ' - ' + str2;

    message += newLine;
    message += jj[12] + ' - ' + str3;

    if (str1 == "") {}
    else{ alert(message);}
}

function ShowDeedValueSD() {
    var greeting;
    var lv= Number(document.getElementById("lessa").value);
    var lp= Number(document.getElementById("lessperca").value);
    var mv= Number(document.getElementById("morea").value);
    var mp= Number(document.getElementById("moreperca").value);
    var av= Number(document.getElementById("deedvalue").value);
    var fv= Number(document.getElementById("fiexda").value);

    if (lp == 0 || mp == 0) {
        greeting = (lv/100)+fv;
    }
    else {
        if (av < lv+1) {
            greeting =(Math.ceil(av/100))*lp +fv; }   
        else {
            greeting =(Math.ceil((av-lv)/mv))*mp +(lv/100)*lp+fv; }
    }
    document.getElementById("sd").value = greeting;
    
    // 1. දත්ත ඇතුළත් කරන්න
var numInput = document.getElementById('sd');
numInput.value = greeting; 

// 2. Event එක බලෙන්ම Trigger කරන්න (මඟහැරුණු AJAX එක වැඩ කරන්න ගන්නේ මෙතැනදීයි)
var event = new Event('input', { bubbles: true });
numInput.dispatchEvent(event);
}

</script>

</head>
<body>
    
<?php
	$forms = $provwebhttp.'Self/Add/Online_PaySlip_SD_Details.php';
    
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
    
    $sql_Not_Deed = "SELECT PreReg, DeedNotary, DeedNotaryAddress, DeedNotaryMob, DeedNotaryEmail, DeedNo, DeedDate, DeedType, GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, GtorTel, GtorMob, GtorEmail, GteeNIC, GteeName, GteeAdd1, GteeAdd2, GteeAdd3, GteeTel, GteeMob, GteeEmail FROM Pay_Slip_Temp WHERE ID = :my_id LIMIT 1";

    if ($stmt_Not_Deed = $pdo_notsl->prepare($sql_Not_Deed)) {
        $stmt_Not_Deed->bindParam(':my_id', $my_id, PDO::PARAM_STR);
        
        if ($stmt_Not_Deed->execute()) {
            $row_Not_Deed = $stmt_Not_Deed->fetch(PDO::FETCH_ASSOC);
            
            if ($row_Not_Deed) {
                $prereg_Not_Deed = $row_Not_Deed["PreReg"];
                $notname_Not_Deed = $row_Not_Deed["DeedNotary"];
                $notadd_Not_Deed = $row_Not_Deed["DeedNotaryAddress"];
                $notmob_Not_Deed = $row_Not_Deed["DeedNotaryMob"];
                $notemail_Not_Deed = $row_Not_Deed["DeedNotaryEmail"];
                $deedno_Not_Deed = $row_Not_Deed["DeedNo"];
                $deeddate_Not_Deed = $row_Not_Deed["DeedDate"];
                $deedtype_Not_Deed = $row_Not_Deed["DeedType"];
                
                $gtor_nic_Not_Deed = $row_Not_Deed["GtorNIC"];
                $gtor_name_Not_Deed = $row_Not_Deed["GtorName"];
                $gtor_add1_Not_Deed = $row_Not_Deed["GtorAdd1"];
                $gtor_add2_Not_Deed = $row_Not_Deed["GtorAdd2"];
                $gtor_add3_Not_Deed = $row_Not_Deed["GtorAdd3"];
                $gtor_tel_Not_Deed = $row_Not_Deed["GtorTel"];
                $gtor_email_Not_Deed = $row_Not_Deed["GtorEmail"];
                $gtor_mob_Not_Deed = $row_Not_Deed["GtorMob"];
                
                $gtee_nic_Not_Deed = $row_Not_Deed["GteeNIC"];
                $gtee_name_Not_Deed = $row_Not_Deed["GteeName"];
                $gtee_add1_Not_Deed = $row_Not_Deed["GteeAdd1"];
                $gtee_add2_Not_Deed = $row_Not_Deed["GteeAdd2"];
                $gtee_add3_Not_Deed = $row_Not_Deed["GteeAdd3"];
                $gtee_tel_Not_Deed = $row_Not_Deed["GteeTel"];
                $gtee_email_Not_Deed = $row_Not_Deed["GteeEmail"];
                $gtee_mob_Not_Deed = $row_Not_Deed["GteeMob"];
                
            } else {
                $prereg_Not_Deed = '';
                $notname_Not_Deed = '';
                $notadd_Not_Deed = '';
                $notmob_Not_Deed = '';
                $notemail_Not_Deed = '';
                $deedno_Not_Deed = '';
                $deeddate_Not_Deed = '';
                $deedtype_Not_Deed = '';
                $gtor_nic_Not_Deed = '';
                $gtor_name_Not_Deed = '';
                $gtor_add1_Not_Deed = '';
                $gtor_add2_Not_Deed = '';
                $gtor_add3_Not_Deed = '';
                $gtor_tel_Not_Deed = '';
                $gtor_email_Not_Deed = '';
                $gtor_mob_Not_Deed = '';
                $gtee_nic_Not_Deed = '';
                $gtee_name_Not_Deed = '';
                $gtee_add1_Not_Deed = '';
                $gtee_add2_Not_Deed = '';
                $gtee_add3_Not_Deed = '';
                $gtee_tel_Not_Deed = '';
                $gtee_email_Not_Deed = '';
                $gtee_mob_Not_Deed = '';
            }
        }
    }
    
     $sql_dt = "SELECT * FROM deed_type WHERE Code = :deedtype LIMIT 1";

    if ($stmt_dt = $pdo_notsl->prepare($sql_dt)) {
        $stmt_dt->bindParam(':deedtype', $deedtype_Not_Deed, PDO::PARAM_STR);
        
        if ($stmt_dt->execute()) {
            $row_dt = $stmt_dt->fetch(PDO::FETCH_ASSOC);
            
            if ($row_dt) {
                if ($lang == 'en'){ $nature_Not_Deed = $row_dt['NatureE'];}
                else if ($lang == 'ta'){ $nature_Not_Deed = $row_dt['NatureT'];}
                else { $nature_Not_Deed = $row_dt['NatureS'];}
                $less = $row_dt['Less'];
                $lessperc = $row_dt['LessPerc'];
                $more = $row_dt['More'];
                $moreperc = $row_dt['MorePerc'];
                $fixed = $row_dt['Fixd'];
            } else {
                $nature_Not_Deed = '';
            }
        }
    }

    
    echo "<div id='txtSDRate'>";
    echo "<input type='hidden' name='lessa' id='lessa' value = '$less'  />";
    echo "<input type='hidden' name='lessperca' id='lessperca' value = '$lessperc'  />";
    echo "<input type='hidden' name='morea' id='morea' value = '$more'  />";
    echo "<input type='hidden' name='moreperca' id='moreperca' value = '$moreperc'  />";
    echo "<input type='hidden' name='fiexda' id='fiexda' value = '$fixed'  />";
    echo "</div>";
    
    
                
    echo "<div  id='StafSi' class ='container1'>";
    $paymethord ='cash';

    echo "<h1> $LineP[2]</h1>";
    
    echo "<button type='button' class='collapsible'>$LineP[2]</button>";
    echo "<div class='contentcol'>";
        echo "<table>";
            echo "<tr> <td> $LineP[7] </td> <td> : </td> <td>$prereg_Not_Deed </td> </tr> ";
            echo "<tr> <td colspan ='3'> <label id='GteeNameL'><span class='style3'> $LineP[9] </span> </label></td> </tr> ";
            echo "<tr> <td> $LineP[10] </td> <td> : </td> <td>$notname_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[11] </td> <td> : </td> <td>$notadd_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[13] </td> <td> : </td> <td>$notmob_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[14] </td> <td> : </td> <td>$notemail_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[15] </td> <td> : </td> <td>$deedno_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[16] </td> <td> : </td> <td>$deeddate_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[29] </td> <td> : </td> <td>$nature_Not_Deed </td> </tr> ";
            
            if ($deedtype_Not_Deed == 'DT001' || $deedtype_Not_Deed == 'DT007'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[33]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT002'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[34]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT003' || $deedtype_Not_Deed == 'DT004' || $deedtype_Not_Deed == 'DT011'){ 
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[35]</span> </label></td> </tr>"; }
            else { 
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[36]</span> </label></td> </tr>"; }
            echo "<tr> <td> $LineP[43] </td> <td> : </td> <td>$gtor_nic_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[44] </td> <td> : </td> <td>$gtor_name_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[45] </td> <td> : </td> <td>$gtor_add1_Not_Deed, $gtor_add2_Not_Deed, $gtor_add3_Not_Deed </td> </tr> "; 
            if ($gtor_tel_Not_Deed <>'') { echo "<tr> <td> $LineP[46] </td> <td> : </td> <td>$gtor_tel_Not_Deed </td> </tr>"; }
            if ($gtor_mob_Not_Deed <>'') { echo "<tr> <td> $LineP[47] </td> <td> : </td> <td>$gtor_mob_Not_Deed </td> </tr>"; }
            if ($gtor_email_Not_Deed <>'') { echo "<tr> <td> $LineP[48] </td> <td> : </td> <td>$gtor_email_Not_Deed </td> </tr>"; }
            
            if ($deedtype_Not_Deed == 'DT001' || $deedtype_Not_Deed == 'DT007'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[38]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT002'){
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[39]</span> </label></td> </tr>"; }
            else if ($deedtype_Not_Deed == 'DT003' || $deedtype_Not_Deed == 'DT004' || $deedtype_Not_Deed == 'DT011'){ 
                echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[40]</span> </label></td> </tr>"; }
            else { 
            echo "<tr><td colspan ='3'><label id='GteeNameL'><span class='style3'>$LineP[41]</span> </label></td> </tr>"; }
            echo "<tr> <td> $LineP[43] </td> <td> : </td> <td>$gtee_nic_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[44] </td> <td> : </td> <td>$gtee_name_Not_Deed </td> </tr> ";
            echo "<tr> <td> $LineP[45] </td> <td> : </td> <td>$gtee_add1_Not_Deed, $gtee_add2_Not_Deed, $gtee_add3_Not_Deed </td> </tr> "; 
            if ($gtee_tel_Not_Deed <>'') { echo "<tr> <td> $LineP[46] </td> <td> : </td> <td>$gtee_tel_Not_Deed </td> </tr>"; }
            if ($gtee_mob_Not_Deed <>'') { echo "<tr> <td> $LineP[47] </td> <td> : </td> <td>$gtee_mob_Not_Deed </td> </tr>"; }
            if ($gtee_email_Not_Deed <>'') { echo "<tr> <td> $LineP[48] </td> <td> : </td> <td>$gtee_email_Not_Deed </td> </tr>"; }
        echo "</table>";
    echo "</div>";
    
    
    echo "<form action='/Self/Insert/Online_PaySlip_SD_Details_Insert.php' name='Deed_Details_Add' method='post'>"; 
	?>
		<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
     <?PHP
		echo " <input type='hidden' name='tempno' id='tempno' value = '$my_id'/> ";
        
        echo "<input type='hidden' name='langa' id='langa' value = '$lang' />";
        echo "<hr class='rounded'>";
    
        // End Nature of Deed and Start Grantee Details ///////////////////////////
    ?>
    <div class="label-subhead" title="<?php echo $LineP[83] ." -> ".$titlehead." - Line 83"; ?>" ><?php echo $LineP[83] ?? ''; ?> </div>
    
    <div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[84] ." -> ".$titlehead." - Line 84"; ?>" ><?php echo $LineP[84] ?? ''; ?> <span class='error'>*</span> :</div>
        <div class="input-container">
            <div class="input-cell">
                <input type="number" name="deedvalue" id="deedvalue" placeholder="" maxlength="20" onkeyup = "ShowDeedValueSD()" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
            </div>
        </div>
    </div>
    
    <div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[85] ." -> ".$titlehead." - Line 85"; ?>" ><?php echo $LineP[85] ?? ''; ?> <span class='error'>*</span> :</div>
        <div class="input-container">
            <div class="input-cell">
                <input type="number" name="sd" id="sd" placeholder="" maxlength="20" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
            </div>
        </div>
    </div>
    
    <div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[86] ." -> ".$titlehead." - Line 86"; ?>" ><?php echo $LineP[86] ?? ''; ?> <span class='error'>*</span> :</div>
        <div class="input-container">
            <div class="input-cell">
                <input type="text" name="sdword" id="sdword" placeholder="" maxlength="255"  required>
            </div>
        </div>
    </div>
    
    <div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[87] ." -> ".$titlehead." - Line 87"; ?>" ><?php echo $LineP[87] ?? ''; ?> :</div>
        <div class="input-container">
            <div class="input-cell">
                <input type="date" name="paydate" id="paydate" placeholder="" maxlength="10" >
            </div>
        </div>
    </div>
    
    <div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[88] ." -> ".$titlehead." - Line 88"; ?>" > <?php echo $LineP[88] ?> <span class='error'>*</span>  :</div>
        <div class="input-container">
            <div class="input-cell">
                <select name="paybank" id="paybank" >
                    <?php
                    echo "<option value='".htmlspecialchars($LinkA[31] ?? '', ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($LineP[31] ?? '', ENT_QUOTES, 'UTF-8')."</option>";
                    
                    $bank = '%bank%'; 
                    $sql_dt = "SELECT BankCode, BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankNameE LIKE :bank ORDER BY BankNameE ASC";
                    
                    if ($stmt_dt = $pdo_notsl->prepare($sql_dt)) {
                        $stmt_dt->bindParam(':bank', $bank, PDO::PARAM_STR);
                        
                        if ($stmt_dt->execute()) {
                            $has_banks = false;
                            
                            while ($row_dt = $stmt_dt->fetch(PDO::FETCH_ASSOC)) {
                                $has_banks = true;
                                $b = $row_dt['BankCode'];
                                
                                if (($notlang ?? '') == 'en') { 
                                    $nat = $row_dt['BankNameE']; 
                                } else if (($notlang ?? '') == 'ta') { 
                                    $nat = $row_dt['BankNameT']; 
                                } else { 
                                    $nat = $row_dt['BankNameS']; 
                                }
                                
                                echo "<option value='" . htmlspecialchars($b, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($nat, ENT_QUOTES, 'UTF-8') . "</option>";
                            }
                            
                            if (!$has_banks) {
                                echo "<option value='00'>No Bank Found</option>";
                            }
                        }
                    }
                    ?>
                    </select>
                </div>
            </div>
        </div>
                
        <div class="form-group">
        <div class="label-cell" title="<?php echo $LineP[89] ." -> ".$titlehead." - Line 89"; ?>" > <?php echo $LineP[89] ?> <span class='error'>*</span>  :</div>
        <div class="input-container">
            <div class="input-cell">
                    <?php
                        echo "<input list=\"paybranchs\" name=\"paybranch\" class=\"form-control\" id=\"paybranch\" STYLE=\"font-size: 18px; width: 80%;\" autocomplete='off'>";
                        
                        echo "<datalist id=\"paybranchs\">";
                        
                        echo "<option value='".htmlspecialchars($LinkA[31] ?? '', ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($LineP[31] ?? '', ENT_QUOTES, 'UTF-8')."</option>";
                        
                        $sqlNot = "SELECT BranchAll FROM bank_branch_name WHERE BranchAll <> '' GROUP BY BranchAll"; 
                        
                        try {
                            $stmtNot = $pdo_notsl->query($sqlNot);
                            
                            while ($rowNot = $stmtNot->fetch(PDO::FETCH_ASSOC)) {
                                $notna = $rowNot['BranchAll']; 
                                echo "<option value='" . htmlspecialchars($notna, ENT_QUOTES, 'UTF-8') . "'></option>";
                            }
                        } catch (PDOException $e) {
                            // echo "<option value='Error: " . $e->getMessage() . "'></option>";
                        }
                        
                        echo "</datalist>"; 
                    ?>
                </div>
            </div>
        </div            
    <?php
        
                    // End Land Details and Start Payment
                    echo "<table style='width: 100%';>";
                   /* echo "<tr><td colspan ='2' ><label id='NoofBuiL'><span class='style3'>$LineP[83]</span> </label></td> ";
                     echo "<tr> <td style='width: 20%';><label id='DeedValueL'><span class='style4'>$LineP[84]</span> <span class='req_s'> *</span> </label></td> <td style='width: 80%';> <input type='number' name='deedvalue' id='deedvalue' value = '$deedvalue' onkeyup =\"ShowDeedValueSD() \"  STYLE = 'font-size: 18px; width: 30%;'  maxlength='20' oninput=\"this.value = this.value.replace(/[^0-9]/g, '') \" /> </td></tr> "; */
                     //onblur = \"NumberReaderSS(sd.value, langa.value)\"
                     //, NumberReaderSS(sd.value, langa.value)
                    /* echo "<tr> <td style='width: 20%';><label id='SDL'><span class='style4'>$LineP[85]</span> <span class='req_s'> *</span> </label></td> <td style='width: 80%';> <input type='number' name='sd' id='sd' value = '$sd'  STYLE = 'font-size: 18px; width: 30%;'  maxlength='20' oninput=\"this.value = this.value.replace(/[^0-9]/g, '') \"  /> </td></tr> "; */
                     //onkeyup =\"NumberReaderSS(this.value, langa.value )\"
                   /*  echo "<tr> <td style='width: 20%';><label id='SDWordL'><span class='style4'>$LineP[86]</span> <span class='req_s'> *</span> </label></td> <td style='width: 80%';> <input type='text' name='sdword' id='sdword' value = '' STYLE = 'font-size: 18px; width: 95%;'  maxlength='255' /> </td></tr> "; */
                     //$sdword
                    /* echo "<tr> <td style='width: 20%';><label id='PayDateL'><span class='style4'>$LineP[87]</span> </label></td> <td style='width: 80%';> <input type='date' name='paydate' id='paydate' value = '$todays' STYLE = 'font-size: 18px; width: 30%;'  maxlength='10' /> </td></tr> ";
                     */
                     // Paying Bank
                 /*   echo "<tr> <td style='width: 20%;'><label id='PayingBank'><span class='style4'>" . htmlspecialchars($LineP[88] ?? '', ENT_QUOTES, 'UTF-8') . "</span> </label></td>";
                    echo "<td> <select name='paybank' id='paybank' STYLE='font-size: 18px; width: 80%'>";
                    
                    // පළමු Default Option එක (උදා: --- තෝරන්න ---)
                    echo "<option value='".htmlspecialchars($LinkA[31] ?? '', ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($LineP[31] ?? '', ENT_QUOTES, 'UTF-8')."</option>";
                    
                    $bank = '%bank%'; // 'bank' යන වචනය අඩංගු සියලුම බැංකු සෙවීමට
                    $sql_dt = "SELECT BankCode, BankNameE, BankNameS, BankNameT FROM bank_name WHERE BankNameE LIKE :bank ORDER BY BankNameE ASC";
                    
                    if ($stmt_dt = $pdo_notsl->prepare($sql_dt)) {
                        $stmt_dt->bindParam(':bank', $bank, PDO::PARAM_STR);
                        
                        if ($stmt_dt->execute()) {
                            $has_banks = false;
                            
                            // while ලූප් එකක් මඟින් සියලුම බැංකු එකින් එක ලබා ගැනීම
                            while ($row_dt = $stmt_dt->fetch(PDO::FETCH_ASSOC)) {
                                $has_banks = true;
                                $b = $row_dt['BankCode']; // බැංකු කේතය ලබා ගැනීම
                                
                                // පරිශීලකයාගේ භාෂාව අනුව නම තෝරා ගැනීම
                                if (($notlang ?? '') == 'en') { 
                                    $nat = $row_dt['BankNameE']; 
                                } else if (($notlang ?? '') == 'ta') { 
                                    $nat = $row_dt['BankNameT']; 
                                } else { 
                                    $nat = $row_dt['BankNameS']; 
                                }
                                
                                // XSS ප්‍රහාර වැළැක්වීම සඳහා htmlspecialchars භාවිතයෙන් ආරක්ෂිතව Output කිරීම
                                echo "<option value='" . htmlspecialchars($b, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($nat, ENT_QUOTES, 'UTF-8') . "</option>";
                            }
                            
                            // ඩේටාබේස් එකේ කිසිදු බැංකුවක් නොතිබුනේ නම්
                            if (!$has_banks) {
                                echo "<option value='00'>No Bank Found</option>";
                            }
                        }
                    }
                    
                    echo "</select> </td> </tr>";*/
                                
                    /*
                    echo "<tr> <td style='width: 20%;'><label id='PayBranchL'> <span class='style4'>" . htmlspecialchars($LineP[89] ?? '', ENT_QUOTES, 'UTF-8') . "</span> </label> </td>";
                    echo "<td style='width: 80%;'> <input list=\"paybranchs\" name=\"paybranch\" class=\"form-control\" id=\"paybranch\" STYLE=\"font-size: 18px; width: 80%;\" autocomplete='off'>";
                    
                    echo "<datalist id=\"paybranchs\">";
                    
                    // SQL Query එක (GROUP BY භාවිත කර ඇති බැවින් DISTINCT අගයන් පමණක් ලැබේ)
                    $sqlNot = "SELECT BranchAll FROM bank_branch_name WHERE BranchAll <> '' GROUP BY BranchAll"; 
                    
                    try {
                        // PDO හරහා Query එක Execute කිරීම
                        $stmtNot = $pdo_notsl->query($sqlNot);
                        
                        // while ලූප් එක මඟින් දත්ත ලබා ගැනීම
                        while ($rowNot = $stmtNot->fetch(PDO::FETCH_ASSOC)) {
                            $notna = $rowNot['BranchAll']; 
                            echo "<option value='" . htmlspecialchars($notna, ENT_QUOTES, 'UTF-8') . "'></option>";
                        }
                    } catch (PDOException $e) {
                        // කිසියම් දෝෂයක් ඇති වුවහොත් එය හැසිරවීම (Debug කරගැනීමට අවශ්‍ය නම් පමණක් පහත කොටස භාවිත කරන්න)
                        // echo "<option value='Error: " . $e->getMessage() . "'></option>";
                    }
                    
                    echo "</datalist>"; 
                    echo "</td></tr>";
                    */
                    
                    
                    echo "</table>";
                    // End Land Cultivate Details and Start Building Details
                    
                    // No of Floors
                    echo "<div id='txtBuildingDet'>"; // Start Div 17-Building Details
                        // Building Use Facility and rent
                        echo "<table style='width: 100%';>";
                            echo "<tr><td style='width: 20%'; ><label id='BuilUseL'><span class='style4'>$LineP[90]</span> </label></td> <td style='width: 80%';> <span class='style2'> <input type='radio' name='paymethord' id='paymethord' if (isset($paymethord) && $paymethord=='cash') checked value='cash'  >$LineP[91]  <input type='radio' name='paymethord' id='paymethord' if (isset($paymethord) && $paymethord=='bdraft')  value='bdraft'  >$LineP[92] <input type='radio' name='paymethord' id='paymethord' if (isset($paymethord) && $paymethord=='mord')  value='mord'  >$LineP[93] </span></td> </tr>";
    
                        echo "</table>";
                    echo "</div>"; // End Div 17 -Building Details
                    
        // End Grantee Details and Start Grantee Details ///////////////////////////
        
        echo "<table style='width: 100%';> <tr><td colspan ='2' style='width: 100%';> <input type='submit' value='Save and Print Pay-in-Slip' name='submit' class='button button3' > </td></tr>";
        echo "</table>";
    echo "</form>";
        
    echo "<table>";
        echo "<tr><td> <i class='fa fa-users' style='font-size:16px;color:green' ></i> </td> <td> $ViewDaily</td> </tr>";
    echo "</table>";
                    
      
   /* if ($lang =='en') { include $pathspprd."/Web/FooterEn.php"; }
    else if ($lang =='ta') { include $pathspprd."/Web/FooterTa.php"; }
    else { include $pathspprd."/Web/FooterSi.php"; }
       */ 
    
    echo "</div>";
?>

<script>
    
document.getElementById('sd').addEventListener('input', function() {
    var numberVal = this.value.trim();
    
    if (numberVal === '') {
        document.getElementById('sdword').value = '';
        return;
    }
    
    // AJAX Fetch හරහා PHP backend එක සම්බන්ධ කර ගැනීම
    fetch('?action=convert&number=' + encodeURIComponent(numberVal))
        .then(response => response.json())
        .then(data => {
            // තනි input box එක වෙත අගය ලබාදීම
            document.getElementById('sdword').value = data.result;
        })
        .catch(error => {
            console.error('Error:', error);
        });
});

var coll = document.getElementsByClassName("collapsible");
var i;

for (i = 0; i < coll.length; i++) {
  coll[i].addEventListener("click", function() {
    this.classList.toggle("active");
    var content = this.nextElementSibling;
    if (content.style.display === "block") {
      content.style.display = "none";
    } else {
      content.style.display = "block";
    }
  });
}
</script>
    
</body>

</html> 