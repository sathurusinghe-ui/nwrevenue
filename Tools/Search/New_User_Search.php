<style>
.label {
  color: white;
  padding: 6px 15px; 
  font-family: Arial, sans-serif;
  display: inline-block;
  border-radius: 20px;
  font-size: 14px;
}
.danger { background-color: #f44336; } 
</style>

<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';

$userna = $_GET['q'] ?? '';

if ($userna !== '') {
    include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php"; 

    $sql = "SELECT ID FROM Notary_Details WHERE UserName = ?";
    $stmt = $pdo_notsl->prepare($sql);
    $stmt->execute([$userna]);

    if ($stmt->rowCount() > 0) {
        echo "<span class='label danger'><b>" . htmlspecialchars($userna, ENT_QUOTES, 'UTF-8') . " is available - Notary</b></span>";
        
        $stmt = null;
        $pdo_notsl = null;
    }
	else {
		$sql = "SELECT ID FROM User_All WHERE UserName = ?";
		$stmt = $pdo_notsl->prepare($sql);
		$stmt->execute([$userna]);

		if ($stmt->rowCount() > 0) {
			echo "<span class='label danger'><b>" . htmlspecialchars($userna, ENT_QUOTES, 'UTF-8') . " is available - Officer</b></span>";
			
			$stmt = null;
			$pdo_notsl = null;
		}
	}
}

?>