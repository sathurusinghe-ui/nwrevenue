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

// Database Query Main Menu
$LineME = []; $LineMS = []; $LineMT = []; $LineMP = []; $LineMH = []; $LinkMA = []; $perval = '';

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

// Database Query Add Menu /////////////////////
$LineAddME = []; $LineAddMS = []; $LineAddMT = []; $LineAddMP = []; $LineAddMH = []; $LinkAddMA = []; $perAddval = '';

$sql = "SELECT * FROM Menu_Add_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perAddval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perAddval == 'Y') {
                $LineAddME[$id] = $row["WordE"] ?? '';
                $LineAddMS[$id] = $row["WordS"] ?? '';
                $LineAddMT[$id] = $row["WordT"] ?? '';
                $LineAddMH[$id] = $row["WordH"] ?? '';
                $LinkAddMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LineAddMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LineAddMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LineAddMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LineAddME[$id] = ''; $LineAddMS[$id] = ''; $LineAddMT[$id] = '';
                $LineAddMH[$id] = ''; $LinkAddMA[$id] = ''; $LineAddMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu Add records found.");
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}


// Database Query Edit Menu /////////////////////
$LineEditME = []; $LineEditMS = []; $LineEditMT = []; $LineEditMP = []; $LineEditMH = []; $LinkEditMA = []; $perEditval = '';

$sql = "SELECT * FROM Menu_Edit_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perEditval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perEditval == 'Y') {
                $LineEditME[$id] = $row["WordE"] ?? '';
                $LineEditMS[$id] = $row["WordS"] ?? '';
                $LineEditMT[$id] = $row["WordT"] ?? '';
                $LineEditMH[$id] = $row["WordH"] ?? '';
                $LinkEditMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LineEditMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LineEditMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LineEditMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LineEditME[$id] = ''; $LineEditMS[$id] = ''; $LineEditMT[$id] = '';
                $LineEditMH[$id] = ''; $LinkEditMA[$id] = ''; $LineEditMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu Edit records found.");
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}

// Database Query Checked Menu /////////////////////
$LineCheME = []; $LineCheMS = []; $LineCheMT = []; $LineCheMP = []; $LineCheMH = []; $LinkCheMA = []; $perCheval = '';

$sql = "SELECT * FROM Menu_Checked_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perCheval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perCheval == 'Y') {
                $LineCheME[$id] = $row["WordE"] ?? '';
                $LineCheMS[$id] = $row["WordS"] ?? '';
                $LineCheMT[$id] = $row["WordT"] ?? '';
                $LineCheMH[$id] = $row["WordH"] ?? '';
                $LinkCheMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LineCheMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LineCheMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LineCheMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LineCheME[$id] = ''; $LineCheMS[$id] = ''; $LineCheMT[$id] = '';
                $LineCheMH[$id] = ''; $LinkCheMA[$id] = ''; $LineCheMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu Checked records found.");
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}
// Database Query Print Menu /////////////////////
$LinePrintME = []; $LinePrintMS = []; $LinePrintMT = []; $LinePrintMP = []; $LinePrintMH = []; $LinkPrintMA = []; $perPrintval = '';

$sql = "SELECT * FROM Menu_Print_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perPrintval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perPrintval == 'Y') {
                $LinePrintME[$id] = $row["WordE"] ?? '';
                $LinePrintMS[$id] = $row["WordS"] ?? '';
                $LinePrintMT[$id] = $row["WordT"] ?? '';
                $LinePrintMH[$id] = $row["WordH"] ?? '';
                $LinkPrintMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LinePrintMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LinePrintMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LinePrintMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LinePrintME[$id] = ''; $LinePrintMS[$id] = ''; $LinePrintMT[$id] = '';
                $LinePrintMH[$id] = ''; $LinkPrintMA[$id] = ''; $LinePrintMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu Print records found.");
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}
// Database Query Report Menu /////////////////////
$LineRepME = []; $LineRepMS = []; $LineRepMT = []; $LineRepMP = []; $LineRepMH = []; $LinkRepMA = []; $perRepval = '';

