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
    header('Location: '.$provwebhttp); 
    exit;
}

$notper = $_SESSION['offper_sd'] ?? '';
if ($notper != 'LAW') { 
    header('Location: '.$provwebhttp); 
    exit;
}
$notpc = $_SESSION['offpc_sd'] ?? '';


date_default_timezone_set("Asia/Colombo");
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php"; 

$notlang = $_SESSION['offlang_sd'] ?? 'si';
$all_provinces = []; 
$error_msg = '';

try {
    $sqlAllPC = "SELECT ID, PCID, PCNameS, PCNameE, PCNameT, PCWebSiteName FROM PCName ORDER BY ID";
    $stmtAll = $pdo_notsl->query($sqlAllPC);
    $all_provinces = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching provinces: " . $e->getMessage());
}

// Get Lang
$all_langs = []; 
$error_msg = '';

try {
    $sqlAllLang = "SELECT ID, SLang, Lang FROM Lang ORDER BY ID";
    $stmtAllLang = $pdo_notsl->query($sqlAllLang);
    $all_langs = $stmtAllLang->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching provinces: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_province'])) {
    $selected_pc_id = $_POST['province_select'] ?? '';
    $selected_lang_id = $_POST['lang_select'] ?? '';
    
    if (!empty($selected_pc_id)) {
        if ($selected_pc_id === $notpc ) { 
            $_SESSION['offprovince'] = $selected_pc_id; 
            $_SESSION['offlang_sd'] = $selected_lang_id; 
            
            echo '<script type="text/javascript"> window.open("/Login/home.php","_self");</script>';
            //echo '<script type="text/javascript"> window.open("/Login/home_not.php","_self");</script>';
            exit;
        }
        $redirect_url = '';
        try {
            $sqlFind = "SELECT PCWebSiteName FROM PCName WHERE PCID = :pcid LIMIT 1";
            $stmtFind = $pdo_notsl->prepare($sqlFind);
            $stmtFind->execute(['pcid' => $selected_pc_id]);
            $res = $stmtFind->fetch(PDO::FETCH_ASSOC);
            
            if ($res && !empty($res['PCWebSiteName'])) {
                $redirect_url = trim($res['PCWebSiteName']);
            }
            
            if (strlen($provinceno) > 1) {
            $provinceno = substr($provinceno,1,1); }			
            $provinceno ="0".$provinceno;
			
            $sqlProv = "SELECT PCCode FROM PCName WHERE PCID = :provinceno LIMIT 1";
            $stmtProv = $pdo_notsl->prepare($sqlProv);
            $stmtProv->execute(['provinceno' => $provinceno]);
            $resProv = $stmtProv->fetch(PDO::FETCH_ASSOC);
            
            if ($resProv && !empty($resProv['PCCode'])) {
                $pccode = trim($resProv['PCCode']);
            }
            
        } catch (PDOException $e) {
            error_log("Error finding target province: " . $e->getMessage());
        }

        if (!empty($redirect_url)) {
            $session_token = bin2hex(random_bytes(32)); 
            $session_token = $pccode."-".$session_token; 
	       $created_at = date("Y-m-d H:i:s", strtotime("+0 minutes"));
	       $expire_at = date("Y-m-d H:i:s", strtotime("+10 minutes"));

            try {
                $sql_session = "INSERT INTO Shared_Sessions (SessionToken, UserName, UserID, Permission, PermissionLevel, IPAddress, LogDate, LogTime, CreatedAt, Expires_At) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt_sess = $pdo_notsl->prepare($sql_session);
                
                $stmt_sess->execute([
                    $session_token,
                    $_SESSION['offuse_sd'] ?? '',
                    $_SESSION['offuseid_sd'] ?? 0,
                    $_SESSION['offper_sd'] ?? '',
                    $_SESSION['offper_sd'] ?? '',
                    $_SERVER['REMOTE_ADDR'],
                    date("Y-m-d"),
                    date("H:i:s"),
 		    $created_at, 
		    $expire_at
                ]);
                
               // $separator = (strpos($redirect_url, '?') !== false) ? '&' : '?';
                $separator = (str_contains($redirect_url, '?')) ? '&' : '?';
               // $separator = '?';
        //echo $selected_pc_id."-AC-".$final_destination."-B-".$redirect_url; exit;
                $final_destination = $redirect_url . $separator . "token=" . $session_token;
//echo "ASS".$session_token."-".$final_destination; exit;
                header("Location: " . $final_destination);
                
                echo "<script type='text/javascript'>
                        window.location.replace(" . json_encode($final_destination) . ");
                      </script>";
                exit();

            } catch (PDOException $e) {
                error_log("Session sharing failed: " . $e->getMessage());
                $error_msg = "Error Pl Try.";
            }
        } else {
            $error_msg = "තෝරාගත් පළාත සඳහා නිවැරදි වෙබ් අඩවි URL ලිපිනයක් (PCWebSiteName) දත්තගබඩාවේ හමු නොවීය.";
        }
    }
}
?>

