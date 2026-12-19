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
    
    require ROOT_PATH_NOT . "src/Exception.php";
    require ROOT_PATH_NOT . "src/PHPMailer.php";
    require ROOT_PATH_NOT . "src/SMTP.php";

    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;

    function test_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
    



if (isset($_POST['send'])) {
    $npsw      = test_input($_POST['npsw']);
    $npswa     = test_input($_POST['npswa']);
    $newuser   = test_input($_POST['uname']);
    $ipadd     = test_input($_POST['ipadd']);
    $clientna  = test_input($_POST['clientna']);
    $conna     = test_input($_POST['conna']);
    $cityna    = test_input($_POST['cityna']);
    $password1 = test_input($_POST['password1']);

    if ($npsw !== $npswa) { // Fix: Strict comparison (!==) භාවිතය
        header("Location:/Login/User_Verify.php?q=" . urlencode($password1) . "&&qu=" . urlencode($newuser));
        exit();
    } else {

        date_default_timezone_set("Asia/Colombo");
        $todaytime = date("Y-m-d H:i:s");
        $hash      = password_hash($npsw, PASSWORD_DEFAULT);
        $nowdate   = date("Y-m-d");
        $nowtime   = date("H:i:s");
        $addyear   = date("Y");
        
        // ----------------------------------------------------
        // 1. ACTIVE and RequireReset Account
        // ----------------------------------------------------
        $sql = "SELECT EmailAdd FROM Notary_Details WHERE UserName = ? AND Block = '0' AND RequireReset = '1'";
        $stmt = $pdo_notsl->prepare($sql); 
        $stmt->execute([$newuser]);
        
        if ($stmt->rowCount() > 0) {
            $row   = $stmt->fetch(PDO::FETCH_ASSOC);
            $email = $row["EmailAdd"];

            // UPDATE Password
            $sqlAdd = "UPDATE Notary_Details SET LastVisitDate = ?, Password = ?, Pass = '', Activation = '2', RequireReset = '0' WHERE UserName = ?";
            $stmtUpdate = $pdo_notsl->prepare($sqlAdd);
            
            if ($stmtUpdate->execute([$nowdate, $hash, $newuser])) {
                
                // Email Send
                $clean_provweb = trim($provweb ?? '');
                $subject = "Successful Your Password Reset :- https://" . $clean_provweb;
                $current_time = date("Y-m-d H:i:s");
                
                $txt = "<html>
                    <head><title>Password Reset</title></head>
                    <body>
                    <p><a href='https://{$clean_provweb}'>" . htmlspecialchars($deptname ?? 'Department') . "</a></p>
                    <p>Your Password Reset Date: {$current_time}</p>
                    </body>
                    </html>";

                if (!empty($provnoreply)) {
                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                    $headers .= "From: " . trim($provnoreply) . "\r\n";
                    $headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
                                                                
                    mail($email, $subject, $txt, $headers);
                } else {
                    if (!empty($gmailusername)) {
                        $mail = new PHPMailer(true);
                        try {
                            $mail->isSMTP();
                            $mail->Host       = 'smtp.gmail.com';
                            $mail->SMTPAuth   = true;
                            $mail->Username   = $gmailusername;
                            $mail->Password   = $gmailpassword; 
                            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                            $mail->Port       = 587;
                                                            
                            $sender_name = !empty($gmailheadline) ? $gmailheadline : 'Notary System';
                            $mail->setFrom($gmailusername, $sender_name);
                            $mail->addAddress($email); 
                                                            
                            $mail->isHTML(true);
                            $mail->Subject = $subject;
                            $mail->Body    = $txt;
                                                            
                            $mail->send();
                        } catch (Exception $e) {
                            error_log("Mail Error 1: " . $mail->ErrorInfo);
                        }
                    }
                }

                // Log Details
				$target_dir_user = ROOT_PATH_NOT . "History/User/Notary/" . $addyear . "/";
                if (!is_dir($target_dir_user)) { mkdir($target_dir_user, 0755, true); }
                $myfile = fopen($target_dir_user . $newuser . ".txt", "a");
                if ($myfile) {
                    $logTxt = PHP_EOL . "Log to Notary User Forget Password Verify\t" . $ipadd . "\t" . $clientna . "\t" . $conna . "-" . $cityna . "\t" . $nowdate . " - " . $nowtime;
                    fwrite($myfile, $logTxt);
                    fclose($myfile);
                }

                $pdo_notsl = null; 
                echo '<script type="text/javascript"> window.open("/index.php","_self");</script>';
                exit();
            }
        }
		else {
			// ----------------------------------------------------
			// 1. ACTIVE and RequireReset Account - User All
			// ----------------------------------------------------
			$sql = "SELECT EmailAdd FROM User_All WHERE UserName = ? AND Block = '0' AND RequireReset = '1'";
			$stmt = $pdo_notsl->prepare($sql); 
			$stmt->execute([$newuser]);
			
			if ($stmt->rowCount() > 0) {
				$row   = $stmt->fetch(PDO::FETCH_ASSOC);
				$email = $row["EmailAdd"];

				// UPDATE Password
				$sqlAdd = "UPDATE User_All SET LastVisitDate = ?, Password = ?, Pass = '', Activation = '2', RequireReset = '0' WHERE UserName = ?";
				$stmtUpdate = $pdo_notsl->prepare($sqlAdd);
				
				if ($stmtUpdate->execute([$nowdate, $hash, $newuser])) {
					
					// Email Send
					$clean_provweb = trim($provweb ?? '');
					$subject = "Successful Your Password Reset :- https://" . $clean_provweb;
					$current_time = date("Y-m-d H:i:s");
					
					$txt = "<html>
						<head><title>Password Reset</title></head>
						<body>
						<p><a href='https://{$clean_provweb}'>" . htmlspecialchars($deptname ?? 'Department') . "</a></p>
						<p>Your Password Reset Date: {$current_time}</p>
						</body>
						</html>";

					if (!empty($provnoreply)) {
						$headers = "MIME-Version: 1.0" . "\r\n";
						$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
						$headers .= "From: " . trim($provnoreply) . "\r\n";
						$headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
																	
						mail($email, $subject, $txt, $headers);
					} else {
						if (!empty($gmailusername)) {
							$mail = new PHPMailer(true);
							try {
								$mail->isSMTP();
								$mail->Host       = 'smtp.gmail.com';
								$mail->SMTPAuth   = true;
								$mail->Username   = $gmailusername;
								$mail->Password   = $gmailpassword; 
								$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
								$mail->Port       = 587;
																
								$sender_name = !empty($gmailheadline) ? $gmailheadline : 'Notary System';
								$mail->setFrom($gmailusername, $sender_name);
								$mail->addAddress($email); 
																
								$mail->isHTML(true);
								$mail->Subject = $subject;
								$mail->Body    = $txt;
																
								$mail->send();
							} catch (Exception $e) {
								error_log("Mail Error 1: " . $mail->ErrorInfo);
							}
						}
					}

					// Log Details
					$target_dir_user = ROOT_PATH_NOT . "History/User/Dept/" . $addyear . "/";
					if (!is_dir($target_dir_user)) { mkdir($target_dir_user, 0755, true); }
					$myfile = fopen($target_dir_user . $newuser . ".txt", "a");
					if ($myfile) {
						$logTxt = PHP_EOL . "Log to Dept User Forget Password Verify\t" . $ipadd . "\t" . $clientna . "\t" . $conna . "-" . $cityna . "\t" . $nowdate . " - " . $nowtime;
						fwrite($myfile, $logTxt);
						fclose($myfile);
					}

					$pdo_notsl = null; 
					echo '<script type="text/javascript"> window.open("/index.php","_self");</script>';
					exit();
				}
			}
		}





        // ----------------------------------------------------
        // 2. BLOCKED and RequireReset Notary Account
        // ----------------------------------------------------
        $sqlBlock = "SELECT EmailAdd FROM Notary_Details WHERE UserName = ? AND Block = '1' AND RequireReset = '1'";
        $stmtBlock = $pdo_notsl->prepare($sqlBlock);
        $stmtBlock->execute([$newuser]);
        
        if ($stmtBlock->rowCount() > 0) {
            $rowBlock = $stmtBlock->fetch(PDO::FETCH_ASSOC);
            $email    = $rowBlock["EmailAdd"];

            // Account Active
            $sqlActivate = "UPDATE Notary_Details SET LastVisitDate = ?, Password = ?, Pass = '', Activation = '2', RequireReset = '0', Block = '0', InvalidAtt = '0' WHERE UserName = ?";
            $stmtActivate = $pdo_notsl->prepare($sqlActivate);
            
            if ($stmtActivate->execute([$todaytime, $hash, $newuser])) {
                
                // Email Send
                $clean_provweb = trim($provweb ?? '');
                $subjectBlock = "Successful Activated Your Account - " . $clean_provweb;
                
                $txtBlock = "<html>
                    <head><title>Account Activated</title></head>
                    <body>
                    <h3>Stamp Duty System</h3>
                    <p>Your Account has been successfully activated on: " . date("Y/m/d @ H:i:s") . "</p>
                    <p><a href='https://{$clean_provweb}'>Click here to Login</a></p>
                    </body>
                    </html>";

                if (!empty($provnoreply)) {
                    $headers = "MIME-Version: 1.0" . "\r\n";
                    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                    $headers .= "From: " . trim($provnoreply) . "\r\n";
                    $headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
                    mail($email, $subjectBlock, $txtBlock, $headers);
                } else {
                    if (!empty($gmailusername)) {
                        $mail = new PHPMailer(true);
                        try {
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

                            $sender_name = !empty($gmailheadline) ? $gmailheadline : 'Stampduty System';
                            $mail->setFrom($gmailusername, $sender_name);
                            $mail->addAddress($email);
                            
                            $mail->isHTML(true);
                            $mail->Subject = $subjectBlock;
                            $mail->Body    = $txtBlock;
                            $mail->send();
                        } catch (Exception $e) {
                            error_log("Mail Error 2: " . $mail->ErrorInfo);
                        }
                    }
                }

                // Log Details
				$target_dir_user = ROOT_PATH_NOT . "History/User/Notary/" . $addyear . "/";
                if (!is_dir($target_dir_user)) { mkdir($target_dir_user, 0755, true); }

				$username = strtoupper($newuser);
            	$usernamea = str_replace("/","_",$username);

                $myfile = fopen($target_dir_user . $usernamea . ".txt", "a");
                if ($myfile) {
                    $logTxt = PHP_EOL . "Log to Notary User Activate Account\t" . $ipadd . "\t" . $clientna . "\t" . $conna . "-" . $cityna . "\t" . $nowdate . " - " . $nowtime;
                    fwrite($myfile, $logTxt);
                    fclose($myfile);
                }

                $pdo_notsl = null; 
                echo '<script type="text/javascript"> window.open("/index.php","_self");</script>';
                exit();
            }
        }
    
		else {			
			// ----------------------------------------------------
			// 2. BLOCKED and RequireReset Dept Account
			// ----------------------------------------------------
			$sqlBlock = "SELECT EmailAdd FROM User_All WHERE UserName = ? AND Block = '1' AND RequireReset = '1'";
			$stmtBlock = $pdo_notsl->prepare($sqlBlock);
			$stmtBlock->execute([$newuser]);
			
			if ($stmtBlock->rowCount() > 0) {
				$rowBlock = $stmtBlock->fetch(PDO::FETCH_ASSOC);
				$email    = $rowBlock["EmailAdd"];

				// Account Active
				$sqlActivate = "UPDATE User_All SET LastVisitDate = ?, Password = ?, Pass = '', Activation = '2', RequireReset = '0', Block = '0', InvalidAtt = '0' WHERE UserName = ?";
				$stmtActivate = $pdo_notsl->prepare($sqlActivate);
				
				if ($stmtActivate->execute([$todaytime, $hash, $newuser])) {
					
					// Email Send
					$clean_provweb = trim($provweb ?? '');
					$subjectBlock = "Successful Activated Your Account - " . $clean_provweb;
					
					$txtBlock = "<html>
						<head><title>Account Activated</title></head>
						<body>
						<h3>Stamp Duty System</h3>
						<p>Your Account has been successfully activated on: " . date("Y/m/d @ H:i:s") . "</p>
						<p><a href='https://{$clean_provweb}'>Click here to Login</a></p>
						</body>
						</html>";

					if (!empty($provnoreply)) {
						$headers = "MIME-Version: 1.0" . "\r\n";
						$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
						$headers .= "From: " . trim($provnoreply) . "\r\n";
						$headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
						mail($email, $subjectBlock, $txtBlock, $headers);
					} else {
						if (!empty($gmailusername)) {
							$mail = new PHPMailer(true);
							try {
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

								$sender_name = !empty($gmailheadline) ? $gmailheadline : 'Stampduty System';
								$mail->setFrom($gmailusername, $sender_name);
								$mail->addAddress($email);
								
								$mail->isHTML(true);
								$mail->Subject = $subjectBlock;
								$mail->Body    = $txtBlock;
								$mail->send();
							} catch (Exception $e) {
								error_log("Mail Error 2: " . $mail->ErrorInfo);
							}
						}
					}

					// Log Details
					$target_dir_user = ROOT_PATH_NOT . "History/User/Dept/" . $addyear . "/";
					if (!is_dir($target_dir_user)) { mkdir($target_dir_user, 0755, true); }

					$username = strtoupper($newuser);
					$usernamea = str_replace("/","_",$username);

					$myfile = fopen($target_dir_user . $usernamea . ".txt", "a");
					if ($myfile) {
						$logTxt = PHP_EOL . "Log to Dept User Activate Account\t" . $ipadd . "\t" . $clientna . "\t" . $conna . "-" . $cityna . "\t" . $nowdate . " - " . $nowtime;
						fwrite($myfile, $logTxt);
						fclose($myfile);
					}

					$pdo_notsl = null; 
					echo '<script type="text/javascript"> window.open("/index.php","_self");</script>';
					exit();
				}
			}
		}
	
	}
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Activate My Account</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background-color: #f4f7f6; }
        input[type=text], input[type=password] {
            width: 100%; padding: 12px 20px; margin: 8px 0;
            display: inline-block; border: 1px solid #ccc;
            box-sizing: border-box; border-radius: 20px;
            outline: none; font-size: 15px; transition: 0.3s;
        }
        input[type=password]:focus, input[type=text]:focus {
            border-color: #04AA6D; box-shadow: 0 0 5px rgba(4, 170, 109, 0.5);
        }
        .loginbtn {
            background-color: #32CD32; color: white; padding: 12px 20px;
            margin: 15px 0 8px 0; border: none; cursor: pointer;
            width: 100%; font-size: 16px; font-weight: bold;
            border-radius: 20px; transition: 0.3s;
        }
        .loginbtn:hover { opacity: 0.9; background-color: #28a745; }
        .imgcontainer { text-align: center; margin: 20px 0 10px 0; }
        img.avatar { width: 35%; max-width: 130px; border-radius: 50%; }
        .container { padding: 16px; width: 100%; box-sizing: border-box; }
        .container1 { padding: 20px; width: 90%; max-width: 450px; margin: 40px auto; background-color: #fff; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        #message { display: none; background: #f9f9f9; color: #000; position: relative; padding: 15px; margin-top: 10px; border-radius: 10px; border: 1px solid #ddd; }
        #message p { padding: 3px 0; font-size: 14px; margin: 5px 0; }
        .valid { color: green; }
        .valid:before { content: "✔  "; font-weight: bold; }
        .invalid { color: red; }
        .invalid:before { content: "✖  "; font-weight: bold; }
    </style>
</head>
<body>

<div class="container1">
    <h2 style="text-align: center; color: #333; margin-bottom: 5px;">Activate My Account</h2>

    <form action="" method="post">
        <?php
        date_default_timezone_set("Asia/Colombo");
        $ip_address = '0.0.0.0';
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) { $ip_address = $_SERVER['HTTP_CLIENT_IP']; }
        elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR']; }
        else { $ip_address = $_SERVER['REMOTE_ADDR']; }

        $ip_info = @file_get_contents("http://ipinfo.io/$ip_address/json");
        $contry_name = "Unknown"; $city_name = "Unknown";
        if ($ip_info) {
            $clientDetails = json_decode($ip_info);
            $contry_name = $clientDetails->country ?? 'Unknown';
            $city_name = $clientDetails->city ?? 'Unknown';
        }
        $client_name = gethostbyname(gethostname());
        
        if (strlen($ip_address) > 40 || strlen($client_name) > 20 || strlen($contry_name) > 20 || strlen($city_name) > 40) { 
            header("Location:/index.php"); 
            exit; 
        }
        
        echo "<input type='hidden' name='ipadd' value='" . htmlspecialchars($ip_address) . "'>";
        echo "<input type='hidden' name='clientna' value='" . htmlspecialchars($client_name) . "'>";
        echo "<input type='hidden' name='conna' value='" . htmlspecialchars($contry_name) . "'>";
        echo "<input type='hidden' name='cityna' value='" . htmlspecialchars($city_name) . "'>";
        
        $password1 = isset($_GET['q']) ? test_input($_GET['q']) : '';
        $newuser   = isset($_GET['qu']) ? test_input($_GET['qu']) : '';
        echo "<input type='hidden' name='password1' value='" . htmlspecialchars($password1) . "'>";
        
        $sqlCheck = "SELECT EmailAdd FROM Notary_Details WHERE UserName = ? AND Pass = ? AND RequireReset = '1'";
        $stmtCheck = $pdo_notsl->prepare($sqlCheck);
        $stmtCheck->execute([$newuser, $password1]);

        if ($stmtCheck->rowCount() > 0) {
        ?>
            <div class="imgcontainer">
                <img src="/Icon/Password/activate.jpg" alt="Avatar" class="avatar">
            </div>

            <div class="container">
                <label for="uname1"><b>Username</b></label>
                <input type="text" name="uname1" value="<?php echo htmlspecialchars($newuser); ?>" disabled>
                <input type="hidden" name="uname" value="<?php echo htmlspecialchars($newuser); ?>">
        
                <label for="npsw"><b>New Password</b></label>
                <input type="password" placeholder="Enter Password" name="npsw" id="npsw" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="Must contain at least one number and one uppercase and lowercase letter, and at least 8 or more characters" required autocomplete="off">
                
                <label for="npswa"><b>Confirm New Password</b></label>
                <input type="password" placeholder="Re-Type Password" name="npswa" id="npswa" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="Must contain at least one number and one uppercase and lowercase letter, and at least 8 or more characters" required autocomplete="off">
            </div>
            
            <div id="message">
              <h3 style="margin-top:0; font-size:16px;">Password must contain the following:</h3>
              <p id="letter" class="invalid">A <b>lowercase</b> letter</p>
              <p id="capital" class="invalid">A <b>capital (uppercase)</b> letter</p>
              <p id="number" class="invalid">A <b>number</b></p>
              <p id="length" class="invalid">Minimum <b>8 characters</b></p>
            </div>
            
            <input type="submit" name="send" value="Reset Password" class="loginbtn">
        <?php
        } else {
            $sqlCheck = "SELECT EmailAdd FROM User_All WHERE UserName = ? AND Pass = ? AND RequireReset = '1'";
			$stmtCheck = $pdo_notsl->prepare($sqlCheck);
			$stmtCheck->execute([$newuser, $password1]);

			if ($stmtCheck->rowCount() > 0) {
			?>
				<div class="imgcontainer">
					<img src="/Icon/Password/activate.jpg" alt="Avatar" class="avatar">
				</div>

				<div class="container">
					<label for="uname1"><b>Username</b></label>
					<input type="text" name="uname1" value="<?php echo htmlspecialchars($newuser); ?>" disabled>
					<input type="hidden" name="uname" value="<?php echo htmlspecialchars($newuser); ?>">
			
					<label for="npsw"><b>New Password</b></label>
					<input type="password" placeholder="Enter Password" name="npsw" id="npsw" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="Must contain at least one number and one uppercase and lowercase letter, and at least 8 or more characters" required autocomplete="off">
					
					<label for="npswa"><b>Confirm New Password</b></label>
					<input type="password" placeholder="Re-Type Password" name="npswa" id="npswa" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="Must contain at least one number and one uppercase and lowercase letter, and at least 8 or more characters" required autocomplete="off">
				</div>
				
				<div id="message">
				  <h3 style="margin-top:0; font-size:16px;">Password must contain the following:</h3>
				  <p id="letter" class="invalid">A <b>lowercase</b> letter</p>
				  <p id="capital" class="invalid">A <b>capital (uppercase)</b> letter</p>
				  <p id="number" class="invalid">A <b>number</b></p>
				  <p id="length" class="invalid">Minimum <b>8 characters</b></p>
				</div>
				
				<input type="submit" name="send" value="Reset Password" class="loginbtn">
			<?php
			} else {
				 echo "<p style='color:red; text-align:center; font-weight:bold; padding:20px;'>This User is already activated or Link is Invalid!</p>";
			}
        }
        ?>
    </form>
</div>

<script>
var myInput = document.getElementById("npsw");
var myInputA = document.getElementById("npswa");
var letter = document.getElementById("letter");
var capital = document.getElementById("capital");
var number = document.getElementById("number");
var length = document.getElementById("length");

myInput.onfocus = function() { document.getElementById("message").style.display = "block"; }
myInput.onblur = function() { document.getElementById("message").style.display = "none"; }

myInput.onkeyup = function() {
  var lowerCaseLetters = /[a-z]/g;
  if(myInput.value.match(lowerCaseLetters)) {  
    letter.classList.remove("invalid"); letter.classList.add("valid");
  } else {
    letter.classList.remove("valid"); letter.classList.add("invalid");
  }
  
  var upperCaseLetters = /[A-Z]/g;
  if(myInput.value.match(upperCaseLetters)) {  
    capital.classList.remove("invalid"); capital.classList.add("valid");
  } else {
    capital.classList.remove("valid"); capital.classList.add("invalid");
  }

  var numbers = /[0-9]/g;
  if(myInput.value.match(numbers)) {  
    number.classList.remove("invalid"); number.classList.add("valid");
  } else {
    number.classList.remove("valid"); number.classList.add("invalid");
  }
  
  if(myInput.value.length >= 8) {
    length.classList.remove("invalid"); length.classList.add("valid");
  } else {
    length.classList.remove("valid"); length.classList.add("invalid");
  }
}

myInputA.onkeyup = function() {
  if(myInput.value == myInputA.value) {
    myInputA.style.borderColor = "green";
  } else {
    myInputA.style.borderColor = "red";
  }
}
</script>
</body>
</html>