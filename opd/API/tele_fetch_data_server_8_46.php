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

if (empty($rawInput)) {
    echo json_encode([
        "success" => false,
        "message" => "Empty request body"
    ]);
    exit;
}

$data = json_decode($rawInput, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON payload",
        "error" => json_last_error_msg(),
        "raw" => $rawInput
    ]);
    exit;
}

/* =========================
   REQUIRED FIELDS
========================= */
if (
    empty($data['ID']) ||
    empty($data['StudyInstanceUID'])
) {
    echo json_encode([
        "success" => false,
        "message" => "Missing required fields"
    ]);
    exit;
}

$study_iuid       = trim($data['ID']);
$StudyInstanceUID = trim($data['StudyInstanceUID']);

/* =========================
   CHECK PATIENT RECORD
========================= */
$chk = $telerad->prepare("
    SELECT id
    FROM patient_reg
    WHERE StudyInstanceUID = ?
");

$chk->bind_param("s", $StudyInstanceUID);
$chk->execute();
$chk->store_result();

if ($chk->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "No record found"
    ]);
    $chk->close();
    exit;
}
$chk->close();

/* =========================
   UPDATE STUDY STATUS
========================= */
$upload_status = 1;

$stmt = $telerad->prepare("
    UPDATE patient_reg
    SET
        study_upload_status = ?,
        study_iuid = ?
    WHERE StudyInstanceUID = ?
");

$stmt->bind_param(
    "iss",
    $upload_status,
    $study_iuid,
    $StudyInstanceUID
);

if (!$stmt->execute()) {
    echo json_encode([
        "success" => false,
        "message" => $stmt->error
    ]);
    $stmt->close();
    exit;
}

if ($stmt->affected_rows == 0) {
    echo json_encode([
        "success" => false,
        "message" => "No rows updated. Please check matching criteria."
    ]);
    $stmt->close();
    exit;
}

$stmt->close();

/* =========================
   ACTIVITY LOG
========================= */
if ($link_with > 0) {
    $log = $telerad->prepare("
        INSERT INTO report_activity_log
        (
            study_iuid,
            action_key,
            action_label,
            action_by,
            action_by_role,
            clinic_id
        )
        VALUES (?, 'UPLOAD_COMPLETE', 'Images uploaded', ?, 'server', ?)
    ");
    $log->bind_param("sii", $study_iuid, $link_with, $centre_id);
    $log->execute();
    $log->close();
}

/* =========================
   SUCCESS
========================= */
echo json_encode([
    "success" => true,
    "message" => "Study upload status updated successfully"
]);

$telerad->close();
?>