<div class="province-container" style="max-width: 500px; margin: 50px auto; padding: 20px; border: 1px solid #CCAC50; border-radius: 8px; font-family: sans-serif;">
    
    <h3 style="text-align: center; color: #333;">
        <?php 
            if ($notlang == 'en') echo "Select Your Province / Region";
            elseif ($notlang == 'ta') echo "உங்கள் மாகாணத்தைத் தேர்ந்தெடுக்கவும்"; 
            else echo "කරුණාකර ඔබගේ පළාත තෝරන්න";
        ?>
    </h3>

    <?php if (!empty($error_msg)): ?>
        <p style="color: red; text-align: center; font-weight: bold;"><?php echo htmlspecialchars($error_msg); ?></p>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
       
        <div style="margin-bottom: 15px;">
            <label for="province_select" style="display: block; margin-bottom: 8px; font-weight: bold;">
                <?php 
                    if ($notlang == 'en') echo "Province:";
                    elseif ($notlang == 'ta') echo "மாகாணம்:";
                    else echo "පළාත:";
                ?>
            </label>
            
            <select name="province_select" id="province_select" required style="width: 100%; padding: 10px; font-size: 16px; border: 1px solid #ccc; border-radius: 4px;">
                <option value="">-- Select --</option>
                <?php foreach ($all_provinces as $all_province): ?>
                    <?php 
                        if ($notlang == 'en') {
                            $pc_name = $all_province['PCNameE'];
                        } elseif ($notlang == 'ta') {
                            $pc_name = $all_province['PCNameT'];
                        } else {
                            $pc_name = $all_province['PCNameS'];
                        }
                        
                        if (empty($pc_name)) { 
                            $pc_name = $all_province['PCNameE']; 
                        }
            
                        $selected = ($all_province['PCID'] === $notpc) ? 'selected' : '';
                    ?>
                    <option value="<?php echo htmlspecialchars($all_province['PCID']); ?>" <?php echo $selected; ?>>
                        <?php echo htmlspecialchars($pc_name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        
        <div style="margin-bottom: 15px;">
            <label for="lang_select" style="display: block; margin-bottom: 8px; font-weight: bold;">
                <?php 
                    if ($notlang == 'en') echo "Languge:";
                    elseif ($notlang == 'ta') echo "மாகாணம்:";
                    else echo "භාෂාව";
                ?>
            </label>
            
            <select name="lang_select" id="lang_select" required style="width: 100%; padding: 10px; font-size: 16px; border: 1px solid #ccc; border-radius: 4px;">
                <option value="">-- Select --</option>
                <?php foreach ($all_langs as $all_lang): ?>
                    <?php 
                        $lang_name = $all_lang['Lang']; 
            
                        $selected = ($all_lang['SLang'] === $notlang) ? 'selected' : '';
                    ?>
                    <option value="<?php echo htmlspecialchars($all_lang['SLang']); ?>" <?php echo $selected; ?>>
                        <?php echo htmlspecialchars($lang_name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div style="text-align: center;">
            <input type="submit" name="submit_province" value="<?php echo ($notlang == 'en') ? 'Go to Website' : (($notlang == 'ta') ? 'வலைத்தளத்திற்குச் செல்லන්න' : 'වෙබ් අඩවියට පිවිසෙන්න'); ?>" 
                   style="background-color: #CCAC50; color: white; border: none; padding: 10px 20px; font-size: 16px; cursor: pointer; border-radius: 4px; width: 100%; transition: 0.3s;">
        </div>
        
    </form>
</div>