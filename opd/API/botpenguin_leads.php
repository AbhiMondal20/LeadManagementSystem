<?php
include('../../db_conn.php');

date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json');

$cmrleads->autocommit(true);

/* ==============================
   CONFIG
============================== */
$validBearerToken = 'wrwqfpp5UPoCcHYIbT9sKOmKkuyNEyFkieIhDbFxTH98pSOBoXfnhNtppZXuAAt0SKlw8KAms8LNw3dvrX0E1c09QFb1js6J6GPw5p7DFiVuj5iu562Ic4VrSjufCJtSz2s2Mih3FNjHP1d1Xmo9VctH83hbI7jeD0q3ZnxTsRXD9mhJkIvG2txrFTHvRxr0m0O5tldWjtdeC69bDp4zglr5YeSpEco58Z3iP_608c1575ab42d857b3512d7b_c';
$validPostToken   = 'CRM2026';
$source_id        = 25;
$status           = 3;
$now              = date('Y-m-d H:i:s');

/* ==============================
   LOGS
============================== */
file_put_contents(__DIR__ . '/botpenguin_hit.txt', $now . " HIT\n", FILE_APPEND);

$dbRow = $cmrleads->query("SELECT DATABASE()")->fetch_row();
$db = $dbRow[0] ?? 'unknown';
file_put_contents(__DIR__ . '/botpenguin_db_used.txt', "DB=" . $db . PHP_EOL, FILE_APPEND);

/* ==============================
   HELPERS
============================== */
function clean($value): string
{
    if (is_array($value)) {
        return trim(json_encode($value, JSON_UNESCAPED_UNICODE));
    }
    return trim((string)$value);
}

function getRequestHeadersSafe(): array
{
    $headers = [];

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            return $headers;
        }
    }

    foreach ($_SERVER as $key => $value) {
        if (strpos($key, 'HTTP_') === 0) {
            $header = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
            $headers[$header] = $value;
        }
    }

    return $headers;
}

function getBearerTokenFromHeaders(): string
{
    $headers = getRequestHeadersSafe();

    $authHeader = '';
    if (!empty($headers['Authorization'])) {
        $authHeader = trim($headers['Authorization']);
    } elseif (!empty($headers['authorization'])) {
        $authHeader = trim($headers['authorization']);
    } elseif (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = trim($_SERVER['HTTP_AUTHORIZATION']);
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }

    if (preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
        return trim($matches[1]);
    }

    return '';
}

