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
$add_date = date("Y-m-d");
$add_time = date("H:i:s");
$add_Year = date("Y");

$_SESSION['totime'] = $add_time;
$_SESSION['today']  = $add_date;

// Check Permission
if ($offper !== 'DeptSup' && $offper !== 'DeptAdm') { 
    header("Location: " . $provwebhttp); 
    exit(); 
}    

// Web History Logging
$ref = $_GET['ref'] ?? '';

if (empty($ref)) {
    $target_dir = ROOT_PATH_NOT . "History/Dept/" . $add_Year . "/Search/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    } 
    
    $file_path = $target_dir . "User_Serch.txt";
    
    if ($myfile = @fopen($file_path, "a")) {
        $txt = PHP_EOL . "Log to User Search: " . ($offuser ?? 'Unknown') . " " . ($lang ?? '') . 
               " by :  - IP: " . ($ipadd ?? 'No IP') . 
               " - CN - " . ($clientna ?? '') . 
               " - Con - " . ($conna ?? '') . "-" . ($cityna ?? '') . 
               " - DT: " . $add_date . " - " . $add_time;
            
        fwrite($myfile, $txt);
        fclose($myfile);
    }

    // Save View to Database
    $formlang = "User_Search-" . $lang;
    $ipdate   = $ipadd . "-" . $add_date . "-" . $formlang;
    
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
        error_log("Database Error: " . $e->getMessage());
    }
}

// Views Counter
$formlang = "User_Search-" . $lang;
$sqlViewDaily = "SELECT COUNT(*) FROM WebSite WHERE LogPage = :formlang";
$stmtViewDaily = $pdo_notsl->prepare($sqlViewDaily);
$stmtViewDaily->execute([':formlang' => $formlang]);
$ViewDaily = $stmtViewDaily->fetchColumn();

$titlehead = "Setting - Comman - New User";

$LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineA = []; $LineP = []; 

$sql  = "SELECT * FROM New_User_Dept_Prog ORDER BY ID";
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
<html lang="en"> 
<head> 
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>File Search</title> 

<!-- HTTPS CDN Links -->
    <?php 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/bootstrap.min.css'>"; 
    
    echo "<script src=\"" . $provwebhttp . "/CSS/jquery-3.6.0.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/bootstrap.min.js\"></script>";
    ?>
	<!--
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> 
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css" /> 
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script> 
-->

<style>
@media print {
    body * { visibility: hidden; }
    #printSection, #printSection * { visibility: visible; }
    #printSection { position: absolute; left: 0; top: 0; width: 100%; }
    .hidden-print { display: none !important; }	
}

.container1 {
    padding: 15px;
    width: 90%;
    max-width: 950px;
    margin: auto;
    border-radius: 8px;
}

body {
    background: linear-gradient(#d27979, white);
    background-repeat: no-repeat;
    background-attachment: fixed;  
    background-size: cover;
    font-family: Verdana, sans-serif;
}

#StafSi {
    background: linear-gradient(#144faa, #ff6006);
    color: white;
}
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
           Top Row  Freeze 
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
		
       table tbody tr:nth-child(even) {
            background-color: #a9a9a9;
        }

        table tbody tr:hover {
            background-color: #f1f1f1;
        }
		
		.highlight {
			background-color: yellow;
		}
    </style>
</head> 
<body> 

<?php
	$forms = $provwebhttp.'Search/user.php';
    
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
	?>
	
<div id='StafSi' class='container1'>
    <div class="container" style="width: 100%; max-width: 700px;"> 
        <h3 align="center" title="<?php echo $LineP[24] ." -> ".$titlehead." - Line 24"; ?>" > <?php echo $LineP[24] ?? 'File Search'; ?></h3> 
        <br /> 
        <div class="table-responsive">
            <table class="table table-borderless">
                <tr> 
                    <td width="20%" title="<?php echo $LineP[25] ." -> ".$titlehead." - Line 25"; ?>"> <b><?php echo $LineP[25] ?? 'Search By'; ?></b></td>
                    <td width="80%">
                        <!-- Fixed onClick to onChange -->
                        <select id="SearchBy" class="form-control" onchange="ShowKeyword(this.value)">
                            <option value="">-- Select --</option>
                            <?php 
                            for ($x = 26; $x <= 45; $x++) {
                                if (!empty($LineA[$x]) && $LineA[$x] !== '.') {
                                    echo "<option value='$LineA[$x]'>" . ($LineP[$x] ?? '') . "</option>"; 
                                }
                            }
                            ?>
                        </select>
                    </td> 
                </tr>
            </table>

            <div id="txtfiledetails"></div> 
        </div> 
    </div> 
</div>

<!-- Modal -->
<div id="dataModal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" style="margin-top: 150px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">User</h4>
            </div>
            <div id="printThis"> 
                <div class="modal-body" id="employee_detail"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-default" data-dismiss="modal">Close</button>
                <!-- <button id="btnPrint" type="button" class="btn btn-primary">Print</button> -->
            </div>
        </div>
    </div>
</div>

<script> 
$(document).ready(function(){
    $(document).on('click', '.view_data1', function(){
        var keyword   = $("#keyword").val();
        var SearchBy  = $("#SearchBy").val();
        var nodisplay = $("#nodisplay").val();

        $.ajax({
            url: "User_Search_Card_Select.php",
            method: "POST",
            data: {keyword: keyword, SearchBy: SearchBy, nodisplay: nodisplay},
            success: function(data){
                $('#employee_detail').html(data);
                $('#dataModal').modal('show');
            }
        });
    });

    document.getElementById("btnPrint").onclick = function () {
        printElement(document.getElementById("printThis"));
    };
}); 

$(document).ready(function(){
    $(document).on('click', '.view_data2', function(){
        var SearchBy  = $("#SearchBy").val();

        $.ajax({
            url: "User_Search_List_Select.php",
            method: "POST",
            data: {SearchBy: SearchBy},
            success: function(data){
                $('#employee_detail').html(data);
                $('#dataModal').modal('show');
            }
        });
    });

    document.getElementById("btnPrint").onclick = function () {
        printElement(document.getElementById("printThis"));
    };
}); 

function printElement(elem) {
    var domClone = elem.cloneNode(true);
    var $printSection = document.getElementById("printSection");

    if (!$printSection) {
        $printSection = document.createElement("div");
        $printSection.id = "printSection";
        document.body.appendChild($printSection);
    }

    $printSection.innerHTML = "";
    $printSection.appendChild(domClone);
    window.print();
}

// Modern Fetch API AJAX Request
function ShowKeyword(str) {
    var container = document.getElementById("txtfiledetails");
    if (!str) {
        container.innerHTML = "";
        return;
    }

    fetch("/Search/Keywords_Display.php?searchby=" + encodeURIComponent(str))
        .then(response => response.text())
        .then(data => {
            container.innerHTML = data;
        })
        .catch(error => {
            console.error('Error fetching details:', error);
        });
}
</script> 
</body> 
</html>