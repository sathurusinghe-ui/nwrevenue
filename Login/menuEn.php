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

$offuser = $_SESSION['offuse_sd'] ?? '';
if ($offuser == '') { 
    header('Location: '.$provwebhttp); 
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_lang'])) {
    $allowed_langs = ['si', 'ta', 'en'];
    
    if (in_array($_POST['set_lang'], $allowed_langs, true)) {
        $_SESSION['offlang_sd'] = $_POST['set_lang'];
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

if ($offuser != ''){ 
    $offid = $_SESSION['offuseid_sd'] ?? '';
    $offper = $_SESSION['offper_sd'] ?? '';
    $offoffno = $_SESSION['offoffno_sd'] ?? '';
    $lang = $_SESSION['offlang_sd'] ?? ''; 
}


$LineME = []; $LineMS = []; $LineMT = []; $LineMP = []; $LineMH = []; $LinkMA = []; $perval = '';

$allowedColumns = [
    'DeptSup' => 'DeptSup',
    'DeptAdm' => 'DeptAdm',
    'DeptOff' => 'DeptOff',
    'LandAdm' => 'LandAdm',
    'LandOff' => 'LandOff',
    'LGAOff'  => 'LGAOff',
    'CSOff'   => 'CSOff',
    'LAW'     => 'LAW'
];

$column = isset($allowedColumns[$offper]) ? $allowedColumns[$offper] : 'DeptSup';

// Database Query
$sql = "SELECT * FROM Menu_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perval == 'Y') {
                $LineME[$id] = $row["WordE"] ?? '';
                $LineMS[$id] = $row["WordS"] ?? '';
                $LineMT[$id] = $row["WordT"] ?? '';
                $LineMH[$id] = $row["WordH"] ?? '';
                $LinkMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LineMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LineMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LineMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LineME[$id] = ''; $LineMS[$id] = ''; $LineMT[$id] = '';
                $LineMH[$id] = ''; $LinkMA[$id] = ''; $LineMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu records found.");
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}
?>

<!-- Inline Isolated Navigation Styles -->
<style>
.custom-header-wrapper {
  max-width: 950px;
  width: 100%;
  margin: 0 auto;
  background: linear-gradient(#d27979, white);
  box-sizing: border-box;
}

.custom-topnav {
  background-color: #3366ff;
  position: relative;
  z-index: 99999 !important;
  display: block;
  width: 100%;
}

.custom-topnav::after {
  content: "";
  clear: both;
  display: table;
}

.custom-topnav a {
  float: left;
  display: block;
  color: #f2f2f2;
  text-align: center;
  padding: 10px 14px;
  text-decoration: none;
  font-size: 15px;
  box-sizing: border-box;
}

.custom-topnav a:hover {
  background-color: #1a4cd2;
  color: white;
}

.custom-topnav a.active {
  background-color: #04AA6D;
  color: white;
}

.custom-dropdown {
  float: left;
  position: relative;
}

.custom-dropdown .dropbtn {
  font-size: 15px;    
  border: none;
  outline: none;
  color: white;
  padding: 10px 14px;
  background-color: inherit;
  font-family: inherit;
  margin: 0;
  cursor: pointer;
}

.custom-dropdown:hover .dropbtn {
  background-color: #1a4cd2;
}

.custom-dropdown-content {
  display: none;
  position: absolute;
  top: 100%;
  left: 0;
  background-color: #ffffff;
  width: 650px;
  box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.3);
  z-index: 999999 !important;
  border: 1px solid #ccc;
}

.custom-dropdown:hover .custom-dropdown-content {
  display: block !important;
}

.custom-dropdown-content .menu-header {
  background: #c90000;
  padding: 4px 10px;
  color: white;
}

.custom-dropdown-content .menu-header h4 {
  margin: 0;
  color: white;
  font-size: 16px;
  font-weight: bold;
}

.custom-dropdown-row {
  display: flex;
  flex-wrap: wrap;
  padding: 10px;
}

.custom-dropdown-col {
  flex: 50%;
  max-width: 50%;
  padding: 0 10px;
  box-sizing: border-box;
}

.custom-dropdown-col h5 {
  margin: 5px 0;
  font-size: 14px;
  color: #333;
  border-bottom: 1px solid #ddd;
  padding-bottom: 3px;
}

.custom-dropdown-col a {
  float: none !important;
  color: #222 !important;
  padding: 6px 8px !important;
  text-decoration: none !important;
  display: block !important;
  text-align: left !important;
  font-size: 13px !important;
}

.custom-dropdown-col a:hover {
  background-color: #e9e9e9 !important;
  color: #000 !important;
}

.header-banner {
  background: linear-gradient(135deg, #7a0010 0%, #3d0008 100%);
  display: flex;
  align-items: center;
  padding: 10px 20px;
  min-height: 80px;
  color: #ffffff;
}

.logo-left img {
  height: 65px;
  margin-right: 15px;
}

.text-container {
  display: flex;
  flex-direction: column;
}

.sub-title {
  font-size: 14px;
  font-weight: bold;
  letter-spacing: 1px;
}

.main-title {
  font-size: 22px;
  font-weight: 900;
  margin: 0;
}

.lang-btn {
    background: none;
    border: none;
    color: #333;
    padding: 8px 16px;
    text-align: left;
    width: 100%;
    display: block;
    cursor: pointer;
    font-size: 14px;
}

.lang-btn:hover {
    background-color: #f1f1f1;
}
</style>

<div class="custom-header-wrapper"> 

<div class="custom-topnav" id="myTopnav">
<div class="header-banner">
  <div class="logo-left">
    <img src="/Icon/Logo/Gov_Logo_L.png" alt="Emblem" />
  </div>
  <div class="text-container">
    <?php if ($lang === 'si') { ?>
        <span class="sub-title">වයඹ පළාත</span>
        <h1 class="main-title">පළාත් ආදායම් දෙපාර්තමේන්තුව</h1>
    <?php } elseif ($lang === 'ta') { ?>
        <span class="sub-title">வடமேல் மாகாணம்</span>
        <h1 class="main-title">மாகாண வருமானவரித் திணைக்களம்</h1>
    <?php } else { ?>      
        <span class="sub-title">NORTH WESTERN PROVINCIAL</span>
        <h1 class="main-title">DEPARTMENT OF PROVINCIAL REVENUE</h1>
    <?php } ?>
  </div>
</div>

    <a href="<?php echo $provwebhttp; ?>/Login/home.php" class="active">
        <?php echo !empty($LineME[1]) ? $LineME[1] : 'Home'; ?>
    </a>

    <!-- Add Menu -->
    <?php if (!empty($LineMP[2])) { ?>
    <div class="custom-dropdown">
        <button class="dropbtn">
            <?php echo $LineMP[2]; ?> <i class="fa fa-caret-down"></i>
        </button>
        <div class="custom-dropdown-content">
            <div class="menu-header">
                <h4><?php echo $LineMP[99] ?? ''; ?></h4>
            </div> 
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[100])) echo "<h5>{$LineMP[100]}</h5>";
                        for ($x = 101; $x <= 108; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Self/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>  


				<!-- Add Menu Control Account -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[110])) echo "<h5>{$LineMP[110]}</h5>";
                        for ($x = 111; $x <= 120; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Self/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>				
            </div>
        </div>
    </div>
    <?php } ?>
    
    <!-- Print Menu -->
    <?php if (!empty($LineMP[5])) { ?>
    <div class="custom-dropdown">
        <button class="dropbtn">
            <?php echo $LineMP[5]; ?> <i class="fa fa-caret-down"></i>
        </button>
        <div class="custom-dropdown-content">
            <div class="menu-header">
                <h4><?php echo $LineMP[400] ?? ''; ?></h4>
            </div>
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[401])) echo "<h5>{$LineMP[401]}</h5>";
                        for ($x = 402; $x <= 410; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Print/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>              
            </div>
        </div>
    </div>
    <?php } ?>
    
    <!-- Report Menu -->
    <?php if (!empty($LineMP[6])) { ?>
    <div class="custom-dropdown">
        <button class="dropbtn">
            <?php echo $LineMP[6]; ?> <i class="fa fa-caret-down"></i>
        </button>
        <div class="custom-dropdown-content">
            <div class="menu-header">
                <h4><?php echo $LineMP[500] ?? ''; ?></h4>
            </div>
			<!-- Report Menu Notary-->
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[501])) echo "<h5>{$LineMP[501]}</h5>";
                        for ($x = 502; $x <= 505; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Report/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>              
            </div>
			
			<!-- Report Menu Land-->
			<div class="custom-dropdown-row">
				<div class="custom-dropdown-col">
					<?php 
						if (!empty($LineMP[506])) echo "<h5>{$LineMP[506]}</h5>";
						for ($x = 507; $x <= 511; $x++) {
							if (!empty($LineMP[$x])) {
								echo "<a href='/Report/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
							}
						}
					?>
				</div>              
			</div>
		
			<!-- Report Menu LGC-->
			<div class="custom-dropdown-row">
				<div class="custom-dropdown-col">
					<?php 
						if (!empty($LineMP[512])) echo "<h5>{$LineMP[512]}</h5>";
						for ($x = 513; $x <= 515; $x++) {
							if (!empty($LineMP[$x])) {
								echo "<a href='/Report/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
							}
						}
					?>
				</div>              
			</div>
        </div>
		
    </div>
    <?php } ?>
    
    <!-- Search Menu -->
    <?php if (!empty($LineMP[7])) { ?>
    <div class="custom-dropdown">
        <button class="dropbtn">
            <?php echo $LineMP[7]; ?> <i class="fa fa-caret-down"></i>
        </button>
        <div class="custom-dropdown-content">
            <div class="menu-header">
                <h4><?php echo $LineMP[675] ?? ''; ?></h4>
            </div>
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[676])) echo "<h5>{$LineMP[676]}</h5>";
                        for ($x = 677; $x <= 685; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Search/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>              
            </div>
        </div>
    </div>
    <?php } ?>
	
    <!-- Tools Dropdown -->
    <?php if (!empty($LineMP[8])) { ?>
    <div class="custom-dropdown">
        <button class="dropbtn">
            <?php echo $LineMP[8]; ?> <i class="fa fa-caret-down"></i>
        </button>
        <div class="custom-dropdown-content">
            <div class="menu-header">
                <h4><?php echo $LineMP[700] ?? ''; ?></h4>
            </div>
			
			<!-- Tools - User --->			
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[701])) echo "<h5>{$LineMP[701]}</h5>";
                        for ($x = 702; $x <= 709; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Tools/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>				
            </div>	

			<!-- Tools - Comman --->			
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[710])) echo "<h5>{$LineMP[710]}</h5>";
                        for ($x = 711; $x <= 725; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Tools/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>	
             </div>								
        </div>
    </div>
    <?php } ?>

    <!-- Settings Dropdown -->
    <?php if (!empty($LineMP[9])) { ?>
    <div class="custom-dropdown">
        <button class="dropbtn">
            <?php echo $LineMP[9]; ?> <i class="fa fa-caret-down"></i>
        </button>
        <div class="custom-dropdown-content">
            <div class="menu-header">
                <h4><?php echo $LineMP[800] ?? ''; ?></h4>
            </div>
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[801])) echo "<h5>{$LineMP[801]}</h5>";
                        for ($x = 802; $x <= 810; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Setting/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>	
				
				<!-- Settings Notary -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[811])) echo "<h5>{$LineMP[811]}</h5>";
                        for ($x = 812; $x <= 816; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Setting/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>
				
				<!-- Settings Land Reg -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[817])) echo "<h5>{$LineMP[817]}</h5>";
                        for ($x = 818; $x <= 821; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Setting/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>
				
				<!-- Settings LGA -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[822])) echo "<h5>{$LineMP[822]}</h5>";
                        for ($x = 823; $x <= 829; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Setting/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>
				
				<!-- Settings Dept -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineMP[830])) echo "<h5>{$LineMP[830]}</h5>";
                        for ($x = 831; $x <= 831; $x++) {
                            if (!empty($LineMP[$x])) {
                                echo "<a href='/Setting/{$LinkMA[$x]}.php' target='_blank'>{$LineMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>
            </div>
        </div>
    </div>	
    <?php } ?>
	
	
    <!-- Lang Dropdown -->
    <?php if (!empty($LineMP[0])) { ?>
    <div class="custom-dropdown">
		<button class="dropbtn">
			<?php echo $LineMP[0]; ?> <i class="fa fa-caret-down"></i>
		</button>
		<div class="custom-dropdown-content">
			<div class="custom-dropdown-row">
				<div class="custom-dropdown-col">
					<form action="" method="POST" style="margin:0;">
						<button type="submit" name="set_lang" value="si" class="lang-btn"><?php echo $LineMS[0]; ?></button>
						<button type="submit" name="set_lang" value="ta" class="lang-btn"><?php echo $LineMT[0]; ?></button>
						<button type="submit" name="set_lang" value="en" class="lang-btn"><?php echo $LineME[0] ?? 'English'; ?></button>
					</form>
				</div>	
			</div>
		</div>
	</div>	
    <?php } ?>

</div> 
</div>