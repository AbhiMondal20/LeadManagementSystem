<?php
include('../../db_conn.php');

date_default_timezone_set("Asia/Kolkata");
ini_set('display_errors', 1);
error_reporting(E_ALL);

$dateTime = date("Y-m-d H:i:s");

/* ==============================
   FACEBOOK CONFIG
================================ */
$page_token = "EAAKqQDZArvbEBPLZCjyXCZBD0tYYOIZAiSueWb2m16rkZBkJwX6ZAbudjWccr3HH6U4IuSLUanNV3IYuU513QhVkxgVn9od9ZBzzMUWhEu3eCZAtoSEAa1reyL6jVpvhKdMhWCtXLZA23L9aZAe2Anp4AZAZCGrzPaFNg9IWhpO3qCduosDKJdxZCx0wUS1ClFZC34EMecEEZAO9pnhweNiVYcpgD2y";
$form_id    = "1636803323817892";

/* ==============================
   GET LAST FETCH TIME
================================ */
$since = time() - 86400;
$res = $cmrleads->query("SELECT last_fetched FROM fb_lead_sync WHERE id = 1");
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    if (!empty($row['last_fetched'])) {
        $tmpSince = strtotime($row['last_fetched']);
        if ($tmpSince !== false) {
            $since = $tmpSince;
        }
    }
}

/* ==============================
   INITIAL API URL
================================ */
$leadgen_url = "https://graph.facebook.com/v19.0/$form_id/leads"
    . "?fields=id,created_time,field_data"
    . "&since=$since"
    . "&limit=100"
    . "&access_token=$page_token";

/* ==============================
   CURL INIT
================================ */
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30
]);

$totalInserted = 0;
$totalUpdated  = 0;

/* ==============================
   FETCH WITH PAGINATION
================================ */
do {
    curl_setopt($ch, CURLOPT_URL, $leadgen_url);
    $response = curl_exec($ch);

    if (!$response) {
        die("Curl error: " . curl_error($ch));
    }

    $apiData = json_decode($response, true);

    if (empty($apiData['data'])) {
        break;
    }

    foreach ($apiData['data'] as $lead) {

        if (empty($lead['field_data'])) {
            continue;
        }

        /* ==============================
           MAP FIELD DATA
        =============================== */
        $fields = [];
        foreach ($lead['field_data'] as $f) {
            $fields[$f['name']] = $f['values'][0] ?? '';
        }

        $message_id = $lead['id'] ?? '';
        if ($message_id === '') {
            continue;
        }

        $created_at = !empty($lead['created_time'])
            ? date("Y-m-d H:i:s", strtotime($lead['created_time']))
            : $dateTime;

        $full_name = $fields['full_name'] ?? '';
        $email     = $fields['email'] ?? '';
        $phone     = $fields['phone_number'] ?? '';
        $city      = $fields['city'] ?? '';
        $lead_data = json_encode($fields, JSON_UNESCAPED_UNICODE);

        $status    = 3;
        $user_ids  = "141,140";
        $user_id   = 0;

        if (!empty($user_ids)) {
            $users = array_filter(array_map('trim', explode(',', $user_ids)));
            if (!empty($users)) {
                $user_id = (int)$users[array_rand($users)];
            }
        }

        $source_id = 21;
        $clinic_id = 2;
        $added_by  = $user_id;
        $lead_id   = 0;

        /* ==============================
           CHECK EXISTING LEAD
        =============================== */
        $checkStmt = $cmrleads->prepare("SELECT id FROM crm_leads WHERE message_id = ? LIMIT 1");
        if ($checkStmt) {
            $checkStmt->bind_param("s", $message_id);
            $checkStmt->execute();
            $checkRes = $checkStmt->get_result();
            if ($checkRes && $row = $checkRes->fetch_assoc()) {
                $lead_id = (int)$row['id'];
            }
            $checkStmt->close();
        }

        /* ==============================
           INSERT NEW LEAD
        =============================== */
        if ($lead_id === 0) {
            $stmt = $cmrleads->prepare("
                INSERT INTO crm_leads
                (source_id, user_id, message_id, full_name, email, phone, city, lead_data, received_at, imported_at, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if ($stmt) {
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
                    $created_at,
                    $dateTime,
                    $status
                );

                if ($stmt->execute()) {
                    $lead_id = (int)$stmt->insert_id;
                    if ($lead_id > 0) {
                        $totalInserted++;
                    }
                }

                $stmt->close();
            }
        } else {
            /* ==============================
               UPDATE EXISTING LEAD
            =============================== */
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
                    $created_at,
                    $dateTime,
                    $status,
                    $source_id,
                    $lead_id
                );
                if ($updateStmt->execute()) {
                    $totalUpdated++;
                }
                $updateStmt->close();
            }
        }

        /* ==============================
           INSERT / UPDATE ACTIVITY
        =============================== */
        if ($lead_id > 0) {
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
        }
    }

    /* ==============================
       PAGINATION
    =============================== */
    $leadgen_url = $apiData['paging']['next'] ?? null;

} while ($leadgen_url);

curl_close($ch);

/* ==============================
   UPDATE LAST FETCH TIME
================================ */
$cmrleads->query("
    UPDATE fb_lead_sync
    SET last_fetched = NOW()
    WHERE id = 1
");

/* ==============================
   OUTPUT
================================ */
echo "Cron completed. Inserted leads: " . $totalInserted . ", Updated leads: " . $totalUpdated;