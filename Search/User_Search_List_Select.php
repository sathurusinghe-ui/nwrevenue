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
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Highlight helper function
function highlightKeyword($text, $keyword) {
    if ($text === null || $text === '') return '';
    $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    if (empty($keyword)) return $safeText;
    
    $safeKeyword = htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8');
    return preg_replace('/' . preg_quote($safeKeyword, '/') . '/iu', '<mark class="highlight">$0</mark>', $safeText);
}

// Table row render helper function
function renderRow(&$i, $username, $blockna, $actna, $perna, $nicno, $code, $fullname, $name, $address, $contact, $keyword, $isBlocked) {
    $trClass = $isBlocked ? 'class="row-blocked"' : '';
    echo "<tr {$trClass}>";
    echo "<td>" . $i++ . "</td>";
    echo "<td>" . highlightKeyword($username, $keyword) . "</td>";  
    echo "<td>{$blockna}, <br>{$actna}, <br>{$perna}</td>";                          
    echo "<td>" . highlightKeyword($nicno, $keyword) . "<br>" . highlightKeyword($code, $keyword) . "</td>";
    echo "<td>" . implode('<br>', array_map(fn($v) => highlightKeyword($v, $keyword), array_filter($fullname))) . "</td>";
    echo "<td>" . implode('<br>', array_map(fn($v) => highlightKeyword($v, $keyword), array_filter($name))) . "</td>";
    echo "<td>" . implode('<br>', array_map(fn($v) => highlightKeyword($v, $keyword), array_filter($address))) . "</td>";
    echo "<td>" . implode('<br>', array_map(fn($v) => highlightKeyword($v, $keyword), array_filter($contact))) . "</td>";
    echo "</tr>";
}

// Auto Log Off Logic
$inactivity_time = ($offlogofftime ?? 30) * 60;
if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: ' . $provwebhttp);
    exit();
}
$_SESSION['last_timestamp'] = time();

$offuser = $_SESSION['offuse_sd'] ?? '';
if (empty($offuser)) { 
    header("Location: " . $provwebhttp); 
    exit();
}

$lang = $_SESSION['lang_sd'] ?? 'en';

