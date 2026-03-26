<?php
include('../../db_conn.php');

date_default_timezone_set("Asia/Kolkata");
ini_set('display_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");

$dateTime  = date("Y-m-d H:i:s");
$source_id = 24;
$status    = 3;

function clean($value)
{
    if (is_array($value)) {
        return implode(", ", array_map(function ($v) {
            return trim((string)$v);
        }, $value));
    }
    return trim((string)$value);
}

function getDummyEmail($phone = '', $name = '')
{
    $base = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($name));
    $ph   = preg_replace('/[^0-9]/', '', $phone);

    if ($base === '') {
        $base = 'lead';
    }
    if ($ph === '') {
        $ph = time();
    }

    return $base . $ph . "@dummy.local";
}

function getSourceSettings($cmrleads, $source_id)
{
    $settings = [
        'clinic_id' => 0,
        'auto_assing_to' => ''
    ];

    $stmt = $cmrleads->prepare("
        SELECT clinic_id, auto_assing_to
        FROM crm_source_master
        WHERE id = ?
        LIMIT 1
    ");

    if ($stmt) {
        $stmt->bind_param("i", $source_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $row = $result->fetch_assoc()) {
            $settings['clinic_id'] = (int)($row['clinic_id'] ?? 0);
            $settings['auto_assing_to'] = trim((string)($row['auto_assing_to'] ?? ''));
        }

        $stmt->close();
    }

    return $settings;
}

function getAutoAssignedUserId($autoAssign)
{
    $user_id = 142;

    if ($autoAssign !== '') {
        $users = array_filter(array_map('trim', explode(',', $autoAssign)));
        $users = array_values(array_filter($users, function ($u) {
            return ctype_digit($u);
        }));

        if (!empty($users)) {
            $user_id = (int)$users[array_rand($users)];
        }
    }

    return $user_id;
}

$method      = $_SERVER['REQUEST_METHOD'] ?? '';
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$rawInput    = file_get_contents("php://input");

/* =====================================
   CREATE / FIX LOG TABLE
===================================== */
$cmrleads->query("
    CREATE TABLE IF NOT EXISTS api_request_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        source VARCHAR(100) NOT NULL,
        method VARCHAR(20) NULL,
        content_type VARCHAR(255) NULL,
        request_data LONGTEXT NULL,
        created_at DATETIME NOT NULL
    )
");

$checkCols = [];
$res = $cmrleads->query("SHOW COLUMNS FROM api_request_logs");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $checkCols[] = $row['Field'];
    }
}

if (!in_array('method', $checkCols, true)) {
    $cmrleads->query("ALTER TABLE api_request_logs ADD COLUMN method VARCHAR(20) NULL AFTER source");
}
if (!in_array('content_type', $checkCols, true)) {
    $cmrleads->query("ALTER TABLE api_request_logs ADD COLUMN content_type VARCHAR(255) NULL AFTER method");
}
if (!in_array('request_data', $checkCols, true)) {
    $cmrleads->query("ALTER TABLE api_request_logs ADD COLUMN request_data LONGTEXT NULL AFTER content_type");
}
if (!in_array('created_at', $checkCols, true)) {
    $cmrleads->query("ALTER TABLE api_request_logs ADD COLUMN created_at DATETIME NOT NULL");
}

