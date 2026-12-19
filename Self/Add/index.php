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

  $notlang='';  $PaySlipSerialCheck='';
      

//$user = $_SESSION['offuse_sd'] ?? '';
$notuser = $_SESSION['offuse_sd'] ?? '';
if ($notuser == '') { 
    header("Location: ".$provwebhttp); 
    exit;
}
      
$notper = $_SESSION['offper_sd'] ?? '';
if ($notper == 'DeptSup' OR $notper == 'DeptAdm' OR $notper == 'DeptOff' OR $notper == 'LAW') { }
else {
    header("Location: ".$provwebhttp); 
    exit;
}

//$per = $_SESSION['offper_sd'] ?? '';

    $arrivaltime = $_SESSION['totime'] ?? '';
    $arrivaldate = $_SESSION['today'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';
	$lang      = $_SESSION['offlang_sd'] ?? 'en';
    $marq = $_SESSION['marq'] ?? '';
    
    $tempno = $_SESSION['tempno'] ?? '';
    
    $NID =''; $mediam='';

    // Get Notary Details
	if ($notper == 'LAW') {
		$sqloff = "SELECT NotaryCode, NotaryNameS, NotaryNameT, NotaryNameE FROM Notary_Details WHERE UserName = :notuser LIMIT 1";

		if ($stmt = $pdo_notsl->prepare($sqloff)) {
			$stmt->bindParam(':notuser', $notuser, PDO::PARAM_STR);
			
			if ($stmt->execute()) {
				$rowoff = $stmt->fetch(PDO::FETCH_ASSOC);
				
				if ($rowoff) {
					$notcode = $rowoff["NotaryCode"];
					
					if ($lang == 'si') {  
						$notna = $rowoff["NotaryNameS"]; 
					} else if ($lang == 'ta') {   
						$notna = $rowoff["NotaryNameT"]; 
					} else {   
						$notna = $rowoff["NotaryNameE"]; 
					}
			
					if (empty($notna)) {
						$notna = $rowoff["NotaryNameE"];
					}
					
				} else {
					$notcode = "";
					$notna = "";
				}
			}
		}
	}


    $writehistory=''; $weblang=''; $ipcon ='';
    
    $writehistory = $_SESSION['writehistory'] ?? '';
    $weblang = $_SESSION['weblang'] ?? '';

    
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
        
        $writehistory = (int)$writehistory +1;
        $_SESSION['writehistory']=$writehistory;
        $_SESSION['weblang']=$lang;
        
        // Save View to Data base
        $formlang = "Online_SD_Pay_in_Slip-".$lang;
        $ipdate = $ipadd."-".$add_date."-".$formlang;
        
        try {
            $sqlBlackList = "INSERT IGNORE INTO WebSite (IPDateForm, IP, CN, Con, City, LogDate, LogTime, LogPage) 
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

   /*  //Number Reader 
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
    }*/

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


.req_s {color: #FF0000;}


.collapsible {
  background-color:  #cc00cc;
  color: white;
  cursor: pointer;
  padding: 18px;
  width: 100%;
  border: none;
  text-align: left;
  outline: none;
  font-size: 20px;
}

.active, .collapsible:hover {
  background-color: #660066;
}

.collapsible:after {
  content: '\002B';
  color: white;
  font-weight: bold;
  float: right;
  margin-left: 5px;
}

.active:after {
  content: "\2212";
}
.contentcol {
  padding: 0 18px;
  display: none;
  overflow: hidden;
  background-color: #f1f1f1;
  font-size: 18px;
}
-->
</style>


 
 
<!DOCTYPE html>
<html>
    
<head>
    <?php 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/first.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/select2.min.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/chosen.min.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/Index_CSS.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/font-awesome.min.css'>"; 
    
    echo "<script src=\"" . $provwebhttp . "/CSS/jquery.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/chosen.jquery.min.js\"></script>";
    echo "<script src=\"" . $provwebhttp . "/CSS/select2.min.js\"></script>";
    ?>
	
	<script> 
		$(document).ready(function () { 
			//Select2 
			$(".country").select2({ 
				maximumSelectionLength: 2, 
			}); 
			//Chosen 
			$(".country1").chosen({ 
				max_selected_options: 2, 
			}); 
		}); 
	</script> 


<?php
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

function CheckDataPreReg(str, str1){
    let text = document.getElementById(str1).value;
    let index = text.indexOf("<script>");
    let index_1 = text.indexOf(">");
    let index_2 = text.indexOf("<");
    let index_3 = text.indexOf("</");
    
    if (index >=0 || index_1 >=0 || index_2 >=0 || index_3 >=0) {
       // let newprereg = text.replace(/<script>/i,"");
        document.getElementById(str1).value = ''; 
        alert("Hi\nPl. Insert Correct Data\n"+text);
    }
}

function CheckDataValidityNumber(str, str1){
    let text = document.getElementById(str1).value;
    
    let patterna = /[^0-9/]/g;
    let resulta = text.match(patterna);

    if ( resulta == null ) { }
    else {
       // document.getElementById(str1).value = resulta; 
       alert("Hi\nPl. Insert Only 0-9 (Numbers) Without Space, any letters or sign \n"+text );
        let newString = text.slice(0, -1);
      document.getElementById(str1).value = newString;
    }
}

function CheckDataValidityTelNo(str, str1){
    let text = document.getElementById(str1).value;
    
    let patterna = /[^0-9]/g;
    let resulta = text.match(patterna);

    if ( resulta == null ) { }
    else {
       // document.getElementById(str1).value = resulta; 
       alert("Hi\nPl. Insert Only 0-9 (Numbers) Without Space, any letters or sign \n"+text );
        let newString = text.slice(0, -1);
      document.getElementById(str1).value = newString;
    }
}

function CheckDataValidityEmail(str, str1){
   let text = document.getElementById(str1).value;
    
    let patterna = /[^a-zA-Z.@0-9]/g;
    let resulta = text.match(patterna);


    if ( resulta == null ) {
    }
    else {
       // document.getElementById(str1).value = resulta; 
         alert("Hi\nPl. Insert Valid Email Address \n"+text );
        let newString = text.slice(0, -1);
      document.getElementById(str1).value = newString;
    }
    
}

function SaveNotaryDetails(str, str1, str2, str3, str4, str5, str6, str7, str8, str9, str10, str11, str12) {
   // document.getElementById("txtGtorDet_1").innerHTML ='ASDD';
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("txtGtorDet_1").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Self/Insert/NotaryDetails_Save.php?gtornic="+str+"&prereg="+str1+"&notna="+str2+"&notadd1="+str3+"&notadd2="+str4+"&notadd3="+str5+"&nottel="+str6+"&notmob="+str7+"&notemail="+str8+"&deedno="+str9+"&deeddate="+str10+"&deedtype="+str11+"&tempno="+str12,true);
    xmlhttp.send();
}


function showDeedAvalable(str, str1) {
    document.getElementById("txtDeedNoAvalable").innerHTML ='';
    if (str>0){
        document.getElementById("txtDeedNoAvalable").innerHTML ='';
        if (window.XMLHttpRequest) {
            xmlhttp = new XMLHttpRequest();
        } else {
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
        }
        xmlhttp.onreadystatechange = function() {
            if (this.readyState == 4 && this.status == 200) {
                document.getElementById("txtDeedNoAvalable").innerHTML = this.responseText;
            }
        };
        xmlhttp.open("GET","/Self/Search/Deed_No_Avalable.php?deedno="+str+"&notary="+str1,true);
        xmlhttp.send();
    }
}

function showDeedPen(str, str1) {
    document.getElementById("txtDeedPen").innerHTML ='';
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("txtDeedPen").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Self/Search/Deed_Pen.php?deeddate="+str+"&deedno="+str1,true);
    xmlhttp.send();
}

function showNotDet(str) {
    document.getElementById("txtNotDet").innerHTML ='';
	//if (str>5){
		if (window.XMLHttpRequest) {
			xmlhttp = new XMLHttpRequest();
		} else {
			xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
		}
		xmlhttp.onreadystatechange = function() {
			if (this.readyState == 4 && this.status == 200) {
				document.getElementById("txtNotDet").innerHTML = this.responseText;
			}
		};
		xmlhttp.open("GET","/Self/Search/Notary_Details_For_Self_SD_Slip.php?deednot="+str,true);
		xmlhttp.send();
	//}
}
</script>

</head>
<body>
    
<?php

    $writehistory=''; $weblang=''; $ipcon ='';

    $writehistory = $_SESSION['writehistory'];
    $weblang = $_SESSION['weblang'];
    
    //$forms = 'https://'.$provweb.'/Self/Add/index.php';
    $forms = $provwebhttp.'Self/Add/index.php';
    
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
    
    echo "<div  id='StafSi' class ='container1'>";
    
    echo "<h1> $LineP[28]</h1>";
    
    echo "<button type='button' class='collapsible'>$LineP[1]</button>";
    echo "<div class='contentcol'>";
            
        echo "<h3> $LineP[30]</h3>";
        echo "<h3> $LineP[31]</h3>";
        echo "<h3> $LineP[32]</h3>";
        echo "<h3> $LineP[33]</h3>";
        echo "<h3> $LineP[34]</h3>";
    echo "</div>";
    
    
    echo "<form action='/Self/Insert/Online_PaySlip_Notary_Details_Insert.php' name='Deed_Details_Add' method='post'>";

        echo "<input type='hidden' name='langa' id='langa' value = '$notlang' />";
        echo " <input type='hidden' name='tempno' id='tempno' value = '$PaySlipSerialCheck'/> ";
    
 ?>
				
		<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        <div id="txtPreDeedDet"> <!--Start Div -3 - for Pre Reg No -->
            <div class="form-group">
                <div class="label-cell" title="<?php echo $LineP[7] ." -> ".$titlehead." - Line 7"; ?>" ><?php echo $LineP[7]; ?> :</div>
                
                <div class="input-container">
                    <div class="input-cell">
                        <input type="text" name="prereg" id="prereg"  placeholder="" onkeyup = "CheckDataValidText(this.value,'prereg')" maxlength="250">
                        <span class="error-msg">⚠️ මෙම ක්ෂේත්‍රය අනිවාර්ය වේ (Required)</span>
                    </div>
                    <div id="PreRegCheck" style="margin-top: 1px; margin-left: 1px;"></div>
                </div>
            </div>    
            
             <!-- NotName -->             
            <hr class='rounded'> </hr>
            <div class="label-subhead" title="<?php echo $LineP[9] ." -> ".$titlehead." - Line 9"; ?>" > <?php echo $LineP[9] ?></div>
            
            <div class="form-group">
                <div class="label-cell" title="<?php echo $LineP[10] ." -> ".$titlehead." - Line 10"; ?>" > <?php echo $LineP[10] ?> <span class='error'>*</span>  :</div>
                <div class="input-container">
                    <div class="input-cell">
                        <input type="text" 
							   name="nottitle" 
							   id="nottitle" 
							   list="not_list" 
							   class="form-control" 
							   style="font-size: 18px; width: 95%;" 
							   onblur="showNotDet(this.value)" 
							   placeholder="-- Select or Type Notary Name --" 
							   autocomplete="off">


						<datalist id="not_list">
						
						
						
						<!--<select name="nottitle" id="nottitle" onblur="showNotaryDet(this.value)"  required> -->
                        <?php 
							$notna = ''; $notadd1 =''; $notadd2=''; $notadd3=''; $nottelno='';  $notmobno=''; $notemailadd = '';
							if ($notper =='LAW') {
                                $sqlNot = "SELECT NotaryCode, NotaryName, NotaryNameE, NotaryNameS, NotaryNameT, NotaryAdd1E, NotaryAdd1S, NotaryAdd1T, NotaryAdd2E, NotaryAdd2S, 						NotaryAdd2T, NotaryAdd3E, NotaryAdd3S, NotaryAdd3T, TelNo, MobNo, EmailAdd
                                           FROM Notary_Details WHERE UserName = :username Limit 1"; 
                                
                                $stmtNot = $pdo_notsl->prepare($sqlNot);
                                $stmtNot->execute(['username' => $notuser]);
                                
                                while ($rowNot = $stmtNot->fetch(PDO::FETCH_ASSOC)) {
                                    $notna = $rowNot['NotaryName']; 
									if ($lang =='en') { 
										$notadd1 = $rowNot['NotaryAdd1E'];
										$notadd2 = $rowNot['NotaryAdd2E'];
										$notadd3 = $rowNot['NotaryAdd3E']; }
									else if ($lang =='ta') { 
										$notadd1 = $rowNot['NotaryAdd1T'];
										$notadd2 = $rowNot['NotaryAdd2T'];
										$notadd3 = $rowNot['NotaryAdd3T']; }
									else { 
										$notadd1 = $rowNot['NotaryAdd1S'];
										$notadd2 = $rowNot['NotaryAdd2S'];
										$notadd3 = $rowNot['NotaryAdd3S']; }

									$nottelno = $rowNot['TelNo'];
									$notmobno = $rowNot['MobNo'];
									$notemailadd = $rowNot['EmailAdd'];
									echo "<option value='" . htmlspecialchars($notna, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($notna, ENT_QUOTES, 'UTF-8') . "</option>";
								}
							}
							else if (in_array($notper, ['DeptSup', 'DeptAdm', 'DeptOff'], true)) {
								$sqlNot = "SELECT NotaryCode, NotaryName, NotaryNameE, NotaryNameS, NotaryNameT
										   FROM Notary_Details 
										   WHERE NotaryCode IS NOT NULL AND TRIM(NotaryCode) != ''"; 

								$stmtNot = $pdo_notsl->prepare($sqlNot);
								
								$stmtNot->execute();

								while ($rowNot = $stmtNot->fetch(PDO::FETCH_ASSOC)) {
									$notna = $rowNot['NotaryName'] ?? '';
									
									if (!empty($notna)) {
										echo "<option value='" . htmlspecialchars($notna, ENT_QUOTES, 'UTF-8') . "'>" 
											 . htmlspecialchars($notna, ENT_QUOTES, 'UTF-8') 
											 . "</option>";
									}
								}
							}
                        ?>
                        </select>
                        <span class="error-msg">⚠️ මෙම ක්ෂේත්‍රය අනිවාර්ය වේ (Required)</span>
                    </div>
                </div>
            </div>
            
                <!-- Notary Details -->
            <div id="txtNotDet">
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[11] ." -> ".$titlehead." - Line 11"; ?>" ><?php echo $LineP[11]; ?> :</div>
                    
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="notadd1" id="notadd1" value ="<?php echo $notadd1; ?>" placeholder="" onkeyup = "CheckDataPreReg(this.value,'notadd1')" maxlength="250">
                            <span class="error-msg">⚠️ මෙම ක්ෂේත්‍රය අනිවාර්ය වේ (Required)</span>
                        </div>
                        <div id="PreRegCheck" style="margin-top: 1px; margin-left: 1px;"></div>
                        
                        <div class="input-cell">
                            <input type="text" name="notadd2" id="notadd2"  value ="<?php echo $notadd2; ?>" placeholder="" maxlength="250">
                        </div>
                    
                        <div class="input-cell">
                            <input type="text" name="notadd3" id="notadd3"  value ="<?php echo $notadd3; ?>" placeholder=""  maxlength="50">
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[12] ." -> ".$titlehead." - Line 12"; ?>" ><?php echo $LineP[12]; ?> :</div>
                    
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="nottel" id="nottel" value ="<?php echo $nottelno; ?>" placeholder="" maxlength="10">
                        </div>
                    </div> 
                </div> 
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[13] ." -> ".$titlehead." - Line 13"; ?>" ><?php echo $LineP[13]; ?> :</div>
                    
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="notmob" id="notmob" value ="<?php echo $notmobno; ?>" placeholder="" maxlength="10">
                        </div>
                    </div> 
                </div> 
                
                <div class="form-group">
                    <div class="label-cell" title="<?php echo $LineP[14] ." -> ".$titlehead." - Line 14"; ?>" ><?php echo $LineP[14]; ?> :</div>
                    
                    <div class="input-container">
                        <div class="input-cell">
                            <input type="text" name="notemail" id="notemail" value ="<?php echo $notemailadd; ?>" placeholder="" maxlength="50">
                        </div>
                    </div> 
                </div> 
                
            </div> 
            
            <!-- Deed No and Date -->    
            <div id="txtDeedDet">
                
            <div class="form-group">
                <div class="label-cell" title="<?php echo $LineP[15] ." -> ".$titlehead." - Line 15"; ?>" > <?php echo $LineP[15] ?> <span class='error'>*</span>  :</div>
                
                <div class="input-container">
                    <div class="input-cell">
                        <input type="text" name="deedno" id="deedno" value = "" placeholder="" maxlength="20" onkeyup = "CheckDataValidityNumber(this.value,'deedno')" onblur="showDeedAvalable(this.value, nottitle.value)">
                    </div>
                </div> 
            </div>
            <div class="form-group">
                <div class="label-cell" title="<?php echo $LineP[16] ." -> ".$titlehead." - Line 16"; ?>" > <?php echo $LineP[16] ?> <span class='error'>*</span>  :</div>
                
                <div class="input-container">
                    <div class="input-cell">
                        <input type="date" name="deeddate" id="deeddate" value = "" placeholder="" maxlength="20" onblur="showDeedPen(this.value, deedno.value)" >
                    </div>
                </div> 
            </div>    
            
            <div id="txtDeedNoAvalable"> </div>
           <div id="txtDeedPen"> </div>
            <!-- Nature of Instrument -->     
            <hr class='rounded'> </hr>
            
            <div class="form-group">
                <div class="label-cell" title="<?php echo $LineP[29] ." -> ".$titlehead." - Line 29"; ?>"> <?php echo $LineP[29] ?> <span class='error'>*</span>  :</div>
                <div class="input-container">
                    <div class="input-cell">
                        <select name="deedtype" id="deedtype" required>
                        <?php 
                            echo "<option value='".$LinkA[30]."'>-- " . $LineP[30] . " --</option>";
                            $sqlNat = "SELECT Code, NatureE, NatureS, NatureT
                                   FROM deed_type WHERE CG_PC = '1' Order by ID"; 
                                
                            $stmtNat = $pdo_notsl->prepare($sqlNat);
                            $stmtNat->execute();
                                
                            while ($rowNat = $stmtNat->fetch(PDO::FETCH_ASSOC)) {
                                $natcode = $rowNat['Code'];
                                if ($lang == 'en'){ $nat=$rowNat['NatureE'];}
                                else if ($lang == 'ta'){ $nat=$rowNat['NatureT'];}
                                else { $nat=$rowNat['NatureS'];}
                                    
                                echo "<option value='" . htmlspecialchars($natcode, ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($nat, ENT_QUOTES, 'UTF-8') . "</option>";
                            }
                        ?>
                        </select>
                        <span class="error-msg">⚠️ මෙම ක්ෂේත්‍රය අනිවාර්ය වේ (Required)</span>
                    </div>
                </div>
            </div>
               
    <?php
            
        
        echo "<table> <tr><td colspan ='2'> <input type='submit' value='Next' name='submit' class='button button3' > </td></tr>";
        echo "</table>";
    echo "</form>";
        
    echo "<table>";
        echo "<tr><td> <i class='fa fa-users' style='font-size:16px;color:green' ></i> </td> <td> $ViewDaily</td> </tr>";
    echo "</table>";
                    
      /*
    if ($lang =='en') { include $pathspprd."/Web/FooterEn.php"; }
    else if ($lang =='ta') { include $pathspprd."/Web/FooterTa.php"; }
    else { include $pathspprd."/Web/FooterSi.php"; }
        
    mysqli_close($connOpOnline); */
    echo "</div>";
?>

<script>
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