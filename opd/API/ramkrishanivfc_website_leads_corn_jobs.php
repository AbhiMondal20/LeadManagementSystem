<?php
include('../../db_conn.php');

date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json');

/* FORCE COMMIT */
$cmrleads->autocommit(true);

/* HIT LOG */
file_put_contents(__DIR__ . '/hit.txt', date('Y-m-d H:i:s') . " HIT\n", FILE_APPEND);

/* WHICH DB */
$dbRow = $cmrleads->query("SELECT DATABASE()")->fetch_row();
$db = $dbRow[0] ?? 'unknown';
file_put_contents(__DIR__ . '/db_used.txt', "DB=" . $db . PHP_EOL, FILE_APPEND);

/* SECURITY */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => false,
        'message' => 'Only POST allowed'
    ]);
    exit;
}

if (($_POST['token'] ?? '') !== 'CRM2026') {
    http_response_code(403);
    echo json_encode([
        'status' => false,
        'message' => 'Invalid token'
    ]);
    exit;
}

/* HELPERS */
function clean($value): string
{
    return trim((string)$value);
}

function getSourceSettings(mysqli $cmrleads, int $source_id): array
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

function getAutoAssignedUserId(string $autoAssign): int
{
    $user_id = 0;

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

/* DATA */
$phone       = clean($_POST['mobile'] ?? $_POST['phone'] ?? '');
$email       = clean($_POST['email'] ?? '');
$address     = clean($_POST['address'] ?? '');
$visitdate   = clean($_POST['visitdate'] ?? '');
$subject     = clean($_POST['subject'] ?? '');
$message     = clean($_POST['message'] ?? '');
$name        = clean($_POST['name'] ?? 'Website Lead');
$docname     = clean($_POST['docname'] ?? '');
$page_url    = clean($_POST['page_url'] ?? '');
$status      = 3;
$source_id   = 5;
$received_at = date('Y-m-d H:i:s');
$imported_at = $received_at;

if ($phone === '') {
    http_response_code(422);
    echo json_encode([
        'status' => false,
        'message' => 'Mobile number is required'
    ]);
    exit;
}

/* SOURCE SETTINGS */
$sourceSettings = getSourceSettings($cmrleads, $source_id);
$clinic_id      = (int)$sourceSettings['clinic_id'];
$user_id        = getAutoAssignedUserId($sourceSettings['auto_assing_to']);

/* UNIQUE MESSAGE ID */
$message_id = 'WEB_' . md5(
    $phone . '|' .
    $name . '|' .
    $email . '|' .
    $page_url . '|' .
    date('Y-m-d H')
);

/* LEAD DATA JSON */
$leadPayload = [
    'docname'   => $docname,
    'name'      => $name,
    'email'     => $email,
    'address'   => $address,
    'visitdate' => $visitdate,
    'subject'   => $subject,
    'message'   => $message,
    'page_url'  => $page_url,
    'source'    => 'website_form'
];

$lead_data = json_encode($leadPayload, JSON_UNESCAPED_UNICODE);

$lead_id = 0;
$is_new_lead = false;

/* CHECK EXISTING LEAD */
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

/* INSERT OR UPDATE LEAD */
if ($lead_id === 0) {
    $stmt = $cmrleads->prepare("
        INSERT INTO crm_leads
        (source_id, user_id, message_id, full_name, email, phone, city, lead_data, received_at, imported_at, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt) {
        file_put_contents(__DIR__ . '/prepare_error.txt', $cmrleads->error . PHP_EOL, FILE_APPEND);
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
        $address,
        $lead_data,
        $received_at,
        $imported_at,
        $status
    );

    if (!$stmt->execute()) {
        file_put_contents(__DIR__ . '/sql_error.txt', $stmt->error . PHP_EOL, FILE_APPEND);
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
            $name,
            $email,
            $phone,
            $address,
            $lead_data,
            $received_at,
            $imported_at,
            $status,
            $source_id,
            $lead_id
        );

        if (!$updateStmt->execute()) {
            file_put_contents(__DIR__ . '/sql_error.txt', $updateStmt->error . PHP_EOL, FILE_APPEND);
        }

        $updateStmt->close();
    }
}

/* INSERT / UPDATE crm_schedule_activities */
$activity_id = 0;
$added_by    = $user_id;

if ($lead_id > 0) {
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
                $imported_at,
                $clinic_id,
                $source_id
            );

            if (!$actStmt->execute()) {
                file_put_contents(__DIR__ . '/activity_error.txt', $actStmt->error . PHP_EOL, FILE_APPEND);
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
                $added_by,
                $imported_at,
                $clinic_id,
                $source_id,
                $activity_id
            );

            if (!$actUpdate->execute()) {
                file_put_contents(__DIR__ . '/activity_error.txt', $actUpdate->error . PHP_EOL, FILE_APPEND);
            }

            $actUpdate->close();
        }
    }
}

/* RESPONSE */
echo json_encode([
    'status' => true,
    'message' => $is_new_lead ? 'Lead inserted successfully' : 'Lead updated successfully',
    'lead_id' => $lead_id,
    'assigned_user_id' => $user_id,
    'clinic_id' => $clinic_id,
    'message_id' => $message_id
]);
exit;
?>