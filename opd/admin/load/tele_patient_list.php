<?php
session_start();
header("Content-Type: application/json");

/* ---------- LOGIN CHECK ---------- */
if (empty($_SESSION['login'])) {
    echo json_encode(["data" => []]);
    exit;
}

/* ---------- SESSION ---------- */
$role     = $_SESSION['role'] ?? '';
$clinicId = (int)($_SESSION['clinicId'] ?? 0);
$userId   = (int)($_SESSION['user_id'] ?? 0);
$doctorId = $userId;

/* ---------- DB ---------- */
include("../../../db_conn.php");
require_once __DIR__ . "/jwt_helper.php";

if (!$telerad || !$conn) {
    echo json_encode(["data" => []]);
    exit;
}

/* ---------- FILTER INPUT ---------- */
$from   = $_POST['from'] ?? null;
$to     = $_POST['to'] ?? null;
$centre = $_POST['centre'] ?? '';

$where  = [];
$params = [];
$types  = "";

/* ---------- CENTRE FILTER ---------- */
if (!empty($centre)) {
    $where[]  = "centre_name = ?";
    $params[] = $centre;
    $types   .= "s";
}

/* ---------- ROLE FILTER ---------- */
if ($role === 'doctor') {
    $where[]  = "doc_id = ?";
    $params[] = $doctorId;
    $types   .= "i";
}
elseif ($role === 'centre') {
    $where[]  = "centre_id = ? AND user_id = ?";
    $params[] = $clinicId;
    $params[] = $userId;
    $types   .= "ii";
}
elseif ($role === 'admin') {
    $where[]  = "centre_id = ?";
    $params[] = $clinicId;
    $types   .= "i";
}

/* ---------- DATE FILTER ---------- */
if (!empty($from) && !empty($to)) {
    $from = date('Ymd', strtotime($from));
    $to   = date('Ymd', strtotime($to));

    $where[]  = "reg_date BETWEEN ? AND ?";
    $params[] = $from;
    $params[] = $to;
    $types   .= "ss";
}

/* ---------- WHERE SQL ---------- */
$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

/* ---------- MAIN QUERY ---------- */
$sql = "
SELECT 
    id,
    reg_id,
    p_name,
    p_age,
    p_gender,
    modality,
    test,
    reg_date,
    doc_id,
    centre_name,
    upload_report,
    study_upload_status,
    history,
    StudyInstanceUID,
    study_iuid,
    img_count
FROM patient_reg
$whereSql
ORDER BY id DESC
";

$stmt = $telerad->prepare($sql);

if ($types) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

/* ---------- COLLECT DATA ---------- */
$rows   = [];
$docIds = [];

while ($r = $result->fetch_assoc()) {
    $rows[] = $r;
    if (!empty($r['doc_id'])) {
        $docIds[] = (int)$r['doc_id'];
    }
}

/* ---------- DOCTOR NAMES ---------- */
$doctors = [];

if (!empty($docIds)) {

    $docIds = array_unique($docIds);
    $placeholders = implode(',', array_fill(0, count($docIds), '?'));
    $typeStr = str_repeat('i', count($docIds));

    $sqlDoc = "SELECT doc_id, docName FROM docmaster WHERE doc_id IN ($placeholders)";
    $st = $conn->prepare($sqlDoc);
    $st->bind_param($typeStr, ...$docIds);
    $st->execute();

    $r = $st->get_result();
    while ($d = $r->fetch_assoc()) {
        $doctors[$d['doc_id']] = $d['docName'];
    }
}

/* ---------- RESPONSE FORMAT ---------- */
$data = [];

