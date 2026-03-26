<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json");

require_once "../../db_conn.php";

/* =========================
   READ AUTH HEADER SAFELY
========================= */
$headers = function_exists('getallheaders')
    ? getallheaders()
    : apache_request_headers();

$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

if (!preg_match('/Bearer\s+(\S+)/', $authHeader, $m)) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "API key missing"
    ]);
    exit;
}

$api_key = trim($m[1]);

/* =========================
   VALIDATE API KEY
========================= */
$stmt = $telerad->prepare("
    SELECT clinic_id, status, link_with
    FROM telerad_api_configuration
    WHERE api_key = ?
");
$stmt->bind_param("s", $api_key);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "message" => "Invalid API key"
    ]);
    exit;
}

$api = $res->fetch_assoc();
$stmt->close();

if ((int)$api['status'] !== 1) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "API inactive"
    ]);
    exit;
}


$centre_id = (int)$api['clinic_id'];
$link_with = (int)$api['link_with'];

/* =========================
   READ JSON INPUT
========================= */
$rawInput = file_get_contents("php://input");
$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON payload"
    ]);
    exit;
}

if (empty($data['InstitutionName'])) {
    echo json_encode([
        "success" => false,
        "message" => "Missing Centre Name"
    ]);
    exit;
}

$centre_name = trim($data['InstitutionName']);
/* DOB → AGE */
function dobToAge($dob)
{
    if (empty($dob)) return null;
    $dobObj = DateTime::createFromFormat('Ymd', $dob) ?: new DateTime($dob);
    return (new DateTime())->diff($dobObj)->y;
}

/* DUPLICATE CHECK */
$chk = $telerad->prepare("
    SELECT id FROM patient_reg
    WHERE study_iuid=? AND centre_id=?
");
$chk->bind_param("si", $study_iuid, $centre_id);
$chk->execute();
$chk->store_result();

if ($chk->num_rows > 0) {
    echo json_encode(["success"=>false,"message"=>"Study already exists"]);
    exit;
}
$chk->close();

/* DATA */
$age       = dobToAge($data['DOB'] ?? '');
$reg_date  = $data['StudyDate'] ?? null;
$img_size  = $data['TotalStudySize'] ?? null;
$img_count = $data['TotalImageCount'] ?? null;
$StudyInstanceUID  = $data['StudyInstanceUID'] ?? null;


/* INSERT */
$stmt = $telerad->prepare("
INSERT INTO patient_reg
(reg_id, p_name, p_gender, p_age, test, modality, study_iuid, StudyInstanceUID, reg_date, user_id, centre_id, centre_name, img_size, img_count)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");

$stmt->bind_param(
    "sssisssssiisii",
    $data['PatientId'],
    $data['PatientName'],
    $data['Sex'],
    $age,
    $data['Examination'],
    $data['Modality'],
    $study_iuid,
    $StudyInstanceUID,
    $reg_date,
    $link_with,
    $centre_id,
    $centre_name,
    $img_size,
    $img_count
);


if ($stmt->execute()) {

    $log = $telerad->prepare("
        INSERT INTO report_activity_log
        (patient_id, study_iuid, action_key, action_label, action_by, action_by_role, clinic_id)
        VALUES (?, ?, 'STUDY_INSERT', 'Study received from modality', ?, 'centre', ?)
    ");
    $log->bind_param(
        "ssii",
        $data['PatientId'],
        $study_iuid,
        $link_with,
        $centre_id
    );
    $log->execute();
    $log->close();

    echo json_encode(["success"=>true,"message"=>"Patient inserted"]);
} else {
    echo json_encode(["success"=>false,"message"=>$stmt->error]);
}

$stmt->close();
$telerad->close();