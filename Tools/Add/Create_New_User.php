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

 











    
    
    
   
if(isset($_POST['send']))   // it checks whether the user clicked login button or not 
{
    $nameErr = "";
    $newuser = test_input($_POST['uname']);
    
    $lrnotno   = test_input($_POST['lrnotno'] ?? '');
    $seccopy   = test_input($_POST['seccopy'] ?? '');
    
    // Trilingual 
    $notregnoe = test_input($_POST['notregnoe'] ?? '');
    $notregnos = test_input($_POST['notregnos'] ?? '');
    $notregnot = test_input($_POST['notregnot'] ?? '');
    
    $notnic = test_input($_POST['notnic'] ?? '');
    $usertype = test_input($_POST['usertype'] ?? '');
    $nottitle = test_input($_POST['nottitle'] ?? '');
    $notfnae = test_input($_POST['notfnae'] ?? '');
    if (!preg_match("/^[a-zA-Z' ]*$/", $notfnae)) {
        $nameErr .= $LineE[9]." :- Only English letters, and white space allowed.</br>";
    }
    $notfnas = test_input($_POST['notfnas'] ?? '');
    $notfnat = test_input($_POST['notfnat'] ?? '');
    $notsnae = test_input($_POST['notsnae'] ?? '');
    if (!preg_match("/^[a-zA-Z.' ]*$/",$notsnae)) {
      $nameErr .= $LineE[10]." :- Only letters, .(dot) and white space allowed.</br>";
    }
    $notsnas = test_input($_POST['notsnas'] ?? '');
    $notsnat = test_input($_POST['notsnat'] ?? '');
    
    $notadd1e = test_input($_POST['notadd1e'] ?? '');
    $notadd1s = test_input($_POST['notadd1s'] ?? '');
    $notadd1t = test_input($_POST['notadd1t'] ?? '');
    $notadd2e = test_input($_POST['notadd2e'] ?? '');
    $notadd2s = test_input($_POST['notadd2s'] ?? '');
    $notadd2t = test_input($_POST['notadd2t'] ?? '');
    $notadd3e = test_input($_POST['notadd3e'] ?? '');
    $notadd3s = test_input($_POST['notadd3s'] ?? '');
    $notadd3t = test_input($_POST['notadd3t'] ?? '');
    $email = test_input($_POST['notemail'] ?? '');
	
	$name = !empty($notsnae) ? $notsnae : (!empty($notsnas) ? $notsnas : ($notsnat ?? ''));
	
    if (empty($email)) {
        $emailErr .= $LineE[14]." :- විද්‍යුත් තැපැල් ලිපිනය අනිවාර්ය වේ (Email is required).</br>";
    } 
    else {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailErr .= $LineE[14]." :- Invalid email format (e.g., name@domain.com).</br>"; 
        }
    }
    
    $nottel = test_input($_POST['nottel']);
    if ($nottel <> '') {
        if (!preg_match("/^[0-9]{10}$/", $nottel)) {
            $telErr .= $LineE[12]." :- Invalid phone number. Only 10 digits allowed (e.g., 0912223484).</br>";
        }
    }
    
    $notmob = test_input($_POST['notmob']);
    if ($notmob <> '') {
        if (!preg_match("/^[0-9]{10}$/", $notmob)) {
            $telErr .= $LineE[13]." :- Invalid phone number. Only 10 digits allowed (e.g., 0719207422).</br>";
        }
    }
    
    
     //////// Login Details
	$nowday = $nowtime = $arrivaltime = $arrivaldate =  $addyear = $nowhour = '';
    date_default_timezone_set("Asia/Colombo");
    $nowday = date("Y-m-d") ?? '';
    $nowtime = date("H:i:s") ?? '';
    $arrivaltime = $_SESSION['nowtime'] ?? '';
    $arrivaldate = $_SESSION['nowday'] ?? '';
    $addyear=date("Y") ?? '';
    $nowhour = date("h") ?? '';
    
    if ( $lrnotno <> '' ) {
            
		// Check Land Reg No
		if (substr($lrnotno,1,1) <>"/" ) { echo " Pl Enter Valid Code No of Land Registry"; exit; }
	
        if (preg_match('/^([0-9])\/([0-9]{1,2})\/([0-9]{2})\/([0-9]+)$/', $lrnotno, $matches)) {
            
            $lrProv = $matches[1];
            $lrDist = $matches[2];
            $lrLand = $matches[3];
            $lrCode = $matches[4];
    
            if ($lrProv > 9 || $lrDist > 25 || $lrLand > 60 || $lrCode > 1000000) {
                echo "Pl. Enter Correct Notary Code"; 
                exit;
            }
    
            $sqlNList = "SELECT LandRegCode FROM NotaryList WHERE LandRegCode = :lrnotno";
            $stmt = $pdo_notsl->prepare($sqlNList);
            $stmt->execute([':lrnotno' => $lrnotno]);
            
            if (!$stmt->fetch()) { 
            
                $sqlNDetails = "SELECT NotaryCode FROM Notary_Details WHERE NotaryCode = :lrnotno";
                $stmtDetails = $pdo_notsl->prepare($sqlNDetails);
                $stmtDetails->execute([':lrnotno' => $lrnotno]);
                
                if (!$stmtDetails->fetch()) {
                }
            }
        
        } else {
            echo "Pl. Enter Correct Notary Code"; 
            exit;
        }
    
    }
     
       
    
    if ($nameErr <> '') { 
        echo "<h2>Your Following Input: Invalid</h2></br>";
        echo $nameErr; exit; }
    
    $notna = $notfnae." ".$notfnas." ".$notfnat;
    
    // 1. Program Logging Directory Initialization
    $target_dir_pro = ROOT_PATH_NOT . "History/Program/" . $addyear . "/Tools/";
   
    // Recursively create the entire directory path if it doesn't exist (0755 permissions are standard)
    if (!is_dir($target_dir_pro)) {
    	if (!@mkdir($target_dir_pro, 0777, true) && !is_dir($target_dir_pro)) {
        	error_log("Failed to create directory: " . $target_dir_pro); 
    	}
    } 
    if (!is_dir($target_dir_pro)) {
    @mkdir($target_dir_pro, 0777, true);
}




    // 2. Format the Log Content
    $file_path = $target_dir_pro . "New_User.txt";
    
    $txt_content  = "\n----------------------------------------------------------------------";
    $txt_content .= "\nCreate New User - " . $newuser;
    $txt_content .= "\nLoger\t" . $newuser . "\t" . $ipadd . "\t" . $clientna . "\t" . $conna . "-" . $cityna . "\t" . $nowday . " - " . $nowtime;
    
	if (is_dir($target_dir_pro)) {
		file_put_contents($file_path, $txt_content); 
	} else {
		error_log("Directory missing: " . $target_dir_pro);
	}
    ///// End Login Details

	// User Name Available
	if ($usertype == 'LAW') {
		$sql = "SELECT * FROM Notary_Details WHERE UserName = :username LIMIT 1"; }
	else {
		$sql = "SELECT * FROM User_All WHERE UserName = :username LIMIT 1"; }
		
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute(['username' => $newuser]);
    
    if ($stmt->fetch()) { 
        $qu = "Username " . htmlspecialchars($newuser, ENT_QUOTES, 'UTF-8') . " is already taken. Please try another username.";
        $ref = "ref";
        
        $_SESSION["msg_notsl"] = $qu; 
        $_SESSION["ref_notsl"] = $ref;
        
        echo "<script type='text/javascript'>window.open('/Tools/Add/Create_New_User.php','_self');</script>"; 
        exit; 
    } 
	
	// Notary Code Available
    if ($usertype == 'LAW') {
		$sql = "SELECT * FROM Notary_Details WHERE NotaryCode = :notcode LIMIT 1";
		$stmt = $pdo_notsl->prepare($sql);
		$stmt->execute(['notcode' => $lrnotno]);
			
		if ($stmt->fetch()) { 
			$qu = "Notary Code " . urlencode($lrnotno) . " already has an account. Please use your correct Notary Code or contact support.";
			$ref = "ref";
				
			echo "<script type='text/javascript'>window.open('/Tools/Add/Create_New_User.php?q=$qu&ref=$ref','_self');</script>"; 
			exit; 
		}
	}
	
	// Email Address Available
    if ($usertype == 'LAW') {
		$sql = "SELECT * FROM Notary_Details WHERE EmailAdd = :email LIMIT 1"; }
	else {
		$sql = "SELECT * FROM User_All WHERE EmailAdd = :email LIMIT 1"; }
		
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute(['email' => $email]);
    
    if ($stmt->fetch()) { 
        $qu = "Email Address " . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . " is already registered. Please use a different E-mail Address.";
        $ref = "ref";
        
        $_SESSION["msg_notsl"] = $qu; 
        $_SESSION["ref_notsl"] = $ref;
        
        echo "<script type='text/javascript'>window.open('/Tools/Add/Create_New_User.php','_self');</script>"; 
        exit; 
    } 
	
	// NIC No Available
    if ($usertype == 'LAW') {
		$sql = "SELECT * FROM Notary_Details WHERE NICNo = :notnic LIMIT 1"; }
	else {
		$sql = "SELECT * FROM User_All WHERE NICNo = :notnic LIMIT 1"; }
		
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute(['notnic' => $notnic]);
    
    if ($stmt->fetch()) { 
        $qu = "NIC No " . htmlspecialchars($notnic, ENT_QUOTES, 'UTF-8') . " is already registered. Please use a different NIC.";
        $ref = "ref";
        
        $_SESSION["msg_notsl"] = $qu; 
        $_SESSION["ref_notsl"] = $ref;
        
        echo "<script type='text/javascript'>window.open('/Tools/Add/Create_New_User.php','_self');</script>"; 
        exit; 
    } 
	
	
	// Mob No Available
    if ($usertype == 'LAW') {
		$sql = "SELECT * FROM Notary_Details WHERE MobNo = :mobno LIMIT 1"; }
	else {
		$sql = "SELECT * FROM User_All WHERE MobNo = :mobno LIMIT 1"; }
		
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute(['mobno' => $notmob]);
    
    if ($stmt->fetch()) { 
        $qu = "Mobile No " . htmlspecialchars($mobno, ENT_QUOTES, 'UTF-8') . " is already registered. Please use a different Mobile No.";
        $ref = "ref";
        
        $_SESSION["msg_notsl"] = $qu; 
        $_SESSION["ref_notsl"] = $ref;
        
        echo "<script type='text/javascript'>window.open('/Tools/Add/Create_New_User.php','_self');</script>"; 
        exit; 
    } 
	        
                            
    //$hash = password_hash($psw, PASSWORD_DEFAULT);
    $otpno = rand(100000, 999999);
	$hash = password_hash($otpno, PASSWORD_DEFAULT);
    
    $regdate = $nowday . ' ' . $nowtime;
    
	if ($usertype == 'LAW') {                  
		$pc = substr($lrnotno,0,1);
	}
	
	try {
		$pdo_notsl->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

		if ($usertype == 'LAW') {             
			$sqlnot = "INSERT INTO Notary_Details (
				NotaryCode, PC, NotaryRegNoE, NotaryRegNoS, NotaryRegNoT, NICNo, NotaryName, Title, 
				NotaryFullNameE, NotaryFullNameS, NotaryFullNameT, NotaryNameE, NotaryNameS, NotaryNameT, 
				NotaryAdd1E, NotaryAdd1S, NotaryAdd1T, NotaryAdd2E, NotaryAdd2S, NotaryAdd2T, 
				NotaryAdd3E, NotaryAdd3S, NotaryAdd3T, TelNo, MobNo, EmailAdd, LandReg, Active, 
				UserName, AddLoger, AddDate, AddTime, Password, Block, RegisterDate, Activation, Pass, Per
			) VALUES (
				:lrnotno, :pc, :notregnoe, :notregnos, :notregnot, :notnic, :notna, :nottitle, 
				:notfnae, :notfnas, :notfnat, :notsnae, :notsnas, :notsnat, 
				:notadd1e, :notadd1s, :notadd1t, :notadd2e, :notadd2s, :notadd2t, 
				:notadd3e, :notadd3s, :notadd3t, :nottel, :notmob, :email, :seccopy, 'A', 
				:newuser, :offid, :nowday, :nowtime, :hash, '0', :regdate, '1', :otpno, :usertype
			)";

			$stmt = $pdo_notsl->prepare($sqlnot);

			$executeSuccess = $stmt->execute([
				'lrnotno'    => $lrnotno ?? '',
				'pc'         => $pc ?? '',
				'notregnoe'  => $notregnoe ?? '',
				'notregnos'  => $notregnos ?? '',
				'notregnot'  => $notregnot ?? '',
				'notnic'     => $notnic ?? '',
				'notna'      => $notna ?? '',
				'nottitle'   => $nottitle ?? '',
				'notfnae'    => $notfnae ?? '',
				'notfnas'    => $notfnas ?? '',
				'notfnat'    => $notfnat ?? '',
				'notsnae'    => $notsnae ?? '',
				'notsnas'    => $notsnas ?? '',
				'notsnat'    => $notsnat ?? '',
				'notadd1e'   => $notadd1e ?? '',
				'notadd1s'   => $notadd1s ?? '',
				'notadd1t'   => $notadd1t ?? '',
				'notadd2e'   => $notadd2e ?? '',
				'notadd2s'   => $notadd2s ?? '',
				'notadd2t'   => $notadd2t ?? '',
				'notadd3e'   => $notadd3e ?? '',
				'notadd3s'   => $notadd3s ?? '',
				'notadd3t'   => $notadd3t ?? '',
				'nottel'     => $nottel ?? '',
				'notmob'     => $notmob ?? '',
				'email'      => $email ?? '',
				'seccopy'    => $seccopy ?? '',
				'newuser'    => $newuser ?? '',
				'offid'      => $offid ?? '',
				'nowday'     => $nowday ?? '',
				'nowtime'    => $nowtime ?? '',
				'hash'       => $hash ?? '',
				'regdate'    => $regdate ?? '',
				'otpno'      => $otpno ?? '',
				'usertype'   => $usertype ?? ''
			]);

		} else {                        
			$sqlnot = "INSERT INTO User_All (
				name, UserName, EmailAdd, Password, Block, RegisterDate, Activation, Title, 
				FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, 
				NICNo, TelNo, MobNo, OfficeNo, 
				UserCreator, Pass, Per,
				Params
			) VALUES (
				:notname, :newuser, :email, :hash, '0', :regdate, '1', :nottitle, 
				:notfnae, :notfnas, :notfnat, :notsnae, :notsnas, :notsnat, 
				:notnic, :nottel, :notmob, :seccopy, 
				:offid, :otpno, :usertype,
				''
			)";

			$stmt = $pdo_notsl->prepare($sqlnot);

			$executeSuccess = $stmt->execute([
				'notname'   => $name ?? '',
				'newuser'   => $newuser ?? '',
				'email'     => $email ?? '',
				'hash'      => $hash ?? '',
				'regdate'   => $regdate ?? '',
				'nottitle'  => $nottitle ?? '',
				'notfnae'   => $notfnae ?? '',
				'notfnas'   => $notfnas ?? '',
				'notfnat'   => $notfnat ?? '',
				'notsnae'   => $notsnae ?? '',
				'notsnas'   => $notsnas ?? '',
				'notsnat'   => $notsnat ?? '',
				'notnic'    => $notnic ?? '',
				'nottel'    => $nottel ?? '',
				'notmob'    => $notmob ?? '',
				'seccopy'   => $seccopy ?? '',
				'offid'     => $offid ?? '',
				'otpno'     => $otpno ?? '',
				'usertype'  => $usertype ?? ''
			]);
		}

		if ($executeSuccess) {
			// Success Logic
		}

	}  catch (PDOException $e) {
        echo "<h1>Database Error!</h1>";
        echo "Error: " . $e->getMessage();
        exit;
    }
	
    if ($usertype == 'LAW') { $p = '1'; }
	else { $p = '0'; }
				
    $msgid = $notmob."".$nowday."".$nowtime;
    $msg = "Please don’t share this with anyone. use ".$otpno." as OTP in Create user in Revenue Dept. or click ".$provweb."/Login/User_Verify.php?q=$hash&qu=$newuser&p=$p ";
                                
    // Send OTP Msg
    // 1. Secure verification check using PDO
    $sqlCheckMSG = "SELECT 1 FROM msg WHERE MSGID = :msgid LIMIT 1";
    $stmtCheck = $pdo_notsl->prepare($sqlCheckMSG);
    $stmtCheck->execute(['msgid' => $msgid]);
                        
    // If the message has NOT been sent yet
    if (!$stmtCheck->fetch()) { 
                            
        // Explicit comparison check for non-empty or test placeholder value
        if ($notmob != '' && $notmob != '0710000000') { 
                                
            // Formulate SMS message content payload parameters safely
            $msg = str_replace($notmob, "", $msg);
                                
            // Define paths cleanly
            include_once ROOT_PATH_NOT ."DBPath/ESMSWS.php";
                                                                
            $session = createSession('', $smsusername, $smspassword, '');
            $sendMessages = sendMessages($session, $smsmask, $msg, explode(",", $notmob), 0);
            closeSession($session);
                                
            // 2. Log OTP record inside 'msg' table cleanly using PDO
            $sql_otp = "INSERT INTO msg (MSGID, FileNo, MSGTo, MSG, MSGGenLoger, MSGGenDate, MSGGenTime, Action) 
                VALUES (:msgid, :lrnotno, :notmob, :msg, :newuser, :nowday, :nowtime, 'S')";
                                
            $stmtOtp = $pdo_notsl->prepare($sql_otp);
            $stmtOtp->execute([
                'msgid'    => $msgid,
                'lrnotno'  => $lrnotno,
                'notmob'   => $notmob,
                'msg'      => $msg,
                'newuser'  => $newuser,
                'nowday'   => $nowday,
                'nowtime'  => $nowtime
            ]);
        }
    }                            
    // End OTP
                            
    // Send Email
	if ($usertype === 'LAW') { $p = '1'; }
	else { $p = '0'; }
    $clean_provweb = trim($provweb);
                                                            
    $subject = "Welcome ".$newuser."! your action is required.";

    $txt = "";
    $provweb1 = "https://{$clean_provweb}/Icon/forgotpassword.jpg";                       
  
    $txt = "
        <html>
            <head>
            <title>Stampduty System</title>
            </head>
            <body>
                <img src='$provweb1' alt='Avatar' class='avatar'>
                <p>Welcom to Stampduty System</p>                        
            </body>
        </html>";
    $txt.="Please do not reply to this email as it will not be viewed.\n";
    $txt.= "We’re super excited to have you as part of the Stampduty System! One last thing before you embark on your online journey: verify your email address, Change Your Password and Details.\n";
                        
    $txt.= "https://{$clean_provweb}/Login/User_Verify.php?q=$hash&qu=$newuser&p=$p";
                        
    if ($provnoreply <> "") {
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
                            
        $headers .= "From: " . trim($provnoreply) . "\r\n";
        $headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
                            
        if (mail($email, $subject, $txt, $headers)) {
            $qu= "New User Create Sucessfuly";
            $ref="ref";
			if ($usertype === 'LAW') { $p = '1'; }
			else { $p = '0'; }
			
			echo "<script type='text/javascript'> window.open('https://$provweb/index.php?ref=$ref&qu=$newuser&p=$p', '_self'); </script>";  
            exit;  
        } else {
            error_log("PHP mail() failed to send email to: " . $email);
        }
    }
    else {
		if ($gmailusername <> '') {
			$mail = new PHPMailer(true);

			try {
    			// --- Server Settings ---
    			$mail->isSMTP();
    			$mail->Host       = 'smtp.gmail.com';
    			$mail->SMTPAuth   = true;
    			$mail->Username   = $gmailusername; 
    			$mail->Password   = $gmailpassword; 
    			$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    			$mail->Port       = 587;

    			// --- Localhost / Docker SSL Verification Bypass ---
    			$mail->SMTPOptions = array(
        			'ssl' => array(
            			'verify_peer'       => false,
            			'verify_peer_name'  => false,
            			'allow_self_signed' => true
        			)
    			);
    			
				// --- Recipients & Content ---$gmailheadline
    			$mail->setFrom($gmailusername, 'System Admin' );
    			$mail->addAddress($email); 

    			$mail->isHTML(true);
    			$mail->Subject = $subject;
    			$mail->Body    = $txt;

    			$mail->send();
    
    			// echo "Email sent successfully!";
				if ($usertype === 'LAW') { $p = '1'; }
				else { $p = '0'; }
				$_SESSION['notuse_notsl'] = $newuser;
				$_SESSION['ref'] = "ref";
				$_SESSION['user_per'] = $p;

               // $qu= "New User Create Sucessfuly"; 
                $ref="ref";
                echo "<script type='text/javascript'> window.open('https://$provweb/index.php?ref=$ref&qu=$newuser&p=$p', '_self'); </script>";  
                exit;
			} catch (Exception $e) {
    			error_log("Mail Error: " . $mail->ErrorInfo);
    			echo "Mail Error: " . $mail->ErrorInfo;
			}
        }                          
    }
               
	// End Email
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
    document.getElementById("txtUser").innerHTML = "";
    if (str.length<1) {
        document.getElementById("txtUser").innerHTML = "";
        return;
     } else { 
        if (window.XMLHttpRequest) {
            xmlhttp = new XMLHttpRequest();
        } else {
            xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
         }
        xmlhttp.onreadystatechange = function() {
            if (this.readyState == 4 && this.status == 200) {
                document.getElementById("txtUser").innerHTML = this.responseText;
             }
        };
        xmlhttp.open("GET","/Tools/Search/New_User_Search.php?q="+str,true);
        xmlhttp.send();
    }
}