$sql = "SELECT * FROM Menu_Report_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perRepval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perRepval == 'Y') {
                $LineRepME[$id] = $row["WordE"] ?? '';
                $LineRepMS[$id] = $row["WordS"] ?? '';
                $LineRepMT[$id] = $row["WordT"] ?? '';
                $LineRepMH[$id] = $row["WordH"] ?? '';
                $LinkRepMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LineRepMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LineRepMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LineRepMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LineRepME[$id] = ''; $LineRepMS[$id] = ''; $LineRepMT[$id] = '';
                $LineRepMH[$id] = ''; $LinkRepMA[$id] = ''; $LineRepMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu Report records found.");
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}
// Database Query View Menu /////////////////////
$LineViewME = []; $LineViewMS = []; $LineViewMT = []; $LineViewMP = []; $LineViewMH = []; $LinkViewMA = []; $perViewval = '';

$sql = "SELECT * FROM Menu_View_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perViewval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perViewval == 'Y') {
                $LineViewME[$id] = $row["WordE"] ?? '';
                $LineViewMS[$id] = $row["WordS"] ?? '';
                $LineViewMT[$id] = $row["WordT"] ?? '';
                $LineViewMH[$id] = $row["WordH"] ?? '';
                $LinkViewMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LineViewMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LineViewMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LineViewMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LineViewME[$id] = ''; $LineViewMS[$id] = ''; $LineViewMT[$id] = '';
                $LineViewMH[$id] = ''; $LinkViewMA[$id] = ''; $LineViewMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu View records found.");
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}

// Database Query Tools Menu /////////////////////
$LineTooME = []; $LineTooMS = []; $LineTooMT = []; $LineTooMP = []; $LineTooMH = []; $LinkTooMA = []; $perTooval = '';

$sql = "SELECT * FROM Menu_Tools_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perTooval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perTooval == 'Y') {
                $LineTooME[$id] = $row["WordE"] ?? '';
                $LineTooMS[$id] = $row["WordS"] ?? '';
                $LineTooMT[$id] = $row["WordT"] ?? '';
                $LineTooMH[$id] = $row["WordH"] ?? '';
                $LinkTooMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LineTooMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LineTooMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LineTooMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LineTooME[$id] = ''; $LineTooMS[$id] = ''; $LineTooMT[$id] = '';
                $LineTooMH[$id] = ''; $LinkTooMA[$id] = ''; $LineTooMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu Tools records found.");
    }
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
}

// Database Query Setting Menu /////////////////////
$LineSetME = []; $LineSetMS = []; $LineSetMT = []; $LineSetMP = []; $LineSetMH = []; $LinkSetMA = []; $perSetval = '';

$sql = "SELECT * FROM Menu_Setting_List_Dept_Prog ORDER BY No"; 

