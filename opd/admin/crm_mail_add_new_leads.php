<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}
include("header.php");
checkPageAccess($conn, 'crm_mail_parser_leads', 'add');

$clinicId     = $_SESSION['clinicId'] ?? 0;
$clinic_name  = $_SESSION['clinic_name'] ?? 'Unknown Clinic';
$login_username = $_SESSION['username'];
$role = $_SESSION['role'] ?? '';
$clinic_logo  = "";
$leadId       = isset($_GET['id']) ? intval($_GET['id']) : 0;
$sourceId     = isset($_GET['source_id']) ? intval($_GET['source_id']) : 0;
$clinicId     = isset($_GET['clinic_id']) ? intval($_GET['clinic_id']) : 0;
$date = date('Y-m-d');

// ---------------- HANDLE ACTIVITY SAVE (INSERT / UPDATE) ----------------
if (
    isset($_POST['save_activity']) ||
    isset($_POST['save_mark_done']) ||
    isset($_POST['save_done_next'])
) {
    $activity_id   = isset($_POST['activity_id']) ? intval($_POST['activity_id']) : 0;
    $activity_type = $_POST['activity_type'] ?? '';
    $due_date      = $_POST['due_date'] ?? '';
    $summary       = $_POST['summary'] ?? '';
    $assigned_to   = $_POST['assigned_to'] ?? '';
    $note_text     = $_POST['note'] ?? '';
    $mark_as_done       = 0;
    $done_schedule_next = 0;
    if (isset($_POST['save_mark_done'])) {
        $mark_as_done = 1;
    }
    if (isset($_POST['save_done_next'])) {
        $done_schedule_next = 1;
    }

    // Escape values
    $activity_type = mysqli_real_escape_string($cmrleads, $activity_type);
    $due_date      = mysqli_real_escape_string($cmrleads, $due_date);
    $summary       = mysqli_real_escape_string($cmrleads, $summary);
    $assigned_to   = mysqli_real_escape_string($cmrleads, $assigned_to);
    $note_text     = mysqli_real_escape_string($cmrleads, $note_text);

    if ($activity_id > 0) {
            $sql = "
                UPDATE crm_schedule_activities SET
                    activity_type       = '$activity_type',
                    summary             = '$summary',
                    assigned_to         = '$assigned_to',
                    note                = '$note_text',
                    mark_as_done        = '$mark_as_done',
                    done_schedule_next  = '$done_schedule_next',
                    source_id           = '$sourceId',
                    clinic_id           = '$clinicId'
                WHERE id = '$activity_id' AND lead_id = '$leadId' AND source_id = '$sourceId' AND clinic_id = '$clinicId'";

    } else {
        
        $sql = "INSERT INTO `crm_schedule_activities`(`activity_type`, `due_date`, `summary`, `assigned_to`, `note`, `mark_as_done`, `done_schedule_next`, `lead_id`, `added_by`, `added_at`, `clinic_id`, `source_id`) VALUES ('$activity_type','$due_date','$summary','$assigned_to','$note_text','$mark_as_done','$done_schedule_next','$leadId','$login_username','$date','$clinicId','$sourceId')";
    }

    mysqli_query($cmrleads, $sql);

    echo "
<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
<script>
Swal.fire({
    title: 'Success!',
    text: 'Activity Saved Successfully',
    icon: 'success',
    confirmButtonText: 'OK'
}).then(() => {
    window.location.href = '?id=$leadId&source_id=$sourceId&clinic_id=$clinicId';
});
</script>";

}

