<?php

session_start();
    $user = $_SESSION['landuse'];
    $Llandreg = $_SESSION['Llandreg'];
    
    if ($user == '' ) { header("Location:https://landreg.spprd.lk"); exit; }
    if(isset($_POST["lang"])) { $lang = $_POST["lang"]; }
    
    header("location:/Online/Tracker/index.php?lang=$lang"); 
?>