function showMobNoDetails(str) {
    document.getElementById("txtMobNo").innerHTML = "";
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("txtMobNo").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Tools/Search/New_User_MobNo_Search.php?q="+str,true);
    xmlhttp.send();
}


function showEmailDetails(str) {
    document.getElementById("txtEmail").innerHTML = "";
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("txtEmail").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Tools/Search/New_User_Email_Search.php?q="+str,true);
    xmlhttp.send();
}


function showLandRegCode(str) {
    document.getElementById("LandRegCodeCheck").innerHTML = "";
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("LandRegCodeCheck").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Tools/Search/New_User_LandRegCode_Search.php?q="+str,true);
    xmlhttp.send();
}


function showNIC(str) {
    document.getElementById("txtNIC").innerHTML = "";
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("txtNIC").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Tools/Search/New_User_NIC_Search.php?q="+str,true);
    xmlhttp.send();
}

function showNotary(str) {
    document.getElementById("txtNewUser").innerHTML = "";
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("txtNewUser").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Tools/Search/New_User_Notary_Search.php?q="+str,true);
    xmlhttp.send();
}

function showNotaryAdd(str) {
    document.getElementById("txtNewUserAdd").innerHTML = "";
    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }
    xmlhttp.onreadystatechange = function() {
        if (this.readyState == 4 && this.status == 200) {
            document.getElementById("txtNewUserAdd").innerHTML = this.responseText;
        }
    };
    xmlhttp.open("GET","/Tools/Search/New_User_Notary_Add_Search.php?q="+str,true);
    xmlhttp.send();
}
</Script>