// ---------------- HANDLE LOG NOTE SAVE (INSERT / UPDATE) ----------------
if (isset($_POST['logSave'])) {

    $lead_id      = intval($_POST['lead_id']);
    $note_id      = intval($_POST['note_id']);
    $subject      = mysqli_real_escape_string($cmrleads, $_POST['subject'] ?? '');
    $message      = mysqli_real_escape_string($cmrleads, $_POST['message'] ?? '');
    $load_template = mysqli_real_escape_string($cmrleads, $_POST['load_template'] ?? '');

    // -------- FILE UPLOAD HANDLING --------
    $attachmentName = "";

    if (!empty($_FILES['attachment']['name'])) {

        // Create folder if not exists
        if (!is_dir("upload")) {
            mkdir("upload", 0777, true);
        }

        $fileTmp  = $_FILES['attachment']['tmp_name'];
        $fileName = time() . "_" . basename($_FILES['attachment']['name']);

        $uploadPath = "upload/" . $fileName;
 
        if (move_uploaded_file($fileTmp, $uploadPath)) {
            $attachmentName = $fileName;
        }
    }

    if ($message === '') {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Note is empty!',
                text: 'Please write something before saving.'
            });
        </script>";
    } else {
        if ($note_id > 0) {
            $sql = "
                UPDATE crm_notes SET
                    subject       = '$subject',
                    message       = '$message',
                    template_name = '$load_template'
                    " . ($attachmentName ? ", attachment='$attachmentName'" : "") . "
                WHERE id = '$note_id' 
                  AND lead_id = '$lead_id'
            ";
        } else {
            $sql = "
                INSERT INTO crm_notes (lead_id, subject, message, template_name, attachment)
                VALUES ('$lead_id', '$subject', '$message', '$load_template', '$attachmentName')
            ";
        }
        mysqli_query($cmrleads, $sql);
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
        Swal.fire({
            icon: 'success',
            title: 'Note Saved!',
            text: 'Your note has been logged successfully.',
            confirmButtonText: 'OK'
        }).then(() => {
            window.location.href = '?id=$leadId&source_id=$sourceId&clinic_id=$clinicId';
        });
        </script>";
    }
}



