<?php
ob_start();

require_once $_SERVER['DOCUMENT_ROOT'] . '/config.php';
include_once ROOT_PATH_NOT . "DBPath/Conn_department.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

function sanitizeDate($date) {
    if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
        return null; // MySQL Strict Mode සඳහා Invalid date වෙනුවට NULL භාවිතය
    }
    return $date;
}

// --- 0. Last Processed ID සහ Copy Date කියවීම ---
$file_path = __DIR__ . '/last_id.txt';
$file_path_copy = __DIR__ . '/last_Copy_Date.txt';

$preid = 0;
if (file_exists($file_path)) {
    $preid = (int)file_get_contents($file_path);
}
$id = $preid ;
if ($id < 1) { $id = 1; }

$precopydate = '1970-01-01';
if (file_exists($file_path_copy)) {
    $temp_date = trim(file_get_contents($file_path_copy));
    if (!empty($temp_date) && $temp_date != '0000-00-00') {
        $precopydate = $temp_date;
    }
}

$data = array(
    'id'       => $id,
    'copydate' => $precopydate
);

$url = "https://revenuesp.com/API/listen_name.php";

// --- 1. cURL Request එක යැවීම ---
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$new_logs_processed = false;

if (curl_errno($ch)) {
    echo 'cURL Error: ' . curl_error($ch) . "<br>";
} else {
    $result = json_decode($response, true);

    if (isset($result['status']) && $result['status'] === 'success' && !empty($result['data'])) {
        $res = $result['data'];

        // --- 2. API Data Extract කිරීම ---
        $fetched_id     = $res['id'] ?? $id;
        $file_no        = $res['file_no'] ?? '';
        $copydate       = $res['copydate'] ?? $precopydate;

        // Data Mapping Array
        $params = [
            ':id'                                  => $fetched_id,
            ':file_no_id'                          => $res['file_no_id'] ?? null,
            ':file_no'                             => $file_no,
            ':dist_group'                          => $res['dist_group'] ?? null,
            ':year'                                => $res['year'] ?? null,
            ':serial'                              => $res['serial'] ?? null,
            ':short_name'                          => $res['short_name'] ?? null,

            ':app_nic'                             => $res['app_nic'] ?? null,
            ':app_name'                            => $res['app_name'] ?? null,
            ':app_add1'                            => $res['app_add1'] ?? null,
            ':app_add2'                            => $res['app_add2'] ?? null,
            ':app_add3'                            => $res['app_add3'] ?? null,
            ':app_tel'                             => $res['app_tel'] ?? null,
            ':app_mob'                             => $res['app_mob'] ?? null,
            ':app_email'                           => $res['app_email'] ?? null,

            ':gtor_nic'                            => $res['gtor_nic'] ?? null,
            ':gtor_name'                           => $res['gtor_name'] ?? null,
            ':gtor_add1'                           => $res['gtor_add1'] ?? null,
            ':gtor_add2'                           => $res['gtor_add2'] ?? null,
            ':gtor_add3'                           => $res['gtor_add3'] ?? null,
            ':gtor_tel'                            => $res['gtor_tel'] ?? null,
            ':gtor_mob'                            => $res['gtor_mob'] ?? null,
            ':gtor_email'                          => $res['gtor_email'] ?? null,

            ':gtee_nic'                            => $res['gtee_nic'] ?? null,
            ':gtee_name'                           => $res['gtee_name'] ?? null,
            ':gtee_add1'                           => $res['gtee_add1'] ?? null,
            ':gtee_add2'                           => $res['gtee_add2'] ?? null,
            ':gtee_add3'                           => $res['gtee_add3'] ?? null,
            ':gtee_tel'                            => $res['gtee_tel'] ?? null,
            ':gtee_mob'                            => $res['gtee_mob'] ?? null,
            ':gtee_email'                          => $res['gtee_email'] ?? null,

            ':pre_reg'                             => $res['pre_reg'] ?? null,
            ':pre_deed_no1'                        => $res['pre_deed_no1'] ?? null,
            ':pre_deed_date1'                      => sanitizeDate($res['pre_deed_date1'] ?? null),
            ':pre_deed_notary1'                    => $res['pre_deed_notary1'] ?? null,
            ':pre_deed_no2'                        => $res['pre_deed_no2'] ?? null,
            ':pre_deed_date2'                      => sanitizeDate($res['pre_deed_date2'] ?? null),
            ':pre_deed_notary2'                    => $res['pre_deed_notary2'] ?? null,
            ':pre_deed_no3'                        => $res['pre_deed_no3'] ?? null,
            ':pre_deed_date3'                      => sanitizeDate($res['pre_deed_date3'] ?? null),
            ':pre_deed_notary3'                    => $res['pre_deed_notary3'] ?? null,

            ':land_no'                             => $res['land_no'] ?? null,
            ':title_cer_no'                        => $res['title_cer_no'] ?? null,
            ':map_no'                              => $res['map_no'] ?? null,
            ':zone_no'                             => $res['zone_no'] ?? null,
            ':lot_no'                              => $res['lot_no'] ?? null,
            ':deed_no'                             => $res['deed_no'] ?? null,
            ':deed_date'                           => sanitizeDate($res['deed_date'] ?? null),
            ':deed_notary'                         => $res['deed_notary'] ?? null,
            ':pc'                                  => $res['pc'] ?? null,
            ':dist'                                => $res['dist'] ?? null,
            ':paththu'                             => $res['paththu'] ?? null,
            ':ds_div'                              => $res['ds_div'] ?? null,
            ':lgc'                                 => $res['lgc'] ?? null,
            ':gs_div'                              => $res['gs_div'] ?? null,
            ':village'                             => $res['village'] ?? null,
            ':latitude'                            => $res['latitude'] ?? null,
            ':longitude'                           => $res['longitude'] ?? null,

            ':land_name1'                          => $res['land_name1'] ?? null,
            ':sur_name1'                           => $res['sur_name1'] ?? null,
            ':sur_date1'                           => sanitizeDate($res['sur_date1'] ?? null),
            ':sur_plan_no1'                        => $res['sur_plan_no1'] ?? null,
            ':lot_no1'                             => $res['lot_no1'] ?? null,
            ':land_size_a1'                        => $res['land_size_a1'] ?? null,
            ':land_size_r1'                        => $res['land_size_r1'] ?? null,
            ':land_size_p1'                        => $res['land_size_p1'] ?? null,
            ':land_size_h1'                        => $res['land_size_h1'] ?? null,
            ':land_size_o1'                        => $res['land_size_o1'] ?? null,
            ':land_size_u1'                        => $res['land_size_u1'] ?? null,
            ':land_det1'                           => $res['land_det1'] ?? null,
            ':north1'                              => $res['north1'] ?? null,
            ':east1'                               => $res['east1'] ?? null,
            ':south1'                              => $res['south1'] ?? null,
            ':west1'                               => $res['west1'] ?? null,
            ':zenith1'                             => $res['zenith1'] ?? null,
            ':nadir1'                              => $res['nadir1'] ?? null,
            ':building1'                           => $res['building1'] ?? null,

            ':land_name2'                          => $res['land_name2'] ?? null,
            ':sur_name2'                           => $res['sur_name2'] ?? null,
            ':sur_date2'                           => sanitizeDate($res['sur_date2'] ?? null),
            ':sur_plan_no2'                        => $res['sur_plan_no2'] ?? null,
            ':lot_no2'                             => $res['lot_no2'] ?? null,
            ':land_size_a2'                        => $res['land_size_a2'] ?? null,
            ':land_size_r2'                        => $res['land_size_r2'] ?? null,
            ':land_size_p2'                        => $res['land_size_p2'] ?? null,
            ':land_size_h2'                        => $res['land_size_h2'] ?? null,
            ':land_size_o2'                        => $res['land_size_o2'] ?? null,
            ':land_size_u2'                        => $res['land_size_u2'] ?? null,
            ':land_det2'                           => $res['land_det2'] ?? null,
            ':north2'                              => $res['north2'] ?? null,
            ':east2'                               => $res['east2'] ?? null,
            ':south2'                              => $res['south2'] ?? null,
            ':west2'                               => $res['west2'] ?? null,
            ':zenith2'                             => $res['zenith2'] ?? null,
            ':nadir2'                              => $res['nadir2'] ?? null,
            ':building2'                           => $res['building2'] ?? null,

            ':land_name3'                          => $res['land_name3'] ?? null,
            ':sur_name3'                           => $res['sur_name3'] ?? null,
            ':sur_date3'                           => sanitizeDate($res['sur_date3'] ?? null),
            ':sur_plan_no3'                        => $res['sur_plan_no3'] ?? null,
            ':lot_no3'                             => $res['lot_no3'] ?? null,
            ':land_size_a3'                        => $res['land_size_a3'] ?? null,
            ':land_size_r3'                        => $res['land_size_r3'] ?? null,
            ':land_size_p3'                        => $res['land_size_p3'] ?? null,
            ':land_size_h3'                        => $res['land_size_h3'] ?? null,
            ':land_size_o3'                        => $res['land_size_o3'] ?? null,
            ':land_size_u3'                        => $res['land_size_u3'] ?? null,
            ':land_det3'                           => $res['land_det3'] ?? null,
            ':north3'                              => $res['north3'] ?? null,
            ':east3'                               => $res['east3'] ?? null,
            ':south3'                              => $res['south3'] ?? null,
            ':west3'                               => $res['west3'] ?? null,
            ':zenith3'                             => $res['zenith3'] ?? null,
            ':nadir3'                              => $res['nadir3'] ?? null,
            ':building3'                           => $res['building3'] ?? null,

            ':deed_type'                           => $res['deed_type'] ?? null,
            ':land_value'                          => $res['land_value'] ?? null,
            ':stamp_duty'                          => $res['stamp_duty'] ?? null,
            ':stamp_duty_letter'                   => $res['stamp_duty_letter'] ?? null,
            ':amend_stamp_duty'                    => $res['amend_stamp_duty'] ?? null,
            ':amend_stamp_duty_letter'             => $res['amend_stamp_duty_letter'] ?? null,

            ':pay_stampduty1'                      => $res['pay_stampduty1'] ?? null,
            ':pay_date1'                           => sanitizeDate($res['pay_date1'] ?? null),
            ':pay_slip_no1'                        => $res['pay_slip_no1'] ?? null,
            ':bank1'                               => $res['bank1'] ?? null,
            ':branch1'                             => $res['branch1'] ?? null,

            ':pay_stampduty2'                      => $res['pay_stampduty2'] ?? null,
            ':pay_date2'                           => sanitizeDate($res['pay_date2'] ?? null),
            ':pay_slip_no2'                        => $res['pay_slip_no2'] ?? null,
            ':bank2'                               => $res['bank2'] ?? null,
            ':branch2'                             => $res['branch2'] ?? null,

            ':pay_stampduty3'                      => $res['pay_stampduty3'] ?? null,
            ':pay_date3'                           => sanitizeDate($res['pay_date3'] ?? null),
            ':pay_slip_no3'                        => $res['pay_slip_no3'] ?? null,
            ':bank3'                               => $res['bank3'] ?? null,
            ':branch3'                             => $res['branch3'] ?? null,

            ':land_reg'                            => $res['land_reg'] ?? null,
            ':source'                              => $res['source'] ?? null,
            ':postal'                              => $res['postal'] ?? null,
            ':mediam'                              => $res['mediam'] ?? null,
            ':active'                              => $res['active'] ?? null,
            ':inactive_date'                       => sanitizeDate($res['inactive_date'] ?? null),
            ':app_value'                           => $res['app_value'] ?? null,
            ':app_value_letter'                    => $res['app_value_letter'] ?? null,
            ':app_stamp_duty'                      => $res['app_stamp_duty'] ?? null,
            ':app_date'                            => sanitizeDate($res['app_date'] ?? null),
            ':draft_value'                         => $res['draft_value'] ?? null,
            ':draft_value_letter'                  => $res['draft_value_letter'] ?? null,
            ':draft_sd'                            => $res['draft_sd'] ?? null,
            ':openion_value'                       => $res['openion_value'] ?? null,
            ':openion_value_letter'                => $res['openion_value_letter'] ?? null,
            ':amend_openion_value'                 => $res['amend_openion_value'] ?? null,
            ':amend_openion_value_letter'          => $res['amend_openion_value_letter'] ?? null,
            ':notice_date'                         => sanitizeDate($res['notice_date'] ?? null),
            ':op_pay_amt'                          => $res['op_pay_amt'] ?? null,
            ':op_pay_date'                         => sanitizeDate($res['op_pay_date'] ?? null),
            ':op_pay_bank'                         => $res['op_pay_bank'] ?? null,

            ':add_loger'                           => $res['add_loger'] ?? null,
            ':add_date'                            => sanitizeDate($res['add_date'] ?? null),
            ':add_time'                            => sanitizeDate($res['add_time'] ?? null),
            ':edit_loger'                          => $res['edit_loger'] ?? null,
            ':edit_date'                           => sanitizeDate($res['edit_date'] ?? null),
            ':edit_time'                           => sanitizeDate($res['edit_time'] ?? null),
            ':cancel_file_no'                      => $res['cancel_file_no'] ?? null,
            ':cancel_dist'                         => $res['cancel_dist'] ?? null,
            ':cancel_year'                         => $res['cancel_year'] ?? null,
            ':cancel_serial'                       => $res['cancel_serial'] ?? null,
            ':cancel_assessor'                     => $res['cancel_assessor'] ?? null,
            ':cancel_reason'                       => $res['cancel_reason'] ?? null,
            ':cancel_loger'                        => $res['cancel_loger'] ?? null,
            ':cancel_date'                         => sanitizeDate($res['cancel_date'] ?? null),
            ':cancel_time'                         => sanitizeDate($res['cancel_time'] ?? null),
            ':checked1'                            => $res['checked1'] ?? null,
            ':checked1_date'                       => sanitizeDate($res['checked1_date'] ?? null),
            ':checked1_time'                       => sanitizeDate($res['checked1_time'] ?? null),
            ':checked2'                            => $res['checked2'] ?? null,
            ':checked2_date'                       => sanitizeDate($res['checked2_date'] ?? null),
            ':checked2_time'                       => sanitizeDate($res['checked2_time'] ?? null),
            ':assessor'                            => $res['assessor'] ?? null,
            ':new_deed_loger'                      => $res['new_deed_loger'] ?? null,
            ':new_deed_loger_date'                 => sanitizeDate($res['new_deed_loger_date'] ?? null),
            ':new_deed_loger_time'                 => sanitizeDate($res['new_deed_loger_time'] ?? null),
            ':new_deed_checked1'                   => $res['new_deed_checked1'] ?? null,
            ':description'                         => $res['description'] ?? null,
            ':checked'                             => $res['checked'] ?? null,
            ':charge_no'                           => $res['charge_no'] ?? null,
            ':case_no'                             => $res['case_no'] ?? null,

            ':sd01a'                               => sanitizeDate($res['sd01a'] ?? null),
            ':sd01b'                               => sanitizeDate($res['sd01b'] ?? null),
            ':sd02a'                               => sanitizeDate($res['sd02a'] ?? null),
            ':sd02b'                               => sanitizeDate($res['sd02b'] ?? null),
            ':sd02c'                               => sanitizeDate($res['sd02c'] ?? null),
            ':sd02d'                               => sanitizeDate($res['sd02d'] ?? null),
            ':sd02e'                               => sanitizeDate($res['sd02e'] ?? null),
            ':sd02f'                               => sanitizeDate($res['sd02f'] ?? null),
            ':sd05'                                => sanitizeDate($res['sd05'] ?? null),
            ':sd06'                                => sanitizeDate($res['sd06'] ?? null),
            ':scan_date'                           => sanitizeDate($res['scan_date'] ?? null),
            ':sd06a'                               => sanitizeDate($res['sd06a'] ?? null),
            ':sd06b'                               => sanitizeDate($res['sd06b'] ?? null),
            ':sd07'                                => sanitizeDate($res['sd07'] ?? null),
            ':sd09'                                => sanitizeDate($res['sd09'] ?? null),
            ':sd09a'                               => sanitizeDate($res['sd09a'] ?? null),
            ':sd09a_com'                           => sanitizeDate($res['sd09a_com'] ?? null),
            ':final_notice'                        => sanitizeDate($res['final_notice'] ?? null),
            ':sd10b'                               => sanitizeDate($res['sd10b'] ?? null),
            ':sd10a'                               => sanitizeDate($res['sd10a'] ?? null),
            ':ins_req'                             => sanitizeDate($res['ins_req'] ?? null),
            ':ins_com'                             => sanitizeDate($res['ins_com'] ?? null),
            ':appeal_date'                         => sanitizeDate($res['appeal_date'] ?? null),
            ':appeal_set_date'                     => sanitizeDate($res['appeal_set_date'] ?? null),
            ':obj_date'                            => sanitizeDate($res['obj_date'] ?? null),
            ':obj_set_date'                        => sanitizeDate($res['obj_set_date'] ?? null),
            ':deed_req'                            => sanitizeDate($res['deed_req'] ?? null),
            ':deed_rep'                            => sanitizeDate($res['deed_rep'] ?? null),
            ':elec_com_req'                        => sanitizeDate($res['elec_com_req'] ?? null),
            ':balance'                             => sanitizeDate($res['balance'] ?? null),
            ':pay_date'                            => sanitizeDate($res['pay_date'] ?? null),
            ':debit_date'                          => sanitizeDate($res['debit_date'] ?? null),
            ':jou_date'                            => sanitizeDate($res['jou_date'] ?? null),
            ':do_date'                             => sanitizeDate($res['do_date'] ?? null),
            ':add_pen_date'                        => sanitizeDate($res['add_pen_date'] ?? null),

            ':taxpayer_name'                       => $res['taxpayer_name'] ?? null,
            ':taxpayer_add1'                       => $res['taxpayer_add1'] ?? null,
            ':taxpayer_add2'                       => $res['taxpayer_add2'] ?? null,
            ':taxpayer_add3'                       => $res['taxpayer_add3'] ?? null,
            ':taxpayer_tel'                        => $res['taxpayer_tel'] ?? null,
            ':taxpayer_nic'                        => $res['taxpayer_nic'] ?? null,
            ':taxpayer_email'                      => $res['taxpayer_email'] ?? null,
            ':previous_file_no'                    => $res['previous_file_no'] ?? null,

            ':deed_p1'                             => $res['deed_p1'] ?? null,
            ':deed_p2'                             => $res['deed_p2'] ?? null,
            ':deed_p3'                             => $res['deed_p3'] ?? null,
            ':deed_p4'                             => $res['deed_p4'] ?? null,
            ':deed_p5'                             => $res['deed_p5'] ?? null,
            ':deed_p6'                             => $res['deed_p6'] ?? null,
            ':deed_p7'                             => $res['deed_p7'] ?? null,
            ':deed_p8'                             => $res['deed_p8'] ?? null,
            ':sur_p1'                              => $res['sur_p1'] ?? null,
            ':sur_p2'                              => $res['sur_p2'] ?? null,
            ':build_p1'                            => $res['build_p1'] ?? null,
            ':build_p2'                            => $res['build_p2'] ?? null,
            ':pre_deed_p1'                         => $res['pre_deed_p1'] ?? null,
            ':pre_deed_p2'                         => $res['pre_deed_p2'] ?? null,
            ':pre_deed_p3'                         => $res['pre_deed_p3'] ?? null,
            ':pre_deed_p4'                         => $res['pre_deed_p4'] ?? null,
            ':pre_deed_p5'                         => $res['pre_deed_p5'] ?? null,
            ':pre_deed_p6'                         => $res['pre_deed_p6'] ?? null,
            ':pre_deed_p7'                         => $res['pre_deed_p7'] ?? null,
            ':pre_deed_p8'                         => $res['pre_deed_p8'] ?? null,

            ':others1'                             => $res['others1'] ?? null,
            ':others2'                             => $res['others2'] ?? null,
            ':others3'                             => $res['others3'] ?? null,
            ':others4'                             => $res['others4'] ?? null,
            ':others5'                             => $res['others5'] ?? null,
            ':others6'                             => $res['others6'] ?? null,
            ':others7'                             => $res['others7'] ?? null,
            ':others8'                             => $res['others8'] ?? null,
            ':road_map'                            => $res['road_map'] ?? null,
            ':land_details'                        => $res['land_details'] ?? null,

            ':taxpayer_loger'                      => $res['taxpayer_loger'] ?? null,
            ':taxpayer_date'                       => sanitizeDate($res['taxpayer_date'] ?? null),
            ':taxpayer_time'                       => sanitizeDate($res['taxpayer_time'] ?? null),
            ':taxpayer_rec_inf_read'               => $res['taxpayer_rec_inf_read'] ?? null,
            ':taxpayer_rec_inf_read_loger'         => $res['taxpayer_rec_inf_read_loger'] ?? null,
            ':taxpayer_rec_inf_read_date'          => sanitizeDate($res['taxpayer_rec_inf_read_date'] ?? null),
            ':taxpayer_rec_inf_read_time'          => sanitizeDate($res['taxpayer_rec_inf_read_time'] ?? null),
            ':copy_to_local'                       => $res['copy_to_local'] ?? null,
            ':file_opening_progress'               => $res['file_opening_progress'] ?? null,
            ':file_opening_progress_data_entry'    => $res['file_opening_progress_data_entry'] ?? null,
            ':file_opening_progress_data_checked'  => $res['file_opening_progress_data_checked'] ?? null,
            ':file_opening_progress_cancel'        => $res['file_opening_progress_cancel'] ?? null
        ];

        // --- 3. Record Exists ද යන්න පරීක්ෂාව ---
        $sqlCheck = "SELECT COUNT(*) FROM name WHERE FileNo = :fno";
        $stmtCheck = $pdo_department->prepare($sqlCheck);
        $stmtCheck->execute([':fno' => $file_no]);
        $exists = $stmtCheck->fetchColumn() > 0;

        if ($exists) {
            // UPDATE SQL Query
            $sqlEdit = "UPDATE name SET 
                ID = :id, FileNo_ID = :file_no_id, DistGroup = :dist_group, Year = :year, Serial = :serial, ShortName = :short_name,
                AppNIC = :app_nic, AppName = :app_name, AppAdd1 = :app_add1, AppAdd2 = :app_add2, AppAdd3 = :app_add3, AppTel = :app_tel, AppMob = :app_mob, AppEmail = :app_email,
                GtorNIC = :gtor_nic, GtorName = :gtor_name, GtorAdd1 = :gtor_add1, GtorAdd2 = :gtor_add2, GtorAdd3 = :gtor_add3, GtorTel = :gtor_tel, GtorMob = :gtor_mob, GtorEmail = :gtor_email,
                GteeNIC = :gtee_nic, GteeName = :gtee_name, GteeAdd1 = :gtee_add1, GteeAdd2 = :gtee_add2, GteeAdd3 = :gtee_add3, GteeTel = :gtee_tel, GteeMob = :gtee_mob, GteeEmail = :gtee_email,
                PreReg = :pre_reg, PreDeedNo1 = :pre_deed_no1, PreDeedDate1 = :pre_deed_date1, PreDeedNotary1 = :pre_deed_notary1, PreDeedNo2 = :pre_deed_no2, PreDeedDate2 = :pre_deed_date2, PreDeedNotary2 = :pre_deed_notary2, PreDeedNo3 = :pre_deed_no3, PreDeedDate3 = :pre_deed_date3, PreDeedNotary3 = :pre_deed_notary3,
                LandNo = :land_no, TitleCerNo = :title_cer_no, MapNo = :map_no, ZoneNo = :zone_no, LotNo = :lot_no, DeedNo = :deed_no, DeedDate = :deed_date, DeedNotary = :deed_notary, PC = :pc, Dist = :dist, Paththu = :paththu, DSDiv = :ds_div, LGC = :lgc, GSDiv = :gs_div, Village = :village, Latitude = :latitude, Longitude = :longitude,
                LandName1 = :land_name1, SurName1 = :sur_name1, SurDate1 = :sur_date1, SurPlanNo1 = :sur_plan_no1, LotNo1 = :lot_no1, LandSizeA1 = :land_size_a1, LandSizeR1 = :land_size_r1, LandSizeP1 = :land_size_p1, LandSizeH1 = :land_size_h1, LandSizeO1 = :land_size_o1, LandSizeU1 = :land_size_u1, LandDet1 = :land_det1, North1 = :north1, East1 = :east1, South1 = :south1, West1 = :west1, Zenith1 = :zenith1, Nadir1 = :nadir1, Building1 = :building1,
                LandName2 = :land_name2, SurName2 = :sur_name2, SurDate2 = :sur_date2, SurPlanNo2 = :sur_plan_no2, LotNo2 = :lot_no2, LandSizeA2 = :land_size_a2, LandSizeR2 = :land_size_r2, LandSizeP2 = :land_size_p2, LandSizeH2 = :land_size_h2, LandSizeO2 = :land_size_o2, LandSizeU2 = :land_size_u2, LandDet2 = :land_det2, North2 = :north2, East2 = :east2, South2 = :south2, West2 = :west2, Zenith2 = :zenith2, Nadir2 = :nadir2, Building2 = :building2,
                LandName3 = :land_name3, SurName3 = :sur_name3, SurDate3 = :sur_date3, SurPlanNo3 = :sur_plan_no3, LotNo3 = :lot_no3, LandSizeA3 = :land_size_a3, LandSizeR3 = :land_size_r3, LandSizeP3 = :land_size_p3, LandSizeH3 = :land_size_h3, LandSizeO3 = :land_size_o3, LandSizeU3 = :land_size_u3, LandDet3 = :land_det3, North3 = :north3, East3 = :east3, South3 = :south3, West3 = :west3, Zenith3 = :zenith3, Nadir3 = :nadir3, Building3 = :building3,
                DeedType = :deed_type, LandValue = :land_value, StampDuty = :stamp_duty, StampDutyLetter = :stamp_duty_letter, AmendStampDuty = :amend_stamp_duty, AmendStampDutyLetter = :amend_stamp_duty_letter,
                PayStampduty1 = :pay_stampduty1, PayDate1 = :pay_date1, PaySlipNo1 = :pay_slip_no1, Bank1 = :bank1, Branch1 = :branch1,
                PayStampduty2 = :pay_stampduty2, PayDate2 = :pay_date2, PaySlipNo2 = :pay_slip_no2, Bank2 = :bank2, Branch2 = :branch2,
                PayStampduty3 = :pay_stampduty3, PayDate3 = :pay_date3, PaySlipNo3 = :pay_slip_no3, Bank3 = :bank3, Branch3 = :branch3,
                LandReg = :land_reg, Source = :source, Postal = :postal, Mediam = :mediam, Active = :active, InactiveDate = :inactive_date, AppValue = :app_value, AppValueLetter = :app_value_letter, AppStampDuty = :app_stamp_duty, AppDate = :app_date, DraftValue = :draft_value, DraftValueLetter = :draft_value_letter, DraftSD = :draft_sd, OpenionValue = :openion_value, OpenionValueLetter = :openion_value_letter, AmendOpenionValue = :amend_openion_value, AmendOpenionValueLetter = :amend_openion_value_letter, NoticeDate = :notice_date, OpPayAmt = :op_pay_amt, OpPayDate = :op_pay_date, OpPayBank = :op_pay_bank,
                AddLoger = :add_loger, AddDate = :add_date, AddTime = :add_time, EditLoger = :edit_loger, EditDate = :edit_date, EditTime = :edit_time, CancelFileNo = :cancel_file_no, CancelDist = :cancel_dist, CancelYear = :cancel_year, CancelSerial = :cancel_serial, CancelAssessor = :cancel_assessor, CancelReason = :cancel_reason, CancelLoger = :cancel_loger, CancelDate = :cancel_date, CancelTime = :cancel_time, Checked1 = :checked1, Checked1Date = :checked1_date, Checked1Time = :checked1_time, Checked2 = :checked2, Checked2Date = :checked2_date, Checked2Time = :checked2_time, Assessor = :assessor, NewDeedLoger = :new_deed_loger, NewDeedLogerDate = :new_deed_loger_date, NewDeedLogerTime = :new_deed_loger_time, NewDeedChecked1 = :new_deed_checked1, Description = :description, Checked = :checked, ChargeNo = :charge_no, CaseNo = :case_no,
                SD01A = :sd01a, SD01B = :sd01b, SD02A = :sd02a, SD02B = :sd02b, SD02C = :sd02c, SD02D = :sd02d, SD02E = :sd02e, SD02F = :sd02f, SD05 = :sd05, SD06 = :sd06, ScanDate = :scan_date, SD06A = :sd06a, SD06B = :sd06b, SD07 = :sd07, SD09 = :sd09, SD09A = :sd09a, SD09ACom = :sd09a_com, FinalNotice = :final_notice, SD10B = :sd10b, SD10A = :sd10a, InsReq = :ins_req, InsCom = :ins_com, AppealDate = :appeal_date, AppealSetDate = :appeal_set_date, ObjDate = :obj_date, ObjSetDate = :obj_set_date, DeedReq = :deed_req, DeedRep = :deed_rep, ElecComReq = :elec_com_req, Balance = :balance, PayDate = :pay_date, DebitDate = :debit_date, JouDate = :jou_date, DODate = :do_date, AddPenDate = :add_pen_date,
                TaxpayerName = :taxpayer_name, TaxpayerAdd1 = :taxpayer_add1, TaxpayerAdd2 = :taxpayer_add2, TaxpayerAdd3 = :taxpayer_add3, TaxpayerTel = :taxpayer_tel, TaxpayerNIC = :taxpayer_nic, TaxpayerEmail = :taxpayer_email, PreviousFileNo = :previous_file_no,
                DeedP1 = :deed_p1, DeedP2 = :deed_p2, DeedP3 = :deed_p3, DeedP4 = :deed_p4, DeedP5 = :deed_p5, DeedP6 = :deed_p6, DeedP7 = :deed_p7, DeedP8 = :deed_p8, SurP1 = :sur_p1, SurP2 = :sur_p2, BuildP1 = :build_p1, BuildP2 = :build_p2, PreDeedP1 = :pre_deed_p1, PreDeedP2 = :pre_deed_p2, PreDeedP3 = :pre_deed_p3, PreDeedP4 = :pre_deed_p4, PreDeedP5 = :pre_deed_p5, PreDeedP6 = :pre_deed_p6, PreDeedP7 = :pre_deed_p7, PreDeedP8 = :pre_deed_p8,
                Others1 = :others1, Others2 = :others2, Others3 = :others3, Others4 = :others4, Others5 = :others5, Others6 = :others6, Others7 = :others7, Others8 = :others8, RoadMap = :road_map, LandDetails = :land_details,
                TaxpayerLoger = :taxpayer_loger, TaxpayerDate = :taxpayer_date, TaxpayerTime = :taxpayer_time, TaxpayerRecInfRead = :taxpayer_rec_inf_read, TaxpayerRecInfReadLoger = :taxpayer_rec_inf_read_loger, TaxpayerRecInfReadDate = :taxpayer_rec_inf_read_date, TaxpayerRecInfReadTime = :taxpayer_rec_inf_read_time, CopyToLocal = :copy_to_local, FileOpeningProgress = :file_opening_progress, FileOpeningProgressDataEntry = :file_opening_progress_data_entry, FileOpeningProgressDataChecked = :file_opening_progress_data_checked, FileOpeningProgressCancel = :file_opening_progress_cancel
                WHERE FileNo = :file_no";
            
            $stmtLandReg = $pdo_department->prepare($sqlEdit);
        } else {
            // INSERT SQL Query
            $sqlInsert = "INSERT INTO name (
                ID, FileNo_ID, FileNo, DistGroup, Year, Serial, ShortName,
                AppNIC, AppName, AppAdd1, AppAdd2, AppAdd3, AppTel, AppMob, AppEmail,
                GtorNIC, GtorName, GtorAdd1, GtorAdd2, GtorAdd3, GtorTel, GtorMob, GtorEmail,
                GteeNIC, GteeName, GteeAdd1, GteeAdd2, GteeAdd3, GteeTel, GteeMob, GteeEmail,
                PreReg, PreDeedNo1, PreDeedDate1, PreDeedNotary1, PreDeedNo2, PreDeedDate2, PreDeedNotary2, PreDeedNo3, PreDeedDate3, PreDeedNotary3,
                LandNo, TitleCerNo, MapNo, ZoneNo, LotNo, DeedNo, DeedDate, DeedNotary, PC, Dist, Paththu, DSDiv, LGC, GSDiv, Village, Latitude, Longitude,
                LandName1, SurName1, SurDate1, SurPlanNo1, LotNo1, LandSizeA1, LandSizeR1, LandSizeP1, LandSizeH1, LandSizeO1, LandSizeU1, LandDet1, North1, East1, South1, West1, Zenith1, Nadir1, Building1,
                LandName2, SurName2, SurDate2, SurPlanNo2, LotNo2, LandSizeA2, LandSizeR2, LandSizeP2, LandSizeH2, LandSizeO2, LandSizeU2, LandDet2, North2, East2, South2, West2, Zenith2, Nadir2, Building2,
                LandName3, SurName3, SurDate3, SurPlanNo3, LotNo3, LandSizeA3, LandSizeR3, LandSizeP3, LandSizeH3, LandSizeO3, LandSizeU3, LandDet3, North3, East3, South3, West3, Zenith3, Nadir3, Building3,
                DeedType, LandValue, StampDuty, StampDutyLetter, AmendStampDuty, AmendStampDutyLetter,
                PayStampduty1, PayDate1, PaySlipNo1, Bank1, Branch1,
                PayStampduty2, PayDate2, PaySlipNo2, Bank2, Branch2,
                PayStampduty3, PayDate3, PaySlipNo3, Bank3, Branch3,
                LandReg, Source, Postal, Mediam, Active, InactiveDate, AppValue, AppValueLetter, AppStampDuty, AppDate, DraftValue, DraftValueLetter, DraftSD, OpenionValue, OpenionValueLetter, AmendOpenionValue, AmendOpenionValueLetter, NoticeDate, OpPayAmt, OpPayDate, OpPayBank,
                AddLoger, AddDate, AddTime, EditLoger, EditDate, EditTime, CancelFileNo, CancelDist, CancelYear, CancelSerial, CancelAssessor, CancelReason, CancelLoger, CancelDate, CancelTime, Checked1, Checked1Date, Checked1Time, Checked2, Checked2Date, Checked2Time, Assessor, NewDeedLoger, NewDeedLogerDate, NewDeedLogerTime, NewDeedChecked1, Description, Checked, ChargeNo, CaseNo,
                SD01A, SD01B, SD02A, SD02B, SD02C, SD02D, SD02E, SD02F, SD05, SD06, ScanDate, SD06A, SD06B, SD07, SD09, SD09A, SD09ACom, FinalNotice, SD10B, SD10A, InsReq, InsCom, AppealDate, AppealSetDate, ObjDate, ObjSetDate, DeedReq, DeedRep, ElecComReq, Balance, PayDate, DebitDate, JouDate, DODate, AddPenDate,
                TaxpayerName, TaxpayerAdd1, TaxpayerAdd2, TaxpayerAdd3, TaxpayerTel, TaxpayerNIC, TaxpayerEmail, PreviousFileNo,
                DeedP1, DeedP2, DeedP3, DeedP4, DeedP5, DeedP6, DeedP7, DeedP8, SurP1, SurP2, BuildP1, BuildP2, PreDeedP1, PreDeedP2, PreDeedP3, PreDeedP4, PreDeedP5, PreDeedP6, PreDeedP7, PreDeedP8,
                Others1, Others2, Others3, Others4, Others5, Others6, Others7, Others8, RoadMap, LandDetails,
                TaxpayerLoger, TaxpayerDate, TaxpayerTime, TaxpayerRecInfRead, TaxpayerRecInfReadLoger, TaxpayerRecInfReadDate, TaxpayerRecInfReadTime, CopyToLocal, FileOpeningProgress, FileOpeningProgressDataEntry, FileOpeningProgressDataChecked, FileOpeningProgressCancel
            ) VALUES (
                :id, :file_no_id, :file_no, :dist_group, :year, :serial, :short_name,
                :app_nic, :app_name, :app_add1, :app_add2, :app_add3, :app_tel, :app_mob, :app_email,
                :gtor_nic, :gtor_name, :gtor_add1, :gtor_add2, :gtor_add3, :gtor_tel, :gtor_mob, :gtor_email,
                :gtee_nic, :gtee_name, :gtee_add1, :gtee_add2, :gtee_add3, :gtee_tel, :gtee_mob, :gtee_email,
                :pre_reg, :pre_deed_no1, :pre_deed_date1, :pre_deed_notary1, :pre_deed_no2, :pre_deed_date2, :pre_deed_notary2, :pre_deed_no3, :pre_deed_date3, :pre_deed_notary3,
                :land_no, :title_cer_no, :map_no, :zone_no, :lot_no, :deed_no, :deed_date, :deed_notary, :pc, :dist, :paththu, :ds_div, :lgc, :gs_div, :village, :latitude, :longitude,
                :land_name1, :sur_name1, :sur_date1, :sur_plan_no1, :lot_no1, :land_size_a1, :land_size_r1, :land_size_p1, :land_size_h1, :land_size_o1, :land_size_u1, :land_det1, :north1, :east1, :south1, :west1, :zenith1, :nadir1, :building1,
                :land_name2, :sur_name2, :sur_date2, :sur_plan_no2, :lot_no2, :land_size_a2, :land_size_r2, :land_size_p2, :land_size_h2, :land_size_o2, :land_size_u2, :land_det2, :north2, :east2, :south2, :west2, :zenith2, :nadir2, :building2,
                :land_name3, :sur_name3, :sur_date3, :sur_plan_no3, :lot_no3, :land_size_a3, :land_size_r3, :land_size_p3, :land_size_h3, :land_size_o3, :land_size_u3, :land_det3, :north3, :east3, :south3, :west3, :zenith3, :nadir3, :building3,
                :deed_type, :land_value, :stamp_duty, :stamp_duty_letter, :amend_stamp_duty, :amend_stamp_duty_letter,
                :pay_stampduty1, :pay_date1, :pay_slip_no1, :bank1, :branch1,
                :pay_stampduty2, :pay_date2, :pay_slip_no2, :bank2, :branch2,
                :pay_stampduty3, :pay_date3, :pay_slip_no3, :bank3, :branch3,
                :land_reg, :source, :postal, :mediam, :active, :inactive_date, :app_value, :app_value_letter, :app_stamp_duty, :app_date, :draft_value, :draft_value_letter, :draft_sd, :openion_value, :openion_value_letter, :amend_openion_value, :amend_openion_value_letter, :notice_date, :op_pay_amt, :op_pay_date, :op_pay_bank,
                :add_loger, :add_date, :add_time, :edit_loger, :edit_date, :edit_time, :cancel_file_no, :cancel_dist, :cancel_year, :cancel_serial, :cancel_assessor, :cancel_reason, :cancel_loger, :cancel_date, :cancel_time, :checked1, :checked1_date, :checked1_time, :checked2, :checked2_date, :checked2_time, :assessor, :new_deed_loger, :new_deed_loger_date, :new_deed_loger_time, :new_deed_checked1, :description, :checked, :charge_no, :case_no,
                :sd01a, :sd01b, :sd02a, :sd02b, :sd02c, :sd02d, :sd02e, :sd02f, :sd05, :sd06, :scan_date, :sd06a, :sd06b, :sd07, :sd09, :sd09a, :sd09a_com, :final_notice, :sd10b, :sd10a, :ins_req, :ins_com, :appeal_date, :appeal_set_date, :obj_date, :obj_set_date, :deed_req, :deed_rep, :elec_com_req, :balance, :pay_date, :debit_date, :jou_date, :do_date, :add_pen_date,
                :taxpayer_name, :taxpayer_add1, :taxpayer_add2, :taxpayer_add3, :taxpayer_tel, :taxpayer_nic, :taxpayer_email, :previous_file_no,
                :deed_p1, :deed_p2, :deed_p3, :deed_p4, :deed_p5, :deed_p6, :deed_p7, :deed_p8, :sur_p1, :sur_p2, :build_p1, :build_p2, :pre_deed_p1, :pre_deed_p2, :pre_deed_p3, :pre_deed_p4, :pre_deed_p5, :pre_deed_p6, :pre_deed_p7, :pre_deed_p8,
                :others1, :others2, :others3, :others4, :others5, :others6, :others7, :others8, :road_map, :land_details,
                :taxpayer_loger, :taxpayer_date, :taxpayer_time, :taxpayer_rec_inf_read, :taxpayer_rec_inf_read_loger, :taxpayer_rec_inf_read_date, :taxpayer_rec_inf_read_time, :copy_to_local, :file_opening_progress, :file_opening_progress_data_entry, :file_opening_progress_data_checked, :file_opening_progress_cancel
            )";

            $stmtLandReg = $pdo_department->prepare($sqlInsert);
        }

        // --- 4. Database Execution & Log Files Update ---
        if ($stmtLandReg->execute($params)) {
            echo "Data processed successfully for FileNo: {$file_no} (ID: {$fetched_id})<br>";
            file_put_contents($file_path, $fetched_id);
            file_put_contents($file_path_copy, $copydate);
            $new_logs_processed = true;
        }
    }
}
curl_close($ch);

if (!$new_logs_processed) {
    date_default_timezone_set("Asia/Colombo");
    echo "No new logs processed.<br>" . date("Y-m-d @ H:i:s");
}

    date_default_timezone_set("Asia/Colombo");
	$add_date = date("Y-m-d");
	$add_time = date("H:i:s");
	
// --- 5. තප්පර 10න් Auto Refresh වීම ---
// --- 5. වේලාව අනුව Refresh වන කාල සීමාව තීරණය කිරීම ---
if ($add_time >= "08:45:00" && $add_time <= "16:10:00") {
    echo '<meta http-equiv="refresh" content="120">'; } 
else {	
    echo '<meta http-equiv="refresh" content="120">'; }	


ob_end_flush();
?>