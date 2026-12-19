<?php
//echo 'දැනට පවතින PHP සංස්කරණය: ' . phpversion();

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
$inactivity_time = $offlogofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

$offuser = $_SESSION['offuse_sd'] ?? '';
if ($offuser == '' ) { 
    header('Location: '.$provwebhttp); 
    exit;
}

if ($offuser != ''){ 
	$offid = $_SESSION['offuseid_sd'] ?? '';
	$offper = $_SESSION['offper_sd'] ?? '';
	$offoffno = $_SESSION['offno_sd'] ?? ''; 
	$lang = $_SESSION['offlang_sd'] ?? 'en';
	$notpc = $_SESSION['offpc_sd'] ?? '';}

?>



<!DOCTYPE html>
<html>
    
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PRD</title>
  <link rel="icon" type="image/x-icon" href="../Icon/Logo/deptlogo.ico" class="avatar"> 
<?php
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/Index_CSS.css'>"; 
    echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/font-awesome.min.css'>";    
?>

<!-- new 
<script src="notification.js"></script>-->
</head>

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
  height: 50px; /* Should be removed. Only for demonstration */
}

body {
  /*background-image: url('/images/Logo/top.jpg');*/
  background-image: linear-gradient(#d27979, white);
  background-repeat: no-repeat;
  background-attachment: fixed;  
  background-size: cover;
}

#StafSi {background-image: linear-gradient(#144faa, #ff6006);}
-->
</style>


<?php



if ($offuser ==''  ) { echo "kAu".$notuser; exit;}


$writehistory=''; $weblang=''; $ipcon ='';

$forms = $provwebhttp.'/Login/home.php';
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
    
echo ""; exit;

        
     echo "</div>";    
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
    

</script>

</body>
</html> 
