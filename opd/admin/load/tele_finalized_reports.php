<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

ob_start();
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    ob_clean();
    echo json_encode(["data" => []]);
    exit;
}

include("../../../db_conn.php");
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$from = $_POST['from'] ?? '';
$to   = $_POST['to'] ?? '';

if ($from && $to) {
    $sql = "SELECT 
                id,
                reg_id,
                p_name,
                p_gender,
                p_age,
                modality,
                test,
                status,
                reg_date,
                study_iuid,
                upload_report
            FROM patient_reg
            WHERE centre_id = ?
              AND STR_TO_DATE(reg_date, '%Y%m%d') BETWEEN ? AND ? 
              AND patient_reg.upload_report='1' AND patient_reg.status='1'
            ORDER BY reg_date DESC";

    $stmt = $telerad->prepare($sql);
    if (!$stmt) {
        echo json_encode(["data"=>[], "error"=>$telerad->error]);
        exit;
    }

    $stmt->bind_param("iss", $clinicId, $from, $to);

} else {

    $sql = "SELECT 
                id,
                reg_id,
                p_name,
                p_gender,
                p_age,
                modality,
                test,
                status,
                reg_date,
                study_iuid,
                upload_report
            FROM patient_reg
            WHERE centre_id = ? AND
            patient_reg.upload_report='1' AND patient_reg.status='1'
            ORDER BY reg_date DESC";

    $stmt = $telerad->prepare($sql);
    if (!$stmt) {
        echo json_encode(["data"=>[], "error"=>$telerad->error]);
        exit;
    }

    $stmt->bind_param("i", $clinicId);
}

$stmt->execute();
$res = $stmt->get_result();
$data = [];

while ($row = $res->fetch_assoc()) {

    $dt = DateTime::createFromFormat('Ymd', $row['reg_date']);
    $regDate = $dt ? $dt->format('d-m-Y') : '';

    $studyUID = $row['study_iuid'];
    $dicomZipUrl = "https://pacs.jupitermri.in/dcm4chee-arc/aets/DCM4CHEE/rs/studies/{$studyUID}?accept=application/zip;transfer-syntax=*&dicomdir=true";
    $weasisUrl   = "weasis://\$dicom:rs --url 'https://pacs.jupitermri.in/dcm4chee-arc/aets/DCM4CHEE/rs' -r 'studyUID={$studyUID}'";
    $reportPdf   = ($row['upload_report'] == 1) ? "report_pdf?id={$row['id']}" : null;
    $reportWord  = ($row['upload_report'] == 1) ? "report_word?id={$row['id']}" : null;
    
    $action = '<div class="btn-group">
        <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
            <i class="fa fa-cog"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end">';


        $action .= '<a class="dropdown-item" href="tele_patient_view?id='.$row['id'].'">
                        <i class="fa fa-eye"></i> View
                    </a>';

        $action .= '<a class="dropdown-item" href="tele_assign_radiologist?id='.$row['id'].'">
                        <i class="fa fa-user-doctor"></i> Assign Doctor
                    </a>';
                    

        $action .= '<a class="dropdown-item" href="tele_radiology_reporting?id='.$row['id'].'">
                        <i class="fa fa-upload"></i> Reporting
                    </a>';

    // PACS / Weasis / Reports
    $action .= '<div class="dropdown-divider"></div>
                <a class="dropdown-item" href="'.$dicomZipUrl.'" target="_blank">
                    <i class="fa fa-file-zipper text-warning"></i> Download DICOM (ZIP)
                </a>
                <a class="dropdown-item" href="'.$weasisUrl.'">
                    <i class="fa fa-brain text-primary"></i> Open in Weasis
                </a>';


        $action .= '<div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="'.$reportPdf.'" target="_blank">
                        <i class="fa fa-file-pdf text-danger"></i> View Report (PDF)
                    </a>';
    
        $action .= '<a class="dropdown-item" href="'.$reportWord.'" target="_blank">
                        <i class="fa fa-file-word text-primary"></i> Download Report (Word)
                    </a>';

    $action .= '</div></div>';
    
     $statusText = ($row['status'] == 1)
        ? '<span class="badge bg-success status-toggle"
            style="cursor:pointer"
            data-id="'.$row['id'].'"
            data-status="1">Active</span>'
        : '<span class="badge bg-danger">Deactive</span>';
        
        
    $data[] = [
        "reg_id"   => $row['reg_id'],
        "reg_date" => $regDate,
        "p_name"   => $row['p_name'],
        "p_gender" => $row['p_gender'],
        "p_age"    => $row['p_age'],
        "modality" => $row['modality'],
        "test"     => $row['test'],
          "status"   => $statusText,
        "action"   => $action
    ];
}

echo json_encode(["data" => $data]);
exit;
