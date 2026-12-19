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
    

      
    $notuser = $_SESSION['offuse_sd'] ?? '' ;
    $today = $_SESSION['today'] ?? '';
    $pswin = $_SESSION['pswin'] ?? '';
    $ipadd = $_SESSION['ipadd'] ?? '';
    $clientna = $_SESSION['clientna'] ?? '';
    $conna = $_SESSION['conna'] ?? '';
    $cityna = $_SESSION['cityna'] ?? '';

if(isset($_POST['send'])) {
    $npsw = $_POST['npsw'] ?? '';
    $npswa = $_POST['npswa'] ?? '';
    
    if ($npsw <> $npswa) {
        $_SESSION['pswin'] ='Y';
        header("Location:/Login/Password_Reset_With_Code.php"); 
    }
    else {
        //echo "AA-".$npsw."-".$npswa; exit;
        $_SESSION['pswin'] ='N';

 	$sql = "SELECT * FROM Notary_Details WHERE UserName = ? AND Block = '0'";
        $stmt = $pdo_notsl->prepare($sql); 
        $stmt->execute([$notuser]);
        
        if ($stmt->rowCount() > 0) {
            $row   = $stmt->fetch(PDO::FETCH_ASSOC);
            $email = $row["EmailAdd"];
        
            date_default_timezone_set("Asia/Colombo");
            $today = date("Y-m-d");
            $totime = date("H:i:s");
        
            $todaytime = date("Y-m-d H:i:s");

            $hash = password_hash($_POST['npsw'], PASSWORD_DEFAULT);    
 	    
	    $sqlAdd = "UPDATE Notary_Details SET LastVisitDate = ?, LastResetTime = ?, Password = ?, Pass = '', RequireReset = '0', Block = '0', InvalidAtt = '0' WHERE UserName = ?";
            $stmtActivate = $pdo_notsl->prepare($sqlAdd);
            
            if ($stmtActivate->execute([$todaytime, $todaytime, $hash, $notuser])) {

       
       		// Send Email
		$clean_provweb = trim($provweb ?? '');                                                         
             	$subject = "Password Reset Your Account.";
	     	$current_time = date("Y-m-d @ H:i:s");

             	$txt = "";
             	$provweb1 = "https://{$clean_provweb}/Icon/forgotpassword.jpg";                       
  
             	$txt = "
                 	<html>
                 	<head>
                 	<title>Password Reset Your Account</title>
                 	</head>
                 	<body>
                 	<img src='$provweb1' alt='Avatar' class='avatar'>
                 	<p><a href='https://{$clean_provweb}'>" . htmlspecialchars($deptname ?? 'Department') . "</a></p>
                 	<p>Password Reset Your Account @ {$current_time}</p>
                 	</body>
             	</html>";

             	$txt.="Please do not reply to this email as it will not be viewed.\n";
             	//$txt.= "We’re super excited to have you as part of the Southern Revenue family! One last thing before you embark on your online journey: verify your email address, Change Your Password and Details.\n";
                        
             	$txt.= "https://{$clean_provweb}/Login/User_Verify.php?q=$hash&&qu=$notuser";
                        
            	if ($provnoreply <> "") {
                	$headers = "MIME-Version: 1.0" . "\r\n";
                	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
                            
                	$headers .= "From: " . trim($provnoreply) . "\r\n";
                	$headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
                            
                	if (mail($email, $subject, $txt, $headers)) {
                   		
				$_SESSION['notuse_notsl'] = $notuser;
				$_SESSION['ref'] = "ref";
		   		echo "<script type='text/javascript'> window.open('https://$provweb/index.php', '_self'); </script>";  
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
    				$mail->Username   = $gmailusername; // 'your-email@gmail.com'
    				$mail->Password   = $gmailpassword; // 👈 16-Digit App Password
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
			 	$sender_name = !empty($gmailheadline) ? $gmailheadline : 'Stampduty System';

    			 	$mail->setFrom($gmailusername, $sender_name);
    			 	$mail->addAddress($email); 

    			 	$mail->isHTML(true);
    			 	$mail->Subject = $subject;
    			 	$mail->Body    = $txt;

    				$mail->send();
    
    				// echo "Email sent successfully!";
				$_SESSION['notuse_notsl'] = $notuser;
				$_SESSION['ref'] = "ref";

                       		// $qu= "New User Create Sucessfuly";
                      		//  $ref="ref";
                        	echo "<script type='text/javascript'> window.open('https://$provweb/index.php', '_self'); </script>";  
                        	exit;
		      		} catch (Exception $e) {
    				error_log("Mail Error: " . $mail->ErrorInfo);
    				echo "Mail Error: " . $mail->ErrorInfo;
		      	}
                 }                          
            }                     
            // End Email

        	///////// Login Details
            	date_default_timezone_set("Asia/Colombo");
            	$nowdate="".date("Y-m-d")."" ;
            	$nowtime="".date("H:i:s")."" ;

            	$addyear = date("Y");
            	$target_dir_user = ROOT_PATH_NOT . "History/User/Notary/" . $addyear . "/";
            	if (!is_dir($target_dir_user)) {
                	mkdir($target_dir_user, 0755, true);
            	} 
            

            	$username = strtoupper($notuser);
            	$usernamea = str_replace("/","_",$username);

            	$file_path = $target_dir_user . $usernamea . ".txt";
            	$myfile = fopen($file_path, "a");
            
            	if ($myfile) {
                	$txt = PHP_EOL . "Log to Reset Password" . "\t" . 
                       		($ipadd ?? 'Unknown IP') . "\t" . 
                       		($clientna ?? 'Unknown Client') . "\t" . 
                       		($conna ?? '') . "-" . ($cityna ?? '') . "\t" . 
                       		date("Y-m-d") . " - " . date("H:i:s");
                       
                	fwrite($myfile, $txt);
                	fclose($myfile);
            	} else {
                	error_log("Unable to write user history log to: " . $file_path);
            	}
        
    		///// End Login Details

            	echo '<script type="text/javascript"> window.open("/index.php","_self");</script>';    
           }
       	}
    }
}
 ?>