foreach ($rows as $row) {

    /* ---------- DATE FORMAT ---------- */
    $regDate = '';
    if (!empty($row['reg_date'])) {
        $dt = DateTime::createFromFormat('Ymd', $row['reg_date']);
        $regDate = $dt ? strtoupper($dt->format('d-M-Y')) : '';
    }

    $doctorName = $doctors[$row['doc_id']] ?? '—';
    $uploading  = ((int)$row['study_upload_status'] === 0);
    $upload_report = (int)$row['upload_report'];
    $hasHistory = !empty(trim($row['history'] ?? ''));

    /* ---------- JWT ---------- */
    $jwt = JwtHelper::generate([
        "user_id"   => $userId,
        "reg_id"    => $row['reg_id'],
        "study_uid" => $row['study_iuid'],
        "role"      => $role
    ], 20);

    /* ---------- STATUS BADGE ---------- */
    if ($upload_report === 1) {
        $statusBadge = '<span class="badge bg-primary">Report Reported</span>';
    }
    elseif ($uploading) {
        $statusBadge = '<span class="badge bg-warning text-dark">
            <i class="fa fa-spinner fa-spin"></i> Uploading
        </span>';
    }
    else {
        $statusBadge = '<span class="badge bg-success">Active</span>';
    }

    /* ---------- ACTION BUTTONS ---------- */
    $action = '<div class="d-flex gap-1 justify-content-center action-icons">';

    if ($role === 'centre' || $role === 'admin') {

        $action .= '
        <a target="_blank" href="tele_patient_edit?id='.$row['id'].'" class="icon-btn icon-primary" title="Edit Patinet">
            <i class="fa-solid fa-pen-to-square"></i>
        </a>

        <a href="tele_assign_to_doctor?id='.$row['id'].'" class="icon-btn" title="Assing to Doctor">
            <i class="fa fa-user-doctor"></i>
        </a>';
    }
    
    if ($role === 'admin' || $role === 'doctor') {
        $action .= '
        <a target="_blank" href="tele_radiology_reporting2?id='.$row['id'].'&centre_name='.$row['centre_name'].'" class="icon-btn icon-primary" title="Upload Report">
            <i class="fa fa-file-medical"></i>
        </a>';
    }
    
    /* ---------- PDF & WORD ---------- */
    if (!$uploading && $upload_report === 1) {
        $action .= '
        <a target="_blank" href="teleReportPDF4?p_id='.$row['id'].'" class="icon-btn icon-danger" title="Download PDF">
            <i class="fa fa-file-pdf"></i>
        </a>

        <a target="_blank" href="teleReportWord?p_id='.$row['id'].'" class="icon-btn icon-primary" title="Download Word">
            <i class="fa fa-file-word"></i>
        </a>';
    }

    /* ---------- VIEWERS ---------- */
    if (!$uploading) {
        $weasisUrl =
        'weasis://?%24dicom%3Ars+--url+%22https%3A%2F%2Fimage.imapdr.com%2Faccess%22'.
        '%20-r%20%22studyUID%3D'.$row['StudyInstanceUID'].'%22'.
        '%20--header%20%22Authorization%3A%20Bearer%20'.$jwt.'%22';

        $viewerUrl =
        'https://viewer.imapdr.com/viewer?StudyInstanceUIDs='
        .$row['StudyInstanceUID'].'&token='.urlencode($jwt);

        $quillr = 'tele_reporting_quillr?id='.$row['id']
           .'&centre_name='.urlencode($row['centre_name'])
           .'&studyUID='.$row['StudyInstanceUID'];


        $action .= '
        <a href="'.$weasisUrl.'" class="icon-btn icon-primary" target="_blank" title="Open in Weasis">
            <i class="fa fa-laptop-medical"></i>
        </a>

        <a target="_blank" href="'.$viewerUrl.'" class="icon-btn icon-primary" title="Open Web Viewer">
            <i class="fa fa-display"></i>
        </a>
        
        <a target="_blank" href="'.$quillr.'" class="icon-btn icon-primary" title="Open AI Report">
            <i class="fa-solid fa-robot"></i>
        </a>
        
        ';

        /* ---------- DICOM ZIP ---------- */
        if ($role === 'admin') {

           $safeName = preg_replace('/[^a-zA-Z0-9_-]/','_', $row['p_name']);
           $action .= '
                <a href="https://image.imapdr.com/studies/'.trim($row['study_iuid']).'/archive?token='
                .urlencode($jwt).'&filename='.urlencode($safeName).'_DICOM.zip"
                class="icon-btn icon-primary" title="Download ZIP"
                target="_blank">
                <i class="fa fa-file-zipper"></i>
                </a>';
        }
    }
    /* ---------- HISTORY ---------- */
    $historyValue = htmlspecialchars(strip_tags($row['history'] ?? ''));
    $historyBtn = $hasHistory
        ? '<button class="btn btn-sm btn-success edit-history" data-id="'.$row['id'].'">
            <i class="fa fa-eye"></i> View
        </button>'
        : '<button class="btn btn-sm btn-info edit-history" data-id="'.$row['id'].'">
            <i class="fa fa-plus"></i> Add
        </button>';

    /* ---------- FINAL DATA ---------- */
    $data[] = [

        "reg_id" =>
            "<strong style='font-size:12px;'>{$row['reg_id']}</strong><br>
             <span style='font-size:11px;'>{$regDate}</span>",

        "patient_info" =>
            "<strong style='font-size:12px;'>{$row['p_name']}</strong><br>
             <span style='font-size:11px;'>Gender: {$row['p_gender']} | Age: {$row['p_age']}</span><br>
             <span style='font-size:11px;'>Centre: {$row['centre_name']}</span>",

        "modality" =>
            "Modality: {$row['modality']}<br>
             Test: {$row['test']}<br>
             <span class='badge bg-success' style='margin-top:5px;'>
                Images: {$row['img_count']}
             </span>",

        "doctor"  => "<span style='font-size:12px;'>{$doctorName}</span>",

        "history" =>
            "<div style='font-size:15px; margin-bottom:4px; text-align:center;'>"
            .nl2br($historyValue).
            "</div>
            <div style='text-align:center;'>$historyBtn</div>",

        "status"  => $statusBadge,
        "action"  => $action
    ];
}

/* ---------- OUTPUT ---------- */
echo json_encode(["data" => $data]);
exit;
?>

<script>
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.dicom-download');
    if (!btn) return;

    e.preventDefault();

    const url = btn.href;
    const name = btn.dataset.name.replace(/[^a-z0-9]/gi, '_') + '_DICOM.zip';

    fetch(url)
        .then(res => res.blob())
        .then(blob => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = name;
            document.body.appendChild(a);
            a.click();
            a.remove();
        });
});
</script>