function getSourceSettings(mysqli $cmrleads, int $source_id): array
{
    $settings = [
        'clinic_id' => 2,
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

function getAutoAssignedUserId(string $autoAssign): int
{
    $user_id = 142;

    if ($autoAssign !== '') {
        $users = array_filter(array_map('trim', explode(',', $autoAssign)), function ($u) {
            return ctype_digit($u);
        });

        $users = array_values($users);

        if (!empty($users)) {
            $user_id = (int)$users[array_rand($users)];
        }
    }

    return $user_id;
}

function getInputData(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $rawInput = file_get_contents("php://input");

    if (stripos($contentType, 'application/json') !== false && !empty($rawInput)) {
        $json = json_decode($rawInput, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            return $json;
        }
    }

    if (!empty($_POST)) {
        return $_POST;
    }

    if (!empty($rawInput)) {
        parse_str($rawInput, $parsed);
        if (is_array($parsed) && !empty($parsed)) {
            return $parsed;
        }
    }

    return [];
}

/* ==============================
   SECURITY
============================== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => false,
        'message' => 'Only POST allowed'
    ]);
    exit;
}

$bearerToken = getBearerTokenFromHeaders();
if ($bearerToken !== $validBearerToken) {
    http_response_code(403);
    echo json_encode([
        'status' => false,
        'message' => 'Unauthorized (Invalid Bearer Token)'
    ]);
    exit;
}

/* ==============================
   INPUT
============================== */
$data = getInputData();
$postToken = clean($data['token'] ?? '');

if ($postToken !== $validPostToken) {
    http_response_code(403);
    echo json_encode([
        'status' => false,
        'message' => 'Invalid token'
    ]);
    exit;
}

$name      = clean($data['name'] ?? $data['full_name'] ?? 'BotPenguin Lead');
$phone     = clean($data['phone'] ?? $data['mobile'] ?? '');
$email     = clean($data['email'] ?? '');
$city      = clean($data['city'] ?? '');
$message   = clean($data['message'] ?? $data['comments'] ?? '');
$channel   = clean($data['channel'] ?? 'botpenguin');
$page_url  = clean($data['page_url'] ?? '');
$sourceTxt = clean($data['source'] ?? 'botpenguin');

if ($phone === '') {
    http_response_code(422);
    echo json_encode([
        'status' => false,
        'message' => 'Phone is required'
    ]);
    exit;
}

/* ==============================
   SOURCE SETTINGS
============================== */
$sourceSettings = getSourceSettings($cmrleads, $source_id);
$clinic_id      = (int)$sourceSettings['clinic_id'];
$user_id        = getAutoAssignedUserId($sourceSettings['auto_assing_to']);

/* ==============================
   MESSAGE ID
============================== */
$message_id = 'BOTPENGUIN_' . md5(
    $phone . '|' .
    $name . '|' .
    $email . '|' .
    $channel . '|' .
    date('Y-m-d H')
);

/* ==============================
   LEAD DATA
============================== */
$leadPayload = [
    'name'     => $name,
    'phone'    => $phone,
    'email'    => $email,
    'city'     => $city,
    'message'  => $message,
    'channel'  => $channel,
    'page_url' => $page_url,
    'source'   => $sourceTxt,
    'raw_post' => $data
];

$lead_data = json_encode($leadPayload, JSON_UNESCAPED_UNICODE);

$lead_id = 0;
$is_new  = false;

/* ==============================
   CHECK EXISTING LEAD
============================== */
$checkStmt = $cmrleads->prepare("
    SELECT id
    FROM crm_leads
    WHERE message_id = ?
    LIMIT 1
");

if ($checkStmt) {
    $checkStmt->bind_param("s", $message_id);
    $checkStmt->execute();
    $res = $checkStmt->get_result();

    if ($res && $row = $res->fetch_assoc()) {
        $lead_id = (int)$row['id'];
    }

    $checkStmt->close();
}

/* ==============================
   INSERT / UPDATE LEAD
============================== */
if ($lead_id === 0) {
    $stmt = $cmrleads->prepare("
        INSERT INTO crm_leads
        (source_id, user_id, message_id, full_name, email, phone, city, lead_data, received_at, imported_at, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        file_put_contents(__DIR__ . '/botpenguin_prepare_error.txt', $cmrleads->error . PHP_EOL, FILE_APPEND);
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Prepare failed',
            'error' => $cmrleads->error
        ]);
        exit;
    }

    $stmt->bind_param(
        "iissssssssi",
        $source_id,
        $user_id,
        $message_id,
        $name,
        $email,
        $phone,
        $city,
        $lead_data,
        $now,
        $now,
        $status
    );

    if (!$stmt->execute()) {
        file_put_contents(__DIR__ . '/botpenguin_sql_error.txt', $stmt->error . PHP_EOL, FILE_APPEND);
        http_response_code(500);
        echo json_encode([
            'status' => false,
            'message' => 'Insert failed',
            'error' => $stmt->error
        ]);
        $stmt->close();
        exit;
    }

    $lead_id = (int)$stmt->insert_id;
    $is_new = true;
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
            imported_at = ?,
            status = ?
        WHERE id = ?
    ");

    if ($updateStmt) {
        $updateStmt->bind_param(
            "issssssii",
            $user_id,
            $name,
            $email,
            $phone,
            $city,
            $lead_data,
            $now,
            $status,
            $lead_id
        );

        if (!$updateStmt->execute()) {
            file_put_contents(__DIR__ . '/botpenguin_sql_error.txt', $updateStmt->error . PHP_EOL, FILE_APPEND);
        }

        $updateStmt->close();
    }
}

/* ==============================
   INSERT / UPDATE ACTIVITY
============================== */
$activity_id = 0;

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

if ($lead_id > 0) {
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
                $user_id,
                $now,
                $clinic_id,
                $source_id
            );

            if (!$actStmt->execute()) {
                file_put_contents(__DIR__ . '/botpenguin_activity_error.txt', $actStmt->error . PHP_EOL, FILE_APPEND);
            }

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
                $user_id,
                $now,
                $clinic_id,
                $source_id,
                $activity_id
            );

            if (!$actUpdate->execute()) {
                file_put_contents(__DIR__ . '/botpenguin_activity_error.txt', $actUpdate->error . PHP_EOL, FILE_APPEND);
            }

            $actUpdate->close();
        }
    }
}

/* ==============================
   RESPONSE
============================== */
echo json_encode([
    'status' => true,
    'message' => $is_new ? 'Lead inserted successfully' : 'Lead updated successfully',
    'lead_id' => $lead_id,
    'assigned_user_id' => $user_id,
    'clinic_id' => $clinic_id,
    'message_id' => $message_id
]);
exit;