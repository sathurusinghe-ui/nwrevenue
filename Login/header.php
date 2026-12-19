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

$offuser = $_SESSION['offuse_sd'] ?? '';
if ($offuser == '') { 
    header('Location: '.$provwebhttp); 
    exit;
}


?>



<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
   <?php  echo "<link rel='stylesheet' href='".$provwebhttp."/CSS/font-awesome.min.css'>"; ?>
<!-- <link rel="stylesheet" href="../CSS/font-awesome.min.css"> -->
<style>
* {box-sizing: border-box}

/* Set height of body and the document to 100% */
body, html {
  height: 100%;
  margin: 0;
  font-family: Arial;
}


.lang {
  max-width:950px;
  width: 85%;
  height: 90px;
  margin: auto;
  background: linear-gradient(#d27979, #d27979);
  position: middle;
}

#mySidenav a {
  position: absolute;
  left: -80px;
  transition: 0.3s;
  padding: 15px;
  width: 100px;
  text-decoration: none;
  font-size: 20px;
  color: white;
  border-radius: 0 5px 5px 0;
}

#mySidenav a:hover {
  left: 0;
}

#defaultOpen {
  top: 20px;
  background-color: #0000FF;
}

#blog {
  top: 120px;
  background-color: #FF8500;
}

#projects {
  top: 220px;
  background-color: #FF0000;
}

#contact {
  top: 50px;
  background-color: #0000FF;
}

/* Menu */



body {
  /*background-image: url('/images/Logo/top.jpg');
  background-image: linear-gradient(#d27979, white);*/
  background-repeat: no-repeat;
  background-attachment: fixed;  
  background-size: cover;
}

#Home {background-color: #ff6666;}
#StafSi {background-image: linear-gradient(#119faa, #ff6666);}
#StafTa {background-image: linear-gradient(#ff704d, #8cff66);}
#StafEn {background-image: linear-gradient(#80bfff, #ff8080);}

</style>
</head>
<body>
   

<!--<div class="content">    -->
 <!--
<div id="mySidenav" class="sidenav">
 
  <a href="https://www.facebook.com/ProvincialRevenue" id="contact"  ><i class="fa fa-facebook-square" style="font-size:48px;color:blue "></i> Facebook</a>
</div>-->

<!--<div style="margin-left:0px;">-->
    
    <!--
<button class="tablink" onclick="openPage('StafEn', this, 'orange')"><?php //echo $LinePE[8] ?></button>
<button class="tablinkTa" onclick="openPage('StafTa', this, 'blue')"><?php //echo $LinePT[8] ?></button>
<button class="tablink" onclick="openPage('StafSi', this, '#ff6666')" id="defaultOpen"><?php //echo $LinePS[8] ?></button>-->
<!--</div>

<div id="StafSi" class="tabcontent">-->
    
 
 <!-- </div>
  
    </div>-->
    
    
    
<script>
function openHeder(pageName,elmnt,color) {
  var i, tabcontent, tablinks;
  tabcontent = document.getElementsByClassName("tabcontent");
  for (i = 0; i < tabcontent.length; i++) {
    tabcontent[i].style.display = "none";
  }
  tablinks = document.getElementsByClassName("tablink");
  for (i = 0; i < tablinks.length; i++) {
    tablinks[i].style.backgroundColor = "";
  }
  document.getElementById(pageName).style.display = "block";
  elmnt.style.backgroundColor = color;
}

// Get the element with id="defaultOpen" and click on it
//document.getElementById("defaultOpen").click();
</script>
</body>
</html> 