if (isset($_POST["SearchBy"])) {

    $titlehead = "Setting - Comman - New User";
    $LineP     = []; 
    $search_by = $_POST["SearchBy"] ?? '';
    $keyword   = $_POST["keyword"] ?? '';

?>

<style>
    .table-container { max-height: 600px; overflow-y: auto; width: 100%; margin: 1px auto; border: 1px solid #ccc; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
    table { width: 100%; border-collapse: collapse; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    table thead th { position: sticky; top: 0; background-color: #0056b3; color: white; z-index: 1; padding: 12px; text-align: left; border-bottom: 2px solid #003366; }
    table td { padding: 6px; border-bottom: 1px solid #ddd; }
    table tbody tr:nth-child(even) { background-color: #f9f9f9; }
    table tbody tr:hover { background-color: #f1f1f1; }
    .highlight { background-color: yellow; color: black; font-weight: bold; }
    .row-blocked { background-color: #ffcccc !important; color: #900000; }
</style>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th style="width: 2%; font-size: 12px;" title="<?php echo htmlspecialchars(($LineP[49] ?? '') . " -> " . $titlehead . " - Line 49", ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[49] ?? '', ENT_QUOTES, 'UTF-8'); ?></th>
                <th style="width: 14%; font-size: 12px;" title="<?php echo htmlspecialchars(($LineP[15] ?? '') . " -> " . $titlehead . " - Line 15", ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[15] ?? '', ENT_QUOTES, 'UTF-8'); ?></th>
                <th style="width: 14%; font-size: 12px;" title="<?php echo htmlspecialchars(($LineP[18] ?? '') . " -> " . $titlehead . " - Line 18", ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[18] ?? '', ENT_QUOTES, 'UTF-8'); ?></th>
                <th style="width: 10%; font-size: 12px;" title="<?php echo htmlspecialchars(($LineP[7] ?? '') . " -> " . $titlehead . " - Line 7", ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[7] ?? '', ENT_QUOTES, 'UTF-8'); ?></th>
                <th style="width: 15%; font-size: 12px;" title="<?php echo htmlspecialchars(($LineP[9] ?? '') . " -> " . $titlehead . " - Line 9", ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[9] ?? '', ENT_QUOTES, 'UTF-8'); ?></th>
                <th style="width: 15%; font-size: 12px;" title="<?php echo htmlspecialchars(($LineP[10] ?? '') . " -> " . $titlehead . " - Line 10", ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[10] ?? '', ENT_QUOTES, 'UTF-8'); ?></th>
                <th style="width: 14%; font-size: 12px;" title="<?php echo htmlspecialchars(($LineP[11] ?? '') . " -> " . $titlehead . " - Line 11", ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($LineP[11] ?? '', ENT_QUOTES, 'UTF-8'); ?></th>
                <th style="width: 14%; font-size: 12px;" title="<?php echo htmlspecialchars(($LineP[12] ?? '') . " " . ($LineP[13] ?? '') . " " . ($LineP[14] ?? '') . " -> " . $titlehead . " - Line 12, 13, 14", ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(($LineP[12] ?? '') . ', ' . ($LineP[13] ?? '') . ', ' . ($LineP[14] ?? ''), ENT_QUOTES, 'UTF-8'); ?></th>
            </tr>        
        </thead>
        <tbody>
        <?php
		
		echo $search_by;
        if ($search_by === 'ALLNOTARY') {
            
            $total_records = 0; 
            $i = 1;

            $sqlNot1 = "SELECT NotaryCode, NICNo, NotaryFullNameE, NotaryFullNameS, NotaryFullNameT, NotaryNameE, NotaryNameS, NotaryNameT, 
                        NotaryAdd1E, NotaryAdd1S, NotaryAdd1T, NotaryAdd2E, NotaryAdd2S, NotaryAdd2T, NotaryAdd3E, NotaryAdd3S, NotaryAdd3T, 
                        TelNo, MobNo, EmailAdd, Block, Activation, Per, UserName 
                       FROM Notary_Details 
                       WHERE Per = :per";
                    
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['per' => 'LAW']);

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    ($r['Per'] ?? '') == 'LAW' ? 'Notary' : '',
                    $r['NICNo'] ?? '', $r['NotaryCode'] ?? '',
                    [$r['NotaryFullNameE']??'', $r['NotaryFullNameS']??'', $r['NotaryFullNameT']??''],
                    [$r['NotaryNameE']??'', $r['NotaryNameS']??'', $r['NotaryNameT']??''],
                    [$r['NotaryAdd1E']??'', $r['NotaryAdd2E']??'', $r['NotaryAdd3E']??'', $r['NotaryAdd1S']??'', $r['NotaryAdd2S']??'', $r['NotaryAdd3S']??'', $r['NotaryAdd1T']??'', $r['NotaryAdd2T']??'', $r['NotaryAdd3T']??''],
                    [$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
                    (($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
                );
            }

            if ($total_records === 0) {
                echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
            }
        }
		
		 if ($search_by === 'DEPTSUP') {
            
            $total_records = 0; 
            $i = 1;

            $sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
                       FROM User_All 
                       WHERE Per = :per";
                    
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['per' => 'DeptSup']);

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    ($r['Per'] ?? '') == 'DeptSup' ? 'Supper User' : '',
                    $r['NICNo'] ?? '', $r['OfficeNo'] ?? '',
                    [$r['FullNameE']??'', $r['FullNameS']??'', $r['FullNameT']??''],
                    [$r['NameWithInitialE']??'', $r['NameWithInitialS']??'', $r['NameWithInitialT']??''],
                    [],
					[$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
                    (($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
                );
            }

            if ($total_records === 0) {
                echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
            }
        }
		
		
		 if ($search_by === 'DEPTADM') {
            
            $total_records = 0; 
            $i = 1;

            $sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
                       FROM User_All 
                       WHERE Per = :per";
                    
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['per' => 'DeptAdm']);

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    ($r['Per'] ?? '') == 'DeptAdm' ? 'Dept Admin' : '',
                    $r['NICNo'] ?? '', $r['OfficeNo'] ?? '',
                    [$r['FullNameE']??'', $r['FullNameS']??'', $r['FullNameT']??''],
                    [$r['NameWithInitialE']??'', $r['NameWithInitialS']??'', $r['NameWithInitialT']??''],
                    [],
					[$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
                    (($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
                );
            }

            if ($total_records === 0) {
                echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
            }
        }
		
		 if ($search_by === 'DEPTOFF') {
            
            $total_records = 0; 
            $i = 1;

            $sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
                       FROM User_All 
                       WHERE Per = :per";
                    
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['per' => 'DeptOff']);

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    ($r['Per'] ?? '') == 'DeptOff' ? 'Dept User' : '',
                    $r['NICNo'] ?? '', $r['OfficeNo'] ?? '',
                    [$r['FullNameE']??'', $r['FullNameS']??'', $r['FullNameT']??''],
                    [$r['NameWithInitialE']??'', $r['NameWithInitialS']??'', $r['NameWithInitialT']??''],
                    [],
					[$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
                    (($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
                );
            }

            if ($total_records === 0) {
                echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
            }
        }
		
		 if ($search_by === 'ALLDEPT') {
    
			$roleMap = [
				'DeptSup' => 'Super User',
				'DeptAdm' => 'Dept Admin',
				'DeptOff' => 'Dept User',
				'LandAdm' => 'Land Admin',
				'LandOff' => 'Land User',
				'CSOff'   => 'CS User',
				'LGAOff'  => 'LGA User',
				'LAW'     => 'Notary'
			];
			
			$total_records = 0; 
			$i = 1;

			$sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
						FROM User_All 
						WHERE Per IN ('DeptSup', 'DeptAdm', 'DeptOff')";
					
			$stmtNot1 = $pdo_notsl->prepare($sqlNot1);
			$stmtNot1->execute();

			while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
				$total_records++;
				renderRow(
					$i, 
					$r['UserName'] ?? '', 
					($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
					($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
					$roleMap[$r['Per'] ?? ''] ?? '',
					$r['NICNo'] ?? '', 
					$r['OfficeNo'] ?? '',
					[$r['FullNameE'] ?? '', $r['FullNameS'] ?? '', $r['FullNameT'] ?? ''],
					[$r['NameWithInitialE'] ?? '', $r['NameWithInitialS'] ?? '', $r['NameWithInitialT'] ?? ''],
					[],
					[$r['TelNo'] ?? '', $r['MobNo'] ?? '', $r['EmailAdd'] ?? ''],
					$keyword ?? '',
					(($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
				);
			}

			if ($total_records === 0) {
				echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
			}
		}
		
		 if ($search_by === 'LANDADM') {
            
            $total_records = 0; 
            $i = 1;

            $sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
                       FROM User_All 
                       WHERE Per = :per";
                    
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['per' => 'LandAdm']);

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    ($r['Per'] ?? '') == 'LandAdm' ? 'Land Reg Admin' : '',
                    $r['NICNo'] ?? '', $r['OfficeNo'] ?? '',
                    [$r['FullNameE']??'', $r['FullNameS']??'', $r['FullNameT']??''],
                    [$r['NameWithInitialE']??'', $r['NameWithInitialS']??'', $r['NameWithInitialT']??''],
                    [],
					[$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
                    (($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
                );
            }

            if ($total_records === 0) {
                echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
            }
        }
		
		 if ($search_by === 'LANDOFF') {
            
            $total_records = 0; 
            $i = 1;

            $sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
                       FROM User_All 
                       WHERE Per = :per";
                    
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['per' => 'LandOff']);

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    ($r['Per'] ?? '') == 'LandOff' ? 'Land Reg User' : '',
                    $r['NICNo'] ?? '', $r['OfficeNo'] ?? '',
                    [$r['FullNameE']??'', $r['FullNameS']??'', $r['FullNameT']??''],
                    [$r['NameWithInitialE']??'', $r['NameWithInitialS']??'', $r['NameWithInitialT']??''],
                    [],
					[$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
                    (($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
                );
            }

            if ($total_records === 0) {
                echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
            }
        }
		
		 if ($search_by === 'ALLLAND') {
    
			$roleMap = [
				'DeptSup' => 'Super User',
				'DeptAdm' => 'Dept Admin',
				'DeptOff' => 'Dept User',
				'LandAdm' => 'Land Admin',
				'LandOff' => 'Land User',
				'CSOff'   => 'CS User',
				'LGAOff'  => 'LGA User',
				'LAW'     => 'Notary'
			];
			
			$total_records = 0; 
			$i = 1;

			$sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
						FROM User_All 
						WHERE Per IN ('LandAdm', 'LandOff')";
					
			$stmtNot1 = $pdo_notsl->prepare($sqlNot1);
			$stmtNot1->execute();

			while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
				$total_records++;
				renderRow(
					$i, 
					$r['UserName'] ?? '', 
					($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
					($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
					$roleMap[$r['Per'] ?? ''] ?? '',
					$r['NICNo'] ?? '', 
					$r['OfficeNo'] ?? '',
					[$r['FullNameE'] ?? '', $r['FullNameS'] ?? '', $r['FullNameT'] ?? ''],
					[$r['NameWithInitialE'] ?? '', $r['NameWithInitialS'] ?? '', $r['NameWithInitialT'] ?? ''],
					[],
					[$r['TelNo'] ?? '', $r['MobNo'] ?? '', $r['EmailAdd'] ?? ''],
					$keyword ?? '',
					(($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
				);
			}

			if ($total_records === 0) {
				echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
			}
		}
		
		 if ($search_by === 'CSOFF') {
            
            $total_records = 0; 
            $i = 1;

            $sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
                       FROM User_All 
                       WHERE Per = :per";
                    
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['per' => 'CSOff']);

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    ($r['Per'] ?? '') == 'CSOff' ? 'CS User' : '',
                    $r['NICNo'] ?? '', $r['OfficeNo'] ?? '',
                    [$r['FullNameE']??'', $r['FullNameS']??'', $r['FullNameT']??''],
                    [$r['NameWithInitialE']??'', $r['NameWithInitialS']??'', $r['NameWithInitialT']??''],
                    [],
					[$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
                    (($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
                );
            }

            if ($total_records === 0) {
                echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
            }
        }
		
		 if ($search_by === 'LGAOFF') {
            
            $total_records = 0; 
            $i = 1;

            $sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
                       FROM User_All 
                       WHERE Per = :per";
                    
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['per' => 'LGAOff']);

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    ($r['Per'] ?? '') == 'LGAOff' ? 'LGA User' : '',
                    $r['NICNo'] ?? '', $r['OfficeNo'] ?? '',
                    [$r['FullNameE']??'', $r['FullNameS']??'', $r['FullNameT']??''],
                    [$r['NameWithInitialE']??'', $r['NameWithInitialS']??'', $r['NameWithInitialT']??''],
                    [],
					[$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
                    (($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
                );
            }

            if ($total_records === 0) {
                echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
            }
        }
		
		 if ($search_by === 'ALLOFF') {
    
			$roleMap = [
				'DeptSup' => 'Super User',
				'DeptAdm' => 'Dept Admin',
				'DeptOff' => 'Dept User',
				'LandAdm' => 'Land Admin',
				'LandOff' => 'Land User',
				'CSOff'   => 'CS User',
				'LGAOff'  => 'LGA User',
				'LAW'     => 'Notary'
			];
			
			$total_records = 0; 
			$i = 1;

			$sqlNot1 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName 
						FROM User_All 
						WHERE Per IN ('DeptSup', 'DeptAdm', 'DeptOff', 'LandAdm', 'LandOff', 'CSOff', 'LGAOff')";
					
			$stmtNot1 = $pdo_notsl->prepare($sqlNot1);
			$stmtNot1->execute();

			while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
				$total_records++;
				renderRow(
					$i, 
					$r['UserName'] ?? '', 
					($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
					($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
					$roleMap[$r['Per'] ?? ''] ?? '',
					$r['NICNo'] ?? '', 
					$r['OfficeNo'] ?? '',
					[$r['FullNameE'] ?? '', $r['FullNameS'] ?? '', $r['FullNameT'] ?? ''],
					[$r['NameWithInitialE'] ?? '', $r['NameWithInitialS'] ?? '', $r['NameWithInitialT'] ?? ''],
					[],
					[$r['TelNo'] ?? '', $r['MobNo'] ?? '', $r['EmailAdd'] ?? ''],
					$keyword ?? '',
					(($r['Block'] ?? 0) == 1 || ($r['Activation'] ?? 0) == 1)
				);
			}

			if ($total_records === 0) {
				echo "<tr><td colspan='8' style='text-align:center;' title='" . htmlspecialchars(($LineP[50] ?? '') . " -> " . ($titlehead ?? '') . " - Line 50", ENT_QUOTES, 'UTF-8') . "'>" . htmlspecialchars($LineP[50] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>";
			}
		}
		
        ?>
        </tbody>
    </table>
</div>
<?php 
}
?>