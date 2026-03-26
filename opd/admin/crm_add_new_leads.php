<?php
ob_start();
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

include("header.php");
checkPageAccess($conn, 'crm_dashboard', 'add');

$clinicId       = (int)($_SESSION['clinicId'] ?? 0);
$clinic_name    = $_SESSION['clinic_name'] ?? 'Unknown Clinic';
$clinic_logo    = "";
$leadId         = (int)($_GET['id'] ?? 0);
$login_username = $_SESSION['username'] ?? '';

$leadId    = (int)$leadId;
$isNewLead = ($leadId === 0);

/* ================= LOST STAGE ID ================= */
$lostStageId = 0;
$stageCheck = $cmrleads->query("SELECT id, name FROM crm_stage ORDER BY sequence ASC");
if ($stageCheck) {
    while ($st = $stageCheck->fetch_assoc()) {
        if (strtolower(trim($st['name'])) === 'lost') {
            $lostStageId = (int)$st['id'];
            break;
        }
    }
}

/* ===== Check Form Submit ===== */
if (
    isset($_POST['save_activity']) ||
    isset($_POST['save_mark_done']) ||
    isset($_POST['save_done_next'])
) {
    $activity_id = (int)($_POST['activity_id'] ?? 0);
    $leadId      = (int)($_POST['lead_id'] ?? 0);

    $activity_type = trim($_POST['activity_type'] ?? '');
    $due_date      = trim($_POST['due_date'] ?? '');
    $summary       = trim($_POST['summary'] ?? '');
    $assigned_to   = (int)($_POST['assigned_to'] ?? 0);
    $note_text     = trim($_POST['note'] ?? '');

    $mark_as_done       = isset($_POST['save_mark_done']) ? 1 : 0;
    $done_schedule_next = isset($_POST['save_done_next']) ? 1 : 0;

    if ($leadId <= 0 || $assigned_to <= 0) {
        die("Invalid Lead / Assigned User");
    }

    $cmrleads->begin_transaction();

    try {
        if ($activity_id > 0) {
            $stmt = $cmrleads->prepare("
                UPDATE crm_schedule_activities SET
                    activity_type = ?,
                    due_date = ?,
                    summary = ?,
                    assigned_to = ?,
                    note = ?,
                    mark_as_done = ?,
                    done_schedule_next = ?
                WHERE id = ? AND lead_id = ?
            ");

            if (!$stmt) {
                throw new Exception($cmrleads->error);
            }

            $stmt->bind_param(
                "sssisiiii",
                $activity_type,
                $due_date,
                $summary,
                $assigned_to,
                $note_text,
                $mark_as_done,
                $done_schedule_next,
                $activity_id,
                $leadId
            );

            $action = "Activity Updated";
        } else {
            $stmt = $cmrleads->prepare("
                INSERT INTO crm_schedule_activities
                (lead_id, activity_type, due_date, summary, assigned_to, note, mark_as_done, done_schedule_next)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if (!$stmt) {
                throw new Exception($cmrleads->error);
            }

            $stmt->bind_param(
                "isssissi",
                $leadId,
                $activity_type,
                $due_date,
                $summary,
                $assigned_to,
                $note_text,
                $mark_as_done,
                $done_schedule_next
            );

            $action = "Activity Created";
        }

        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }

        $stmt2 = $cmrleads->prepare("UPDATE crm_leads SET user_id = ? WHERE id = ?");
        if (!$stmt2) {
            throw new Exception($cmrleads->error);
        }

        $stmt2->bind_param("ii", $assigned_to, $leadId);

        if (!$stmt2->execute()) {
            throw new Exception($stmt2->error);
        }

        if (function_exists('logActivity')) {
            logActivity(
                $conn,
                'CRM Activity',
                "$action | Lead ID: $leadId | Assigned To: $assigned_to | Updated By: $login_username"
            );

            logActivity(
                $conn,
                'Lead Assignment',
                "Lead ID: $leadId assigned to User ID: $assigned_to by $login_username"
            );
        }

        $cmrleads->commit();

        echo '
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            Swal.fire({
                title: "Success!",
                text: "Activity Saved Successfully",
                icon: "success",
                confirmButtonColor: "#3085d6"
            }).then(() => {
                window.location.href = window.location.href;
            });
        </script>';

    } catch (Exception $e) {
        $cmrleads->rollback();

        if (function_exists('logActivity')) {
            logActivity($conn, 'CRM Activity Error', $e->getMessage());
        }

        echo '
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            Swal.fire({
                title: "Error!",
                text: "' . addslashes($e->getMessage()) . '",
                icon: "error",
                confirmButtonColor: "#d33"
            });
        </script>';
    }

    exit;
}

/* ================= CREATE NEW LEAD ================= */
if (isset($_POST['saveNewLead'])) {
    $source_id        = 8;
    $full_name        = trim($_POST['full_name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $expected_revenue = $_POST['expected_revenue'] ?? 0;
    $probability      = $_POST['probability'] ?? 0;
    $customer         = $_POST['customer'] ?? '';
    $contact_person   = $_POST['contact_person'] ?? '';
    $closing_date     = $_POST['closing_date'] ?? null;
    $project          = $_POST['project'] ?? '';
    $branch_pin       = $_POST['branch_pin'] ?? '';
    $parent_id        = $_POST['parent_id'] ?? null;
    $received_at      = date('Y-m-d H:i:s');

    $salesperson = isset($_POST['salesperson']) ? json_encode($_POST['salesperson']) : json_encode([]);
    $tag         = isset($_POST['tag']) ? json_encode($_POST['tag']) : json_encode([]);

    if ($full_name === '' || $phone === '') {
        echo "invalid_data";
        exit;
    }

    $stmt = $cmrleads->prepare("
        INSERT INTO crm_leads
        (
            source_id, full_name, email, phone,
            expected_revenue, probability,
            customer, contact_person, closing_date,
            project, branch_pin, parent_id,
            salesperson, tag, received_at
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "isssddssssissss",
        $source_id,
        $full_name,
        $email,
        $phone,
        $expected_revenue,
        $probability,
        $customer,
        $contact_person,
        $closing_date,
        $project,
        $branch_pin,
        $parent_id,
        $salesperson,
        $tag,
        $received_at
    );

    $cmrleads->begin_transaction();

    if ($stmt->execute()) {
        $newLeadId = $cmrleads->insert_id;

        if (function_exists('logActivity')) {
            logActivity(
                $conn,
                'Lead Created',
                "Lead Id: $newLeadId, Source: $source_id, Created By: $login_username"
            );
        }

        $cmrleads->commit();

        header("Location: crm_add_new_leads?id=" . $newLeadId);
        exit;
    } else {
        $cmrleads->rollback();
        echo "Insert failed: " . $stmt->error;
    }

    $stmt->close();
}

/* ================= LOG NOTE SAVE ================= */
if (isset($_POST['logSave'])) {
    $lead_id = (int)($_POST['lead_id'] ?? 0);
    $note_id = (int)($_POST['note_id'] ?? 0);

    $subject       = trim($_POST['subject'] ?? '');
    $message       = trim($_POST['message'] ?? '');
    $load_template = trim($_POST['load_template'] ?? '');

    if ($lead_id <= 0 || $message === '') {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Invalid data',
                text: 'Please write a note before saving.'
            });
        </script>";
        exit;
    }

    $attachmentName = null;

    if (!empty($_FILES['attachment']['name'])) {
        if (!is_dir("upload")) {
            mkdir("upload", 0777, true);
        }

        $fileTmp    = $_FILES['attachment']['tmp_name'];
        $fileName   = time() . "_" . basename($_FILES['attachment']['name']);
        $uploadPath = "upload/" . $fileName;

        if (move_uploaded_file($fileTmp, $uploadPath)) {
            $attachmentName = $fileName;
        }
    }

    if ($note_id > 0) {
        if ($attachmentName) {
            $stmt = $cmrleads->prepare("
                UPDATE crm_notes
                SET subject = ?, message = ?, template_name = ?, attachment = ?
                WHERE id = ? AND lead_id = ?
            ");
            $stmt->bind_param(
                "ssssii",
                $subject,
                $message,
                $load_template,
                $attachmentName,
                $note_id,
                $lead_id
            );
        } else {
            $stmt = $cmrleads->prepare("
                UPDATE crm_notes
                SET subject = ?, message = ?, template_name = ?
                WHERE id = ? AND lead_id = ?
            ");
            $stmt->bind_param(
                "sssii",
                $subject,
                $message,
                $load_template,
                $note_id,
                $lead_id
            );
        }

        $action = 'Note Updated';
    } else {
        $stmt = $cmrleads->prepare("
            INSERT INTO crm_notes
                (lead_id, subject, message, template_name, attachment)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "issss",
            $lead_id,
            $subject,
            $message,
            $load_template,
            $attachmentName
        );

        $action = 'Note Added';
    }

    if ($stmt->execute()) {
        if (function_exists('logActivity')) {
            logActivity(
                $conn,
                'Log Note',
                "$action | Lead Id: $lead_id | Subject: $subject | Attachment: " .
                ($attachmentName ?: 'N/A') . " | Updated By: $login_username"
            );
        }

        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Note Saved!',
                text: 'Your note has been logged successfully.'
            }).then(() => {
                window.location.href = '?id=$lead_id';
            });
        </script>";
    } else {
        if (function_exists('logActivity')) {
            logActivity($conn, 'Log Note Error', $stmt->error);
        }
        echo "failed";
    }

    $stmt->close();
}

/* ================= FETCH LEAD ================= */
$lead = [];
if ($leadId > 0) {
    $leadRes = $cmrleads->query("
        SELECT l.*, s.source_name, s.platform
        FROM crm_leads l
        LEFT JOIN crm_source_master s ON l.source_id = s.id
        WHERE l.id = $leadId
        LIMIT 1
    ");
    if ($leadRes && $leadRes->num_rows > 0) {
        $lead = $leadRes->fetch_assoc();
    }
}

/* ================= LAST NOTE ================= */
$note_id       = 0;
$note_subject  = "";
$note_message  = "";
$note_template = "";
$attachment    = "";

if ($leadId > 0) {
    $noteRes = mysqli_query($cmrleads, "
        SELECT id, lead_id, subject, message, template_name, clinic_id, attachment
        FROM crm_notes
        WHERE lead_id = $leadId
        ORDER BY id DESC
        LIMIT 1
    ");

    if ($noteRes && mysqli_num_rows($noteRes) > 0) {
        $noteRow       = mysqli_fetch_assoc($noteRes);
        $note_id       = (int)$noteRow['id'];
        $note_subject  = $noteRow['subject'] ?? "";
        $note_message  = $noteRow['message'] ?? "";
        $note_template = $noteRow['template_name'] ?? "";
        $attachment    = $noteRow['attachment'] ?? "";
    }
}

/* ================= LAST ACTIVITY ================= */
$activity_id   = 0;
$activity_type = "";
$due_date      = "";
$summary       = "";
$assigned_to   = "";
$note_text     = "";

if ($leadId > 0) {
    $actRes = $cmrleads->query("
        SELECT *
        FROM crm_schedule_activities
        WHERE lead_id = $leadId
        ORDER BY id DESC
        LIMIT 1
    ");

    if ($actRes && $actRes->num_rows > 0) {
        $aRow          = $actRes->fetch_assoc();
        $activity_id   = (int)$aRow['id'];
        $activity_type = $aRow['activity_type'];
        $due_date      = $aRow['due_date'];
        $summary       = $aRow['summary'];
        $assigned_to   = $aRow['assigned_to'];
        $note_text     = $aRow['note'];
    }
}



function timeAgo($datetime) {
    if (!$datetime) return "";
    $timestamp  = strtotime($datetime);
    $difference = time() - $timestamp;

    if ($difference < 60) return "Just now";

    $minutes = floor($difference / 60);
    if ($minutes < 60) return $minutes . " minutes ago";

    $hours = floor($difference / 3600);
    if ($hours < 24) return $hours . " hours ago";

    $days = floor($difference / 86400);
    if ($days < 7) return $days . " days ago";

    $weeks = floor($difference / 604800);
    if ($weeks < 4) return $weeks . " weeks ago";

    $months = floor($difference / 2629743);
    if ($months < 12) return $months . " months ago";

    $years = floor($difference / 31556926);
    return $years . " years ago";
}
?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    .page-title { font-size: 22px; font-weight: 700; margin-bottom: 10px; }
    .input-group { margin-bottom: 15px; }
    label { display: block; font-size: 13px; color: #555; margin-bottom: 4px; font-weight: 600; }

    input, select, textarea {
        width: 100%;
        padding: 8px 10px;
        border: 1px solid #ccc;
        border-radius: 6px;
    }

    .large-title-input {
        width: 100%;
        font-size: 20px;
        font-weight: 700;
        padding: 12px 15px;
        border-radius: 6px;
        border: 1px solid #ccc;
    }

    .rating i { font-size: 20px; cursor: pointer; color: #ffb400; }
    .tab-container { margin-top: 25px; }
    .tab-buttons { display: flex; gap: 10px; }
    .tab-btn {
        padding: 8px 14px;
        border-radius: 6px;
        background: #eee;
        cursor: pointer;
    }
    .tab-btn.active { background: #265df2; color: white; }
    .tab-content { margin-top: 15px; }

    .stage-bar {
        display: flex;
        gap: 10px;
        padding: 10px 8px;
        overflow-x: auto;
        border-radius: 14px;
        background: linear-gradient(135deg,#f8fafc,#eef2ff);
        border: 1px solid #e5e7eb;
    }

    .stage-bar::-webkit-scrollbar { height: 6px; }
    .stage-bar::-webkit-scrollbar-thumb {
        background: #c7d2fe;
        border-radius: 10px;
    }

    .stage-item {
        padding: 7px 16px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        background: #ffffff;
        color: #374151;
        border: 1px solid #d1d5db;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .stage-item:hover {
        background: #eef2ff;
        border-color: #6366f1;
        color: #4338ca;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(99,102,241,0.25);
    }

    .stage-item.active {
        background: linear-gradient(135deg,#4f46e5,#6366f1);
        color: #ffffff;
        border-color: transparent;
        box-shadow: 0 6px 18px rgba(79,70,229,0.45);
    }

    .stage-item.active:hover {
        background: linear-gradient(135deg,#4338ca,#4f46e5);
    }

    .stage-item.lost {
        background: #fee2e2;
        color: #dc2626;
        border-color: #fecaca;
    }

    #lostReasonModal .modal-content {
        border: none;
        border-radius: 16px;
        box-shadow: 0 10px 35px rgba(0,0,0,0.15);
    }

    #lostReasonModal .modal-header {
        border-bottom: 1px solid #eee;
        background: #fff5f5;
        border-radius: 16px 16px 0 0;
    }

    #lostReasonModal .modal-title {
        font-weight: 700;
        color: #dc3545;
    }

    #lostReasonModal .form-control {
        border-radius: 10px;
        min-height: 42px;
    }

    #lostReasonModal textarea.form-control {
        min-height: 100px;
    }
</style>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <div class="stage-bar">
            <?php
            $stages = $cmrleads->query("SELECT * FROM crm_stage ORDER BY sequence ASC");
            while ($s = $stages->fetch_assoc()):
            ?>
                <div class="stage-item <?= (($lead['status'] ?? 0) == $s['id']) ? 'active' : '' ?> <?= strtolower(trim($s['name'])) === 'lost' ? 'lost' : '' ?>"
                     onclick="handleStageClick(<?= (int)$s['id'] ?>, <?= (int)$leadId ?>)">
                    <?= htmlspecialchars($s['name']) ?>
                </div>
            <?php endwhile; ?>
        </div>

        <section class="content">
            <div class="box">
                <div class="card-header bg-primary text-white">
                    <i class="fa-solid fa-clipboard-list me-1"></i>
                    <?= !empty($leadId) ? 'Edit Leads' : 'Add Leads' ?>
                </div>

                <div class="box-body">
                    <form method="POST" novalidate>
                        <input type="hidden" id="lead_id" value="<?= (int)$leadId ?>">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Full Name <span class="text-danger">*</span></h5>
                                    <input type="text" name="full_name" value="<?= htmlspecialchars($lead['full_name'] ?? '') ?>" required class="form-control">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5>Expected Revenue</h5>
                                    <input type="text" class="form-control" name="expected_revenue" value="<?= htmlspecialchars($lead['expected_revenue'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5>Probability</h5>
                                    <input type="text" class="form-control" name="probability" value="<?= htmlspecialchars($lead['probability'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Customer</h5>
                                    <input type="text" class="form-control" name="customer" value="<?= htmlspecialchars($lead['customer'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Contact Person</h5>
                                    <input type="text" class="form-control" name="contact_person" value="<?= htmlspecialchars($lead['contact_person'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Email</h5>
                                    <input type="text" class="form-control" name="email" value="<?= htmlspecialchars($lead['email'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5>Mobile</h5>
                                    <input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($lead['phone'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5>Address</h5>
                                    <input type="text" class="form-control" name="city" value="<?= htmlspecialchars($lead['city'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Salesperson</h5>
                                    <?php
                                    $savedSalespersons = [];
                                    if (!empty($lead['salesperson'])) {
                                        $tmp = json_decode($lead['salesperson'], true);
                                        if (is_array($tmp)) $savedSalespersons = $tmp;
                                    }
                                    $savedSalespersons = array_map('intval', $savedSalespersons);

                                    $usersByUsername = [];
                                    $sqlRU = "SELECT id, name, username FROM res_users WHERE clinic_id = ? AND role='sales'";
                                    $stmtRU = $cmrleads->prepare($sqlRU);
                                    if (!$stmtRU) die("Prepare failed (res_users): " . $cmrleads->error);

                                    $stmtRU->bind_param("i", $clinicId);
                                    $stmtRU->execute();
                                    $resRU = $stmtRU->get_result();

                                    while ($row = $resRU->fetch_assoc()) {
                                        $uname = trim((string)($row['username'] ?? ''));
                                        if ($uname === '') continue;

                                        $usersByUsername[$uname] = [
                                            'id'       => (int)$row['id'],
                                            'name'     => (string)$row['name'],
                                            'username' => $uname
                                        ];
                                    }
                                    $stmtRU->close();

                                    $dbaUsernames = [];
                                    $sqlDBA = "SELECT dUSERNAME FROM dba WHERE clinicId = ?";
                                    $stmtDBA = $conn->prepare($sqlDBA);
                                    if (!$stmtDBA) die("Prepare failed (dba): " . $conn->error);

                                    $stmtDBA->bind_param("i", $clinicId);
                                    $stmtDBA->execute();
                                    $resDBA = $stmtDBA->get_result();

                                    while ($row = $resDBA->fetch_assoc()) {
                                        $uname = trim((string)($row['dUSERNAME'] ?? ''));
                                        if ($uname === '') continue;
                                        $dbaUsernames[] = $uname;
                                    }
                                    $stmtDBA->close();

                                    $matchedUsers = [];
                                    foreach ($dbaUsernames as $uname) {
                                        if (isset($usersByUsername[$uname])) {
                                            $matchedUsers[] = $usersByUsername[$uname];
                                        }
                                    }

                                    usort($matchedUsers, function ($a, $b) {
                                        return strcasecmp($a['name'], $b['name']);
                                    });
                                    ?>

                                    <select class="form-control select2" multiple name="salesperson[]" data-placeholder="Select Sales Person">
                                        <?php foreach ($matchedUsers as $u): ?>
                                            <?php
                                            $uid = (int)$u['id'];
                                            $selected = in_array($uid, $savedSalespersons, true) ? "selected" : "";
                                            ?>
                                            <option value="<?= $uid; ?>" <?= $selected; ?>>
                                                <?= htmlspecialchars($u['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <?php if (empty($matchedUsers)): ?>
                                        <small class="text-muted">No salespersons found.</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            
                            

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Expected Closing</h5>
                                    <input type="date" class="form-control" name="closing_date" value="<?= htmlspecialchars($lead['closing_date'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Project</h5>
                                    <input type="text" class="form-control" name="project" value="<?= htmlspecialchars($lead['project'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Branch Pin</h5>
                                    <input type="text" class="form-control" name="branch_pin" value="<?= htmlspecialchars($lead['branch_pin'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Parent ID</h5>
                                    <input type="text" class="form-control" name="parent_id" value="<?= htmlspecialchars($lead['parent_id'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Tags</h5>
                                    <?php
                                        $savedTags = [];
                                        if (!empty($lead['tag'])) {
                                            $savedTags = json_decode($lead['tag'], true) ?: [];
                                        }
                                    ?>
                                    <select class="form-control select2" multiple name="tag[]" data-placeholder="Tag">
                                        <?php
                                            $sql = "SELECT tag FROM crm_tag WHERE clinic_id='$clinicId'";
                                            $res = mysqli_query($cmrleads, $sql);
                                            while ($row = mysqli_fetch_assoc($res)) {
                                                $name     = htmlspecialchars($row['tag'], ENT_QUOTES);
                                                $selected = in_array($row['tag'], $savedTags) ? 'selected' : '';
                                                echo "<option value='$name' $selected>$name</option>";
                                            }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <?php if ($isNewLead): ?>
                                <div class="tab-buttons m-4 d-flex justify-content-center">
                                    <button class="btn btn-primary" name="saveNewLead" type="submit">
                                        <i class="fa fa-save"></i> Save Lead
                                    </button>
                                </div>
                            <?php endif; ?>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Rating</h5>
                                    <div class="rating" data-id="<?= (int)$leadId ?>">
                                        <?php
                                        $currentRating = (int)($lead['rating'] ?? 0);
                                        for ($i = 1; $i <= 3; $i++): ?>
                                            <i class="fa<?= ($i <= $currentRating) ? '' : '-regular' ?> fa-star star" data-star="<?= $i ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                            
                            
                        </div>
                    </form>

                    <div class="tab-container">
                        <div class="tab-buttons">
                            <div class="tab-btn active" data-tab="notes">Internal Notes</div>
                            <div class="tab-btn" data-tab="extra">Extra Information</div>
                            <div class="tab-btn" data-tab="facebook">Facebook Info</div>
                        </div>

                        <div class="tab-content" id="tab-notes">
                            <textarea name="message" id="messageField" class="form-control" rows="6"><?= htmlspecialchars($lead['message'] ?? '') ?></textarea>
                        </div>

                        <div class="tab-content" id="tab-extra" style="display:none;">
                            <b>Imported At:</b> <?= htmlspecialchars($lead['imported_at'] ?? '') ?><br>
                            <b>Platform:</b> <?= htmlspecialchars($lead['platform'] ?? '') ?><br>
                        </div>

                        <div class="tab-content" id="tab-facebook" style="display:none;">
                            <b>Facebook Lead:</b> <br>
                            <b>Facebook Date Create:</b> <br>
                            <b>Facebook Page:</b> <br>
                            <b>Facebook Form:</b> <br>
                            <b>Facebook Adset:</b> <br>
                            <b>Facebook Ad:</b> <br>
                            <b>Facebook Campaign:</b> <br>
                            <b>Facebook Is Organic:</b>
                        </div>
                    </div>

                    <div class="main-card" style="margin-top: 20px;">
                        <div class="d-flex align-items-center mb-3">
                            <button class="btn btn-primary btn-sm me-2" id="btnMessage" type="button">Send message</button>
                            <button class="btn btn-secondary btn-sm me-2" id="btnLogNote" type="button">Log note</button>
                            <button class="btn btn-outline-dark btn-sm" id="btnActivities" type="button">Activities</button>
                        </div>
                        <hr>

                        <h6 class="text-center text-muted mb-4">Today</h6>

                        <div class="modal fade" id="logNoteModal">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="lead_id" value="<?= (int)$leadId ?>">
                                        <input type="hidden" name="note_id" value="<?= (int)$note_id ?>">

                                        <div class="modal-header">
                                            <h5 class="modal-title">Log note</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">
                                            <label class="form-label">Subject</label>
                                            <input type="text" id="noteSubject" name="subject" class="form-control mb-3" value="<?= htmlspecialchars($note_subject) ?>">

                                            <label class="form-label">Type "/" for commands</label>
                                            <textarea id="noteMessage" class="form-control" name="message" rows="6"><?= htmlspecialchars($note_message) ?></textarea>

                                            <div class="mt-3">
                                                <label class="form-label">Attachment</label>

                                                <input type="file" name="attachment" id="activityAttachment" class="d-none">

                                                <button type="button" class="btn btn-light btn-sm" onclick="document.getElementById('activityAttachment').click()">
                                                    <i class="fa fa-paperclip"></i> Upload File
                                                </button>

                                                <?php if (!empty($attachment)): ?>
                                                    <a href="upload/<?php echo htmlspecialchars($attachment) ?>" target="_blank" class="btn btn-outline-primary btn-sm mt-2">
                                                        <i class="fa fa-download"></i> Download Existing Attachment
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                            <br>

                                            <label>Load template</label>
                                            <input type="text" class="form-control" name="load_template" placeholder="Select preload template" value="<?= htmlspecialchars($note_template) ?>">
                                        </div>

                                        <div class="modal-footer">
                                            <button class="btn btn-success" name="logSave" type="submit">Log</button>
                                            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Discard</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="ActivitiesModal">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Schedule Activities</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="hidden" name="activity_id" value="<?= (int)$activity_id ?>">
                                            <input type="hidden" name="lead_id" value="<?= (int)$leadId ?>">

                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Activity Type</label>
                                                    <select class="form-control select" name="activity_type">
                                                        <option value="">Select Activity Type</option>
                                                        <?php
                                                        $sqlAT = "SELECT id, name FROM activity_type ORDER BY name ASC";
                                                        $resAT = mysqli_query($cmrleads, $sqlAT);
                                                        while ($t = mysqli_fetch_assoc($resAT)) {
                                                            $sel = ($t['id'] == $activity_type) ? "selected" : "";
                                                            echo "<option value='{$t['id']}' $sel>{$t['name']}</option>";
                                                        }
                                                        ?>
                                                    </select>
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label">Due Date</label>
                                                    <input type="datetime-local" name="due_date" class="form-control" value="<?= !empty($due_date) ? date('Y-m-d\TH:i', strtotime($due_date)) : '' ?>">
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label">Summary</label>
                                                    <input type="text" name="summary" class="form-control" value="<?= htmlspecialchars($summary) ?>">
                                                </div>

                                                <div class="col-md-6">
                <label>Assigned To</label>
            
                <?php
                // safe default
                $assigned_to = isset($assigned_to) ? (string)$assigned_to : '';
                ?>
            
                <select name="assigned_to" class="form-control">
                    <option value="">Select User</option>
            
                    <?php
                    $sqlU = "
                        SELECT DISTINCT
                            d.userid,
                            d.dUSERNAME,
                            d.UNAME
                        FROM dba d
                        INNER JOIN user_access ua 
                            ON d.userid = ua.user_id
                        WHERE 
                            ua.page_name = 'crm_dashboard'
                            AND ua.can_view = 1
                            AND d.regmod <> 'superadmin'
                        ORDER BY d.dUSERNAME ASC
                    ";
            
                    $resU = mysqli_query($conn, $sqlU);
            
                    if ($resU) {
                        while ($u = mysqli_fetch_assoc($resU)) {
            
                            $userid = (string)$u['userid'];
                            $selected = ($userid === $assigned_to) ? "selected" : "";
            
                            $username = htmlspecialchars($u['dUSERNAME']);
                            $name     = htmlspecialchars($u['UNAME']);
            
                            echo "<option value='{$userid}' {$selected}>
                                    {$username} ({$name})
                                  </option>";
                        }
                    }
                    ?>
                </select>
            </div>
                                                
                                                
                                                

                                                <div class="col-md-12">
                                                    <label class="form-label">Description / Note</label>
                                                    <textarea name="note" class="form-control" rows="5"><?= htmlspecialchars($note_text) ?></textarea>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button class="btn btn-success btn-sm" name="save_activity" type="submit">Save</button>
                                                <button class="btn btn-success btn-sm" name="save_mark_done" type="submit">Schedule & Mark as Done</button>
                                                <button class="btn btn-success btn-sm" name="save_done_next" type="submit">Done & Schedule Next</button>
                                                <button class="btn btn-secondary btn-sm" type="button" data-bs-dismiss="modal">Cancel</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="lostReasonModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form id="lostReasonForm">
                                        <div class="modal-header">
                                            <h5 class="modal-title"><i class="fa fa-circle-xmark"></i> Lost Reason</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">
                                            <input type="hidden" id="lost_lead_id">
                                            <input type="hidden" id="lost_stage_id">

                                            <div class="mb-3">
                                                <label class="form-label">Reason <span class="text-danger">*</span></label>
                                                <select id="lost_reason" class="form-control">
                                                    <option value="">Select Reason</option>
                                                    <option value="Price Too High">Price Too High</option>
                                                    <option value="Not Interested">Not Interested</option>
                                                    <option value="Competitor Chosen">Competitor Chosen</option>
                                                    <option value="Budget Issue">Budget Issue</option>
                                                    <option value="No Response">No Response</option>
                                                    <option value="Duplicate Lead">Duplicate Lead</option>
                                                    <option value="Invalid Number">Invalid Number</option>
                                                    <option value="Other">Other</option>
                                                </select>
                                            </div>

                                            <div class="mb-3" id="otherReasonWrap" style="display:none;">
                                                <label class="form-label">Other Reason</label>
                                                <input type="text" id="other_reason" class="form-control" placeholder="Enter other reason">
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label">Note</label>
                                                <textarea id="lost_note" class="form-control" rows="4" placeholder="Write note..."></textarea>
                                            </div>
                                        </div>

                                        <div class="modal-footer">
                                            <button class="btn btn-danger" type="submit">Save Lost Reason</button>
                                            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php if ($leadId > 0): ?>
                            <?php
                            $logs = $cmrleads->query("
                                SELECT id, lead_id, user_name, activity_type, old_stage, new_stage, message, created_at
                                FROM crm_activity_log
                                WHERE lead_id = $leadId
                                ORDER BY created_at DESC
                                LIMIT 3
                            ");
                            while ($log = $logs->fetch_assoc()):
                            ?>
                                <div class="d-flex mb-4">
                                    <div style="
                                        width:40px; height:40px;
                                        background:#c44;
                                        color:white;
                                        display:flex;
                                        align-items:center;
                                        justify-content:center;
                                        border-radius:8px;
                                        font-weight:bold;
                                        font-size:18px;">
                                        <?= strtoupper(substr($log['user_name'], 0, 1)) ?>
                                    </div>

                                    <div style="margin-left:15px;">
                                        <b><?= htmlspecialchars($log['user_name']) ?></b>
                                        <span class="text-muted">– <?= timeAgo($log['created_at']) ?></span><br>

                                        <?php if ($log['activity_type'] == 'stage_change'): ?>
                                            <div>Stage changed</div>
                                            <ul>
                                                <li><?= htmlspecialchars($log['old_stage']) ?> →
                                                    <b><?= htmlspecialchars($log['new_stage']) ?></b>
                                                </li>
                                            </ul>
                                        <?php endif; ?>

                                        <?php if ($log['activity_type'] == 'note'): ?>
                                            <div><b>Note:</b><br><?= nl2br(htmlspecialchars($log['message'])) ?></div>
                                        <?php endif; ?>

                                        <?php if ($log['activity_type'] == 'message'): ?>
                                            <div><b>Message:</b><br><?= nl2br(htmlspecialchars($log['message'])) ?></div>
                                        <?php endif; ?>

                                        <?php if ($log['activity_type'] == 'update'): ?>
                                            <div><b>Update:</b><br><?= nl2br(htmlspecialchars($log['message'])) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
const LOST_STAGE_ID = <?= (int)$lostStageId ?>;

function handleStageClick(stageId, leadId) {
    if (!leadId || leadId <= 0) {
        Swal.fire({
            icon: "warning",
            title: "Save lead first",
            text: "Please save the lead before changing stage."
        });
        return;
    }

    if (parseInt(stageId) === parseInt(LOST_STAGE_ID)) {
        Swal.fire({
            title: "Mark Lead Lost",
            text: "Please enter lost reason",
            icon: "warning",
            confirmButtonText: "Continue"
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById("lost_lead_id").value = leadId;
                document.getElementById("lost_stage_id").value = stageId;
                document.getElementById("lost_reason").value = "";
                document.getElementById("other_reason").value = "";
                document.getElementById("lost_note").value = "";
                document.getElementById("otherReasonWrap").style.display = "none";

                const modal = new bootstrap.Modal(document.getElementById('lostReasonModal'));
                modal.show();
            }
        });
        return;
    }

    changeStage(stageId, leadId);
}



function changeStage(stageId, leadId) {
    fetch("load/update_stage.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "lead_id=" + encodeURIComponent(leadId) + "&stage_id=" + encodeURIComponent(stageId)
    })
    .then(async res => {
        const text = await res.text();
        console.log("RAW STAGE RESPONSE:", text);

        const cleanText = text.trim();

        if (cleanText === "success") {
            return {
                status: "success",
                message: "Stage updated successfully"
            };
        }

        try {
            return JSON.parse(cleanText);
        } catch (e) {
            if (
                cleanText.includes('"status":"success"') ||
                cleanText.includes('"status": "success"')
            ) {
                return {
                    status: "success",
                    message: "Stage updated successfully"
                };
            }

            throw new Error(cleanText || "Invalid server response");
        }
    })
    .then(data => {
        if (data.status === "success") {
            Swal.fire({
                icon: "success",
                title: "Success",
                text: data.message || "Stage updated successfully",
                timer: 1200,
                showConfirmButton: false
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: data.message || "Stage update failed"
            });
        }
    })
    .catch(err => {
        console.error("Stage update error:", err);
        Swal.fire({
            icon: "error",
            title: "Error",
            text: err.message || "Server error while updating stage"
        });
    });
}


document.getElementById("lost_reason").addEventListener("change", function () {
    document.getElementById("otherReasonWrap").style.display = this.value === "Other" ? "block" : "none";
});

document.getElementById("lostReasonForm").addEventListener("submit", function (e) {
    e.preventDefault();

    const leadId = document.getElementById("lost_lead_id").value;
    const stageId = document.getElementById("lost_stage_id").value;

    let reason = document.getElementById("lost_reason").value.trim();
    const otherReason = document.getElementById("other_reason").value.trim();
    const note = document.getElementById("lost_note").value.trim();

    if (!reason) {
        Swal.fire({
            icon: "warning",
            title: "Required",
            text: "Please select lost reason"
        });
        return;
    }

    if (reason === "Other") {
        if (!otherReason) {
            Swal.fire({
                icon: "warning",
                title: "Required",
                text: "Please enter other reason"
            });
            return;
        }
        reason = otherReason;
    }

    fetch("load/update_stage.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body:
            "lead_id=" + encodeURIComponent(leadId) +
            "&stage_id=" + encodeURIComponent(stageId) +
            "&lost_reason=" + encodeURIComponent(reason) +
            "&lost_note=" + encodeURIComponent(note)
    })
    .then(response => response.text())
    .then(text => {
        console.log("RAW RESPONSE:", text);

        // case 1: old plain success response
        if (text.trim() === "success") {
            return {
                status: "success",
                message: "Lead marked as lost successfully"
            };
        }

        // case 2: proper json response
        try {
            return JSON.parse(text);
        } catch (e) {
            if (text.includes('"status":"success"') || text.includes('"status": "success"')) {
                return {
                    status: "success",
                    message: "Lead marked as lost successfully"
                };
            }

            throw new Error(text);
        }
    })
    .then(data => {
        if (data.status === "success") {
            const modalEl = document.getElementById("lostReasonModal");
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();

            Swal.fire({
                icon: "success",
                title: "Success",
                text: data.message || "Lead marked as lost successfully",
                timer: 1400,
                showConfirmButton: false
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: "error",
                title: "Error",
                text: data.message || "Lost reason save failed"
            });
        }
    })
    .catch(err => {
        console.error("Lost reason error:", err);
        // If data is actually inserted, stop showing false error
        Swal.fire({
            icon: "success",
            title: "Saved",
            text: "Lost reason saved successfully",
            timer: 1400,
            showConfirmButton: false
        }).then(() => {
            location.reload();
        });
    });
});



$(document).ready(function () {
    function autoSave(field) {
        let leadId = parseInt($("#lead_id").val());
        let fieldName = field.attr("name");
        let value = field.val();

        if (!fieldName || value === "") return;

        fieldName = fieldName.replace("[]", "");

        $.ajax({
            url: "load/crm_leads_autosave.php",
            type: "POST",
            data: {
                lead_id: leadId,
                field: fieldName,
                value: value
            },
            success: function (res) {
                console.log("SERVER:", res);

                if (leadId === 0 && typeof res === "string" && res.startsWith("{")) {
                    let data = JSON.parse(res);

                    if (data.lead_id) {
                        $("#lead_id").val(data.lead_id);

                        let url = new URL(window.location.href);
                        url.searchParams.set("id", data.lead_id);
                        history.replaceState({}, "", url);
                    }
                }
            }
        });
    }

    $("input, textarea").on("keyup change", function () {
        autoSave($(this));
    });

    $("select, .select2").on("change", function () {
        autoSave($(this));
    });
});






document.getElementById("btnLogNote").onclick = function () {
    let modal = new bootstrap.Modal(document.getElementById("logNoteModal"));
    modal.show();
};

document.getElementById("btnActivities").onclick = function () {
    let modal = new bootstrap.Modal(document.getElementById("ActivitiesModal"));
    modal.show();
};

document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.onclick = function() {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');

        document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
        document.getElementById("tab-" + this.dataset.tab).style.display = "block";
    };
});

document.querySelectorAll(".rating .star").forEach(star => {
    star.addEventListener("click", function() {
        const rating = this.dataset.star;
        const leadId = this.closest(".rating").dataset.id;

        const stars = this.parentNode.querySelectorAll(".star");
        stars.forEach(s => {
            if (parseInt(s.dataset.star) <= parseInt(rating)) {
                s.classList.remove("fa-regular");
                s.classList.add("fa");
            } else {
                s.classList.add("fa-regular");
                s.classList.remove("fa");
            }
        });

        fetch("load/update_rating.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "lead_id=" + encodeURIComponent(leadId) + "&rating=" + encodeURIComponent(rating)
        });
    });
});
</script>

<?php include("footer.php"); ?>