<?php  
  
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;
	require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
    require_once ROOT_PATH_NOT . 'src/Exception.php';
	require_once ROOT_PATH_NOT . 'src/PHPMailer.php';
    require_once ROOT_PATH_NOT . 'src/SMTP.php';

	ob_start();

   // require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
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

  $notlang=''; 
      

$offuser = $_SESSION['offuse_sd'] ?? '';
if ($offuser == '') { 
    header('Location: '.$provwebhttp); 
    exit;
}

	$offper = $_SESSION['offper_sd'] ?? '';
	
	// Check Permission/////////////////////
    if ($offper == 'DeptSup' || $offper =='DeptAdm' || $offper =='LandAdm') { }
    else {  header("Location: ".$provwebhttp);  exit; }    
	
	$offid = $_SESSION['offuseid_sd'] ?? '';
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
    $add_Year = date("Y");
    $_SESSION['totime'] = $add_time;
    $_SESSION['today'] = $add_date;
	
	$pc =$provinceno;
	
	$titlehead = "Setting - Comman - New User";
	
	$DeptWebRaw = 0;
    $LineNo = []; $LineE = []; $LineS = []; $LineT = []; $LineH = []; $LineP = []; $LineA = []; 
    $sql = "SELECT * FROM New_User_Dept_Prog ORDER BY No";

    $result = $pdo_notsl->query($sql);
    
    if ($result) {
        $DeptWebRaw = $result->rowCount();
        
        $lang = isset($_GET['lang']) ? $_GET['lang'] : '';  
        
        if ($DeptWebRaw > 0) {
            while($row = $result->fetch(PDO::FETCH_ASSOC)) {
                array_push($LineNo, $row["No"]);
                array_push($LineE, $row["WordE"]);
                array_push($LineS, $row["WordS"]);
                array_push($LineT, $row["WordT"]);
                array_push($LineH, $row["WordH"]);
                array_push($LineA, $row["LinkA"]);
                
                if ($lang == 'si') {  
                    array_push($LineP, $row["WordS"]);
                } else if ($lang == 'ta') {  
                    array_push($LineP, $row["WordT"]);
                } else {  
                    array_push($LineP, $row["WordE"]);
                }
            }
        } else { 
            echo "0 results - New User Dept Prog"; 
        }
    } else {
        echo "Query Execution Failed.";
    }

 
function cleanDate($date) {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00' || $date === '00:00:00') {
        return null;
    }
    return $date;
}










    
    
    
   
