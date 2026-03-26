<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header("Content-Type: application/json");

include('../../../db_conn.php');

$data = [];

        
$sql = "SELECT `id`, `reg_id`, `p_name`, `p_gender`, `p_age`, `test`, `modality`, `study_iuid`, `study_upload_status`, `u_history`, `history`, `status`, `reg_date`, `p_history`, `p_ref_doc`, `cancel_p`, `reg_can_id`, `doc_id`, `assign_status`, `assign_time`, `centre_id`, `centre_name`, `upload_report`, `date`, `modified_by`, `modified_date`, `img_size`, `img_count` FROM `patient_reg`";

$res = $telerad->query($sql);
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $data
]);