// ---------------- FETCH LEAD ----------------
$lead = $cmrleads->query("
    SELECT l.*, s.source_name, s.platform 
    FROM crm_mail_parser_leads l
    LEFT JOIN crm_source_master s ON l.source_id = s.id
    WHERE l.id = $leadId 
      AND l.source_id = $sourceId 
      AND l.clinic_id = $clinicId
")->fetch_assoc();

// --------- FETCH LAST NOTE FOR THIS LEAD (FOR MODAL PREFILL) ----------
$note_id       = 0;
$note_subject  = "";
$note_message  = "";
$note_template = "";
$attachment    = "";

$noteRes = mysqli_query($cmrleads, "
    SELECT `id`, `lead_id`, `subject`, `message`, `template_name`, `clinic_id`, `attachment` FROM crm_notes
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

// ---------------- FETCH LAST ACTIVITY FOR THIS LEAD ----------------
$activity_id   = 0;
$activity_type = "";
$due_date      = "";
$summary       = "";
$assigned_to   = "";
$note_text     = "";

$actRes = $cmrleads->query("
    SELECT * FROM crm_schedule_activities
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

// ---------------- HELPER: TIME AGO FOR TIMELINE ----------------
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

<style>
    .page-title { font-size: 22px; font-weight: 700; margin-bottom: 10px; }
    .stage-bar { display: flex; gap: 10px; margin: 15px 0; }
    .stage-item {
        padding: 6px 16px;
        border-radius: 6px;
        border: 1px solid #ddd;
        cursor: pointer;
        background: #f4f5f7;
        font-size: 14px;
    }
    .stage-item.active { background: #3f51b5; color: white; }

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
</style>

<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i> Back</a>
        </div>

        <!-- Stage Bar -->
        <div class="stage-bar">
            <?php
            $stages = $cmrleads->query("SELECT * FROM crm_stage ORDER BY sequence ASC");
            while ($s = $stages->fetch_assoc()):
            ?>
            <div class="stage-item <?= ($lead['status'] == $s['id']) ? 'active' : '' ?>"
                 onclick="changeStage(<?= $s['id'] ?>, <?= $leadId ?>)">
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
                    <!-- LEAD FORM -->
                    <form method="POST" novalidate>
                        <input type="hidden" id="lead_id" value="<?= $leadId ?>">

                        <div class="row">
                            <!-- FULL NAME -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Full Name <span class="text-danger">*</span></h5>
                                    <input type="text" name="full_name"
                                           value="<?= htmlspecialchars($lead['full_name'] ?? '') ?>"
                                           required class="form-control">
                                </div>
                            </div>

                            <!-- EXPECTED REVENUE -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5>Expected Revenue</h5>
                                    <input type="text" class="form-control" name="expected_revenue"
                                           value="<?= htmlspecialchars($lead['expected_revenue'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- PROBABILITY -->
                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5>Probability</h5>
                                    <input type="text" class="form-control" name="probability"
                                           value="<?= htmlspecialchars($lead['probability'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- CUSTOMER -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Customer</h5>
                                    <input type="text" class="form-control" name="customer"
                                           value="<?= htmlspecialchars($lead['customer'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- CONTACT PERSON -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Contact Person</h5>
                                    <input type="text" class="form-control" name="contact_person"
                                           value="<?= htmlspecialchars($lead['contact_person'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- EMAIL -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Email</h5>
                                    <input type="text" class="form-control" name="email"
                                           value="<?= htmlspecialchars($lead['email'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- MOBILE -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Mobile</h5>
                                    <input type="text" class="form-control" name="phone"
                                           value="<?= htmlspecialchars($lead['phone'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- SALESPERSON (Multi) -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Salesperson</h5>
                                    <?php
                                    $savedSalespersons = [];
                                    if (!empty($lead['salesperson'])) {
                                        $savedSalespersons = json_decode($lead['salesperson'], true) ?: [];
                                    }
                                    ?>
                                    <select class="form-control select2" multiple name="salesperson[]"
                                            data-placeholder="Select Sales Person">
                                        <?php
                                        $sql = "SELECT name FROM res_users WHERE clinic_id='$clinicId' AND role='sales'";
                                        $res = mysqli_query($cmrleads, $sql);
                                        while ($row = mysqli_fetch_assoc($res)) {
                                            $name     = htmlspecialchars($row['name'], ENT_QUOTES);
                                            $selected = in_array($row['name'], $savedSalespersons) ? 'selected' : '';
                                            echo "<option value='$name' $selected>$name</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <!-- EXPECTED CLOSING -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Expected Closing</h5>
                                    <input type="date" class="form-control" name="closing_date"
                                           value="<?= htmlspecialchars($lead['closing_date'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- PROJECT -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Project</h5>
                                    <input type="text" class="form-control" name="project"
                                           value="<?= htmlspecialchars($lead['project'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- BRANCH PIN -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Branch Pin</h5>
                                    <input type="text" class="form-control" name="branch_pin"
                                           value="<?= htmlspecialchars($lead['branch_pin'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- PARENT ID -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Parent ID</h5>
                                    <input type="text" class="form-control" name="parent_id"
                                           value="<?= htmlspecialchars($lead['parent_id'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- TAGS (Multi) -->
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
                                        $sql = "SELECT name FROM res_users WHERE clinic_id='$clinicId'";
                                        $res = mysqli_query($cmrleads, $sql);
                                        while ($row = mysqli_fetch_assoc($res)) {
                                            $name     = htmlspecialchars($row['name'], ENT_QUOTES);
                                            $selected = in_array($row['name'], $savedTags) ? 'selected' : '';
                                            echo "<option value='$name' $selected>$name</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <!-- RATING -->
                            <div class="col-md-6">
                                <div class="form-group">
                                    <h5>Rating</h5>
                                    <div class="rating" data-id="<?= $leadId ?>">
                                        <?php
                                        $currentRating = (int)($lead['rating'] ?? 0);
                                        for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fa<?= ($i <= $currentRating) ? '' : '-regular' ?> fa-star star"
                                               data-star="<?= $i ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </form>

                    <!-- TABS -->
                    <div class="tab-container">
                        <div class="tab-buttons">
                            <div class="tab-btn active" data-tab="notes">Internal Notes</div>
                            <div class="tab-btn" data-tab="extra">Extra Information</div>
                            <div class="tab-btn" data-tab="facebook">Facebook Info</div>
                        </div>

                        <div class="tab-content" id="tab-notes">
                            <?php
                            $cleanMessage = $lead['message'] ?? '';
                            $cleanMessage = strip_tags($cleanMessage, '<br>');  // allow <br> only
                            $cleanMessage = str_replace(['<br>', '<br/>', '<br />'], "\n", $cleanMessage);
                            ?>
                            <textarea name="message" id="messageField" class="form-control" rows="6"><?= trim($cleanMessage) ?></textarea>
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

                    <!-- CHATTER + ACTIVITIES -->
                    <div class="main-card" style="margin-top: 20px;">
                        <div class="d-flex align-items-center mb-3">
                            <button class="btn btn-primary btn-sm me-2" id="btnMessage">Send message</button>
                            <button class="btn btn-secondary btn-sm me-2" id="btnLogNote">Log note</button>
                            <button class="btn btn-outline-dark btn-sm" id="btnActivities">Activities</button>
                        </div>
                        <hr>

                        <h6 class="text-center text-muted mb-4">Today</h6>

                        <!-- LOG NOTE MODAL -->
                        <div class="modal fade" id="logNoteModal">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">

                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="lead_id" value="<?= $leadId ?>">
                                        <input type="hidden" name="note_id" value="<?= $note_id ?>">

                                        <div class="modal-header">
                                            <h5 class="modal-title">Log note</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body">
                                            <label class="form-label">Subject</label>
                                            <input type="text"
                                                   id="noteSubject"
                                                   name="subject"
                                                   class="form-control mb-3"
                                                   value="<?= htmlspecialchars($note_subject) ?>">

                                            <label class="form-label">Type "/" for commands</label>
                                            <textarea id="noteMessage"
                                                      class="form-control"
                                                      name="message"
                                                      rows="6"><?= htmlspecialchars($note_message) ?></textarea>
                                                      
                                            <div class="mt-3">
                                                <label class="form-label">Attachment</label>
                                            
                                                <input type="file" name="attachment" id="activityAttachment" class="d-none">
                                            
                                                <button type="button" class="btn btn-light btn-sm"
                                                        onclick="document.getElementById('activityAttachment').click()">
                                                    <i class="fa fa-paperclip"></i> Upload File
                                                </button>
                                                <?php if (!empty($attachment)): ?>
                                                    <a href="upload/<?php echo htmlspecialchars($attachment) ?>" 
                                                       target="_blank"
                                                       class="btn btn-outline-primary btn-sm mt-2">
                                                        <i class="fa fa-download"></i> Download Existing Attachment
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                            <br>

                                            <label>Load template</label>
                                            <input type="text"
                                                   class="form-control"
                                                   name="load_template"
                                                   placeholder="Select preload template"
                                                   value="<?= htmlspecialchars($note_template) ?>">
                                        </div>

                                        <div class="modal-footer">
                                            <button class="btn btn-success" name="logSave" type="submit">Log</button>
                                            <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Discard</button>
                                        </div>
                                    </form>

                                </div>
                            </div>
                        </div>

                        <!-- ACTIVITIES MODAL (LAST ACTIVITY PREFILLED) -->
                        <div class="modal fade" id="ActivitiesModal">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Schedule Activities</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <form method="POST" enctype="multipart/form-data">
                                            <input type="hidden" name="activity_id" value="<?= $activity_id ?>">
                                            <div class="row mb-3">
                                                <!-- Activity Type -->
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

                                                <!-- Due Date -->
                                                <div class="col-md-6">
                                                    <label class="form-label">Due Date</label>
                                                    <input type="datetime-local" name="due_date" class="form-control"
                                                           value="<?= !empty($due_date) ? date('Y-m-d\TH:i', strtotime($due_date)) : '' ?>">
                                                </div>

                                                <!-- Summary -->
                                                <div class="col-md-6">
                                                    <label class="form-label">Summary</label>
                                                    <input type="text" name="summary" class="form-control"
                                                           value="<?= htmlspecialchars($summary) ?>">
                                                </div>
                                                <!-- Assigned To -->
                                                <div class="col-md-6">
                                                    <label class="form-label">Assigned To</label>
                                                    <select name="assigned_to" class="form-control select">
                                                        <option value="">Select User</option>
                                                        <?php
                                                            $sqlU = "SELECT id, name FROM res_users WHERE clinic_id='$clinicId'";
                                                            $resU = mysqli_query($cmrleads, $sqlU);
                                                            while ($u = mysqli_fetch_assoc($resU)) {
                                                                $sel = ($u['id'] == $assigned_to) ? "selected" : "";
                                                                echo "<option value='{$u['id']}' $sel>{$u['name']}</option>";
                                                            }
                                                        ?>
                                                    </select>
                                                </div>

                                                <!-- Note -->
                                                <div class="col-md-12">
                                                    <label class="form-label">Description / Note</label>
                                                    <textarea name="note" class="form-control" rows="5"><?= htmlspecialchars($note_text) ?></textarea>
                                                </div>
                                            </div>

                                            <div class="modal-footer">
                                                <button class="btn btn-success btn-sm" name="save_activity" type="submit">
                                                    Save
                                                </button>
                                                <button class="btn btn-success btn-sm" name="save_mark_done" type="submit">
                                                    Schedule & Mark as Done
                                                </button>
                                                <button class="btn btn-success btn-sm" name="save_done_next" type="submit">
                                                    Done & Schedule Next
                                                </button>
                                                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                                                    Cancel
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>


                        <!-- ACTIVITY / NOTES TIMELINE -->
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

                    </div> <!-- main-card -->
                </div> <!-- box-body -->
            </div> <!-- box -->
        </section>
    </div>
</div>

<script>
// AUTO-SAVE LEAD FIELDS
$(document).ready(function () {
    function autoSave(field) {
        let leadId    = $("#lead_id").val();
        let fieldName = field.attr("name");
        let value     = field.val();

        if (!fieldName) return;

        if (field.prop("multiple")) {
            value = field.val();
        }

        $.ajax({
            url: "load/crm_mail_auto_save_leads.php",
            type: "POST",
            data: {
                lead_id: leadId,
                field: fieldName.replace("[]",""),
                value: value
            },
            success: function () {
                console.log("Saved:", fieldName, value);
            }
        });
    }

    $("input, textarea").on("keyup change", function () {
        autoSave($(this));
    });

    $("select").on("change", function () {
        autoSave($(this));
    });

    $(".select2").on("change select2:select select2:unselect", function () {
        autoSave($(this));
    });
});

// Open Log Note Modal
document.getElementById("btnLogNote").onclick = function () {
    let modal = new bootstrap.Modal(document.getElementById("logNoteModal"));
    modal.show();
};

// Open Activities Modal
document.getElementById("btnActivities").onclick = function () {
    let modal = new bootstrap.Modal(document.getElementById("ActivitiesModal"));
    modal.show();
};

document.getElementById("activityAttachment").addEventListener("change", function() {
    document.getElementById("activityFileName").innerHTML = this.files[0].name;
});


// Tabs
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.onclick = function() {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');

        document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
        document.getElementById("tab-" + this.dataset.tab).style.display = "block";
    };
});

// Change Stage
function changeStage(stageId, leadId) {
    fetch("load/mail_crm_update_stage.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "lead_id=" + leadId + "&stage_id=" + stageId
    })
    .then(r => r.text())
    .then(() => {
        location.reload();
    });
}

// Rating click
document.querySelectorAll(".rating .star").forEach(star => {
    star.addEventListener("click", function() {
        const rating = this.dataset.star;
        const leadId = this.closest(".rating").dataset.id;

        const stars = this.parentNode.querySelectorAll(".star");
        stars.forEach(s => {
            if (s.dataset.star <= rating) {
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
            body: "lead_id=" + leadId + "&rating=" + rating
        });
    });
});
</script>

<?php include("footer.php"); ?>