if(isset($_POST['send']))   // it checks whether the user clicked login button or not 
{
    $nameErr = "";
    $username = test_input($_POST['username']);
    $actinact = test_input($_POST['actinact']);
	
	if ($actinact == 'Act') { 
		$block ='0';
		$activation ='2';
		$active ='A';
		$invalidatt = '0'; }
		
	if ($actinact == 'InAct') { 
		$block ='1';
		$active ='C'; }
	
    
     //////// Login Details
	$nowday = $nowtime = $arrivaltime = $arrivaldate =  $addyear = $nowhour = '';
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d") ?? '';
    $nowtime = date("H:i:s") ?? '';
    $arrivaltime = $_SESSION['nowtime'] ?? '';
    $arrivaldate = $_SESSION['nowday'] ?? '';
    $addyear=date("Y") ?? '';
    $nowhour = date("h") ?? '';    
              
    
    // 1. Program Logging Directory Initialization
    $target_dir_pro = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
   
    // Recursively create the entire directory path if it doesn't exist (0755 permissions are standard)
    if (!is_dir($target_dir_pro)) {
    	if (!@mkdir($target_dir_pro, 0777, true) && !is_dir($target_dir_pro)) {
        	error_log("Failed to create directory: " . $target_dir_pro); 
    	}
    } 
    if (!is_dir($target_dir_pro)) {
    @mkdir($target_dir_pro, 0777, true);  }

    // 2. Format the Log Content
    $file_path = $target_dir_pro . "User_Active_Inactive_Remove.txt";
    
    $txt_content  = "\n----------------------------------------------------------------------";
    $txt_content .= "\nUser Active, Inactive and Remove- " . $username . " - " . $actinact;
    $txt_content .= "\nLoger\t" . $offuser . "\t" . $ipadd . "\t" . $clientna . "\t" . $conna . "-" . $cityna . "\t" . $nowday . " - " . $nowtime;
    
	if (is_dir($target_dir_pro)) {
		file_put_contents($file_path, $txt_content); 
	} else {
		error_log("Directory missing: " . $target_dir_pro);
	}
    ///// End Login Details

	// User Name Available Check
	$sql = "SELECT UserName FROM Notary_Details WHERE UserName = :username LIMIT 1";
	$stmt = $pdo_notsl->prepare($sql);
	$stmt->execute(['username' => $username]);

	if ($stmt->fetch()) {
		$usertype = 'LAW';
	} else {
		$sql = "SELECT UserName FROM User_All WHERE UserName = :username LIMIT 1";
		$stmt = $pdo_notsl->prepare($sql);
		$stmt->execute(['username' => $username]);

		if ($stmt->fetch()) {
			$usertype = 'OFF';
		} else {
			$qu = "Username " . htmlspecialchars($username, ENT_QUOTES, 'UTF-8') . " isn't already taken. Please try valid username.";
			$ref = "ref";
			
			$_SESSION["msg_notsl"] = $qu; 
			$_SESSION["ref_notsl"] = $ref;
			
			echo "<script type='text/javascript'>window.open('/Tools/Add/Active_Inactive_Remove_User.php','_self');</script>"; 
			exit; 
		}
	}

	$regdate = $nowday . ' ' . $nowtime;
	
	if ($actinact == 'Rem') { 
		// User Remove
		if ($usertype === 'LAW') { 
		
			$sql_username = "SELECT * FROM Notary_Details WHERE UserName = :username LIMIT 1";

			if ($stmt_username = $pdo_notsl->prepare($sql_username)) {
				$stmt_username->bindParam(':username', $username, PDO::PARAM_STR);
				
				if ($stmt_username->execute()) {
					$row_username = $stmt_username->fetch(PDO::FETCH_ASSOC);
					
					if ($row_username) {
						// Data Insert To User_Remove
						try {
							$pdo_notsl->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

							$sqlnot = "INSERT INTO User_Remove (
								NotaryCode, PC, NotaryRegNoE, NotaryRegNoS, NotaryRegNoT, NICNo, NotaryName, Title, 
								NotaryFullNameE, NotaryFullNameS, NotaryFullNameT, NotaryNameE, NotaryNameS, NotaryNameT, 
								NotaryAdd1E, NotaryAdd1S, NotaryAdd1T, NotaryAdd2E, NotaryAdd2S, NotaryAdd2T, NotaryAdd3E, NotaryAdd3S, NotaryAdd3T,
								TelNo, FaxNo, MobNo, EmailAdd, DefProvince, LandReg, Judicial,
								LangE, LangS, LangT, BDay, AppointmentDate, Active, CancelDate, AddLoger, AddDate, AddTime, 
								UserName, Password, Block, SendEmail, RegisterDate, LastVisitDate, Activation, LastResetTime, ResetCount,
								RequireReset, LastLogIP, LastLogClientName, LastLogCountryName, LastLogCity, LastUserAgent, 
								LastLogDate, LastLogTime, Pass, InvalidAtt, InvalidAttDate, InvalidAttAll, Per
								
							) VALUES (
								:notcode, :notpc, :notrege, :notregs, :notregt, :notnicno, :notname, :nottitle,
								:notfullnamee, :notfullnames, :notfullnamet, :notnamee, :notnames, :notnamet,
								:notadd1e, :notadd1s, :notadd1t, :notadd2e, :notadd2s, :notadd2t, :notadd3e, :notadd3s, :notadd3t,
								:nottelno, :notfaxno, :notmobno, :notemailadd, :notdefprovince, :notlandreg, :notjudicial,
								:notlange, :notlangs, :notlangt, :notbday, :notappointmentdate, :notactive, :notcanceldate, :notaddloger,:notadddate, :notaddtime,
								:notusername, :notpassword, :notblock, :notsendemail, :notregisterdate, :notlastvisitdate, :notactivation, :notlastresettime, :notresetcount,
								:notrequirereset, :notlastlogip, :notlastlogclientname, :notlastlogcountryname, :notlastlogcity, :notlastuseragent, 
								:notlastlogdate, :notlastlogtime, :notpass, :notinvalidatt, :notinvalidattdate, :notinvalidattall, :notper
							)"; 

							$stmt = $pdo_notsl->prepare($sqlnot);

							$executeInsertSuccess = $stmt->execute([
								'notcode'      => $row_username["NotaryCode"] ?? '',
								'notpc'        => $row_username["PC"] ?? '',
								'notrege'      => $row_username["NotaryRegNoE"] ?? '',
								'notregs'      => $row_username["NotaryRegNoS"] ?? '',
								'notregt'      => $row_username["NotaryRegNoT"] ?? '',
								'notnicno'     => $row_username["NICNo"] ?? '',
								'notname'      => $row_username["NotaryName"] ?? '',
								'nottitle'     => $row_username["Title"] ?? '',
								'notfullnamee' => $row_username["NotaryFullNameE"] ?? '',
								'notfullnames' => $row_username["NotaryFullNameS"] ?? '',
								'notfullnamet' => $row_username["NotaryFullNameT"] ?? '',
								'notnamee'     => $row_username["NotaryNameE"] ?? '',
								'notnames'     => $row_username["NotaryNameS"] ?? '',
								'notnamet'     => $row_username["NotaryNameT"] ?? '',
								'notadd1e'     => $row_username["NotaryAdd1E"] ?? '',
								'notadd1s'     => $row_username["NotaryAdd1S"] ?? '',
								'notadd1t'     => $row_username["NotaryAdd1T"] ?? '',
								'notadd2e'     => $row_username["NotaryAdd2E"] ?? '',
								'notadd2s'     => $row_username["NotaryAdd2S"] ?? '',
								'notadd2t'     => $row_username["NotaryAdd2T"] ?? '',
								'notadd3e'     => $row_username["NotaryAdd3E"] ?? '',
								'notadd3s'     => $row_username["NotaryAdd3S"] ?? '',
								'notadd3t'     => $row_username["NotaryAdd3T"] ?? '',
								'nottelno'     => $row_username["TelNo"] ?? '',
								'notfaxno'     => $row_username["FaxNo"] ?? '',
								'notmobno'     => $row_username["MobNo"] ?? '',
								'notemailadd'     => $row_username["EmailAdd"] ?? '',
								'notdefprovince'     => $row_username["DefProvince"] ?? '',
								'notlandreg'     => $row_username["LandReg"] ?? '',
								'notjudicial'     => $row_username["Judicial"] ?? '',
								'notlange'     => $row_username["LangE"] ?? '',
								'notlangs'     => $row_username["LangS"] ?? '',
								'notlangt'     => $row_username["LangT"] ?? '',
								'notbday'     => cleanDate($row_username['Bday'] ?? null),
								'notappointmentdate'     => cleanDate($row_username['AppointmentDate'] ?? null),
								'notactive'     => $row_username["Active"] ?? '',
								'notcanceldate'     => cleanDate($row_username['CancelDate'] ?? null),
								'notaddloger'     => $row_username["AddLoger"] ?? '',
								'notadddate'     => cleanDate($row_username['AddDate'] ?? null),
								'notaddtime'     => $row_username["AddTime"] ?? '',								
								'notusername'     => $row_username["UserName"] ?? '',
								'notpassword'     => $row_username["Password"] ?? '',
								'notblock'     => $row_username["Block"] ?? '',
								'notsendemail'     => $row_username["SendEmail"] ?? '',
								'notregisterdate'     => cleanDate($row_username['RegisterDate'] ?? null),
								'notlastvisitdate'     => cleanDate($row_username['LastVisitDate'] ?? null),
								'notactivation'     => $row_username["Activation"] ?? '',
								'notlastresettime'     => cleanDate($row_username['LastResetTime'] ?? null),
								'notresetcount'     => $row_username["ResetCount"] ?? '',
								'notrequirereset'     => $row_username["RequireReset"] ?? '',
								'notlastlogip'     => $row_username["LastLogIP"] ?? '',								
								'notlastlogclientname'     => $row_username["LastLogClientName"] ?? '',
								'notlastlogcountryname'     => $row_username["LastLogCountryName"] ?? '',
								'notlastlogcity'     => $row_username["LastLogCity"] ?? '',
								'notlastuseragent'     => $row_username["LastUserAgent"] ?? '',	
								'notlastlogdate'     => cleanDate($row_username['LastLogDate'] ?? null),
								'notlastlogtime'     => cleanDate($row_username['LastLogTime'] ?? null),
								'notpass'     => $row_username["Pass"] ?? '',
								'notinvalidatt'     => $row_username["InvalidAtt"] ?? '',	
								'notinvalidattdate'     => cleanDate($row_username['InvalidAttDate'] ?? null),					
								'notinvalidattall'     => $row_username["InvalidAttAll"] ?? '',
								'notper'     => $row_username["Per"] ?? ''
							]);

							if ($executeInsertSuccess) {
								// Delete record from original table after successful backup insertion
								$sqlDelete = "DELETE FROM Notary_Details WHERE UserName = :username";
								$stmtDelete = $pdo_notsl->prepare($sqlDelete);
								$stmtDelete->execute(['username' => $username]);

								$_SESSION["msg_notsl"] = "User removed successfully!";
								$_SESSION["ref_notsl"] = "success";
								echo "<script type='text/javascript'>window.open('/Tools/Add/Active_Inactive_Remove_User.php','_self');</script>";
								exit;
							}

						} catch (PDOException $e) {
							echo "<h1>Database Error!</h1>";
							echo "Error: " . $e->getMessage();
							exit;
						}
					}
				}
			}
		}
	
		// User All
		if ($usertype === 'OFF') { 
			$sql_username = "SELECT * FROM User_All WHERE UserName = :username LIMIT 1";

			if ($stmt_username = $pdo_notsl->prepare($sql_username)) {
				$stmt_username->bindParam(':username', $username, PDO::PARAM_STR);
				
				if ($stmt_username->execute()) {
					$row_username = $stmt_username->fetch(PDO::FETCH_ASSOC);
					
					if ($row_username) {
						// Data Insert To User_Remove
						try {
							$pdo_notsl->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

							$sqlnot = "INSERT INTO User_Remove (
								NotaryCode, NICNo, NotaryName, Title, 
								NotaryFullNameE, NotaryFullNameS, NotaryFullNameT, NotaryNameE, NotaryNameS, NotaryNameT, 
								TelNo, MobNo, EmailAdd, DefProvince, LandReg, Judicial,
								LangE, LangS, 
								UserName, Password, Block, SendEmail, RegisterDate, LastVisitDate, Activation, LastResetTime, ResetCount,
								RequireReset, LastLogIP, LastLogClientName, LastLogCountryName, LastLogCity, LastUserAgent, 
								LastLogDate, LastLogTime, Pass, InvalidAtt, InvalidAttDate, InvalidAttAll, Per, Active
								 
								 
							) VALUES (
								:notcode, :notnicno, :notname, :nottitle,
								:notfullnamee, :notfullnames, :notfullnamet, :notnamee, :notnames, :notnamet,
								:nottelno, :notmobno, :notemailadd, :notdefprovince, :notlandreg, :notjudicial,
								:notlange, :notlangs, 
								:notusername, :notpassword, :notblock, :notsendemail, :notregisterdate, :notlastvisitdate, :notactivation, :notlastresettime, :notresetcount,
								:notrequirereset, :notlastlogip, :notlastlogclientname, :notlastlogcountryname, :notlastlogcity, :notlastuseragent, 
								:notlastlogdate, :notlastlogtime, :notpass, :notinvalidatt, :notinvalidattdate, :notinvalidattall, :notper, :notactive
							)"; 

							$stmt = $pdo_notsl->prepare($sqlnot);

							$executeInsertSuccess = $stmt->execute([
								'notcode'      => $row_username["OfficeNo"] ?? '',
								'notnicno'     => $row_username["NICNo"] ?? '',
								'notname'      => $row_username["FullName"] ?? '',
								'nottitle'     => $row_username["Title"] ?? '',
								'notfullnamee' => $row_username["FullNameE"] ?? '',
								'notfullnames' => $row_username["FullNameS"] ?? '',
								'notfullnamet' => $row_username["FullNameT"] ?? '',
								'notnamee'     => $row_username["NameWithInitialE"] ?? '',
								'notnames'     => $row_username["NameWithInitialS"] ?? '',
								'notnamet'     => $row_username["NameWithInitialT"] ?? '',
								'nottelno'     => $row_username["TelNo"] ?? '',
								'notmobno'     => $row_username["MobNo"] ?? '',
								'notemailadd'     => $row_username["EmailAdd"] ?? '',
								'notdefprovince'     => $row_username["DefLang"] ?? '',
								'notlandreg'     => $row_username["UserCreator"] ?? '',
								'notjudicial'     => $row_username["Params"] ?? '',
								'notlange'     => $row_username["OtpKey"] ?? '',
								'notlangs'     => $row_username["otep"] ?? '',
								'notusername'     => $row_username["UserName"] ?? '',
								'notpassword'     => $row_username["Password"] ?? '',
								'notblock'     => $row_username["Block"] ?? '',
								'notsendemail'     => $row_username["SendEmail"] ?? '',
								'notregisterdate'     => cleanDate($row_username['RegisterDate'] ?? null),
								'notlastvisitdate'     => cleanDate($row_username['LastVisitDate'] ?? null),
								'notactivation'     => $row_username["Activation"] ?? '',
								'notlastresettime'     => cleanDate($row_username['LastResetTime'] ?? null),
								'notresetcount'     => $row_username["ResetCount"] ?? '',
								'notrequirereset'     => $row_username["RequireReset"] ?? '',
								'notlastlogip'     => $row_username["LastLogIP"] ?? '',						
								'notlastlogclientname'     => $row_username["LastLogClientName"] ?? '',
								'notlastlogcountryname'     => $row_username["LastLogCountryName"] ?? '',
								'notlastlogcity'     => $row_username["LastLogCity"] ?? '',
								'notlastuseragent'     => $row_username["LastUserAgent"] ?? '',	
								'notlastlogdate'     => cleanDate($row_username['LastLogDate'] ?? null),
								'notlastlogtime'     => cleanDate($row_username['LastLogTime'] ?? null),
								'notpass'     => $row_username["Pass"] ?? '',
								'notinvalidatt'     => $row_username["InvalidAtt"] ?? '', 
								'notinvalidattdate'     => cleanDate($row_username['InvalidAttDate'] ?? null),				
								'notinvalidattall'     => $row_username["InvalidAttAll"] ?? '',
								'notper'     => $row_username["Per"] ?? '',
								'notactive'     => $row_username["Active"] ?? ''
							]);

							if ($executeInsertSuccess) {
								// Delete record from original table after successful backup insertion
								$sqlDelete = "DELETE FROM User_All WHERE UserName = :username";
								$stmtDelete = $pdo_notsl->prepare($sqlDelete);
								$stmtDelete->execute(['username' => $username]);

								$_SESSION["msg_notsl"] = "User removed successfully!";
								$_SESSION["ref_notsl"] = "success";
								echo "<script type='text/javascript'>window.open('/Tools/Add/Active_Inactive_Remove_User.php','_self');</script>";
								exit;
							}

						} catch (PDOException $e) {
							echo "<h1>Database Error!</h1>";
							echo "Error: " . $e->getMessage();
							exit;
						}
					}
				}
			}
		}
	
	
	
	
	
	}
	else {
		// User Active and Inactive

		try {
			$pdo_notsl->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

			$tableName = ($usertype === 'LAW') ? 'Notary_Details' : 'User_All';

			$sqlnot = "UPDATE {$tableName} SET 
						Block      = :block,
						Activation = :activation,
						Active     = :active,
						InvalidAtt = :invalidatt
					  WHERE UserName = :username"; 

			$stmt = $pdo_notsl->prepare($sqlnot);

			$executeUpdateSuccess = $stmt->execute([
				'block'      => $block ?? '0',
				'activation' => $activation ?? '0',
				'active'     => $active ?? 'C',
				'invalidatt' => $invalidatt ?? '0',
				'username'   => $username ?? ''
			]);

			if ($executeUpdateSuccess) {
				$_SESSION["msg_notsl"] = "User status updated successfully!";
				$_SESSION["ref_notsl"] = "success";
				echo "<script type='text/javascript'>window.open('/Tools/Add/Active_Inactive_Remove_User.php','_self');</script>";
				exit;
			}

		} catch (PDOException $e) {
			echo "<h1>Database Error!</h1>";
			echo "Error: " . $e->getMessage();
			exit;
		}
	}
	
} 
?>