<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body {font-family: Arial, Helvetica, sans-serif;}
form {border: 3px solid #f1f1f1;}

input[type=text], input[type=password] {
  width: 100%;
  padding: 12px 20px;
  margin: 8px 0;
  display: inline-block;
  border: 1px solid #ccc;
  box-sizing: border-box;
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

.imgcontainer {
  text-align: center;
  margin: 24px 0 12px 0;
}

img.avatar {
  width: 60%;
  border-radius: 50%;
}

.container {
  padding: 16px;
  width: 100%;
}

.containerR {
  padding: 16px;
  width: 100%;
  color : red;
}

.container1 {
  padding: 16px;
  width: 30%;
  max-width: 500px;
  margin: auto;
}

span.psw {
  float: right;
  padding-top: 16px;
}

/* Change styles for span and cancel button on extra small screens */
@media screen and (max-width: 300px) {
  span.psw {
     display: block;
     float: none;
  }
  .cancelbtn {
     width: 100%;
  }
}


/* The message box is shown when the user clicks on the password field */
#message {
  display:none;
  background: #f1f1f1;
  color: #000;
  position: relative;
  padding: 5px;
  margin-top: 5px;
}

#message p {
  padding: 5px 5px;
  font-size: 18px;
}

/* Add a green text color and a checkmark when the requirements are right */
.valid {
  color: green;
}

.valid:before {
  position: relative;
  left: -35px;
  content: "✔";
}

/* Add a red text color and an "x" when the requirements are wrong */
.invalid {
  color: red;
}

.invalid:before {
  position: relative;
  left: -35px;
  content: "✖";
}

</style>
</head>
<body>
<div class="container1" style="background-color:#f1f1f1">
<h2>Password Reset</h2>

<form action="" method="post">
<?php
    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."" ;
    $add_time="".date("H:i:s")."" ;
$pswin ='';
    if ($pswin =='Y') {
?>


  <div class="imgcontainer">
    <img src="/Icon/Password/ChangePasswordR.jpg" alt="Avatar" class="avatar">
  </div>

  <div class="containerR">
     <label for="msg"><b>Pl. Enter Correct Username or Password.</b></label>
    <label for="uname"><b>Username</b></label>
    <input type="text"name="uname" value = '<?php echo "".$notuser."";?>' disabled>
    
    <?php
    echo "<tr> <td > <label for='PSW'> New Password</label> </td>";
    echo "<td><input type='password' placeholder='Enter Password' name='npsw' id ='npsw' value = '' pattern='(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}' title='Must contain at least one number and one uppercase and lowercase letter, and at least one Spaical Caracter and at least 8 or more characters' required Autocomplete = 'off'> </td> </tr>";
    echo "<tr> <td > <label for='PSWA'>Confirm New Password</label> </td>";
    echo "<td><input type='password' placeholder='Re-Type Password' name='npswa' id ='npswa' value = '' value = '' pattern='(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}' title='Must contain at least one number and one uppercase and lowercase letter and at least 8 or more characters' required Autocomplete = 'off'>  </td> </tr>";
      
    echo "<div id='message'>
        <h3>Password must contain the following:</h3>
        <p id='letter' class='invalid'>A <b>lowercase</b> letter</p>
        <p id='capital' class='invalid'>A <b>capital (uppercase)</b> letter</p>
        <p id='number' class='invalid'>A <b>number</b></p>
        <p id='length' class='invalid'>Minimum <b>8 characters</b></p>
    </div>";
    ?>
    
    <input type="submit" name="send" value="Reset Password" class="loginbtn">
    
  </div>
<?php
}
else {
?>


  <div class="imgcontainer">
    <img src="/Icon/Password/ChangePassword.jpg" alt="Avatar" class="avatar">
  </div>

  <div class="container">
    <label for="uname"><b>Username</b></label>
    <input type="text"name="uname" value = '<?php echo "".$user."";?>' disabled>
    
    <?php
    echo "<tr> <td > <label for='PSW'> New Password</label> </td>";
    echo "<td><input type='password' placeholder='Enter Password' name='npsw' id ='npsw' value = '' pattern='(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}' title='Must contain at least one number and one uppercase and lowercase letter, and at least one Spaical Caracter and at least 8 or more characters' required Autocomplete = 'off'> </td> </tr>";
    echo "<tr> <td > <label for='PSWA'>Confirm New Password</label> </td>";
    echo "<td><input type='password' placeholder='Re-Type Password' name='npswa' id ='npswa' value = '' value = '' pattern='(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}' title='Must contain at least one number and one uppercase and lowercase letter and at least 8 or more characters' required Autocomplete = 'off'>  </td> </tr>";
      
    echo "<div id='message'>
        <h3>Password must contain the following:</h3>
        <p id='letter' class='invalid'>A <b>lowercase</b> letter</p>
        <p id='capital' class='invalid'>A <b>capital (uppercase)</b> letter</p>
        <p id='number' class='invalid'>A <b>number</b></p>
        <p id='length' class='invalid'>Minimum <b>8 characters</b></p>
    </div>";
    ?>     

    <input type="submit" name="send" value="Reset Password" class="loginbtn">
    
  </div>
<?php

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
    npswa.classList.remove("invalid");
    npswa.classList.add("valid");
  } else {
    npswa.classList.remove("valid");
    npswa.classList.add("invalid");
  }
  
}
</script>
</body>
</html>
