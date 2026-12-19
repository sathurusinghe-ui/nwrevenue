<?php
ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_notspprd.php";
include_once ROOT_PATH_NOT . "DBPath/Conn_department.php";

if (session_status() === PHP_SESSION_NONE) {
    require_once ROOT_PATH_NOT . 'DBPath/SessionHandler.php';
    $handler = new DatabaseSessionHandler($pdo_notsl);
    session_set_save_handler($handler, true);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
// Security Check
$offuser =$_SESSION['offuse_sd'] ?? '';
if (empty($offuser)) { 
    header("Location: " . $provwebhttp); 
    exit();
}

$offper =$_SESSION['offper_sd'] ?? '';
if ($offper !== 'DeptSup' &&$offper !== 'DeptAdm') { 
    header("Location: " . $provwebhttp);  
    exit(); 
}

date_default_timezone_set("Asia/Colombo");
$add_date = date("Y-m-d");
$add_time = date("H:i:s");

function clean_description($text) {
    if (empty($text)) {
        return '';
    }

    // අගට Forward Slash (/) ද සහිතව එකතු කර ඇත
    $allowed_tokens = [
        'NW/SD/A/', 'NW/SD/B/', 'NW/SD/C/', 'NW/SD/D/', 'NW/SD/E/',
        'NW/SD/F/', 'NW/SD/G/', 'NW/SD/H/', 'NW/SD/I/', 'NW/SD/J/',
        'NW/SD/K/', 'NW/SD/L/', 'NW/SD/M/', 'NW/SD/N/', 'NW/SD/O/',
        'NW/SD/P/', 'NW/SD/Q/', 'NW/SD/R/', 'NW/SD/S/', 'NW/SD/T/',
        'NW/SD/U/', 'NW/SD/V/', 'NW/SD/W/', 'NW/SD/X/', 'NW/SD/Y/',
        'BC', 'SE', 'SD', 'SP', 'PB',
        'NW/SD/Z/', 'SDD/', 'CA Transfer To CA', '/CN/'
    ];

    $placeholders = [];
    foreach ($allowed_tokens as $index => $token) {
        // Placeholder එකට ඉංග්‍රීසි අකුරු රහිත සංකේත භාවිත කර ඇත (උදා: ___9999_25___)
        $placeholder = "___9999_{$index}___";
        $placeholders[$placeholder] = $token;
        $text = str_replace($token, $placeholder, $text);
    }

    // ඉංග්‍රීසි අකුරු සහ අනවශ්‍ය සංකේත ඉවත් කිරීම (මෙහිදී Placeholder එකට හානියක් නොවේ)
    $text = preg_replace('/[a-zA-Z]/', '', $text);
    $text = preg_replace('/[^0-9\/_]/', '', $text);

    // Placeholder නැවත මුල් Token එකට පත් කිරීම
    foreach ($placeholders as $placeholder => $original_token) {
        $text = str_replace($placeholder, $original_token, $text);
    }

    return trim(preg_replace('/\s+/', ' ', $text));
}
$msg = '';$msg_type = '';

if (isset($_POST['import_submit']) && isset($_FILES['bank_file'])) {

    $file =$_FILES['bank_file'];

    if ($file['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath   =$file['tmp_name'];
        $fileName      =$file['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if ($fileExtension === 'csv' OR $fileExtension === 'txt') {

            $account_number = '';
            $bank_date      = '';$parsed_rows    = []; 

            $fileLines = file($fileTmpPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            if ($fileLines) {

                $is_no_acc_text_format = false;

                // 1. Account Number එක පරීක්ෂා කිරීම
                foreach ($fileLines as$line) {
                    if (strpos($line, 'A/C No.') !== false) {
                        $parts = preg_split('/\s+/', trim(str_replace('A/C No.', '',$line)));
                        foreach ($parts as$p) {
                            $clean_p = preg_replace('/[^0-9]/', '',$p);
                            if (strlen($clean_p) >= 10) {
                                $account_number =$clean_p;
                                break;
                            }
                        }
                    }

                    if (empty($bank_date) && strpos($line, 'Period') !== false) {
                        preg_match('/\d{2}\/\d{2}\/\d{4}/', $line,$matches);
                        if (!empty($matches[0])) {
                            $date_parts = explode('/',$matches[0]);
                            $bank_date =$date_parts[2] . '-' . $date_parts[1] . '-' .$date_parts[0];
                        }
                    }

                    $csv_row = str_getcsv($line);
                    if (count($csv_row) > 1) {
                        foreach ($csv_row as$cell) {
                            $cell_val = trim($cell);
                            if (empty($account_number) && (strpos($cell_val, '0131') !== false || (is_numeric($cell_val) && strlen($cell_val) >= 12))) {
                                $account_number = preg_replace('/[^0-9]/', '',$cell_val);
                            }
							if (empty($account_number) && (strpos($cell_val, '0121') !== false || (is_numeric($cell_val) && strlen($cell_val) >= 12))) {
                                $account_number = preg_replace('/[^0-9]/', '',$cell_val);
                            }
                        }
                        if (empty($bank_date) && isset($csv_row[0])) {
                            $date_parts = explode('/', trim($csv_row[0]));
                            if (count($date_parts) === 3) {
                                $bank_date =$date_parts[2] . '-' . $date_parts[1] . '-' .$date_parts[0];
                            }
                        }
                    }
                }

                // ගිණුම් අංකයක් හමු නොවූයේ නම් 0000402478 ලෙස සලකයි
                if (empty($account_number)) {
                    $account_number = '0000402478';$is_no_acc_text_format = true;
                }

                // 2. Data Rows Process කිරීම
                foreach ($fileLines as$line) {
                    $trimmed_line = trim($line);

                    // --- ආකෘතිය A: ගිණුම් අංකය නොමැති විශේෂිත Text File Format එක (0000402478) ---
                    if ($is_no_acc_text_format) {
                        $cols = preg_split('/\s+/',$trimmed_line);
                        
                        if (count($cols) >= 3 && strlen($cols[0]) >= 10 && is_numeric(substr($cols[0], 0, 8))) {
                            $col1 =$cols[0];
                            
                            // මුල් අංක 8න් දිනය (YYYYMMDD -> YYYY-MM-DD)
                            $year  = substr($col1, 0, 4);
                            $month = substr($col1, 4, 2);
                            $day   = substr($col1, 6, 2);
                            $row_date = "{$year}-{$month}-{$day}";

                            // ඉතිරි කොටස පිළිවෙල අංකය (Sequence / Ref No)
                            $ref_no = substr($col1, 10); 

                            // මුදල සහ + / - ලකුණු පරික්ෂාව
                            $raw_amount_str = trim($cols[1] ?? '0');
                            $debit  = '0';$credit = '0';

                            if (str_ends_with($raw_amount_str, '+')) {
                                $credit = rtrim($raw_amount_str, '+');
                            } else if (str_ends_with($raw_amount_str, '-')) {
                                $debit = rtrim($raw_amount_str, '-');
                            } else {
                                $credit =$raw_amount_str;
                            }
                            
                            // 3 වන තීරුවේ සිට ඉතිරි සියල්ල විස්තරය (Description) ලෙස ගැනීම
                            $desc_parts  = array_slice($cols, 2);
                            $description = implode(' ',$desc_parts);

                            if (empty($bank_date)) {
                                $bank_date =$row_date;
                            }

                            $parsed_rows[] = [
                                'formatted_date' => $row_date,
                                'desc'           => $description,
                                'ref'            => $ref_no,
                                'branch'         => '',
                                'branchname'         => '',
                                'debit'          => $debit,
                                'credit'         => $credit,
                                'balance'        => '0',
								'fullline'		 => $trimmed_line
                            ];
                        }
                    } 
                    // --- ආකෘතිය B: සාමාන්‍ය දිනයන් සහිත Text File Format එක ---
                    else if (preg_match('/^\d{2}\/\d{2}\/\d{4}/', $trimmed_line)) {
                        $cols =preg_split('/\s{2,}/',$trimmed_line);
                        if (count($cols) >= 2) {$raw_date   = trim($cols[0]);$date_parts = explode('/', $raw_date);$formatted_date = (count($date_parts) === 3) ? ($date_parts[2] . '-' . $date_parts[1] . '-' .$date_parts[0]) : '';

                            $parsed_rows[] = [
                                'formatted_date' => $formatted_date,
                                'desc'           => $cols[1] ?? '',
                                'ref'            => $cols[3] ?? '',
                                'branch'         => $cols[4] ?? '',
                                'branchname'         => $cols[5] ?? '',
                                'debit'          => $cols[6] ?? '0',
                                'credit'         => $cols[7] ?? '0',
								'balance'        =>$cols[8] ?? '0',
								'fullline'		 => $trimmed_line
                            ];
                        }
                    } 
                    // --- ආකෘතිය C: CSV Format එක ---
                    else {
                        $csv_row = str_getcsv($trimmed_line);
                        if (count($csv_row) >= 7 && trim($csv_row[0]) !== 'Date') {$raw_date   = trim($csv_row[0]);$date_parts = explode('/', $raw_date);$formatted_date = (count($date_parts) === 3) ? ($date_parts[2] . '-' . $date_parts[1] . '-' .$date_parts[0]) : '';

                            if (!empty($formatted_date)) {$parsed_rows[] = [
                                    'formatted_date' => $formatted_date,
                                    'desc'           => $csv_row[1] ?? '',
                                    'ref'            => $csv_row[2] ?? '',
                                    'branch'         => $csv_row[3] ?? '',									
									'branchname'         => '',
                                    'debit'          => $csv_row[4] ?? '0',
                                    'credit'         => $csv_row[5] ?? '0',
									'balance'        =>$csv_row[6] ?? '0',
									'fullline'		 => $trimmed_line
                                ];
                            }
                        }
                    }
                }
            }

            if (empty($bank_date)) {$bank_date = date('Y-m-d');
            }

            // 3. Folder එක සාදා File එක Save කිරීම (`EFile/Bank/0000402478/`)
            $targetDir = ROOT_PATH_NOT . "EFile/Bank/" . $account_number . "/";
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $saveDateTime    = date('Ymd_His');
            $newFileName     =$bank_date . "_" . $saveDateTime . "." . $fileExtension;
            $destinationPath = $targetDir .$newFileName;

            copy($fileTmpPath,$destinationPath);

            // 4. Database එකට Data Insert කිරීම
            $inserted_rows = 0;
            $skipped_rows  = 0;

            $sql = "INSERT IGNORE INTO bank_statement_transactions (
                        accno_date_description_balance, acc_no, trans_date, description, descriptionA, ref, branch_code, BranchName,
                        debits, credits, account_balance, FullLine, add_logger, add_date, add_time
                    ) VALUES (
                        :accno_date_description_balance, :acc_no, :trans_date, :description, :descriptionA, :ref, :branch_code, :branchname,
                        :debits, :credits, :account_balance, :fullline, :user, :add_date, :add_time
                    )";

            $stmt = $pdo_department->prepare($sql);

            foreach ($parsed_rows as $row) {
                
                $formatted_date =$row['formatted_date'];
                if (empty($formatted_date)) {
                    continue;
                }

                $description     = trim($row['desc']);
                $descriptionA    = clean_description($description);
                $ref             = trim($row['ref']);
                $branch_code     = trim($row['branch']);
                $branchname     = trim($row['branchname']);

                $debits          = (float) str_replace([',', ' '], '', trim($row['debit'] !== 'NA' ? $row['debit'] : '0'));$credits         = (float) str_replace([',', ' '], '', trim($row['credit'] !== 'NA' ?$row['credit'] : '0'));
                $account_balance = (float) str_replace([',', ' '], '', trim($row['balance'] !== 'NA' ? $row['balance'] : '0'));$accno_date_description_balance = $account_number . "" . $formatted_date . "" . $account_balance . "" . $descriptionA;

                $fullline     = trim($row['fullline']);
				
                $stmt->execute([
                    ':accno_date_description_balance' => $accno_date_description_balance,
                    ':acc_no'                         => $account_number,
                    ':trans_date'                     => $formatted_date,
                    ':description'                    => $description,
                    ':descriptionA'                   => $descriptionA,
                    ':ref'                            => $ref,
                    ':branch_code'                    => $branch_code,
                    ':branchname'                    => $branchname,
                    ':debits'                         => $debits,
                    ':credits'                        => $credits,
                    ':account_balance'                => $account_balance,
					':fullline'						  => $fullline,
                    ':user'                           => $offuser,
                    ':add_date'                       => $add_date,
                    ':add_time'                       => $add_time
                ]);

                if ($stmt->rowCount() > 0) {$inserted_rows++;
                } else {
                    $skipped_rows++;
                }
            }

			$sqlNot1 = "SELECT descriptionA, trans_date, credits 
        FROM bank_statement_transactions 
        WHERE credits > 0 AND (Dept_PaySlipNo = '' OR Dept_PaySlipNo IS NULL )
        ORDER BY trans_date DESC";
                    
            $stmtNot1 = $pdo_department->prepare($sqlNot1);
            $stmtNot1->execute();

            while ($r = $stmtNot1->fetch(PDO::FETCH_ASSOC)) {
                    $bankcerno = $r['descriptionA'] ?? '';
					$bankdate = $r['trans_date'] ?? '';
					$bankamt = $r['credits'] ?? '';
					echo $bankamt."-".$bankcerno."</br>";
					
			}
			echo "ABC";

exit;
            $msg = "ගොනුව සාර්ථකව Save කරන ලදී ($destinationPath) \vert{} ගිණුම් අංකය: {$account_number} | නව දත්ත: {$inserted_rows} \vert{} Duplicate නිසා Skip වූ දත්ත: {$skipped_rows}";
            $msg_type = "success";

        } else {
            $msg = "කරුණාකර වලංගු .csv හෝ .txt ගොනුවක් තෝරන්න.";
            $msg_type = "warning";
        }
    } else {
        $msg = "ගොනුව Upload කිරීමේදී දෝෂයක් සිදු විය.";
        $msg_type = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <title>Bank Statement Import</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Bank Statement Upload (CSV හෝ TXT ගොනු Upload කිරීම)</h5>
                </div>
                <div class="card-body">

                    <?php if (!empty($msg)): ?>
                        <div class="alert alert-<?= $msg_type; ?> alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($msg); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" enctype="multipart/form-data">
					<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="mb-3">
                            <label for="bank_file" class="form-label">බැංකු ගොනුව තෝරන්න (.csv හෝ .txt):</label>
                            <input type="file" name="bank_file" id="bank_file" class="form-control" accept=".csv,.txt" required>
                        </div>
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" name="import_submit" class="btn btn-success px-4">
                                Submit / Upload කරන්න
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>