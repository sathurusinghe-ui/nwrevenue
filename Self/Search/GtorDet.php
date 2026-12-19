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
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

$inactivity_time = $logofftime * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: '.$provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

    $notuser = $_SESSION['offuse_sd'] ?? '';
    if ($notuser == '') {
        header("Location: ".$provwebhttp);
        exit;
    }
    
    
    
    if(isset($_GET["gtornic"])) { $gtornic = $_GET["gtornic"]; }
    if(isset($_GET["deedtype"])) { $deedtype = $_GET["deedtype"]; }
    if(isset($_GET["nogtor"])) { $nogtor = $_GET["nogtor"]; }
    if (strlen($gtornic)<5)  {exit;}
    
    $notper = $_SESSION['offper_sd'] ?? '';
    $my_id = $_SESSION['my_id'] ?? '';
    $notlang = $_SESSION['offlang_sd'] ?? '';
    
    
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
            
            if ($notlang === 'si') {
                $LineP[] = $row["WordS"];
            } elseif ($notlang === 'ta') {
                $LineP[] = $row["WordT"];
            } else {
                $LineP[] = $row["WordE"];
            }
        }
    } else {
        echo "0 results - Bank Certificate";
    }

    
    // Search NIC Details
    if ($gtornic <> ''){
        if (strlen($gtornic)>9)  {
            $gtornic = str_replace("v","",$gtornic);
            $gtornic = str_replace("V","",$gtornic);
            $gtornic = str_replace("වී","", $gtornic);}
    }
        $gtorniclen = strlen($gtornic);
        
        $gtorname = ''; $gtoradd1 = '';  $gtoradd2 = ''; $gtoradd3 = '';  $gtortel = ''; $gtormob = ''; $gtoremail = '';
        
    if ($gtorniclen == '9' || $gtorniclen >= '12' || substr($gtornic,0,1) == 'W' || substr($gtornic,0,1) == 'P' || substr($gtornic,0,6) == 'පීී') {
    
        if ($notlang == 'en'){ 
             $sqlGtorNIC = "SELECT NICReg, NameE, Add1E, Add2E, Add3E, TelNo, MobNo, Email FROM NICReg WHERE NICReg LIKE :GtorNIC LIMIT 1"; }
        else if ($notlang == 'ta'){ 
             $sqlGtorNIC = "SELECT NICReg, NameT, Add1T, Add2T, Add3T, TelNo, MobNo, Email FROM NICReg WHERE NICReg LIKE :GtorNIC LIMIT 1"; }
        else { 
             $sqlGtorNIC = "SELECT NICReg, NameS, Add1S, Add2S, Add3S, TelNo, MobNo, Email FROM NICReg WHERE NICReg LIKE :GtorNIC LIMIT 1"; }
         
        $stmtGtorNIC = $pdo_notsl->prepare($sqlGtorNIC);
        
        $searchTerm = "%" . $gtornic . "%";
        
        $stmtGtorNIC->execute(['GtorNIC' => $searchTerm]);
        
        if ($rowGtorNIC  = $stmtGtorNIC ->fetch(PDO::FETCH_ASSOC)) {
            if ($notlang == 'en'){
                $gtorname = $rowGtorNIC["NameE"];
                $gtoradd1 = $rowGtorNIC["Add1E"];
                $gtoradd2 = $rowGtorNIC["Add2E"];
                $gtoradd3 = $rowGtorNIC["Add3E"]; }
            else if ($notlang == 'ta'){
                $gtorname = $rowGtorNIC["NameT"];
                $gtoradd1 = $rowGtorNIC["Add1T"];
                $gtoradd2 = $rowGtorNIC["Add2T"];
                $gtoradd3 = $rowGtorNIC["Add3T"]; }
            else{
                $gtorname = $rowGtorNIC["NameS"];
                $gtoradd1 = $rowGtorNIC["Add1S"];
                $gtoradd2 = $rowGtorNIC["Add2S"];
                $gtoradd3 = $rowGtorNIC["Add3S"]; }
            $gtortel = $rowGtorNIC["TelNo"];
            $gtormob = $rowGtorNIC["MobNo"];
            $gtoremail = $rowGtorNIC["Email"];
        }
    }
    ?>
    
    
    <?php
    
    
    echo "<table style='width: 100%';>";
    echo "<tr><td style='width: 25%'; title='$LineP[44] . -> .$titlehead. - Line 44'><label id='GtorNameL$nogtor'><span class='style4'>$LineP[44]</span> <span class='req_s'> *</span> </label></td> <td style='width: 80%';> <input type='text' name='seller_name[]' id='gtorname$nogtor' value = '$gtorname' placeholder='' onkeyup = \"CheckDataValidityFullName(this.value,'gtorname$nogtor')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='550' required/> </td> </tr>";
    echo "<tr><td title='$LineP[45] . -> .$titlehead. - Line 45'><label id='GtorAdd1L$nogtor'><span class='style4'>$LineP[45]</span> <span class='req_s'> *</span> </label></td> <td> <input type='text' name='seller_add1[]' id='gtoradd1$nogtor' value = '$gtoradd1' placeholder='' onkeyup = \"CheckDataValidityAddress(this.value,'gtoradd1$nogtor')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='550' required /> </td> </tr>";
    echo "<tr><td><label id='GtorAdd2L$nogtor'><span class='style4'></span> </label></td> <td> <input type='text' name='seller_add2[]' id='gtoradd2$nogtor' value = '$gtoradd2' placeholder=''  onkeyup = \"CheckDataValidityAddress(this.value,'gtoradd2$nogtor')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='550' /> </td> </tr>";
    echo "<tr><td><label id='GtorAdd3L$nogtor'><span class='style4'></span> </label> </td> <td> <input type='text' name='seller_add3[]' id='gtoradd3$nogtor' value = '$gtoradd3' placeholder=''  onkeyup = \"CheckDataValidityAddress(this.value,'gtoradd3$nogtor')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='550' /> </td> </tr>";
    
   echo "<tr><td title='$LineP[46] . -> .$titlehead. - Line 46' ><label id='GtorTelL$nogtor'><span class='style4'>$LineP[46]</span> </label></td> <td> <input type='text' name='seller_tel[]' id='gtortel$nogtor' value = '$gtortel' placeholder='0912223484'  onkeyup = \"CheckDataValidityTelNo(this.value,'gtortel$nogtor')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='10' /> </td> </tr>";
    
echo "<tr><td title='$LineP[47] . -> .$titlehead. - Line 47' ><label id='GtorMobL$nogtor'><span class='style4'>$LineP[47]</span> </label></td> <td> <input type='text' name='seller_mob[]' id='gtormob$nogtor' value = '$gtormob' placeholder='0719207422'  onkeyup = \"CheckDataValidityTelNo(this.value,'gtormob$nogtor')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='10' /> </td> </tr>";
    
    echo "<tr><td title='$LineP[48] . -> .$titlehead. - Line 48' ><label id='GtorEmailL$nogtor'><span class='style4'>$LineP[48]</span> </label></td> <td> <input type='text' name='seller_email[]' id='gtoremail$nogtor' value = '$gtoremail' placeholder='sathurusinghe@gmail.com'  onkeyup = \"CheckDataValidityEmail(this.value,'gtoremail$nogtor')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='50' /> </td> </tr>";
    
    echo "</table>";

?>