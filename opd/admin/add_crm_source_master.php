<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

include('header.php');
checkPageAccess($conn, 'crm_source_master', 'add');

$clinicId = (int)($_SESSION['clinicId'] ?? 0);
$id       = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* ================= DEFAULT DATA ================= */
$data = [
    "source_name"     => "",
    "platform"        => "",
    "form_id"         => "",
    "api_key"         => "",
    "endpoint_url"    => "",
    "auto_assing_to"  => "",
    "status"          => 1
];

/* ================= EDIT MODE ================= */
if ($id > 0) {
    checkPageAccess($conn, 'crm_source_master', 'edit');
    $stmt = $cmrleads->prepare("SELECT * FROM crm_source_master WHERE id = ? AND clinic_id = ?");
    $stmt->bind_param("ii", $id, $clinicId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $data = $result->fetch_assoc();
    }
    $stmt->close();
}

/* ================= SAVE FORM ================= */
if (isset($_POST['save'])) {

    $source_name   = trim($_POST['source_name'] ?? '');
    $platform      = strtolower(trim($_POST['platform'] ?? ''));
    $form_id       = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['form_id'] ?? '');
    $api_key       = trim($_POST['api_key'] ?? '');
    $status        = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $now           = date("Y-m-d H:i:s");
    $postedUsers   = isset($_POST['user_ids']) && is_array($_POST['user_ids']) ? $_POST['user_ids'] : [];
    $cleanUsers    = [];

    foreach ($postedUsers as $uid) {
        $uid = trim($uid);
        if ($uid !== '' && ctype_digit($uid)) {
            $cleanUsers[] = $uid;
        }
    }

    $cleanUsers     = array_values(array_unique($cleanUsers));
    $auto_assing_to = implode(',', $cleanUsers);
    $endpoint_url   = '';

    if ($platform === 'facebook' && $form_id !== '') {
        $endpoint_url = "https://rhythm.abhitechbot.in/opd/API/ramkrishanivfc_{$form_id}_facebook_webhook.php";
    }

    if ($source_name === '' || $platform === '') {
        echo "<script>
            Swal.fire('Error','Source Name and Platform are required','error');
        </script>";
    } else {

        /* INSERT / UPDATE */
        if ($id === 0) {
            $stmt = $cmrleads->prepare("
                INSERT INTO crm_source_master
                (clinic_id, auto_assing_to, source_name, platform, form_id, api_key, endpoint_url, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "issssssis",
                $clinicId,
                $auto_assing_to,
                $source_name,
                $platform,
                $form_id,
                $api_key,
                $endpoint_url,
                $status,
                $now
            );
        } else {
            $stmt = $cmrleads->prepare("
                UPDATE crm_source_master SET
                    source_name = ?,
                    platform = ?,
                    form_id = ?,
                    api_key = ?,
                    endpoint_url = ?,
                    status = ?,
                    updated_at = ?,
                    auto_assing_to = ?
                WHERE id = ? AND clinic_id = ?
            ");
            $stmt->bind_param(
                "sssssissii",
                $source_name,
                $platform,
                $form_id,
                $api_key,
                $endpoint_url,
                $status,
                $now,
                $auto_assing_to,
                $id,
                $clinicId
            );
        }

        if ($stmt->execute()) {

            $source_id = ($id === 0) ? $stmt->insert_id : $id;
            $stmt->close();

            /* ========== AUTO CREATE FACEBOOK WEBHOOK FILE ========== */
            if ($platform === 'facebook' && $form_id !== '' && $api_key !== '') {

                $apiDir = $_SERVER['DOCUMENT_ROOT'] . "/opd/API";
                if (!is_dir($apiDir)) {
                    mkdir($apiDir, 0755, true);
                }

                $filePath = $apiDir . "/ramkrishanivfc_{$form_id}_facebook_webhook.php";

                $escapedApiKey   = addslashes($api_key);
                $escapedFormId   = addslashes($form_id);
                $escapedUserIds  = addslashes($auto_assing_to);
                $escapedSourceId = (int)$source_id;
                $escapedClinicId = (int)$clinicId;

$webhookCode = <<<PHP
<?php
include('../../db_conn.php');

date_default_timezone_set("Asia/Kolkata");
ini_set('display_errors', 1);
error_reporting(E_ALL);

\$dateTime = date("Y-m-d H:i:s");

/* ==============================
   FACEBOOK CONFIG
================================ */
\$page_token = "{$escapedApiKey}";
\$form_id    = "{$escapedFormId}";

/* ==============================
   GET LAST FETCH TIME
================================ */
\$since = time() - 86400;
\$res = \$cmrleads->query("SELECT last_fetched FROM fb_lead_sync WHERE id = 1");
if (\$res && \$res->num_rows > 0) {
    \$row = \$res->fetch_assoc();
    if (!empty(\$row['last_fetched'])) {
        \$tmpSince = strtotime(\$row['last_fetched']);
        if (\$tmpSince !== false) {
            \$since = \$tmpSince;
        }
    }
}

/* ==============================
   INITIAL API URL
================================ */
\$leadgen_url = "https://graph.facebook.com/v19.0/\$form_id/leads"
    . "?fields=id,created_time,field_data"
    . "&since=\$since"
    . "&limit=100"
    . "&access_token=\$page_token";

/* ==============================
   CURL INIT
================================ */
\$ch = curl_init();
curl_setopt_array(\$ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 30
]);

\$totalInserted = 0;
\$totalUpdated  = 0;

/* ==============================
   FETCH WITH PAGINATION
================================ */
do {
    curl_setopt(\$ch, CURLOPT_URL, \$leadgen_url);
    \$response = curl_exec(\$ch);

    if (!\$response) {
        die("Curl error: " . curl_error(\$ch));
    }

    \$apiData = json_decode(\$response, true);

    if (empty(\$apiData['data'])) {
        break;
    }

    foreach (\$apiData['data'] as \$lead) {

        if (empty(\$lead['field_data'])) {
            continue;
        }

        /* ==============================
           MAP FIELD DATA
        =============================== */
        \$fields = [];
        foreach (\$lead['field_data'] as \$f) {
            \$fields[\$f['name']] = \$f['values'][0] ?? '';
        }

        \$message_id = \$lead['id'] ?? '';
        if (\$message_id === '') {
            continue;
        }

        \$created_at = !empty(\$lead['created_time'])
            ? date("Y-m-d H:i:s", strtotime(\$lead['created_time']))
            : \$dateTime;

        \$full_name = \$fields['full_name'] ?? '';
        \$email     = \$fields['email'] ?? '';
        \$phone     = \$fields['phone_number'] ?? '';
        \$city      = \$fields['city'] ?? '';
        \$lead_data = json_encode(\$fields, JSON_UNESCAPED_UNICODE);

        \$status    = 3;
        \$user_ids  = "{$escapedUserIds}";
        \$user_id   = 0;

        if (!empty(\$user_ids)) {
            \$users = array_filter(array_map('trim', explode(',', \$user_ids)));
            if (!empty(\$users)) {
                \$user_id = (int)\$users[array_rand(\$users)];
            }
        }

        \$source_id = {$escapedSourceId};
        \$clinic_id = {$escapedClinicId};
        \$added_by  = \$user_id;
        \$lead_id   = 0;

        /* ==============================
           CHECK EXISTING LEAD
        =============================== */
        \$checkStmt = \$cmrleads->prepare("SELECT id FROM crm_leads WHERE message_id = ? LIMIT 1");
        if (\$checkStmt) {
            \$checkStmt->bind_param("s", \$message_id);
            \$checkStmt->execute();
            \$checkRes = \$checkStmt->get_result();
            if (\$checkRes && \$row = \$checkRes->fetch_assoc()) {
                \$lead_id = (int)\$row['id'];
            }
            \$checkStmt->close();
        }

        /* ==============================
           INSERT NEW LEAD
        =============================== */
        if (\$lead_id === 0) {
            \$stmt = \$cmrleads->prepare("
                INSERT INTO crm_leads
                (source_id, user_id, message_id, full_name, email, phone, city, lead_data, received_at, imported_at, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if (\$stmt) {
                \$stmt->bind_param(
                    "iissssssssi",
                    \$source_id,
                    \$user_id,
                    \$message_id,
                    \$full_name,
                    \$email,
                    \$phone,
                    \$city,
                    \$lead_data,
                    \$created_at,
                    \$dateTime,
                    \$status
                );

                if (\$stmt->execute()) {
                    \$lead_id = (int)\$stmt->insert_id;
                    if (\$lead_id > 0) {
                        \$totalInserted++;
                    }
                }

                \$stmt->close();
            }
        } else {
            /* ==============================
               UPDATE EXISTING LEAD
            =============================== */
            \$updateStmt = \$cmrleads->prepare("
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

            if (\$updateStmt) {
                \$updateStmt->bind_param(
                    "isssssssiii",
                    \$user_id,
                    \$full_name,
                    \$email,
                    \$phone,
                    \$city,
                    \$lead_data,
                    \$created_at,
                    \$dateTime,
                    \$status,
                    \$source_id,
                    \$lead_id
                );
                if (\$updateStmt->execute()) {
                    \$totalUpdated++;
                }
                \$updateStmt->close();
            }
        }

        /* ==============================
           INSERT / UPDATE ACTIVITY
        =============================== */
        if (\$lead_id > 0) {
            \$activity_id = 0;

            \$actCheck = \$cmrleads->prepare("
                SELECT id
                FROM crm_schedule_activities
                WHERE lead_id = ? AND source_id = ?
                LIMIT 1
            ");

            if (\$actCheck) {
                \$actCheck->bind_param("ii", \$lead_id, \$source_id);
                \$actCheck->execute();
                \$actRes = \$actCheck->get_result();
                if (\$actRes && \$actRow = \$actRes->fetch_assoc()) {
                    \$activity_id = (int)\$actRow['id'];
                }
                \$actCheck->close();
            }

            if (\$activity_id === 0) {
                \$actStmt = \$cmrleads->prepare("
                    INSERT INTO crm_schedule_activities
                    (assigned_to, lead_id, added_by, added_at, clinic_id, source_id)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                if (\$actStmt) {
                    \$actStmt->bind_param(
                        "iiisii",
                        \$user_id,
                        \$lead_id,
                        \$added_by,
                        \$dateTime,
                        \$clinic_id,
                        \$source_id
                    );
                    \$actStmt->execute();
                    \$actStmt->close();
                }
            } else {
                \$actUpdate = \$cmrleads->prepare("
                    UPDATE crm_schedule_activities SET
                        assigned_to = ?,
                        added_by = ?,
                        added_at = ?,
                        clinic_id = ?,
                        source_id = ?
                    WHERE id = ?
                ");

                if (\$actUpdate) {
                    \$actUpdate->bind_param(
                        "iisiii",
                        \$user_id,
                        \$added_by,
                        \$dateTime,
                        \$clinic_id,
                        \$source_id,
                        \$activity_id
                    );
                    \$actUpdate->execute();
                    \$actUpdate->close();
                }
            }
        }
    }

    /* ==============================
       PAGINATION
    =============================== */
    \$leadgen_url = \$apiData['paging']['next'] ?? null;

} while (\$leadgen_url);

curl_close(\$ch);

/* ==============================
   UPDATE LAST FETCH TIME
================================ */
\$cmrleads->query("
    UPDATE fb_lead_sync
    SET last_fetched = NOW()
    WHERE id = 1
");

/* ==============================
   OUTPUT
================================ */
echo "Cron completed. Inserted leads: " . \$totalInserted . ", Updated leads: " . \$totalUpdated;
PHP;

                file_put_contents($filePath, $webhookCode);
                @chmod($filePath, 0755);
            }

            echo "<script>
                Swal.fire('Success','CRM Source saved successfully','success');
                setTimeout(function(){ window.location.href='crm_source_master'; }, 1200);
            </script>";
            exit;

        } else {
            echo "<script>
                Swal.fire('Error','Failed to save CRM Source','error');
            </script>";
        }
    }
}
?>

<!-- ================= HTML ================= -->
<div class="content-wrapper">
    <div class="container-full">

        <div class="content-header d-flex justify-content-between align-items-center">
            <a href="crm_source_master"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa fa-tag me-2"></i> CRM Source Master
                </div>

                <div class="card-body">
                    <form method="POST">

                        <div class="mb-3">
                            <label>Source Name <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="source_name"
                                class="form-control"
                                required
                                value="<?= htmlspecialchars($data['source_name'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label>Platform <span class="text-danger">*</span></label>
                            <select name="platform" id="platform" class="form-control" required onchange="toggleFacebook()">
                                <option value="">Select</option>
                                <?php
                                $r = $cmrleads->query("SELECT platform FROM crm_platform");
                                if ($r) {
                                    while ($p = $r->fetch_assoc()) {
                                        $val = strtolower($p['platform']);
                                        $sel = ($val === strtolower($data['platform'] ?? '')) ? 'selected' : '';
                                        echo "<option value='" . htmlspecialchars($val) . "' {$sel}>"
                                            . htmlspecialchars($p['platform']) .
                                            "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>

                        <div id="facebookFields" style="display:none;">
                            <div class="mb-3">
                                <label>Facebook Form ID</label>
                                <input
                                    type="text"
                                    name="form_id"
                                    id="form_id"
                                    class="form-control"
                                    value="<?= htmlspecialchars($data['form_id'] ?? '') ?>"
                                    onkeyup="updateEndpoint()">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>API Key</label>
                            <input
                                type="text"
                                name="api_key"
                                class="form-control"
                                value="<?= htmlspecialchars($data['api_key'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label>Endpoint URL</label>
                            <div class="input-group">
                                <input
                                    type="text"
                                    id="endpoint_url"
                                    class="form-control"
                                    readonly
                                    value="<?= htmlspecialchars($data['endpoint_url'] ?? '') ?>">
                                <button type="button" class="btn btn-outline-secondary" onclick="copyEndpoint()">Copy</button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label>Set Auto Assign</label>
                            <?php
                            $selectedUsers = !empty($data['auto_assing_to'])
                                ? array_map('trim', explode(',', $data['auto_assing_to']))
                                : [];
                            ?>
                            <select name="user_ids[]" id="user_ids" class="form-control" multiple>
                                <?php
                                $sql = "
                                    SELECT DISTINCT
                                        d.userid,
                                        d.dUSERNAME,
                                        d.UNAME
                                    FROM dba d
                                    INNER JOIN user_access ua ON d.userid = ua.user_id
                                    WHERE ua.page_name = 'crm_dashboard'
                                      AND ua.can_view = 1
                                      AND d.regmod <> 'superadmin'
                                    ORDER BY d.dUSERNAME ASC
                                ";
                                $result = mysqli_query($conn, $sql);

                                if ($result) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        $userid   = (string)$row['userid'];
                                        $selected = in_array($userid, $selectedUsers, true) ? 'selected' : '';
                                        ?>
                                        <option value="<?= htmlspecialchars($userid) ?>" <?= $selected ?>>
                                            <?= htmlspecialchars($row['dUSERNAME']) ?> (<?= htmlspecialchars($row['UNAME']) ?>)
                                        </option>
                                        <?php
                                    }
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="1" <?= ((int)($data['status'] ?? 1) === 1) ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= ((int)($data['status'] ?? 1) === 0) ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>

                        <button class="btn btn-success" name="save" type="submit">Save</button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
function updateEndpoint() {
    const id = document.getElementById('form_id').value.trim();
    document.getElementById('endpoint_url').value =
        id ? `https://rhythm.abhitechbot.in/opd/API/ramkrishanivfc_${id}_facebook_webhook.php` : '';
}

function copyEndpoint() {
    const value = document.getElementById('endpoint_url').value;
    if (!value) return;

    navigator.clipboard.writeText(value).then(function () {
        Swal.fire('Copied', 'Endpoint URL copied', 'success');
    });
}

function toggleFacebook() {
    const platform = document.getElementById('platform').value;
    const isFb = platform === 'facebook';
    document.getElementById('facebookFields').style.display = isFb ? 'block' : 'none';
    if (isFb) {
        updateEndpoint();
    }
}

document.addEventListener('DOMContentLoaded', function () {
    toggleFacebook();

    if (typeof $ !== 'undefined' && $.fn.select2) {
        $('#user_ids').select2({
            placeholder: "Select multiple users",
            width: '100%'
        });
    }
});
</script>

<?php include('footer.php'); ?>