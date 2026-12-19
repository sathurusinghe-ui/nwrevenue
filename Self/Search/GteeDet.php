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

// Auto Log Off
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
    
    if(isset($_GET["gteenic"])) { $gteenic = $_GET["gteenic"]; }
    if(isset($_GET["deedtype"])) { $deedtype = $_GET["deedtype"]; }
    if(isset($_GET["nogtee"])) { $nogtee = $_GET["nogtee"]; }
    if (strlen($gteenic)<5)  {exit;}
    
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
    if ($gteenic <> ''){
        if (strlen($gteenic)>9)  {
            $gteenic = str_replace("v","",$gteenic);
            $gteenic = str_replace("V","",$gteenic);
            $gteenic = str_replace("වී","", $gteenic);}
    }
        $gteeniclen = strlen($gteenic);
        
        $gteename = ''; $gteeadd1 = '';  $gteeadd2 = ''; $gteeadd3 = '';  $gteetel = ''; $gteemob = ''; $gteeemail = '';
        
    if ($gteeniclen == '9' || $gteeniclen >= '12' || substr($gteenic,0,1) == 'W' || substr($gteenic,0,1) == 'P' || substr($gteenic,0,6) == 'පීී') {
    
        if ($notlang == 'en'){ 
             $sqlGteeNIC = "SELECT NICReg, NameE, Add1E, Add2E, Add3E, TelNo, MobNo, Email FROM NICReg WHERE NICReg LIKE :GteeNIC LIMIT 1"; }
        else if ($notlang == 'ta'){ 
             $sqlGteeNIC = "SELECT NICReg, NameT, Add1T, Add2T, Add3T, TelNo, MobNo, Email FROM NICReg WHERE NICReg LIKE :GteeNIC LIMIT 1"; }
        else { 
             $sqlGteeNIC = "SELECT NICReg, NameS, Add1S, Add2S, Add3S, TelNo, MobNo, Email FROM NICReg WHERE NICReg LIKE :GteeNIC LIMIT 1"; }
         
        $stmtGteeNIC = $pdo_notsl->prepare($sqlGteeNIC);
        
        $searchTerm = "%" . $gteenic . "%";
        
        $stmtGteeNIC->execute(['GteeNIC' => $searchTerm]);
        
        if ($rowGteeNIC  = $stmtGteeNIC ->fetch(PDO::FETCH_ASSOC)) {
            if ($notlang == 'en'){
                $gteename = $rowGteeNIC["NameE"];
                $gteeadd1 = $rowGteeNIC["Add1E"];
                $gteeadd2 = $rowGteeNIC["Add2E"];
                $gteeadd3 = $rowGteeNIC["Add3E"]; }
            else if ($notlang == 'ta'){
                $gteename = $rowGteeNIC["NameT"];
                $gteeadd1 = $rowGteeNIC["Add1T"];
                $gteeadd2 = $rowGteeNIC["Add2T"];
                $gteeadd3 = $rowGteeNIC["Add3T"]; }
            else{
                $gteename = $rowGteeNIC["NameS"];
                $gteeadd1 = $rowGteeNIC["Add1S"];
                $gteeadd2 = $rowGteeNIC["Add2S"];
                $gteeadd3 = $rowGteeNIC["Add3S"]; }
            $gteetel = $rowGteeNIC["TelNo"];
            $gteemob = $rowGteeNIC["MobNo"];
            $gteeemail = $rowGteeNIC["Email"];
        }
    }
    ?>
    
    
    <?php
    
    
    echo "<table style='width: 100%';>";
    echo "<tr><td style='width: 25%'; title='$LineP[44] . -> .$titlehead. - Line 44' ><label id='GteeNameL$nogtee'><span class='style4'>$LineP[44]</span> <span class='req_s'> *</span> </label></td> <td style='width: 80%';> <input type='text' name='buyer_name[]' id='gteename$nogtee' value = '$gteename' placeholder='' onkeyup = \"CheckDataValidityFullName(this.value,'gteename$nogtee')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='550' required/> </td> </tr>";
    echo "<tr><td title='$LineP[45] . -> .$titlehead. - Line 45' ><label id='GteeAdd1L$nogtee'><span class='style4'>$LineP[45]</span> <span class='req_s'> *</span> </label></td> <td> <input type='text' name='buyer_add1[]' id='gteeadd1$nogtee' value = '$gteeadd1' placeholder='' onkeyup = \"CheckDataValidityAddress(this.value,'gteeadd1$nogtee')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='550' required /> </td> </tr>";
    echo "<tr><td><label id='GteeAdd2L$nogtee'><span class='style4'></span> </label></td> <td> <input type='text' name='buyer_add2[]' id='gteeadd2$nogtee' value = '$gteeadd2' placeholder=''  onkeyup = \"CheckDataValidityAddress(this.value,'gteeadd2$nogtee')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='550' /> </td> </tr>";
    echo "<tr><td><label id='GteeAdd3L$nogtee'><span class='style4'></span> </label> </td> <td> <input type='text' name='buyer_add3[]' id='gteeadd3$nogtee' value = '$gteeadd3' placeholder=''  onkeyup = \"CheckDataValidityAddress(this.value,'gteeadd3$nogtee')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='550' /> </td> </tr>";
    echo "<tr><td title='$LineP[46] . -> .$titlehead. - Line 46' ><label id='GteeTelL$nogtee'><span class='style4'>$LineP[46]</span> </label></td> <td> <input type='text' name='buyer_tel[]' id='gteetel[]' value = '$gteetel' placeholder='0912223484'  onkeyup = \"CheckDataValidityTelNo(this.value,'gteetel$nogtee')\" STYLE = 'font-size: 18px; width: 30%;' maxlength='10' /> </td> </tr>";
    echo "<tr><td title='$LineP[47] . -> .$titlehead. - Line 47' ><label id='GteeMobL$nogtee'><span class='style4'>$LineP[47]</span> </label></td> <td> <input type='text' name='buyer_mob[]' id='gteemob[]' value = '$gteemob' placeholder='0719207422'  onkeyup = \"CheckDataValidityTelNo(this.value,'gteemob$nogtee')\" STYLE = 'font-size: 18px; width: 30%;' maxlength='10' /> </td> </tr>"; 
    
    echo "<tr><td title='$LineP[48] . -> .$titlehead. - Line 48' ><label id='GteeEmailL$nogtee'><span class='style4'>$LineP[48]</span> </label></td> <td> <input type='text' name='buyer_email[]' id='gteeemail$nogtee' value = '$gteeemail' placeholder='sathurusinghe@gmail.com'  onkeyup = \"CheckDataValidityEmail(this.value,'gteeemail$nogtee')\" STYLE = 'font-size: 18px; width: 95%;' maxlength='50' /> </td> </tr>";
    
    echo "</table>";

?>
