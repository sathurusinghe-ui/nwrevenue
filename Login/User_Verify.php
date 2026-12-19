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
    //$userper = '';
    
if(isset($_POST['send'])) {
    $npsw = test_input($_POST['npsw']);
    $npswa = test_input($_POST['npswa']);
    $newuser = test_input($_POST['uname']);
    $ipadd = test_input($_POST['ipadd']);
    $clientna = test_input($_POST['clientna']);
    $conna = test_input($_POST['conna']);
    $cityna = test_input($_POST['cityna']);
    $password1 = test_input($_POST['password1']);
	$userper   = test_input($_POST['userper'] ?? '');
        
    if ($npsw <> $npswa) {		
        header("Location:/Login/User_Verify.php?q=$password1&&qu=$newuser"); 
    }
    else {       
		//echo $userper."AVA".$npsw."--".$npswa."AA"; exit;	
        if ($userper == '1' ) {//echo "AVA".$npsw."--".$npswa."AA"; exit;	
			$sql = "SELECT * FROM Notary_Details WHERE UserName = :username AND  Block ='0' AND Activation ='1'"; }
		else { //echo "AUUVA".$npsw."--".$npswa."AA"; exit;	
			$sql = "SELECT * FROM User_All WHERE UserName = :username AND  Block ='0' AND Activation ='1'"; }
			
        $stmt = $pdo_notsl->prepare($sql);
        $stmt->execute(['username' => $newuser]);
            
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $email = $row["EmailAdd"];
            $pass  = $row["Password"];
            
            date_default_timezone_set("Asia/Colombo");
            $today = date("Y-m-d");
            $totime = date("H:i:s");
            $todaytime = date("Y-m-d H:i:s");

            $hash = password_hash($_POST['npsw'], PASSWORD_DEFAULT);   
			
			if ($userper == '1' ) {			
				$sqlUpdateNotary = "UPDATE Notary_Details SET LastVisitDate = :lastvisitdate, Password = :passwprd, Activation = '2', Pass = '' WHERE UserName = :username"; }
			else { 		
				$sqlUpdateNotary = "UPDATE User_All SET LastVisitDate = :lastvisitdate, Password = :passwprd, Activation = '2', Pass = '' WHERE UserName = :username"; }
				
            $pdo_notsl->prepare($sqlUpdateNotary)->execute([
                'lastvisitdate' => $todaytime,
                'passwprd'   => $hash,
                'username'   => $newuser
            ]);
                            
       	    // Send Email
            $clean_provweb = trim($provweb ?? '');                                                         
            $subject = "Sucessful Activat Your Account.";
			$current_time = date("Y-m-d @ H:i:s");

            $txt = "";
            $provweb1 = "https://{$clean_provweb}/Icon/forgotpassword.jpg";                       
  
            $txt = "
                <html>
                <head>
                <title>Activat Your Account</title>
                </head>
                <body>
                <img src='$provweb1' alt='Avatar' class='avatar'>
                <p><a href='https://{$clean_provweb}'>" . htmlspecialchars($deptname ?? 'Department') . "</a></p>
                <p>Activat Your Account @ {$current_time}</p>
                </body>
            </html>";

            $txt.="Please do not reply to this email as it will not be viewed.\n";
            $txt.= "We’re super excited to have you as part of the Southern Revenue family! One last thing before you embark on your online journey: verify your email address, Change Your Password and Details.\n";
                        
           // $txt.= "https://{$clean_provweb}/Login/User_Verify.php?q=$hash&&qu=$newuser";
                        
            if ($provnoreply <> "") {
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
                            
                $headers .= "From: " . trim($provnoreply) . "\r\n";
                $headers .= "Reply-To: " . trim($provnoreply) . "\r\n";
                            
                if (mail($email, $subject, $txt, $headers)) {
                   $qu= "New User Create Sucessfuly";
                   $ref="ref";
			echo "<script type='text/javascript'> window.open('https://$provweb/index.php?ref=$ref&qu=$newuser', '_self'); </script>";  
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
			 $sender_name = !empty($gmailheadline) ? $gmailheadline : 'Stampduty System';

    			 $mail->setFrom($gmailusername, $sender_name);
    			 $mail->addAddress($email); 

    			 $mail->isHTML(true);
    			 $mail->Subject = $subject;
    			 $mail->Body    = $txt;

    			$mail->send();
    
    			// echo "Email sent successfully!";
			$_SESSION['notuse_notsl'] = $newuser;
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
            if ($userper == '1' ) {	$target_dir_user = ROOT_PATH_NOT . "History/User/Notary/" . $addyear . "/"; }
			else { $target_dir_user = ROOT_PATH_NOT . "History/User/Dept/" . $addyear . "/"; }
            if (!is_dir($target_dir_user)) {
                mkdir($target_dir_user, 0755, true);
            } 
            
	    $username = strtoupper($newuser);
            $usernamea = str_replace("/","_",$username);

            $file_path = $target_dir_user . $usernamea . ".txt";
            $myfile = fopen($file_path, "a");
            
            if ($myfile) {
                $txt = PHP_EOL . "Log to Notary User Verify" . "\t" . 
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
  margin: 5px 0 5px 0;
}

img.avatar {
  width: 25%;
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
<h2>Activate My Account</h2>

<form action="" method="post">
<?php
    date_default_timezone_set("Asia/Colombo");
    $add_date="".date("Y-m-d")."" ;
    $add_time="".date("H:i:s")."" ;
    
    $ip_address = '0.0.0.0';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) { $ip_address = $_SERVER['HTTP_CLIENT_IP']; }
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) { $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR']; }
    else { $ip_address = $_SERVER['REMOTE_ADDR']; }

    $clientDetails = json_decode(file_get_contents("http://ipinfo.io/$ip_address/json"));
    
    $contry_name = $clientDetails->country ?? 'Unknown';
    $city_name = $clientDetails->city ?? 'Unknown';
    $client_name = gethostbyname(gethostname());
    
    if (strlen($ip_address)>40 ){ header("Location:/index.php"); exit; }
    if (strlen($client_name)>20 ){ header("Location:/index.php"); exit; }
    if (strlen($contry_name)>20 ){ header("Location:/index.php"); exit; }
    if (strlen($city_name)>40 ){ header("Location:/index.php"); exit; }
    
    echo "<input type='hidden' name='ipadd' value ='$ip_address' >";
    echo "<input type='hidden' name='clientna' value ='$client_name' >";
    echo "<input type='hidden' name='conna' value ='$contry_name' >";
    echo "<input type='hidden' name='cityna' value ='$city_name' >";
    
    $password1 = ''; $newuser = ''; $userper = '';
    if(isset($_GET['q']))  { $password1= test_input($_GET['q']);}
    if(isset($_GET['qu']))  { $newuser= test_input($_GET['qu']);}
    if(isset($_GET['p']))  { $userper= test_input($_GET['p']);}

    if ($newuser == '' AND $password1 == '' ) { 
        $newuser = $_SESSION['offuse_sd'] ?? '';
    	$password1 = $_SESSION['offpass_sd'] ?? '';  
    	$userper = $_SESSION['offper_sd'] ?? '';    	
    }
	
    echo "<input type='hidden' name='password1' value ='$password1' >";
	echo "<input type='hidden' name='userper' value='$userper'>";
	
	if ($userper == '1' ) {
		$sqlNList = "SELECT * FROM Notary_Details WHERE ( UserName = :username OR EmailAdd = :email) AND (Pass = :password OR Password = :password) AND Block ='0' AND Activation ='1'"; }
	else {
		//echo "AASS".$userper."--".$password1."--".$newuser; exit;
		$sqlNList = "SELECT * FROM User_All WHERE ( UserName = :username OR EmailAdd = :email) AND (Pass = :password OR Password = :password) AND Block ='0' AND Activation ='1'"; }
	   
	$stmt = $pdo_notsl->prepare($sqlNList);
    $stmt->execute(['username' => $newuser,
		    'email' => $newuser,
                    'password' => $password1]);
    
    if ($stmt->rowCount()> 0) {    
        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $email = $row["EmailAdd"];
            $pass  = $row["Password"];  }
         
?>
            <div class="imgcontainer">
                <img src="/Icon/Password/activate.jpg" alt="Avatar" class="avatar">
            </div>

            <div class="container">
            <label for="uname"><b>Username</b></label>
            <input type="text" name="uname1" value = '<?php echo "".$newuser."";?>' disabled>
            <input type="hidden" name="uname" value = '<?php echo "".$newuser."";?>'>
    
            <label for="npsw"><b>New Password</b></label>
            <?php 
            echo "<input type='password' placeholder='Enter Password' name='npsw' id ='npsw' value = '' pattern='(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}' title='Must contain at least one number and one uppercase and lowercase letter, and at least one Spaical Caracter and at least 8 or more characters' required Autocomplete = 'off'>";
                        
            echo " <label for='npswa'><b>Confirm New Password</b></label>";
            
                echo "<input type='password' placeholder='Re-Type Password' name='npswa' id ='npswa' value = '' value = '' pattern='(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}' title='Must contain at least one number and one uppercase and lowercase letter and at least 8 or more characters' required Autocomplete = 'off'>";
                
            echo "</div>";
            
            echo "<div id='message'>
              <h3>Password must contain the following:</h3>
              <p id='letter' class='invalid'>A <b>lowercase</b> letter</p>
              <p id='capital' class='invalid'>A <b>capital (uppercase)</b> letter</p>
              <p id='number' class='invalid'>A <b>number</b></p>
              <p id='length' class='invalid'>Minimum <b>8 characters</b></p>
            </div>";
            ?>
            
            <input type="submit" name="send" value="Activate" class="loginbtn">
<?php
        
    }
    else {
        $activateuser ='';
        if(isset($_GET['qa']))  { $activateuser = test_input($_GET['qa']);}
        if ($activateuser ==='1' ){
            echo "Pl. Activate Your Username";  exit;
        }
        else {
            if ($userper == '1' ) { $sqlb = "SELECT * FROM Notary_Details WHERE (UserName = :username OR EmailAdd = :username ) AND Password = :password AND Block ='1'"; }
			else { $sqlb = "SELECT * FROM User_All WHERE (UserName = :username OR EmailAdd = :username ) AND Password = :password AND Block ='1'"; }
            
			$stmt = $pdo_notsl->prepare($sqlb);
            $stmt->execute(['username' => $newuser,
			    'email' => $newuser,
                            'password' => $password1]);
            
            if ($stmt->rowCount()> 0) {          
                echo "This Username Blocked, Pl. Contact Department";  exit;
            }
            else {
                echo "This User activated or Invalid";  exit;
            }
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