</head>

<body>
	
	<div class="container1" style="background-color:#f1f1f1">
	
	<?php
	$forms = $provwebhttp.'Tools/Add/Create_New_User.php';
    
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
				<!-- NIC No -->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineP[7] ." -> ".$titlehead." - Line 7"; ?>"> <?php echo $LineP[7] ?? 'NIC'; ?> <span class='error'>*</span> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notnic" id="notnic" onKeyup="showNIC(this.value)" autocomplete="off" placeholder=" " required>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
						
						<div id="txtNIC" style="margin-top: 1px; margin-left: 1px;"></div>
					</div>
				</div>
				
				
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineP[18] ." -> ".$titlehead." - Line 18"; ?>"> <?php echo $LineP[18] ?? 'User Type'; ?> <span class='error'>*</span>  :</div>
					<div class="input-container">
						<div class="input-cell">
							<select name="usertype" id="usertype" onClick="showNotary(this.value), showNotaryAdd(this.value)" required>
							<?php 
							echo "<option value='".$LinkA[5]."'>-- " . $LineP[5] . " --</option>";
							if ($offper == 'DeptSup') {					
								$sqlut = "SELECT Code, UserType FROM User_Type Where Code <>'PHead' Order by UserTypeE"; }
							else if ($offper == 'DeptAdm') {							
								$sqlut = "SELECT Code, UserType FROM User_Type Where Code <>'PHead' AND Code <> 'DeptSup' AND Code <>'DeptAdm' Order by UserTypeE"; }
							else if ($offper == 'LandAdm') {
								$sqlut = "SELECT Code, UserType FROM User_Type Where Code <>'PHead' AND Code = 'LandOff' Order by UserTypeE"; }
														
							$resultut = $pdo_notsl->query($sqlut);
							while($rowut = $resultut->fetch(PDO::FETCH_ASSOC)) {
								echo "<option value='".htmlspecialchars($rowut['Code'], ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($rowut['UserType'], ENT_QUOTES, 'UTF-8')."</option>";
							} 
							?>
							</select>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
					</div>
				</div>
				
				<!-- Only Notary Start-->
				<div id="txtNewUser"> 
				</div>
				<!-- Only Notary End -->
                
				<!-- Title -->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineP[8] ." -> ".$titlehead." - Line 8"; ?>"> <?php echo $LineP[8] ?? 'Title'; ?> <span class='error'>*</span>  :</div>
					<div class="input-container">
						<div class="input-cell">
							<select name="nottitle" id="nottitle" required>
							<?php 
							echo "<option value='".$LinkA[6]."'>-- " . $LineP[6] . " --</option>";
							$sqldt = "SELECT TitleID, Title, TitleE, TitleS, TitleT FROM Title Where TitleE <>'' Order by TitleE";
							$resultdt = $pdo_notsl->query($sqldt);
							if ($resultdt) {
								while($rowdt = $resultdt->fetch(PDO::FETCH_ASSOC)) {
									$lrno = $rowdt['TitleID'];
									$lrna = $rowdt['Title'];
									
									if ($lrna == ''){
										$lrna = $rowdt['TitleE'] . " " . $rowdt['TitleS'] . " " . $rowdt['TitleT'];
									}
									
									echo "<option value='".htmlspecialchars($lrno, ENT_QUOTES, 'UTF-8')."'>".htmlspecialchars($lrna, ENT_QUOTES, 'UTF-8')."</option>";
								} 
							}
							?>
							</select>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
					</div>
				</div>
        
				<!-- Name English-->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineE[9] ." -> ".$titlehead." - Line 9"; ?>"> <?php echo $LineE[9] ?? 'Full Name'; ?> <span class='error'>*</span> :</div>
            
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notfnae" id="notfnae" oninput="this.value = this.value.replace(/[^A-Za-z ]/g, '');" 
						   pattern="[A-Za-z ]+" placeholder="Only English Letters" required>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
					</div>
				</div>
        
				<!-- Name Sinhala-->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineS[9] ." -> ".$titlehead." - Line 9"; ?>"> <?php echo $LineS[9] ?? 'සම්පුර්ණ නම'; ?> <span class='error'>*</span> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notfnas" id="notfnas" oninput="this.value = this.value.replace(/[^ \u0D80-\u0DFF]/g, '');" 
						   pattern="[\u0D80-\u0DFF ]+" placeholder="Only SinhalaLetters" required>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
					</div>
				</div>
        
				<!-- Name Tamil-->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineT[9] ." -> ".$titlehead." - Line 9"; ?>"> <?php echo $LineT[9] ?? 'முழு பெயர்'; ?> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notfnat" id="notfnat" oninput="this.value = this.value.replace(/[^ \u0B80-\u0BFF]/g, '');" 
						   pattern="[\u0B80-\u0BFF ]+" placeholder="Only Tamil Letters" >
						</div>
					</div>
				</div>
    
				<!-- Name With Initials English-->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineE[10] ." -> ".$titlehead." - Line 10"; ?>"> <?php echo $LineE[10] ?? 'Name With Initials'; ?> :<span class='error'>*</span> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notsnae" id="notsnae" oninput="this.value = this.value.replace(/[^A-Za-z. ]/g, '');" 
							pattern="[A-Za-z. ]+" placeholder="Only English Letters" required>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
					</div>
				</div>
				
				<!-- Name With Initials Sinhala-->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineS[10] ." -> ".$titlehead." - Line 10"; ?>"> <?php echo $LineS[10] ?? 'මුලකුරු සමග නම'; ?> :<span class='error'>*</span> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notsnas" id="notsnas" oninput="this.value = this.value.replace(/[^ \u0D80-\u0DFF.]/g, '');" 
							pattern="[\u0D80-\u0DFF. ]+" placeholder="Only Sinhala Letters and dot(.)" required>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
					</div>
				</div>
        
				<!-- With Initials Tamil-->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineT[10] ." -> ".$titlehead." - Line 10"; ?>"> <?php echo $LineT[10] ?? 'முதலெழுத்துக்களுடன் பெயர்'; ?> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notsnat" id="notsnat" oninput="this.value = this.value.replace(/[^ \u0B80-\u0BFF.]/g, '');" 
							pattern="[^ \u0B80-\u0BFF. ]+" placeholder="Only Tamil Letters and dot(.)" >
						</div>
					</div>
				</div>
				
				<div id="txtNewUserAdd"> 
					<!-- Address English-->
					<div class="form-group">
						<div class="label-cell" title="<?php echo $LineE[11] ." -> ".$titlehead." - Line 11"; ?>"> <?php echo $LineE[11] ?? 'Address'; ?> :<span class='error'>*</span> :</div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd1e" id="notadd1e" oninput="this.value = this.value.replace(/[^A-Za-z0-9.\/, ]/g, '');" 
								pattern="[A-Za-z0-9./, ]+" placeholder="Only English Letters" required>
								<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
							</div>
						</div>
					</div>
					<div class="form-group">
						<div class="label-cell"></div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd2e" id="notadd2e" oninput="this.value = this.value.replace(/[^A-Za-z0-9.\/, ]/g, '');" 
								pattern="[A-Za-z0-9./, ]+" placeholder="Only English Letters" >
							</div>
						</div>
					</div>
					<div class="form-group">
						<div class="label-cell"></div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd3e" id="notadd3e" oninput="this.value = this.value.replace(/[^A-Za-z0-9.\/, ]/g, '');" 
								pattern="[A-Za-z0-9./, ]+" placeholder="Only English Letters" >
							</div>
						</div>
					</div>
					
					<!-- Address Sinhala-->
					<div class="form-group">
						<div class="label-cell" title="<?php echo $LineS[11] ." -> ".$titlehead." - Line 11"; ?>"> <?php echo $LineS[11] ?? 'ලිපිනය'; ?> :<span class='error'>*</span> :</div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd1s" id="notadd1s" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0D80-\u0DFF.\/,]/g, '');" 
							   pattern="[A-Za-z0-9\u0D80-\u0DFF./, ]+" placeholder="Only Sinhala Letters and dot(.)" required>
								<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
							</div>
						</div>
					</div>
        
					<div class="form-group">
						<div class="label-cell"></div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd2s" id="notadd2s" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0D80-\u0DFF.\/,]/g, '');" 
							   pattern="[A-Za-z0-9\u0D80-\u0DFF./, ]+" placeholder="Only Sinhala Letters and dot(.)" >
							</div>
						</div>
					</div>
					
					<div class="form-group">
						<div class="label-cell"></div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd3s" id="notadd3s" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0D80-\u0DFF.\/,]/g, '');" 
							   pattern="[A-Za-z0-9\u0D80-\u0DFF./, ]+" placeholder="Only Sinhala Letters and dot(.)" >
							</div>
						</div>
					</div>
        
					<!-- Address Tamil-->
					<div class="form-group">
						<div class="label-cell" title="<?php echo $LineT[11] ." -> ".$titlehead." - Line 11"; ?>"> <?php echo $LineT[11] ?? 'முகவரி'; ?> :</div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd1t" id="notadd1t" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0B80-\u0BFF.\/,]/g, '');" 
								pattern="[A-Za-z0-9\u0B80-\u0BFF./, ]+" placeholder="Only Tamil Letters and dot(.)" >
							</div>
						</div>
					</div>
					<div class="form-group">
						<div class="label-cell"></div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd2t" id="notadd2t" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0B80-\u0BFF.\/,]/g, '');" 
								pattern="[A-Za-z0-9\u0B80-\u0BFF./, ]+" placeholder="Only Tamil Letters and dot(.)" >
							</div>
						</div>
					</div>
															
					<div class="form-group">
						<div class="label-cell"></div>
						
						<div class="input-container">
							<div class="input-cell">
								<input type="text" name="notadd3t" id="notadd3t" oninput="this.value = this.value.replace(/[^A-Za-z0-9 \u0B80-\u0BFF.\/,]/g, '');" 
								pattern="[A-Za-z0-9\u0B80-\u0BFF./, ]+" placeholder="Only Tamil Letters and dot(.)" >
							</div>
						</div>
					</div>
				</div>				
				
				<!-- Fixed Tel No -->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineP[12] ." -> ".$titlehead." - Line 12"; ?>"> <?php echo $LineP[12] ?? 'Tel No (Fixed)'; ?> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="nottel" id="nottel" oninput="this.value = this.value.replace(/[^0-9]/g, '');" 
							pattern="[0-9]{10}" maxlength="10" autocomplete="on" placeholder="0912223484" >
						</div>
					</div>
				</div>
				
				<!-- Mobile Tel No -->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineP[13] ." -> ".$titlehead." - Line 13"; ?>"> <?php echo $LineP[13] ?? 'Tel No (Mob)'; ?> :<span class='error'>*</span> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notmob" id="notmob" oninput="this.value = this.value.replace(/[^0-9]/g, '');" 
							pattern="[0-9]{10}" maxlength="10" autocomplete="on" placeholder="0719207422" onKeyup="showMobNoDetails(this.value)" required>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
						
						<div id="txtMobNo" style="margin-top: 1px; margin-left: 1px;"></div>
					</div>
				</div>
        
				<!--  EMAIL ADDRESS-->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineP[14] ." -> ".$titlehead." - Line 14"; ?>"> <?php echo $LineP[14] ?? 'Email Address'; ?> :<span class='error'>*</span> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="notemail" id="notemail" pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}"
							maxlength="100" autocomplete="on" placeholder="prdcom@gmail.com" onKeyup="showEmailDetails(this.value)" required>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
					<div id="txtEmail" style="margin-top: 1px; margin-left: 1px;"></div>
					</div>
				</div>
				
				<!-- username-->
				<div class="form-group">
					<div class="label-cell" title="<?php echo $LineP[15] ." -> ".$titlehead." - Line 15"; ?>"> <?php echo $LineP[15] ?? 'User Name'; ?> :<span class='error'>*</span> :</div>
					
					<div class="input-container">
						<div class="input-cell">
							<input type="text" name="uname" id="uname" pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}"
							maxlength="50" autocomplete="on" placeholder="prdcom@gmail.com" onKeyup="showUserDetails(this.value)" required>
							<span class="error-msg" title="<?php echo $LineP[6] ." -> ".$titlehead." - Line 6"; ?>">⚠️ <?php echo $LineP[6] ?? 'Required'; ?> </span>
						</div>
						
						<div id="txtUser" style="margin-top: 1px; margin-left: 1px;"></div>
					</div>
				</div>
        
				<?php
					echo "<div id='LandRegCodeCheck'>";
					echo "<h4 style='color: green;' title='" . $LineP[19] . " -> " . $titlehead . " - Line 19'> " . $LineP[19] . " </h4>";
					echo "<input type='submit' name='send' value='Create New User' class='loginbtn'>";
					echo "</div>";
				?>
            
			</div>
  
		</form>
	</div>
			
