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

if (isset($_POST["keyword"])) {

    $titlehead = "Setting - Comman - New User";
    $LineP = []; 

    $stmt = $pdo_notsl->prepare("SELECT WordE, WordS, WordT FROM New_User_Dept_Prog ORDER BY No");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $LineP[] = ($lang === 'si') ? $row["WordS"] : (($lang === 'ta') ? $row["WordT"] : $row["WordE"]);
    }

    $keyword   = $_POST["keyword"] ?? '';
    $search_by = $_POST["SearchBy"] ?? '';

    // Highlight Function
    function highlightKeyword($text, $keyword) {
        if ($text === null || $text === '') return '';
        $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        if (empty($keyword)) return $safeText;
        
        $safeKeyword = htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8');
        return preg_replace('/' . preg_quote($safeKeyword, '/') . '/iu', '<mark class="highlight">$0</mark>', $safeText);
    }

    // Helper Function: Table Row Render
    function renderRow(&$i, $username, $blockna, $actna, $perna, $notnicno, $notcode, $notfullname, $notname, $address, $contact, $keyword, $isBlocked) {
        $trClass = $isBlocked ? 'class="row-blocked"' : '';
        echo "<tr {$trClass}>";
        echo "<td>" . $i++ . "</td>";
        echo "<td>" . highlightKeyword($username, $keyword) . "</td>";  
        echo "<td>{$blockna}, <br>{$actna}, <br>{$perna}</td>";                    					
        echo "<td>" . highlightKeyword($notnicno, $keyword) . "<br>" . highlightKeyword($notcode, $keyword) . "</td>";
        echo "<td>" . implode('<br>', array_map(fn($v) => highlightKeyword($v, $keyword), array_filter($notfullname))) . "</td>";
        echo "<td>" . implode('<br>', array_map(fn($v) => highlightKeyword($v, $keyword), array_filter($notname))) . "</td>";
        echo "<td>" . implode('<br>', array_map(fn($v) => highlightKeyword($v, $keyword), array_filter($address))) . "</td>";
        echo "<td>" . implode('<br>', array_map(fn($v) => highlightKeyword($v, $keyword), array_filter($contact))) . "</td>";
        echo "</tr>";
    }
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
        if (!empty($keyword) && in_array($search_by, ['NICNO', 'LANDNOTNO', 'NAME', 'ADDRESS', 'NAMEANDADDRESS', 'TELNO', 'EMAIL', 'USERNAME'])) {
            
            $total_records = 0; $i = 1;
            $searchTerm = "%" . $keyword . "%";

            // Dynamic Query Building
            $whereNot1 = match($search_by) {
                'NICNO' => 'NICNo LIKE :keyword',
                'LANDNOTNO' => 'NotaryCode LIKE :keyword',
                'NAME' => 'NotaryFullNameE LIKE :keyword OR NotaryFullNameS LIKE :keyword OR NotaryFullNameT LIKE :keyword OR NotaryNameE LIKE :keyword OR NotaryNameS LIKE :keyword OR NotaryNameT LIKE :keyword',
				'ADDRESS' => 'NotaryAdd1E LIKE :keyword OR NotaryAdd1S LIKE :keyword OR NotaryAdd1T LIKE :keyword OR NotaryAdd2E LIKE :keyword OR NotaryAdd2S LIKE :keyword OR NotaryAdd2T LIKE :keyword OR NotaryAdd3E LIKE :keyword OR NotaryAdd3S LIKE :keyword OR NotaryAdd3T LIKE :keyword',
				'NAMEANDADDRESS' => 'NotaryFullNameE LIKE :keyword OR NotaryFullNameS LIKE :keyword OR NotaryFullNameT LIKE :keyword OR NotaryNameE LIKE :keyword OR NotaryNameS LIKE :keyword OR NotaryNameT LIKE :keyword OR NotaryAdd1E LIKE :keyword OR NotaryAdd1S LIKE :keyword OR NotaryAdd1T LIKE :keyword OR NotaryAdd2E LIKE :keyword OR NotaryAdd2S LIKE :keyword OR NotaryAdd2T LIKE :keyword OR NotaryAdd3E LIKE :keyword OR NotaryAdd3S LIKE :keyword OR NotaryAdd3T LIKE :keyword',
				'TELNO' => 'TelNo LIKE :keyword OR MobNo LIKE :keyword',
				'EMAIL' => 'EmailAdd LIKE :keyword',
				'USERNAME' => 'UserName LIKE :keyword'
			};

            $whereNot2 = match($search_by) {
                'NICNO' => 'NICNo LIKE :keyword',
                'LANDNOTNO' => 'OfficeNo LIKE :keyword',
                'NAME' => 'FullNameE LIKE :keyword OR FullNameS LIKE :keyword OR FullNameT LIKE :keyword OR NameWithInitialE LIKE :keyword OR NameWithInitialS LIKE :keyword OR NameWithInitialT LIKE :keyword',
				'ADDRESS' => 'Block LIKE :keyword',
				'NAMEANDADDRESS' => 'FullNameE LIKE :keyword OR FullNameS LIKE :keyword OR FullNameT LIKE :keyword OR NameWithInitialE LIKE :keyword OR NameWithInitialS LIKE :keyword OR NameWithInitialT LIKE :keyword',
				'TELNO' => 'TelNo LIKE :keyword OR MobNo LIKE :keyword',
				'EMAIL' => 'EmailAdd LIKE :keyword',
				'USERNAME' => 'UserName LIKE :keyword '
			};

            // 1. Notary_Details Search
            $sqlNot1 = "SELECT NotaryCode, NICNo, NotaryFullNameE, NotaryFullNameS, NotaryFullNameT, NotaryNameE, NotaryNameS, NotaryNameT, NotaryAdd1E, NotaryAdd1S, NotaryAdd1T, NotaryAdd2E, NotaryAdd2S, NotaryAdd2T, NotaryAdd3E, NotaryAdd3S, NotaryAdd3T, TelNo, MobNo, EmailAdd, Block, Activation, Per, UserName FROM Notary_Details WHERE {$whereNot1}";
            $stmtNot1 = $pdo_notsl->prepare($sqlNot1);
            $stmtNot1->execute(['keyword' => $searchTerm]);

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

            // 2. User_All Search
            $perMap = ['DeptSup'=>'Super User - Dept', 'DeptAdm'=>'Admin - Dept', 'DeptOff'=>'User - Dept', 'LandAdm'=>'Admin - Land', 'LandOff'=>'User - Land', 'LGAOff'=>'User - LGA', 'CSOff'=>'User - CS'];
            
            $sqlNot2 = "SELECT NICNo, FullNameE, FullNameS, FullNameT, NameWithInitialE, NameWithInitialS, NameWithInitialT, TelNo, MobNo, EmailAdd, Block, Activation, OfficeNo, Per, UserName FROM User_All WHERE {$whereNot2}";
            $stmtNot2 = $pdo_notsl->prepare($sqlNot2);
            $stmtNot2->execute(['keyword' => $searchTerm]);

            while ($r = $stmtNot2->fetch(PDO::FETCH_ASSOC)) {
                $total_records++;
                renderRow(
                    $i, 
                    $r['UserName'] ?? '', 
                    ($r['Block'] ?? '') == '1' ? 'Block -> Yes' : 'Block -> No',
                    ($r['Activation'] ?? '') == '1' ? 'Active -> No' : 'Active -> Yes',
                    $perMap[$r['Per'] ?? ''] ?? '',
                    $r['NICNo'] ?? '', $r['OfficeNo'] ?? '',
                    [$r['FullNameE']??'', $r['FullNameS']??'', $r['FullNameT']??''],
                    [$r['NameWithInitialE']??'', $r['NameWithInitialS']??'', $r['NameWithInitialT']??''],
                    [], // User_All No Address
                    [$r['TelNo']??'', $r['MobNo']??'', $r['EmailAdd']??''],
                    $keyword,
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