try {
    $stmt = $pdo_notsl->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rows)) {
        foreach ($rows as $row) {
            $id = (int)$row['No']; 
            $perSetval = isset($row[$column]) ? $row[$column] : '';
            
            if ($perSetval == 'Y') {
                $LineSetME[$id] = $row["WordE"] ?? '';
                $LineSetMS[$id] = $row["WordS"] ?? '';
                $LineSetMT[$id] = $row["WordT"] ?? '';
                $LineSetMH[$id] = $row["WordH"] ?? '';
                $LinkSetMA[$id] = $row["LinkA"] ?? '';
                
                if ($lang === 'si') {  
                    $LineSetMP[$id] = $row["WordS"] ?? ''; 
                } elseif ($lang === 'ta') {  
                    $LineSetMP[$id] = $row["WordT"] ?? ''; 
                } else {  
                    $LineSetMP[$id] = $row["WordE"] ?? ''; 
                }
            } else {
                $LineSetME[$id] = ''; $LineSetMS[$id] = ''; $LineSetMT[$id] = '';
                $LineSetMH[$id] = ''; $LinkSetMA[$id] = ''; $LineSetMP[$id] = '';
            }
        }
    } else { 
        error_log("No menu Setting records found.");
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
                <h4><?php echo $LineAddMP[0] ?? ''; ?></h4>
            </div> 
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineAddMP[1])) echo "<h5>{$LineAddMP[1]}</h5>";
                        for ($x = 2; $x <= 10; $x++) {
                            if (!empty($LineAddMP[$x])) {
                                echo "<a href='/Self/{$LinkAddMA[$x]}.php' target='_blank'>{$LineAddMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>              
            </div>
            
            <div class="custom-dropdown-row">
				<!-- Add Menu Control Account -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineAddMP[11])) echo "<h5>{$LineAddMP[11]}</h5>";
                        for ($x = 12; $x <= 15; $x++) {
                            if (!empty($LineAddMP[$x])) {
                                echo "<a href='/Self/{$LinkAddMA[$x]}.php' target='_blank'>{$LineAddMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>	
                           
            </div>
                	<!-- Add Menu Collection Branch -->
                	
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineAddMP[16])) echo "<h5>{$LineAddMP[16]}</h5>";
                        for ($x = 17; $x <= 20; $x++) {
                            if (!empty($LineAddMP[$x])) {
                                echo "<a href='/Self/{$LinkAddMA[$x]}.php' target='_blank'>{$LineAddMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>        
            </div>			
        </div>
    </div>
    <?php } ?>
    
    <!-- Edit Menu -->
    <?php if (!empty($LineMP[3])) { ?>
    <div class="custom-dropdown">
        <button class="dropbtn">
            <?php echo $LineMP[3]; ?> <i class="fa fa-caret-down"></i>
        </button>
        <div class="custom-dropdown-content">
            <div class="menu-header">
                <h4><?php echo $LineEditMP[0] ?? ''; ?></h4>
            </div>
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineEditMP[1])) echo "<h5>{$LineEditMP[1]}</h5>";
                        for ($x = 2; $x <= 10; $x++) {
                            if (!empty($LineEditMP[$x])) {
                                echo "<a href='/Edit/{$LinkEditMA[$x]}.php' target='_blank'>{$LineEditMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>              
            </div>
        </div>
    </div>
    <?php } ?>
    
    <!-- Checked Menu -->
    <?php if (!empty($LineMP[4])) { ?>
    <div class="custom-dropdown">
        <button class="dropbtn">
            <?php echo $LineMP[4]; ?> <i class="fa fa-caret-down"></i>
        </button>
        <div class="custom-dropdown-content">
            <div class="menu-header">
                <h4><?php echo $LineCheMP[0] ?? ''; ?></h4>
            </div>
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineCheMP[1])) echo "<h5>{$LineCheMP[1]}</h5>";
                        for ($x = 2; $x <= 10; $x++) {
                            if (!empty($LineCheMP[$x])) {
                                echo "<a href='/Checked/{$LinkCheMA[$x]}.php' target='_blank'>{$LineCheMP[$x]}</a>";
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
                <h4><?php echo $LinePrintMP[0] ?? ''; ?></h4>
            </div>
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LinePrintMP[1])) echo "<h5>{$LinePrintMP[1]}</h5>";
                        for ($x = 2; $x <= 10; $x++) {
                            if (!empty($LinePrintMP[$x])) {
                                echo "<a href='/Print/{$LinkPrintMA[$x]}.php' target='_blank'>{$LinePrintMP[$x]}</a>";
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
                <h4><?php echo $LineRepMP[0] ?? ''; ?></h4>
            </div>
			<!-- Report Menu Notary-->
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineRepMP[1])) echo "<h5>{$LineRepMP[1]}</h5>";
                        for ($x = 2; $x <= 5; $x++) {
                            if (!empty($LineRepMP[$x])) {
                                echo "<a href='/Report/{$LinkRepMA[$x]}.php' target='_blank'>{$LineRepMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>              
            </div>
			
			<!-- Report Menu Land-->
			<div class="custom-dropdown-row">
				<div class="custom-dropdown-col">
					<?php 
						if (!empty($LineRepMP[6])) echo "<h5>{$LineRepMP[6]}</h5>";
						for ($x = 7; $x <= 11; $x++) {
							if (!empty($LineRepMP[$x])) {
								echo "<a href='/Report/{$LinkRepMA[$x]}.php' target='_blank'>{$LineRepMP[$x]}</a>";
							}
						}
					?>
				</div>              
			</div>
		
			<!-- Report Menu LGC-->
			<div class="custom-dropdown-row">
				<div class="custom-dropdown-col">
					<?php 
						if (!empty($LineRepMP[12])) echo "<h5>{$LineRepMP[12]}</h5>";
						for ($x = 13; $x <= 17; $x++) {
							if (!empty($LineRepMP[$x])) {
								echo "<a href='/Report/{$LinkRepMA[$x]}.php' target='_blank'>{$LineRepMP[$x]}</a>";
							}
						}
					?>
				</div>              
			</div>
			
			<!-- Report Menu Dept-->
			<div class="custom-dropdown-row">
				<div class="custom-dropdown-col">
					<?php 
						if (!empty($LineRepMP[21])) echo "<h5>{$LineRepMP[21]}</h5>";
						for ($x = 22; $x <= 22; $x++) {
							if (!empty($LineRepMP[$x])) {
								echo "<a href='/Report/{$LinkRepMA[$x]}.php' target='_blank'>{$LineRepMP[$x]}</a>";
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
                <h4><?php echo $LineViewMP[0] ?? ''; ?></h4>
            </div>
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineViewMP[1])) echo "<h5>{$LineViewMP[1]}</h5>";
                        for ($x = 2; $x <= 20; $x++) {
                            if (!empty($LineViewMP[$x])) {
                                echo "<a href='/Search/{$LinkViewMA[$x]}.php' target='_blank'>{$LineViewMP[$x]}</a>";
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
                <h4><?php echo $LineTooMP[0] ?? ''; ?></h4>
            </div>
			
			<!-- Tools - User --->			
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineTooMP[1])) echo "<h5>{$LineTooMP[1]}</h5>";
                        for ($x = 2; $x <= 9; $x++) {
                            if (!empty($LineTooMP[$x])) {
                                echo "<a href='/Tools/{$LinkTooMA[$x]}.php' target='_blank'>{$LineTooMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>				
            </div>	

			<!-- Tools - Comman --->			
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineTooMP[10])) echo "<h5>{$LineTooMP[10]}</h5>";
                        for ($x = 11; $x <= 25; $x++) {
                            if (!empty($LineTooMP[$x])) {
                                echo "<a href='/Tools/{$LinkTooMA[$x]}.php' target='_blank'>{$LineTooMP[$x]}</a>";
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
                <h4><?php echo $LineSetMP[0] ?? ''; ?></h4>
            </div>
            <div class="custom-dropdown-row">
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineSetMP[1])) echo "<h5>{$LineSetMP[1]}</h5>";
                        for ($x = 2; $x <= 15; $x++) {
                            if (!empty($LineSetMP[$x])) {
                                echo "<a href='/Setting/{$LinkSetMA[$x]}.php' target='_blank'>{$LineSetMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>	
                
				<!-- Settings Comman -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineSetMP[16])) echo "<h5>{$LineSetMP[16]}</h5>";
                        for ($x = 17; $x <= 30; $x++) {
                            if (!empty($LineSetMP[$x])) {
                                echo "<a href='/Setting/{$LinkSetMA[$x]}.php' target='_blank'>{$LineSetMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>
                
				<!-- Settings Notary -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineSetMP[31])) echo "<h5>{$LineSetMP[31]}</h5>";
                        for ($x = 32; $x <= 36; $x++) {
                            if (!empty($LineSetMP[$x])) {
                                echo "<a href='/Setting/{$LinkSetMA[$x]}.php' target='_blank'>{$LineSetMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>
				
				<!-- Settings Land Reg -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineSetMP[37])) echo "<h5>{$LineSetMP[37]}</h5>";
                        for ($x = 38; $x <= 41; $x++) {
                            if (!empty($LineSetMP[$x])) {
                                echo "<a href='/Setting/{$LinkSetMA[$x]}.php' target='_blank'>{$LineSetMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>
				
				<!-- Settings LGA -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineSetMP[42])) echo "<h5>{$LineSetMP[42]}</h5>";
                        for ($x = 43; $x <= 49; $x++) {
                            if (!empty($LineSetMP[$x])) {
                                echo "<a href='/Setting/{$LinkSetMA[$x]}.php' target='_blank'>{$LineSetMP[$x]}</a>";
                            }
                        }
                    ?>
                </div>
                
				<!-- Settings Dept -->
                <div class="custom-dropdown-col">
                    <?php 
                        if (!empty($LineSetMP[50])) echo "<h5>{$LineSetMP[50]}</h5>";
                        for ($x = 51; $x <= 55; $x++) {
                            if (!empty($LineSetMP[$x])) {
                                echo "<a href='/Setting/{$LinkSetMA[$x]}.php' target='_blank'>{$LineSetMP[$x]}</a>";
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