/* =====================================
   LOG REQUEST
===================================== */
$logStmt = $cmrleads->prepare("
    INSERT INTO api_request_logs (source, method, content_type, request_data, created_at)
    VALUES (?, ?, ?, ?, ?)
");

if ($logStmt) {
    $logSource = 'Sulekha';
    $logStmt->bind_param("sssss", $logSource, $method, $contentType, $rawInput, $dateTime);
    $logStmt->execute();
    $logStmt->close();
}

/* =====================================
   ACCEPT INPUT
===================================== */
$data = [];

if (stripos($contentType, 'application/json') !== false) {
    $json = json_decode($rawInput, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
        $data = $json;
    }
}

if (empty($data)) {
    if (
        stripos($contentType, 'application/x-www-form-urlencoded') !== false ||
        stripos($contentType, 'multipart/form-data') !== false
    ) {
        $data = $_POST;
    }
}

if (empty($data) && !empty($rawInput)) {
    $json = json_decode($rawInput, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
        $data = $json;
    }
}

if (empty($data) && !empty($_REQUEST)) {
    $data = $_REQUEST;
}

/* =====================================
   TEST MODE
===================================== */
if (isset($_GET['test']) && $_GET['test'] == '1') {
    echo json_encode([
        "status" => true,
        "message" => "API working",
        "method" => $method,
        "content_type" => $contentType,
        "raw_input" => $rawInput,
        "post_data" => $_POST,
        "request_data" => $_REQUEST,
        "decoded_data" => $data
    ], JSON_PRETTY_PRINT);
    exit;
}

/* =====================================
   NO INPUT
===================================== */
if (empty($data)) {
    http_response_code(400);
    echo json_encode([
        "status" => false,
        "message" => "No input received",
        "method" => $method,
        "content_type" => $contentType,
        "raw_input" => $rawInput,
        "post_data" => $_POST,
        "request_data" => $_REQUEST
    ], JSON_PRETTY_PRINT);
    exit;
}

/* =====================================
   MAP FIELDS
===================================== */
$full_name   = clean($data['full_name'] ?? $data['name'] ?? $data['username'] ?? '');
$phone       = clean($data['phone'] ?? $data['mobile'] ?? $data['user_mobile'] ?? '');
$email       = clean($data['email'] ?? $data['user_email'] ?? '');
$city        = clean($data['city'] ?? $data['user_city'] ?? '');
$localities  = clean($data['localities'] ?? $data['locality'] ?? $data['user_localities'] ?? '');
$comments    = clean($data['comments'] ?? $data['message'] ?? $data['user_comments'] ?? '');
$keywords    = clean($data['keywords'] ?? $data['category'] ?? $data['subcategory'] ?? $data['need'] ?? '');
$lead_id_raw = clean($data['lead_id'] ?? $data['id'] ?? $data['enquiry_id'] ?? '');

if ($phone === '') {
    http_response_code(422);
    echo json_encode([
        "status" => false,
        "message" => "Phone is required",
        "received_data" => $data
    ], JSON_PRETTY_PRINT);
    exit;
}

if ($email === '') {
    $email = getDummyEmail($phone, $full_name);
}

if ($lead_id_raw !== '') {
    $message_id = 'SULEKHA_' . $lead_id_raw;
} else {
    $message_id = 'SULEKHA_' . md5($full_name . '|' . $phone . '|' . $email . '|' . $city . '|' . json_encode($data));
}

/* =====================================
   SOURCE SETTINGS
===================================== */
$sourceSettings = getSourceSettings($cmrleads, $source_id);
$clinic_id      = (int)$sourceSettings['clinic_id'];
$user_id        = getAutoAssignedUserId($sourceSettings['auto_assing_to']);

$leadPayload = [
    "full_name"  => $full_name,
    "phone"      => $phone,
    "email"      => $email,
    "city"       => $city,
    "localities" => $localities,
    "comments"   => $comments,
    "keywords"   => $keywords,
    "raw_data"   => $data
];

$lead_data   = json_encode($leadPayload, JSON_UNESCAPED_UNICODE);
$received_at = $dateTime;
$lead_id     = 0;
$is_new_lead = false;

/* =====================================
   CHECK EXISTING LEAD
===================================== */
$checkStmt = $cmrleads->prepare("
    SELECT id
    FROM crm_leads
    WHERE message_id = ?
    LIMIT 1
");

if ($checkStmt) {
    $checkStmt->bind_param("s", $message_id);
    $checkStmt->execute();
    $checkRes = $checkStmt->get_result();

    if ($checkRes && $row = $checkRes->fetch_assoc()) {
        $lead_id = (int)$row['id'];
    }

    $checkStmt->close();
}

/* =====================================
   INSERT OR UPDATE LEAD
===================================== */
if ($lead_id === 0) {
    $stmt = $cmrleads->prepare("
        INSERT INTO crm_leads
        (source_id, user_id, message_id, full_name, email, phone, city, lead_data, received_at, imported_at, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        http_response_code(500);
        echo json_encode([
            "status" => false,
            "message" => "Prepare failed",
            "db_error" => $cmrleads->error
        ], JSON_PRETTY_PRINT);
        exit;
    }

    $stmt->bind_param(
        "iissssssssi",
        $source_id,
        $user_id,
        $message_id,
        $full_name,
        $email,
        $phone,
        $city,
        $lead_data,
        $received_at,
        $dateTime,
        $status
    );

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode([
            "status" => false,
            "message" => "Insert failed",
            "db_error" => $stmt->error
        ], JSON_PRETTY_PRINT);
        $stmt->close();
        exit;
    }

    $lead_id = (int)$stmt->insert_id;
    $is_new_lead = true;
    $stmt->close();

} else {
    $updateStmt = $cmrleads->prepare("
        UPDATE crm_leads SET
            user_id = ?,
            full_name = ?,
            email = ?,
            phone = ?,
            city = ?,
            lead_data = ?,
            received_at = ?,
            imported_at = ?,
            status = ?,
            source_id = ?
        WHERE id = ?
    ");

    if ($updateStmt) {
        $updateStmt->bind_param(
            "isssssssiii",
            $user_id,
            $full_name,
            $email,
            $phone,
            $city,
            $lead_data,
            $received_at,
            $dateTime,
            $status,
            $source_id,
            $lead_id
        );
        $updateStmt->execute();
        $updateStmt->close();
    }
}

/* =====================================
   INSERT / UPDATE crm_schedule_activities
===================================== */
$activity_id = 0;
$added_by    = $user_id;

$actCheck = $cmrleads->prepare("
    SELECT id
    FROM crm_schedule_activities
    WHERE lead_id = ? AND source_id = ?
    LIMIT 1
");

if ($actCheck) {
    $actCheck->bind_param("ii", $lead_id, $source_id);
    $actCheck->execute();
    $actRes = $actCheck->get_result();

    if ($actRes && $actRow = $actRes->fetch_assoc()) {
        $activity_id = (int)$actRow['id'];
    }

    $actCheck->close();
}

if ($activity_id === 0) {
    $actStmt = $cmrleads->prepare("
        INSERT INTO crm_schedule_activities
        (assigned_to, lead_id, added_by, added_at, clinic_id, source_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    if ($actStmt) {
        $actStmt->bind_param(
            "iiisii",
            $user_id,
            $lead_id,
            $added_by,
            $dateTime,
            $clinic_id,
            $source_id
        );
        $actStmt->execute();
        $actStmt->close();
    }
} else {
    $actUpdate = $cmrleads->prepare("
        UPDATE crm_schedule_activities SET
            assigned_to = ?,
            added_by = ?,
            added_at = ?,
            clinic_id = ?,
            source_id = ?
        WHERE id = ?
    ");

    if ($actUpdate) {
        $actUpdate->bind_param(
            "iisiii",
            $user_id,
            $added_by,
            $dateTime,
            $clinic_id,
            $source_id,
            $activity_id
        );
        $actUpdate->execute();
        $actUpdate->close();
    }
}

/* =====================================
   RESPONSE
===================================== */
echo json_encode([
    "status" => true,
    "message" => $is_new_lead ? "Lead inserted successfully" : "Lead updated successfully",
    "lead_id" => $lead_id,
    "message_id" => $message_id,
    "assigned_user_id" => $user_id,
    "clinic_id" => $clinic_id
], JSON_PRETTY_PRINT);