<Script>
	var myInput = document.getElementById("psw");
	var myInputA = document.getElementById("pswa");
	var letter = document.getElementById("letter");
	var capital = document.getElementById("capital");
	var number = document.getElementById("number");
	var length = document.getElementById("length");
	var passsame = document.getElementById("passsame");

	// When the user clicks on the password field, show the message box
	myInput.onfocus = function() {
	  document.getElementById("message").style.display = "block";
	}
	// When the user clicks outside of the password field, hide the message box
	myInput.onblur = function() {
	  document.getElementById("message").style.display = "none";
	}

	// When the user starts to type something inside the password field
	myInput.onkeyup = function() {
	  // Validate lowercase letters
	  var lowerCaseLetters = /[a-z]/g;
	  if(myInput.value.match(lowerCaseLetters)) {  
		letter.classList.remove("invalid");
		letter.classList.add("valid");
	  } else {
		letter.classList.remove("valid");
		letter.classList.add("invalid");
	  }
	  
	  // Validate capital letters
	  var upperCaseLetters = /[A-Z]/g;
	  if(myInput.value.match(upperCaseLetters)) {  
		capital.classList.remove("invalid");
		capital.classList.add("valid");
	  } else {
		capital.classList.remove("valid");
		capital.classList.add("invalid");
	  }

	  // Validate numbers
	  var numbers = /[0-9]/g;
	  if(myInput.value.match(numbers)) {  
		number.classList.remove("invalid");
		number.classList.add("valid");
	  } else {
		number.classList.remove("valid");
		number.classList.add("invalid");
	  }
  
	  // Validate length
	  if(myInput.value.length >= 8) {
		length.classList.remove("invalid");
		length.classList.add("valid");
	  } else {
		length.classList.remove("valid");
		length.classList.add("invalid");
	  }
	}

	// When the user starts to type something inside the password field
	myInputA.onkeyup = function() {
	  // Validate length
	  if(myInput.value == myInputA.value) {
		pswa.classList.remove("invalid");
		pswa.classList.add("valid");
	  } else {
		pswa.classList.remove("valid");
		pswa.classList.add("invalid");
	  }
	  
	}

</script>
</body>
</html>