<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    body {font-family: Arial, Helvetica, sans-serif; background-color: #f1f1f1;}
        .container {
            padding: 16px;
            width: 95%;
            max-width: 800px;
            margin: auto;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        input[type=text], select {
            width: 100%;
            padding: 12px 15px;
            margin: 4px 0;
            display: inline-block;
            border: 1px solid #ccc;
            box-sizing: border-box;
            border-radius: 20px; 
            outline: none;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .form-group {
    display: flex;
    flex-direction: row;
    margin-bottom: 15px;
    align-items: flex-start;
}

.label-cell {
    width: 25%; 
    font-weight: bold;
    padding-top: 8px;
}

.input-container {
    display: flex;
    flex-direction: column;
    gap: 10px; 
    width: 75%;
}

.input-cell {
    position: relative;
    flex: 1; 
}

input[type=text]:required:not(:placeholder-shown):invalid,
input[type=text]:required:invalid:focus-within {
    border: 2px solid #ff4d4d;
    background-color: #fff5f5;
}

select:required:not(:focus):invalid,
select:required:invalid:focus-within {
    border: 2px solid #ff4d4d;
    background-color: #fff5f5;
}

.error-msg {
    color: #ff4d4d;
    font-size: 13px;
    margin-top: 5px;
    margin-left: 10px;
    display: none; 
    font-weight: bold;
}

input[type=text]:required:not(:placeholder-shown):invalid + .error-msg {
    display: block;
}
select:required:not(:focus):invalid + .error-msg {
    display: block;
}

.error { color: red; }

@media screen and (max-width: 768px) {
    .form-group {
        flex-direction: column;
    }

    .label-cell {
        width: 100%; 
        margin-bottom: 5px;
    }

    .input-container {
        flex-direction: column; 
        width: 100%;
        gap: 8px;
    }
    
    .input-cell {
        width: 100%;
    }
}
        
        
        
button {
  background-color: #04AA6D;
  color: white;
  padding: 14px 20px;
  margin: 8px 0;
  border: none;
  cursor: pointer;
  width: 100%;
}

button:hover {
  opacity: 0.8;
}

.loginbtn {
  width: auto;
  padding: 10px 18px;
  background-color: #32CD32;
  margin: auto;
}
.cancelbtn {
  width: auto;
  padding: 10px 18px;
  background-color: #f44336;
}

.imgcontainer {
  text-align: center;
  margin: 24px 0 12px 0;
}

img.avatar {
  width: 30%;
  border-radius: 50%;
}

span.psw {
  float: right;
  padding-top: 16px;
}

/* Change styles for span and cancel button on extra small screens */
@media screen and (max-width: 400px) {
  span.psw {
     display: block;
     float: none;
  }
  .cancelbtn {
     width: 100%;
  }
}

#StafSi {background-image: linear-gradient(#ffffff,#99ffeb);}


.error {
    color: #FF0000;
    font-size: 16px;
}


/* The message box is shown when the user clicks on the password field */
#message {
  display:none;
  background: #f1f1f1;
  color: #000;
  position: relative;
  padding: 0px;
  margin-top: 0px;
}

#message p {
  padding: 0px 0px;
  font-size: 16px;
}

/* Add a green text color and a checkmark when the requirements are right */
.valid {
  color: green;
}

.valid:before {
  position: relative;
  left: -15px;
  content: "✔";
}

/* Add a red text color and an "x" when the requirements are wrong */
.invalid {
  color: red;
}

.invalid:before {
  position: relative;
  left: -15px;
  content: "✖";
}

.label {
  color: white;
  padding: 6px 15px; 
  font-family: Arial, sans-serif;
  display: inline-block;
  border-radius: 20px;
  font-size: 14px;
}
.danger { background-color: #f44336; } 
</style>

<Script>
function showUserDetails(str) {
    document.getElementById("txtUserDetails").innerHTML = "";
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("txtUserDetails").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Tools/Search/User_Details_Search.php?q="+str,true);
    xmlhttp.send();
}

</Script>

</head>

<body>
	
	<div class="container1" style="background-color:#f1f1f1">
	<?php
	 $forms = $provwebhttp.'Tools/Add/Active_Inactive_Remove_User.php';
    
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
	
		<form action="" method="post">
		<?php
    
			date_default_timezone_set("Asia/Colombo");
			$add_date="".date("Y-m-d")."" ;
			$add_time="".date("H:i:s")."" ;
			
			echo "<div  id='StafSi' class ='container'>";
				$msg = $_SESSION["msg_notsl"] ?? '' ; 
				
				//echo "<h2 style='text-align: center;'> $LineP[1] </h2>";

				echo "<div class='imgcontainer'>";
					echo "<img src='/Icon/forgotpassword.jpg' alt='Avatar' class='avatar'>";
				echo "</div>";
				
				echo "<span class='label danger'><b>" . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . "</b></span>";
		?>				
				
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineP[15] ." -> ".$titlehead." - Line 15"; ?>"> <?php echo $LineP[15] ?? 'User Name'; ?> <span class='error'>*</span>  :</div>
					<div class="input-container">
						<div class="input-cell">
							<input list="usernames_list" name="username" class="form-control" id="username" onClick="showUserDetails(this.value)" onBlur="showUserDetails(this.value)" required>
							<datalist id="usernames_list">
							<?php 
							echo "<option value='".$LinkA[5]."'>-- " . $LineP[5] . " --</option>";
							if ($offper == 'DeptSup') {					
								$sqlut = "SELECT ID, UserName, NotaryFullNameE, NotaryFullNameS, NotaryFullNameT, NotaryCode, TelNo, MobNo, EmailAdd, NICNo, Active, Activation, Block, Per  FROM Notary_Details Where Per ='LAW' Order by NotaryFullNameE"; }
							if ($offper == 'DeptAdm') {					
								$sqlut = "SELECT ID, UserName, NotaryFullNameE, NotaryFullNameS, NotaryFullNameT, NotaryCode, TelNo, MobNo, EmailAdd, NICNo, Active, Activation, Block, Per  FROM Notary_Details Where Per ='LAW' Order by NotaryFullNameE"; }
						
						
							$resultut = $pdo_notsl->query($sqlut);
							while($rowut = $resultut->fetch(PDO::FETCH_ASSOC)) {
								$id = htmlspecialchars($rowut['ID'], ENT_QUOTES, 'UTF-8');
								$username = htmlspecialchars($rowut['UserName'], ENT_QUOTES, 'UTF-8');
								$fullnamee = htmlspecialchars($rowut['NotaryFullNameE'], ENT_QUOTES, 'UTF-8');
								
								echo "<option value='{$username}' label='{$fullnamee} ({$id} {$username} )'>{$username} - {$fullnamee}</option>";
							} 
							
							if ($offper == 'DeptSup') {					
								$sqlut = "SELECT id, UserName, FullNameE, FullNameS, FullNameT, TelNo, MobNo, EmailAdd, NICNo, Activation, Block, Per  FROM User_All  Order by FullNameE"; }
							if ($offper == 'DeptAdm') {					
								$sqlut = "SELECT id, UserName, FullNameE, FullNameS, FullNameT, TelNo, MobNo, EmailAdd, NICNo, Activation, Block, Per  FROM User_All Where (Per ='DeptOff' || Per ='LandAdm' || Per ='LandOff' || Per ='CSOff' || Per ='LGAOff') Order by FullNameE"; }
							if ($offper == 'LandAdm') {					
								$sqlut = "SELECT id, UserName, FullNameE, FullNameS, FullNameT, TelNo, MobNo, EmailAdd, NICNo, Activation, Block, Per  FROM User_All Where (Per ='LandOff' AND OfficeNo = '$offoffno' ) Order by FullNameE"; }
												
							$resultut = $pdo_notsl->query($sqlut);
							while($rowut = $resultut->fetch(PDO::FETCH_ASSOC)) {
								$id = htmlspecialchars($rowut['id'], ENT_QUOTES, 'UTF-8');
								$username = htmlspecialchars($rowut['UserName'], ENT_QUOTES, 'UTF-8');
								$fullnamee = htmlspecialchars($rowut['FullNameE'], ENT_QUOTES, 'UTF-8');
								
								echo "<option value='{$username}' label='{$fullnamee} ({$id} {$username}) '>{$username} - {$fullnamee}</option>";
							} 
							?>
							</datalist>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
					</div>
				</div>
				
				<!-- Only Notary Start-->
				<div id="txtUserDetails"> 
				</div>
				<!-- Only Notary End -->
                		
      
				<?php
					echo "<div id='LandRegCodeCheck'>";
					echo "<input type='submit' name='send' value='Add Action' class='loginbtn'>";
					echo "</div>";
				?>
            
			</div>
  
		</form>
	</div>
		
</body>
</html>