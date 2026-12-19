<?php
ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_department.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- 0. Last Processed ID එක File එකකින් කියවීම ---
$file_path = __DIR__ . '/last_id.txt';
$file_path_copy = __DIR__ . '/last_Copy_Date.txt';
$preid = 0;

if (file_exists($file_path)) {
    $preid = (int)file_get_contents($file_path);
	$id = $preid +1;
	if ($id <1) { $id =1; }
}
           
if (file_exists($file_path_copy)) {
    $precopydate = (int)file_get_contents($file_path_copy);
	if ($precopydate == '' OR $precopydate == '0000-00-00'){ $precopydate == '0000-00-00'; }
}
 
            $data = array(
                'id'      => $id,
                'copydate'      => $precopydate
            );

            $url = "https://revenuesp.com/API/listen_name.php";

            // cURL Request එක යැවීම
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

            $response = curl_exec($ch);

            if (curl_errno($ch)) {
                echo 'cURL Error: ' . curl_error($ch) . "<br>";
            } else {
                echo "Data sent successfully for ID: {$id}! Response: " . $response . "<br>";
                
                $result = json_decode($response, true);

                if (isset($result['status']) && $result['status'] === 'success') {
                    // Response එකෙන් එන attid එක ලබා ගැනීම
                    $id = $result['data']['id'] ?? $id;
                    $fnoid   = $result['data']['fnoid'] ?? '';
                    $fno      = $result['data']['fno'] ?? '';	
                    $fnodist      = $result['data']['fnodist'] ?? '';	
                    $fnoyear      = $result['data']['fnoyear'] ?? '';	
                    $fnoserial      = $result['data']['fnoserial'] ?? '';	
                    $shortname      = $result['data']['shortname'] ?? '';	
					
                    $appnic      = $result['data']['appnic'] ?? '';	
                    $appname      = $result['data']['appname'] ?? '';	
                    $appadd1      = $result['data']['appadd1'] ?? '';	
                    $appadd2      = $result['data']['appadd2'] ?? '';	
                    $appadd3     = $result['data']['appadd2'] ?? '';	
                    $apptel      = $result['data']['apptel'] ?? '';	
                    $appmob      = $result['data']['appmob'] ?? '';	
                    $appemail      = $result['data']['appemail'] ?? '';	
					
                    $gtornic      = $result['data']['gtornic'] ?? '';	
                    $gtorname      = $result['data']['gtorname'] ?? '';	
                    $gtoradd1      = $result['data']['gtoradd1'] ?? '';	
                    $gtoradd2      = $result['data']['gtoradd2'] ?? '';	
                    $gtoradd3     = $result['data']['gtoradd2'] ?? '';	
                    $gtortel      = $result['data']['gtortel'] ?? '';	
                    $gtormob      = $result['data']['gtormob'] ?? '';	
                    $gtoremail      = $result['data']['gtoremail'] ?? '';	

                    $gteenic      = $result['data']['gteenic'] ?? '';	
                    $gteename      = $result['data']['gteename'] ?? '';	
                    $gteeadd1      = $result['data']['gteeadd1'] ?? '';	
                    $gteeadd2      = $result['data']['gteeadd2'] ?? '';	
                    $gteeadd3     = $result['data']['gteeadd2'] ?? '';	
                    $gteetel      = $result['data']['gteetel'] ?? '';	
                    $gteemob      = $result['data']['gteemob'] ?? '';	
                    $gteeemail      = $result['data']['gteeemail'] ?? '';	
					
                    $prereg      = $result['data']['prereg'] ?? '';	
                    $predeedno1      = $result['data']['predeedno1'] ?? '';	
                    $predeeddate1      = $result['data']['predeeddate1'] ?? '';	
                    $predeednot1      = $result['data']['predeednot1'] ?? '';	
                    $predeedno2      = $result['data']['predeedno2'] ?? '';	
                    $predeeddate2      = $result['data']['predeeddate2'] ?? '';	
                    $predeednot2      = $result['data']['predeednot2'] ?? '';	
                    $predeedno3      = $result['data']['predeedno3'] ?? '';	
                    $predeeddate3      = $result['data']['predeeddate3'] ?? '';	
                    $predeednot3      = $result['data']['predeednot3'] ?? '';	
					
                    $copydate      = $result['data']['copydate'] ?? '';
					
					
					// Data Save
					$sqlLandRegAve = "SELECT COUNT(*) FROM name WHERE FileNo = :fno";
					$stmtCheck = $pdo_department->prepare($sqlLandRegAve);
					$stmtCheck->execute([':fno' => $fno]);
					$exists = $stmtCheck->fetchColumn() > 0;

					if ($exists) {
						// UPDATE Query (Placeholders matched with Simple letters)
						$sqlEditLandReg = "UPDATE name SET 
							FileNo_ID = :fnoid, DistGroup = :fnodist, Year = :fnoyear, Serial = :fnoserial, ShortName = :shortname,
							AppNIC = :appnic, AppName = :appname, AppAdd1 = :appadd1, AppAdd2 = :appadd2, AppAdd3 = :appadd3, AppTel = :apptel, AppMob = :appmob, AppEmail = :appemail,
							GtorNIC = :gtornic, GtorName = :gtorname, GtorAdd1 = :gtoradd1, GtorAdd2 = :gtoradd2, GtorAdd3 = :gtoradd3, GtorTel = :gtortel, GtorMob = :gtormob, GtorEmail = :gtoremail,
							GteeNIC = :gteenic, GteeName = :gteename, GteeAdd1 = :gteeadd1, GteeAdd2 = :gteeadd2, GteeAdd3 = :gteeadd3, GteeTel = :gteetel, GteeMob = :gteemob, GteeEmail = :gteeemail
							WHERE FileNo = :fno";
					} else {
						// INSERT Query
						$sqlEditLandReg = "INSERT INTO name (
							FileNo_ID, FileNo, DistGroup, Year, Serial, ShortName,
							AppNIC, AppName, AppAdd1, AppAdd2, AppAdd3, AppTel, AppMob, AppEmail,
							GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, GtorTel, GtorMob, GtorEmail,
							GteeNIC, GteeName, GteeAdd1, GteeAdd2, GteeAdd3, GteeTel, GteeMob, GteeEmail
						) VALUES (
							:fnoid, :fno, :fnodist, :fnoyear, :fnoserial, :shortname,
							:appnic, :appname, :appadd1, :appadd2, :appadd3, :apptel, :appmob, :appemail,
							:gtornic, :gtorname, :gtoradd1, :gtoradd2, :gtoradd3, :gtortel, :gtormob, :gtoremail,
							:gteenic, :gteename, :gteeadd1, :gteeadd2, :gteeadd3, :gteetel, :gteemob, :gteeemail
						)";
					}

					$params = [
						':fnoid' => $fnoid, ':fno' => $fno, ':fnodist' => $fnodist, ':fnoyear' => $fnoyear, ':fnoserial' => $fnoserial, ':shortname' => $shortname,
						':appnic' => $appnic, ':appname' => $appname, ':appadd1' => $appadd1, ':appadd2' => $appadd2, ':appadd3' => $appadd3, ':apptel' => $apptel, ':appmob' => $appmob, ':appemail' => $appemail,
						':gtornic' => $gtornic, ':gtorname' => $gtorname, ':gtoradd1' => $gtoradd1, ':gtoradd2' => $gtoradd2, ':gtoradd3' => $gtoradd3, ':gtortel' => $gtortel, ':gtormob' => $gtormob, ':gtoremail' => $gtoremail,                        
						':gteenic' => $gteenic, ':gteename' => $gteename, ':gteeadd1' => $gteeadd1, ':gteeadd2' => $gteeadd2, ':gteeadd3' => $gteeadd3, ':gteetel' => $gteetel, ':gteemob' => $gteemob, ':gteeemail' => $gteeemail
					];
					
					$stmtLandReg = $pdo_department->prepare($sqlEditLandReg);

					// 3. Database Execution
					if ($stmtLandReg->execute($params)) {
						//echo $id."-".$fno; exit;
						// ඊළඟ වටයට භාවිත කිරීමට නව attid එක File එකේ Save කිරීම
						file_put_contents($file_path, $id);
						file_put_contents($file_path_copy, $copydate);
					}

					
				}
            }
            curl_close($ch);
            $new_logs_processed = true;

if (!$new_logs_processed) {
	
date_default_timezone_set("Asia/Colombo");
$add_date = date("Y-m-d");
$add_time = date("H:i:s");
    echo "No new attendance logs found.<br>".$add_date." @ ".$add_time;
}

// --- 5. තප්පර 10න් Refresh වීම ---
echo '<meta http-equiv="refresh" content="10">';

ob_end_flush();
?>