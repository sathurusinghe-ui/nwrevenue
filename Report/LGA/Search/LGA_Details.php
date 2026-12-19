<?php
      ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";
include_once ROOT_PATH_NOT . "DBPath/Conn_LandReg.php";

if (session_status() === PHP_SESSION_NONE) {
    require_once ROOT_PATH_NOT . 'DBPath/SessionHandler.php';
    $handler = new DatabaseSessionHandler($pdo_notsl);
    session_set_save_handler($handler, true);
    session_start();
}

function test_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Auto Log Off Logic
$inactivity_time = ($offlogofftime ?? 30) * 60;

if (isset($_SESSION['last_timestamp']) && (time() - $_SESSION['last_timestamp']) > $inactivity_time) {
    session_unset();
    session_destroy();
    header('Location: ' . $provwebhttp);
    exit();
} else {
    $_SESSION['last_timestamp'] = time();
} 

$offuser = $_SESSION['offuse_sd'] ?? '';
if (empty($offuser)) { 
    header("Location: " . $provwebhttp); 
    exit();
}
     
$offid     = $_SESSION['offuseid_sd'] ?? '';
$offper    = $_SESSION['offper_sd'] ?? '';
$offoffno  = $_SESSION['offoffno_sd'] ?? ''; 
$lang      = $_SESSION['offlang_sd'] ?? 'en';

$ipadd        = $_SESSION['ipadd'] ?? '';
$clientna     = $_SESSION['clientna'] ?? '';
$conna        = $_SESSION['conna'] ?? '';
$cityna       = $_SESSION['cityna'] ?? '';
$writehistory = $_SESSION['writehistory'] ?? '';
    
date_default_timezone_set("Asia/Colombo");
$nowday = date("Y-m-d");
$nowtime = date("H:i:s");
$_SESSION['totime'] = $nowtime;
$_SESSION['today'] = $nowday;

    
    //if (isset($_GET['lang']) ) { $lang = test_input($_GET['lang']);}
    if (isset($_GET['landreg']) ) { $landregna = test_input($_GET['landreg']);}
    if (isset($_GET['sdeeddate']) ) { $sdeeddate = test_input($_GET['sdeeddate']);}
    if (isset($_GET['edeeddate']) ) { $edeeddate = test_input($_GET['edeeddate']);}
    if (isset($_GET['slandregdate']) ) { $slandregdate = test_input($_GET['slandregdate']);}
    if (isset($_GET['elandregdate']) ) { $elandregdate = test_input($_GET['elandregdate']);}
    if (isset($_GET['sdeedvalue']) ) { $sdeedvalue = test_input($_GET['sdeedvalue']);}
    if (isset($_GET['edeedvalue']) ) { $edeedvalue = test_input($_GET['edeedvalue']);}
    if (isset($_GET['lineP']) ) { $linep = test_input($_GET['lineP']);}
		
	if (in_array($offper, ['LGAOff'])):
	
		$sqloff = "SELECT LGCNo, LGCName FROM GS_Div WHERE  LGCNo = :landregno OR LGCName = :landregno Limit 1 ";
		$stmt = $pdo_notsl->prepare($sqloff);
		$stmt->execute([':landregno' => $landregna]);
		$rowoff = $stmt->fetch(PDO::FETCH_ASSOC);

		$landregno = $rowoff['LGCNo'] ?? '';
		$landreg_no = $rowoff['LGCName'] ?? '';
	else :
	
		$sqloff = "SELECT LandRegNo, LandReg_No, LandRegName FROM Land_Reg WHERE  LandRegNo = :landregno OR LandReg_No = :landregno OR LandRegName = :landregno ";
		$stmt = $pdo_notsl->prepare($sqloff);
		$stmt->execute([':landregno' => $landregna]);
		$rowoff = $stmt->fetch(PDO::FETCH_ASSOC);

		$landregno = $rowoff['LandRegNo'] ?? '';
		$landreg_no = $rowoff['LandReg_No'] ?? '';
	endif;		
  //  echo $landreg."AT"; exit;
    ?>
    
	
	<!-- Permision For LGA ----->	
	<?php if (in_array($offper, ['LGAOff'])): ?>

		
		<table border="0" style="width: 100%;">
			<tr>
				<td style="width: 20%;">
					<span class="style3"><?php echo htmlspecialchars($linep ?? 'LGA', ENT_QUOTES, 'UTF-8'); ?></span>
				</td>
				<td style="width: 80%;">
					<select name="landregno" style="font-size: 16px; width: 95%; padding: 6px;">
						<?php
						$sqllandreg = "SELECT LandReg FROM Land_Reg_2nd_Copy 
									   WHERE (LGA = :lgano OR  LGA = :lga_no)
										 AND DeedDate >= :sdeeddate 
										 AND DeedDate <= :edeeddate 
										 AND AddDate >= :slandregdate 
										 AND AddDate <= :elandregdate 
										 AND LandValue >= :sdeedvalue 
										 AND LandValue <= :edeedvalue 
									   GROUP BY LandReg 
									   ORDER BY LandReg ASC";

						$stmtlandreg = $pdo_landreg->prepare($sqllandreg);
						$stmtlandreg->execute([
							':lgano'       => $landregno ?? '',
							':lga_no'       => $landreg_no ?? '',
							':sdeeddate'     => $sdeeddate ?? '1900-01-01',
							':edeeddate'     => $edeeddate ?? '2099-12-31',
							':slandregdate'  => $slandregdate ?? '1900-01-01',
							':elandregdate'  => $elandregdate ?? '2099-12-31',
							':sdeedvalue'    => $sdeedvalue ?? 0,
							':edeedvalue'    => $edeedvalue ?? 999999999999
						]);


						while ($rowlandreg = $stmtlandreg->fetch(PDO::FETCH_ASSOC)) {
							$landreglga = trim($rowlandreg['LandReg'] ?? '');

							$sqllgc = "SELECT LandRegS, LandRegE, LandRegT FROM Land_Reg WHERE LandRegNo = :lga OR LandReg_No = :lga LIMIT 1";
							$stmtlgc = $pdo_notsl->prepare($sqllgc);
						
							if ($landreglga !== '') {
								$stmtlgc->execute([':lga' => $landreglga]);
								$rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC);

								$lgcname = '';
								if ($rowlgc) {
									if (($lang ?? 'si') === 'ta') {
										$lgcname = !empty($rowlgc['LandRegT']) ? $rowlgc['LandRegT'] : (!empty($rowlgc['LandRegE']) ? $rowlgc['LandRegE'] : $rowlgc['LGCNameS']);
									} elseif (($lang ?? 'si') === 'en') {
										$lgcname = !empty($rowlgc['LandRegE']) ? $rowlgc['LandRegE'] : (!empty($rowlgc['LandRegS']) ? $rowlgc['LandRegS'] : $rowlgc['LGCNameT']);
									} else {
										$lgcname = !empty($rowlgc['LandRegS']) ? $rowlgc['LandRegS'] : (!empty($rowlgc['LandRegE']) ? $rowlgc['LandRegE'] : $rowlgc['LGCNameT']);
									}
								}

								if (!empty($lgcname)): ?>
									<option value="<?php echo htmlspecialchars($landreglga, ENT_QUOTES, 'UTF-8'); ?>">
										<?php echo htmlspecialchars($lgcname, ENT_QUOTES, 'UTF-8'); ?>
									</option>
								<?php endif;
							}
						}						
						
						?>
					</select> 
				</td>
			</tr>
		</table>


	<!-- Permission For Other --------------->
	<?php else: ?>	
	
		<table border="0" style="width: 100%;">
			<tr>
				<td style="width: 20%;">
					<span class="style3"><?php echo htmlspecialchars($linep ?? 'LGA', ENT_QUOTES, 'UTF-8'); ?></span>
				</td>
				<td style="width: 80%;">
					<select name="lga" style="font-size: 16px; width: 95%; padding: 6px;">
						<?php
						$sqllandreg = "SELECT LGA FROM Land_Reg_2nd_Copy 
									   WHERE (LandReg = :landregno OR  LandReg = :landreg_no)
										 AND DeedDate >= :sdeeddate 
										 AND DeedDate <= :edeeddate 
										 AND AddDate >= :slandregdate 
										 AND AddDate <= :elandregdate 
										 AND LandValue >= :sdeedvalue 
										 AND LandValue <= :edeedvalue 
									   GROUP BY LGA 
									   ORDER BY LGA ASC";

						$stmtlandreg = $pdo_landreg->prepare($sqllandreg);
						$stmtlandreg->execute([
							':landregno'       => $landregno ?? '',
							':landreg_no'       => $landreg_no ?? '',
							':sdeeddate'     => $sdeeddate ?? '1900-01-01',
							':edeeddate'     => $edeeddate ?? '2099-12-31',
							':slandregdate'  => $slandregdate ?? '1900-01-01',
							':elandregdate'  => $elandregdate ?? '2099-12-31',
							':sdeedvalue'    => $sdeedvalue ?? 0,
							':edeedvalue'    => $edeedvalue ?? 999999999999
						]);


						while ($rowlandreg = $stmtlandreg->fetch(PDO::FETCH_ASSOC)) {
							$landreglga = trim($rowlandreg['LGA'] ?? '');

							$sqllgc = "SELECT LGCNameS, LGCNameE, LGCNameT FROM GS_Div WHERE LGCNo = :lga LIMIT 1";
							$stmtlgc = $pdo_notsl->prepare($sqllgc);
						
							if ($landreglga !== '') {
								$stmtlgc->execute([':lga' => $landreglga]);
								$rowlgc = $stmtlgc->fetch(PDO::FETCH_ASSOC);

								$lgcname = '';
								if ($rowlgc) {
									if (($lang ?? 'si') === 'ta') {
										$lgcname = !empty($rowlgc['LGCNameT']) ? $rowlgc['LGCNameT'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : $rowlgc['LGCNameS']);
									} elseif (($lang ?? 'si') === 'en') {
										$lgcname = !empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : (!empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : $rowlgc['LGCNameT']);
									} else {
										$lgcname = !empty($rowlgc['LGCNameS']) ? $rowlgc['LGCNameS'] : (!empty($rowlgc['LGCNameE']) ? $rowlgc['LGCNameE'] : $rowlgc['LGCNameT']);
									}
								}

								if (!empty($lgcname)): ?>
									<option value="<?php echo htmlspecialchars($landreglga, ENT_QUOTES, 'UTF-8'); ?>">
										<?php echo htmlspecialchars($lgcname, ENT_QUOTES, 'UTF-8'); ?>
									</option>
								<?php endif;
							}
						}
						?>
					</select>
				</td>
			</tr>
		</table>

	<?php endif; ?>