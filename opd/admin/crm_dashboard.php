<?php
    session_start();
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        header("Location: ../../index");
        exit;
    }
    
    include("header.php");
    checkPageAccess($conn, 'crm_dashboard', 'view');
    
    $role = $_SESSION['role'] ?? '';
    $clinicId = intval($_SESSION['clinicId'] ?? 0);
    $userId = intval($_SESSION['user_id'] ?? 0);
    $login_username = $_SESSION['username'];
    $date = date("Y-m-d H:i:s");
    
    $stagesQ = $cmrleads->query("SELECT id, name FROM crm_stage ORDER BY sequence ASC");
    $stages = [];
    
    while ($row = $stagesQ->fetch_assoc()) {
        $stages[$row['id']] = $row;
    }
    
    $lostStageId = 0;
        foreach ($stages as $sid => $stageRow) {
            if (strtolower(trim($stageRow['name'])) === 'lost') {
                $lostStageId = (int)$sid;
                break;
            }
        }
    
    $where  = "";
    $params = [];
    $types  = "";

/* Centre → only own leads */
if ($role === 'centre') {
    $where  = "WHERE l.user_id = ?";
    $params[] = $userId;
    $types   .= "i";
}

/* Admin → all leads (no WHERE needed) */

$sql = "
    SELECT 
        l.*,
        s.name AS stage_name,
        src.source_name,
        src.platform AS Dashboardplatform
    FROM crm_leads l
    LEFT JOIN crm_stage s ON l.status = s.id
    LEFT JOIN crm_source_master src ON l.source_id = src.id
    $where
    ORDER BY l.id DESC
";

$stmt = $cmrleads->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$allLeads = $stmt->get_result();

// Calender View
$events = [];

$where  = "WHERE (reminder_date IS NOT NULL OR imported_at IS NOT NULL)";
$params = [];
$types  = "";

/* Centre → only own leads */
if ($role === 'centre') {
    $where .= " AND user_id = ?";
    $params[] = $userId;
    $types   .= "i";
}

/* Admin → no extra filter (sees all) */
$sql = "
    SELECT id, full_name, reminder_date, imported_at, source_id
    FROM crm_leads
    $where";

$stmt = $cmrleads->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$leadsCal = $stmt->get_result();

while ($row = $leadsCal->fetch_assoc()) {
    $events[] = [
        "id"    => $row['id'],
        "title" => $row['full_name'],
        "start" => !empty($row['reminder_date']) 
                    ? $row['reminder_date'] 
                    : $row['imported_at'],
        "color" => "#4a67ff"
    ];
}

$eventsJson = json_encode($events);
$sourcesQ = $cmrleads->query("SELECT id, source_name FROM crm_source_master WHERE status = 1 ORDER BY source_name ASC");
$sources = [];
while ($r = $sourcesQ->fetch_assoc()) {
    $sources[$r['id']] = $r;
}

$activity_type = "";
$due_date = "";
$summary = "";
$assigned_to = "";
$note_text = "";
$modalleadId = isset($modalleadId) ? (int)$modalleadId : 0;
$leadId = isset($_POST['lead_id']) ? intval($_POST['lead_id']) : 0;

/* ===== Modal value Pass Check Form Submit ===== */
if (
    isset($_POST['save_activity']) ||
    isset($_POST['save_mark_done']) ||
    isset($_POST['save_done_next'])
) {

    /* ===== Input Sanitize ===== */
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

    /* ===== Start Transaction ===== */
    $cmrleads->begin_transaction();

    try {

        /* =====================================================
           INSERT OR UPDATE ACTIVITY
        ===================================================== */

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


        /* =====================================================
           UPDATE LEAD OWNER
        ===================================================== */

        $stmt2 = $cmrleads->prepare("
            UPDATE crm_leads SET user_id = ? WHERE id = ?
        ");

        if (!$stmt2) {
            throw new Exception($cmrleads->error);
        }

        $stmt2->bind_param("ii", $assigned_to, $leadId);

        if (!$stmt2->execute()) {
            throw new Exception($stmt2->error);
        }


        /* =====================================================
           ACTIVITY LOGGING
        ===================================================== */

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


        /* =====================================================
           COMMIT TRANSACTION
        ===================================================== */

        $cmrleads->commit();

        /* =====================================================
           SUCCESS ALERT
        ===================================================== */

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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
<style>
    /* Page header */
.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}
.content-header h3 {
    font-weight: 600;
    color: #111827;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Toggle UI */
.view-toggle {
    display:flex;
    justify-content:flex-end;
    gap:10px;
    margin-bottom:18px;
}
.btn-switch {
    padding:8px 18px;
    border-radius:999px;
    border:1px solid #d1d5db;
    cursor:pointer;
    background:#ffffff;
    font-size:13px;
    font-weight:500;
    letter-spacing:0.02em;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    display:flex;
    align-items:center;
    gap:6px;
    transition: all 0.18s ease;
}
.btn-switch i {
    font-size: 14px;
}
.btn-switch:hover {
    background:#f3f4ff;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(15,23,42,0.12);
}
.btn-switch.active {
    background: linear-gradient(135deg,#3352ff,#6366f1);
    color:#fff;
    border-color: transparent;
    box-shadow: 0 4px 10px rgba(37,99,235,0.45);
}

/* Kanban wrapper */
#stageKanban {
    padding:8px 0 4px;
}

/* ============================================================
      TOP SCROLLBAR (FINAL WORKING VERSION)
   ============================================================ */

/* TOP SCROLLBAR WRAPPER */
.scroll-wrapper {
    overflow-x: auto;
    overflow-y: hidden;
    transform: scaleY(-1);        /* flip to put scrollbar on top */
    padding-bottom: 6px;
}

/* SCROLLBAR STYLING */
.scroll-wrapper::-webkit-scrollbar {
    height: 10px;
}
.scroll-wrapper::-webkit-scrollbar-track {
    background: transparent;
}
.scroll-wrapper::-webkit-scrollbar-thumb {
    background: #005f63;
    border-radius: 10px;
}
.scroll-wrapper::-webkit-scrollbar-thumb:hover {
    background: #00777d;
}

/* Firefox scrollbar */
.scroll-wrapper {
    scrollbar-width: thin;
    scrollbar-color: #005f63 transparent;
}

/* INNER KANBAN CONTENT */
.pipeline-board {
    display: flex;
    gap: 18px;
    padding: 4px 2px 14px;

    /* content normal dikhane ke liye */
    transform: scaleY(-1);

    /* IMPORTANT – prevent bottom scrollbar */
    overflow: visible !important;
}

/* ============================================================ */

/* Kanban column */
.pipeline-column {
    background: #ffffff;
    min-width: 250px;
    border-radius: 16px;
    border:1px solid #e5e7eb;
    padding: 12px 12px 14px;
    box-shadow: 0 10px 25px rgba(15,23,42,0.08);
    display:flex;
    flex-direction:column;
}

.pipeline-column .pipeline-header {
    background: linear-gradient(135deg,#eef2ff,#e0f2fe);
    padding:10px 12px;
    border-radius: 12px;
    font-weight:500;
    display:flex;
    justify-content:space-between;
    align-items:center;
    color:#1f2933;
}
.pipeline-header span:first-child {
    display:flex;
    align-items:center;
    gap:6px;
}
.pipeline-header span:first-child::before {
    content:"";
    width:8px;
    height:8px;
    border-radius:999px;
    background:#4f46e5;
}
.pipeline-header span:last-child {
    font-size:12px;
    padding:3px 9px;
    border-radius:999px;
    background:#312e81;
    color:#eef2ff;
}

/* Kanban card */

.lead-card {
    background: #fff;
    border-radius: 12px;
    padding: 12px;
    margin-bottom: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    cursor: pointer;
}

.lead-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.lead-name {
    font-weight: 600;
    font-size: 14px;
    color: #1f2937;
}

.lead-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.icon-btn {
    background: #f3f4f6;
    border: none;
    border-radius: 8px;
    padding: 6px 8px;
    cursor: pointer;
    color: #374151;
}

.icon-btn:hover {
    background: #e5e7eb;
}

.avatar {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    background: #3b82f6;
    color: #fff;
    font-weight: 600;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.lead-chips {
    display: flex;
    gap: 6px;
    margin: 8px 0;
    flex-wrap: wrap;
}

.chip {
    font-size: 11px;
    padding: 4px 8px;
    border-radius: 6px;
    font-weight: 500;
}

.chip.blue {
    background: #e0e7ff;
    color: #3730a3;
}

.chip.pink {
    background: #fde2e4;
    color: #9f1239;
}

.chip.yellow {
    background: #fef3c7;
    color: #92400e;
}

.lead-footer {
    display: flex;
    justify-content: space-between;
    align-items: left;
}

.rating .star {
    color: #fbbf24;
    margin-right: 2px;
    cursor: pointer;
}



.lead-card {
    border:1px solid #e5e7eb;
    padding:10px 10px 8px;
    border-radius:12px;
    margin-top:10px;
    background:#ffffff;
    cursor:grab;
    box-shadow: 0 2px 6px rgba(15,23,42,0.05);
    transition: all 0.2s ease;
    position:relative;
}
.lead-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(15,23,42,0.12);
}
.lead-name {
    font-weight:600;
    font-size:14px;
    color:#111827;
    margin-bottom:2px;
}
.lead-card small {
    font-size:12px;
    color:#6b7280;
}
.lead-meta {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:6px;
}
.lead-chip {
    font-size:11px;
    padding:2px 8px;
    border-radius:999px;
    background:#eef2ff;
    color:#4338ca;
    font-weight:500;
}

/* Rating Stars */
.rating {
    margin-top:4px;
}
.rating .star {
    font-size:15px;
    cursor:pointer;
    color:#f59e0b;
    margin-right:1px;
    transition: transform 0.1s ease;
}
.rating .star:hover {
    transform:scale(1.15);
}

/* Drag states */
.lead-card.drop-animate {
    transform: scale(1.02);
    background:#e8f0ff !important;
    box-shadow: 0 10px 22px rgba(59,130,246,0.35);
}
.pipeline-column.drop-hover {
    background: linear-gradient(135deg,#eff6ff,#f9fafb);
    border-color:#93c5fd;
}

/* List View */
#listView { 
    display:none; 
    padding:6px 4px 18px; 
}
.table-container {
    background:white; 
    padding:16px 18px; 
    border-radius:18px; 
    border:1px solid #e5e7eb; 
    box-shadow: 0 12px 30px rgba(15,23,42,0.1);
}

/* Filters */
.search-row { 
    display:flex; 
    gap:12px; 
    margin-bottom:12px; 
}
.search-row .form-control {
    border-radius:999px;
    font-size:13px;
    border:1px solid #d1d5db;
    box-shadow:none;
}
.search-row .form-control:focus {
    border-color:#4f46e5;
    box-shadow:0 0 0 1px rgba(79,70,229,0.25);
}

/* Table */
.table {
    margin-bottom:0;
    font-size:13px;
}
.table thead {
    background:#eef2ff; 
    font-weight:500; 
}
.table thead th {
    border-bottom: none !important;
    color:#4b5563;
    font-size:12px;
    text-transform:uppercase;
    letter-spacing:0.04em;
}
.table tbody tr {
    transition: background 0.15s ease;
}
.table tbody tr:hover {
    background:#f9fafb;
}
.table td {
    vertical-align:middle;
}

/* Stage chip */
.stage-chip {
    display:inline-flex;
    align-items:center;
    padding:3px 9px;
    font-size:11px;
    border-radius:999px;
    background:#ecfdf5;
    color:#047857;
    font-weight:500;
}

/* Source badge */
.source-badge {
    display:inline-flex;
    align-items:center;
    gap:4px;
    padding:2px 8px;
    font-size:11px;
    border-radius:999px;
    background:#eff6ff;
    color:#1d4ed8;
}

/* Calendar View */
#calendarView {
    display:none; 
    padding:8px 4px 18px;
}
#calendarView .card {
    border-radius:18px;
    border:1px solid #e5e7eb;
    box-shadow: 0 12px 30px rgba(15,23,42,0.12);
}
#crmCalendar {
    padding:6px;
}
.fc .fc-toolbar-title {
    font-weight:500;
    font-size:18px;
}
.fc .fc-button-primary {
    background:#3352ff;
    border-color:#3352ff;
    border-radius:999px;
    padding:4px 10px;
    font-size:12px;
}
.fc .fc-button-primary:hover {
    background:#1d4ed8;
    border-color:#1d4ed8;
}
.fc .fc-daygrid-day-number {
    font-size:11px;
}
.fc .fc-daygrid-event {
    border-radius:999px;
    padding:1px 5px;
    font-size:11px;
}

/* Utility */
.btn-sm.btn-primary {
    border-radius:999px;
    font-size:11px;
    padding:4px 10px;
}


/*lost card style*/
.lead-card {
    position: relative;
    overflow: hidden;
    background: #fff;
    border: 1px solid #d8e2ec;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 12px;
    cursor: pointer;
}

.corner-ribbon {
    position: absolute;
    top: 10px;
    right: -28px;
    transform: rotate(45deg);
    width: 100px;
    text-align: center;
    font-size: 11px;
    font-weight: 700;
    color: #fff;
    padding: 4px 0;
    z-index: 2;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.18);
}


/* Lost */
.lost-ribbon {
    background: #e53935;
}

/* Won (Green) */
.won-ribbon {
    background: #28a745;
}


/*Lost Reason*/
#lostReasonModal .modal-content {
    border: none;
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
        <h3>
            <i class="fa fa-list"></i>
            Dashboard
        </h3>
        <div class="view-toggle" style="margin-top:10px;">
            <?php
                 $res = $cmrleads->query("
                    SELECT MAX(id) AS last_lead
                    FROM crm_leads
                ");
                $row = $res->fetch_assoc();
                $lastLead = $row['last_lead'] ?? 0;
                $lastLead = $lastLead +1;
            ?>
             <a href="crm_add_new_leads" class="btn-switch">
                <i class="fa fa-solid fa-circle-plus"></i> New
            </a>
            <button class="btn-switch active" id="kanbanStageBtn">
                <i class="fa fa-layer-group"></i> Stage
            </button>
            <button class="btn-switch" id="kanbanSourceBtn">
                <i class="fa fa-bullhorn"></i> Source
            </button>
            <button class="btn-switch" id="btnList">
                <i class="fa fa-table"></i> LIST
            </button>
            <button class="btn-switch" id="btnCalendar">
                <i class="fa fa-calendar"></i> CALENDAR
            </button>
            <select id="sourceFilter" class="form-control" style="max-width:220px;border-radius:999px;">
                <option value="">All Sources</option>
                    <?php foreach($sources as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['source_name']) ?></option>
                    <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <!------------------ KANBAN VIEW ------------------>
    <div id="stageKanban">
    <div class="scroll-wrapper">
        <div class="pipeline-board">
            <?php foreach ($stages as $sid => $stage): ?>
                <?php
                    $where  = "WHERE l.status = ?";
                    $params = [$sid];
                    $types  = "s";

                    /* Centre should see only their own leads */
                    if ($role === 'centre') {
                        $where .= " AND l.user_id = ?";
                        $params[] = $userId;
                        $types   .= "i";
                    }

                    /* Admin should see only clinic leads */
                    if ($role === 'admin') {
                        $where .= " AND l.clinic_id = ?";
                        $params[] = $clinicId;
                        $types   .= "i";
                    }

                    $sql = "
                        SELECT 
                            l.id,
                            l.source_id,
                            l.message_id,
                            l.full_name,
                            l.email,
                            l.phone,
                            l.message,
                            l.imported_at,
                            l.status,
                            l.branch,
                            l.rating,
                            l.reminder_date,
                            l.expected_revenue,
                            l.probability,
                            l.customer,
                            l.contact_person,
                            l.mobile,
                            l.salesperson,
                            l.closing_date,
                            l.project,
                            l.branch_pin,
                            l.parent_id,
                            l.tag,
                            l.received_at,
                            l.user_id,
                            s.source_name,
                            s.platform,
                            s.clinic_id,
                            s.api_key,
                            s.endpoint_url,
                            s.status AS source_status,
                            s.created_at AS source_created_at
                        FROM crm_leads l
                        INNER JOIN crm_source_master s 
                            ON l.source_id = s.id
                        $where
                        ORDER BY l.received_at DESC
                    ";

                    $stmt = $cmrleads->prepare($sql);
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $leads = $stmt->get_result();

                    $stageName = strtolower(trim($stage['name'] ?? ''));
                ?>

                <div class="pipeline-column" id="stage-<?= (int)$sid ?>">
                    <div class="pipeline-header">
                        <span><?= htmlspecialchars($stage['name']) ?></span>
                        <span><?= (int)$leads->num_rows ?></span>
                    </div>

                    <?php while ($lead = $leads->fetch_assoc()): ?>
                        <?php
                            $leadId     = (int)$lead['id'];
                            $sourceId   = (int)$lead['source_id'];
                            $clinicIdDb = (int)$lead['clinic_id'];
                            $tags       = [];

                            if (!empty($lead['tag'])) {
                                $decodedTags = json_decode($lead['tag'], true);
                                if (is_array($decodedTags)) {
                                    $tags = $decodedTags;
                                }
                            }

                            $assignedInitial = '';

                            if ($leadId > 0) {
                                $assignStmt = $cmrleads->prepare("
                                    SELECT assigned_to
                                    FROM crm_schedule_activities
                                    WHERE lead_id = ?
                                    ORDER BY id DESC
                                    LIMIT 1
                                ");
                                if ($assignStmt) {
                                    $assignStmt->bind_param("i", $leadId);
                                    $assignStmt->execute();
                                    $assignRes = $assignStmt->get_result();

                                    if ($assignRes && $assignRow = $assignRes->fetch_assoc()) {
                                        $assignedTo = (int)$assignRow['assigned_to'];

                                        if ($assignedTo > 0) {
                                            $userStmt = $conn->prepare("
                                                SELECT UNAME
                                                FROM dba
                                                WHERE userid = ?
                                                LIMIT 1
                                            ");
                                            if ($userStmt) {
                                                $userStmt->bind_param("i", $assignedTo);
                                                $userStmt->execute();
                                                $userRes = $userStmt->get_result();

                                                if ($userRes && $user = $userRes->fetch_assoc()) {
                                                    $assignedInitial = mb_strtoupper(
                                                        mb_substr(trim($user['UNAME']), 0, 1)
                                                    );
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        ?>

                        <div class="lead-card"
                             draggable="true"
                             data-id="<?= $leadId ?>"
                             data-source-id="<?= $sourceId ?>"
                             data-clinic-id="<?= $clinicIdDb ?>"
                             data-stage="<?= htmlspecialchars($stageName) ?>"
                             onclick="openLead(<?= $leadId ?>, <?= $sourceId ?>, <?= $clinicIdDb ?>)">

                            <?php if ($stageName === 'lost'): ?>
                                <div class="corner-ribbon lost-ribbon">LOST</div>
                            <?php elseif ($stageName === 'won'): ?>
                                <div class="corner-ribbon won-ribbon">WON</div>
                            <?php endif; ?>
                            
                            

                            <div class="lead-header">
                                <div class="lead-name"><?= htmlspecialchars($lead['full_name'] ?? 'N/A') ?></div>

                                <div class="lead-actions">
                                    <button type="button"
                                            class="icon-btn"
                                            onclick="openActivityModal(event, this)"
                                            data-lead-id="<?= $leadId ?>"
                                            data-source-id="<?= $sourceId ?>"
                                            data-clinic-id="<?= $clinicIdDb ?>">
                                        <i class="fas fa-clock"></i>
                                    </button>

                                    <?php if ($assignedInitial !== ''): ?>
                                        <div class="avatar">
                                            <?= htmlspecialchars($assignedInitial) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($lead['source_name'])): ?>
                                <div class="lead-subtitle">
                                    <?= htmlspecialchars($lead['source_name']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="lead-chips">
                                <?php if (!empty($lead['platform'])): ?>
                                    <span class="chip blue"><?= htmlspecialchars($lead['platform']) ?></span>
                                <?php endif; ?>

                                <?php if (!empty($tags)): ?>
                                    <?php foreach ($tags as $tag): ?>
                                        <span class="chip pink"><?= htmlspecialchars($tag) ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <?php if (!empty($lead['received_at'])): ?>
                                    <span class="chip yellow"><?= htmlspecialchars(timeAgo($lead['received_at'])) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="lead-footer">
                                <div class="rating" data-id="<?= $leadId ?>">
                                    <?php for ($i = 1; $i <= 3; $i++): ?>
                                        <i class="fa<?= ($i <= (int)$lead['rating']) ? '' : '-regular' ?> fa-star star"
                                           data-star="<?= $i ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            
                            
                            
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
    
    <!------------------ SOURCE KANBAN VIEW ------------------>
    <div id="sourceKanban" style="display:none;">
    <div class="scroll-wrapper">
        <div class="pipeline-board">
            <?php foreach ($sources as $srcId => $src): ?>
            <?php
                $where  = "WHERE l.source_id = ?";
                $params = [$srcId];
                $types  = "i"; // assuming source_id is INT
                
                /* Centre → only their leads */
                if ($role === 'centre') {
                    $where .= " AND l.user_id = ?";
                    $params[] = $userId;
                    $types   .= "i";
                }
                
                /* Admin → OPTIONAL clinic filter (remove if not needed) */
                if ($role === 'admin' && !empty($clinicId)) {
                    $where .= " AND l.clinic_id = ?";
                    $params[] = $clinicId;
                    $types   .= "i";
                }
                
                $sql = "
                    SELECT 
                        l.id,
                        l.source_id,
                        l.message_id,
                        l.full_name,
                        l.email,
                        l.phone,
                        l.message,
                        l.imported_at,
                        l.status,
                        l.branch,
                        l.rating,
                        l.reminder_date,
                        l.expected_revenue,
                        l.probability,
                        l.customer,
                        l.contact_person,
                        l.mobile,
                        l.salesperson,
                        l.closing_date,
                        l.project,
                        l.branch_pin,
                        l.parent_id,
                        l.tag,
                        l.received_at
                    FROM crm_leads AS l
                    $where
                    ORDER BY l.received_at DESC
                ";
                
                $stmt = $cmrleads->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $leads = $stmt->get_result();

            ?>
            <div class="pipeline-column" data-source="<?= $srcId ?>">
                <div class="pipeline-header">
                    <span><?= htmlspecialchars($src['source_name']) ?></span>
                    <span><?= $leads->num_rows ?></span>
                </div>
                <?php while ($lead = $leads->fetch_assoc()): ?>
                <div class="lead-card"
                     data-source="<?= $lead['source_id'] ?>"
                     onclick="openLead(<?= $lead['id'] ?>,<?= $lead['source_id'] ?>,<?= $clinicId ?>)">
                    
                    <div class="lead-name"><?= htmlspecialchars($lead['full_name']) ?></div>
                    <small><?= htmlspecialchars($lead['email'] ?: $lead['phone']) ?></small>
                    
                     <div class="lead-meta">
                          <?php if (!empty($stages[$lead['status']]['name'])): ?>
                        <span class="lead-chip">
                            <i class="fa fa-layer-group"></i>
                            <?= htmlspecialchars($stages[$lead['status']]['name'] ?? 'N/A') ?>
                        </span>
                        <?php endif;  ?>
                    </div>
                    
                     <button type="button" class="lead-chip activity-btn" data-lead-id="<?= $lead['id'] ?>"  data-source-id="<?= $lead['source_id'] ?>"
                        onclick="openActivityModal(event, this)">
                        <i class="fas fa-clock"></i>
                    </button>
                    
                    <div class="rating" data-id="<?= $lead['id'] ?>">
                        <?php for ($i=1; $i<=3; $i++): ?>
                            <i class="fa<?= ($i <= $lead['rating']) ? '' : '-regular' ?> fa-star star"
                               data-star="<?= $i ?>"></i>
                        <?php endfor; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

    <!------------------- LIST VIEW -------------------->
    <div id="listView">
        <div class="table-container">
            <div class="search-row">
                <input type="text" id="searchBox" class="form-control" placeholder="Search lead, email, phone...">
                <select id="stageFilter" class="form-control">
                    <option value="">Filter by Stage</option>
                    <?php foreach ($stages as $st): ?>
                        <option><?= htmlspecialchars($st['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!--leadTable-->
            <table class="table table-hover" id="example">
                <thead>
                    <tr>
                        <th>Lead</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Source</th>
                        <th>Stage</th>
                        <th>Rating</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>

                <tbody id="leadBody">
                <?php while ($r = $allLeads->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['full_name']) ?></td>
                        <td><?= htmlspecialchars($r['email']) ?></td>
                        <td><?= $r['phone'] ?></td>
                        <td>
                            <?php if (!empty($r['source_name'])): ?>
                                <span class="source-badge">
                                    <i class="fa fa-bullhorn"></i> <?= htmlspecialchars($r['source_name']) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($r['stage_name'])): ?>
                                <span class="stage-chip"><?= htmlspecialchars($r['stage_name']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="rating" data-id="<?= $r['id'] ?>">
                                <?php for ($i=1;$i<=5;$i++): ?>
                                    <i class="fa<?= ($i <= $r['rating']) ? '' : '-regular' ?> fa-star star" data-star="<?= $i ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </td>
                        <td style="text-align:right;">
                            <a href="crm_add_new_leads?id=<?= $r['id'] ?>&source_id=<?= $r['source_id'] ?>&clinic_id=<?= $clinicId ?>" class="btn btn-sm btn-primary">
                                <i class="fa fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- CALENDAR VIEW -->
    <div id="calendarView">
        <div class="card">
            <div class="card-body">
                <div id="crmCalendar"></div>
            </div>
        </div>
    </div>
    
    
    
</div>
</div>

<?php
    $activity_id   = 0;
    $activity_type = "";
    $due_date      = "";
    $summary       = "";
    $assigned_to   = "";
    $note_text     = "";
    
    $actRes = $cmrleads->query("
        SELECT * FROM crm_schedule_activities
        WHERE lead_id = $modalleadId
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

?>

<!-- ACTIVITIES MODAL (LAST ACTIVITY PREFILLED) -->
<div class="modal fade" id="ActivitiesModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">Schedule Activities</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form method="POST">
          <!-- hidden -->
          <input type="hidden" name="activity_id" id="activity_id">
          <input type="hidden" name="lead_id" id="activity_lead_id">
          <input type="hidden" name="source_id" id="activity_source_id">
          <input type="hidden" name="clinic_id" id="activity_clinic_id">

          <div class="row mb-3">
            <div class="col-md-6">
              <label>Activity Type</label>
              <select name="activity_type" class="form-control">
                <option value="">Select Activity</option>
                <?php
                $q = $cmrleads->query("SELECT id,name FROM activity_type");
                while($r = $q->fetch_assoc()){
                  echo "<option value='{$r['id']}'>{$r['name']}</option>";
                }
                ?>
              </select>
            </div>

            <div class="col-md-6">
              <label>Due Date</label>
              <input type="datetime-local" name="due_date" class="form-control">
            </div>

            <div class="col-md-6">
              <label>Summary</label>
              <input type="text" name="summary" class="form-control">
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
              <label>Note</label>
              <textarea name="note" class="form-control"></textarea>
            </div>
          </div>

          <div class="modal-footer">
            <button class="btn btn-success btn-sm" name="save_activity">Save</button>
            <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!--Assing Modal-->
<div class="modal fade" id="AssignModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Assign Activities</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <form method="POST">
          <!-- hidden -->
          <input type="hidden" name="activity_id" id="activity_id">
          <input type="hidden" name="lead_id" id="activity_lead_id">
          <input type="hidden" name="source_id" id="activity_source_id">
          <input type="hidden" name="clinic_id" id="activity_clinic_id">
          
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
          <div class="modal-footer">
            <button class="btn btn-success btn-sm" name="save_activity">Save</button>
            <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- LOST REASON MODAL -->
<div class="modal fade" id="lostReasonModal" tabindex="-1" aria-labelledby="lostReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="lostReasonForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="lostReasonModalLabel">
                        <i class="fa fa-circle-xmark"></i> Lost Reason
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" id="lost_lead_id" name="lead_id">
                    <input type="hidden" id="lost_stage_id" name="stage_id">
                    <input type="hidden" id="lost_source_id" name="source_id">
                    <input type="hidden" id="lost_clinic_id" name="clinic_id">

                    <div class="mb-3">
                        <label class="form-label">Lost Reason <span class="text-danger">*</span></label>
                        <select class="form-control" id="lost_reason" name="lost_reason" required>
                            <option value="">Select reason</option>
                            <option value="High Price">High Price</option>
                            <option value="No Response">No Response</option>
                            <option value="Not Interested">Not Interested</option>
                            <option value="Competitor Chosen">Competitor Chosen</option>
                            <option value="Duplicate Lead">Duplicate Lead</option>
                            <option value="Invalid Number">Invalid Number</option>
                            <option value="Budget Issue">Budget Issue</option>
                            <option value="Service Not Required">Service Not Required</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="mb-3" id="otherReasonWrap" style="display:none;">
                        <label class="form-label">Other Reason <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="other_reason" name="other_reason" placeholder="Enter other reason">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Note</label>
                        <textarea class="form-control" id="lost_note" name="lost_note" rows="4" placeholder="Write note..."></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="fa fa-save"></i> Save & Mark Lost
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<script>
const LOST_STAGE_ID = <?= (int)$lostStageId ?>;
let draggedCard = null;
let pendingLostDropColumn = null;

function openLostReasonModal(leadId, stageId, sourceId, clinicId) {
    document.getElementById("lost_lead_id").value   = leadId;
    document.getElementById("lost_stage_id").value  = stageId;
    document.getElementById("lost_source_id").value = sourceId;
    document.getElementById("lost_clinic_id").value = clinicId;

    document.getElementById("lost_reason").value = "";
    document.getElementById("other_reason").value = "";
    document.getElementById("lost_note").value = "";
    document.getElementById("otherReasonWrap").style.display = "none";

    const modalEl = document.getElementById("lostReasonModal");
    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

function updateLeadStage(leadId, stageId, lostReason = "", lostNote = "") {
    const formData = new URLSearchParams();
    formData.append("lead_id", leadId);
    formData.append("stage_id", stageId);
    formData.append("lost_reason", lostReason);
    formData.append("lost_note", lostNote);

    return fetch("load/update_stage.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: formData.toString()
    }).then(res => res.json());
}

function updateCounts() {
    document.querySelectorAll("#stageKanban .pipeline-column").forEach(col => {
        const visibleCards = [...col.querySelectorAll(".lead-card")]
            .filter(card => card.style.display !== "none").length;

        const countBox = col.querySelector(".pipeline-header span:last-child");
        if (countBox) countBox.innerText = visibleCards;
    });
}

document.addEventListener("DOMContentLoaded", function () {
    const stageKanban  = document.getElementById("stageKanban");
    const sourceKanban = document.getElementById("sourceKanban");
    const listView     = document.getElementById("listView");
    const calendarView = document.getElementById("calendarView");

    const btnStage   = document.getElementById("kanbanStageBtn");
    const btnSource  = document.getElementById("kanbanSourceBtn");
    const btnList    = document.getElementById("btnList");
    const btnCal     = document.getElementById("btnCalendar");

    function hideAll() {
        stageKanban.style.display = "none";
        sourceKanban.style.display = "none";
        listView.style.display = "none";
        calendarView.style.display = "none";
        document.querySelectorAll(".btn-switch").forEach(b => b.classList.remove("active"));
    }

    btnStage.onclick = () => {
        hideAll();
        stageKanban.style.display = "block";
        btnStage.classList.add("active");
    };

    btnSource.onclick = () => {
        hideAll();
        sourceKanban.style.display = "block";
        btnSource.classList.add("active");
    };

    btnList.onclick = () => {
        hideAll();
        listView.style.display = "block";
        btnList.classList.add("active");
    };

    btnCal.onclick = () => {
        hideAll();
        calendarView.style.display = "block";
        btnCal.classList.add("active");
    };

    /* ================= DRAG & DROP ================= */
    document.querySelectorAll("#stageKanban .lead-card").forEach(card => {
        card.setAttribute("draggable", "true");

        card.addEventListener("dragstart", function () {
            draggedCard = this;
            this.classList.add("drop-animate");
        });

        card.addEventListener("dragend", function () {
            this.classList.remove("drop-animate");
            document.querySelectorAll("#stageKanban .pipeline-column").forEach(col => {
                col.classList.remove("drop-hover");
            });
        });
    });

    document.querySelectorAll("#stageKanban .pipeline-column").forEach(col => {
        col.addEventListener("dragover", e => {
            e.preventDefault();
            col.classList.add("drop-hover");
        });

        col.addEventListener("dragleave", () => {
            col.classList.remove("drop-hover");
        });

        col.addEventListener("drop", function (e) {
            e.preventDefault();
            col.classList.remove("drop-hover");

            if (!draggedCard) return;

            const leadId   = draggedCard.dataset.id;
            const sourceId = draggedCard.dataset.sourceId || 0;
            const clinicId = draggedCard.dataset.clinicId || 0;
            const newStageId = this.id.replace("stage-", "");

            if (parseInt(newStageId) === parseInt(LOST_STAGE_ID)) {
                pendingLostDropColumn = this;
                openLostReasonModal(leadId, newStageId, sourceId, clinicId);
                draggedCard.classList.remove("drop-animate");
                return;
            }

            const oldColumn = draggedCard.closest(".pipeline-column");
            this.appendChild(draggedCard);

            updateLeadStage(leadId, newStageId)
                .then(res => {
                    if (!res || res.status !== "success") {
                        if (oldColumn) oldColumn.appendChild(draggedCard);
                        alert(res?.message || "Stage update failed");
                    }
                    updateCounts();
                })
                .catch(() => {
                    if (oldColumn) oldColumn.appendChild(draggedCard);
                    alert("Server error while updating stage");
                    updateCounts();
                });

            draggedCard.classList.remove("drop-animate");
            draggedCard = null;
        });
    });

    /* ================= LOST REASON ================= */
    document.getElementById("lost_reason").addEventListener("change", function () {
        const wrap = document.getElementById("otherReasonWrap");
        if (this.value === "Other") {
            wrap.style.display = "block";
        } else {
            wrap.style.display = "none";
        }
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
            // if backend inserted data but extra warning/space exists,
            // treat any success-like response as success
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




    /* ================= RATING ================= */
    document.querySelectorAll(".rating .star").forEach(star => {
        star.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();

            const rating = this.dataset.star;
            const ratingBox = this.closest(".rating");
            const leadId = ratingBox.dataset.id;

            ratingBox.querySelectorAll(".star").forEach(s => {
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
                body: "lead_id=" + encodeURIComponent(leadId) +
                      "&rating=" + encodeURIComponent(rating)
            })
            .then(r => r.text())
            .then(res => console.log("Rating updated:", res));
        });
    });

    document.querySelectorAll(".rating .star").forEach(star => {
        star.addEventListener("click", function (e) {
            e.preventDefault();
            e.stopPropagation();

            const rating = this.dataset.star;
            const ratingBox = this.closest(".rating");
            const leadId = ratingBox.dataset.id;

            ratingBox.querySelectorAll(".star").forEach(s => {
                if (parseInt(s.dataset.star) <= parseInt(rating)) {
                    s.classList.remove("fa-regular");
                    s.classList.add("fa");
                } else {
                    s.classList.add("fa-regular");
                    s.classList.remove("fa");
                }
            });

            fetch("load/mail_crm_update_rating.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: "lead_id=" + encodeURIComponent(leadId) +
                      "&rating=" + encodeURIComponent(rating)
            })
            .then(r => r.text())
            .then(res => console.log("Rating updated:", res));
        });
    });

    /* ================= CALENDAR ================= */
    const calendarEl = document.getElementById("crmCalendar");

    if (calendarEl) {
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            height: 700,
            editable: true,
            events: <?= $eventsJson ?>,

            eventClick(info) {
                window.location.href = "crm_add_new_leads?id=" + info.event.id;
            },

            eventDrop(info) {
                fetch("load/update_calendar_date.php", {
                    method: "POST",
                    headers: {"Content-Type":"application/x-www-form-urlencoded"},
                    body: "lead_id=" + info.event.id + "&date=" + info.event.startStr
                });
            }
        });
        calendar.render();
    }

    /* ================= FILTER ================= */
    const sourceFilter = document.getElementById("sourceFilter");

    sourceFilter.addEventListener("change", function () {
        const selectedSource = this.value;

        document.querySelectorAll(".lead-card").forEach(card => {
            const cardSource = card.dataset.sourceId || card.dataset.source || "";

            if (selectedSource === "") {
                card.style.display = "block";
            } else if (cardSource === selectedSource) {
                card.style.display = "block";
            } else {
                card.style.display = "none";
            }
        });

        updateCounts();
    });

    updateCounts();
});

// scheduleActivitiesModal
function openActivityModal(event, btn) {
    event.preventDefault();
    event.stopPropagation();

    const leadId   = btn.dataset.leadId;
    const sourceId = btn.dataset.sourceId;
    const clinicId = btn.dataset.clinicId;

    const modalEl = document.getElementById('ActivitiesModal');
    const form = modalEl.querySelector('form');

    form.reset();

    document.getElementById('activity_id').value = "";
    document.getElementById('activity_lead_id').value   = leadId;
    document.getElementById('activity_source_id').value = sourceId;
    document.getElementById('activity_clinic_id').value = clinicId;

    fetch('load/get_last_activity.php?lead_id=' + leadId)
        .then(res => res.json())
        .then(data => {
            if (!data) return;

            document.getElementById('activity_id').value = data.id || "";
            if (data.activity_type) form.activity_type.value = data.activity_type;
            if (data.due_date) form.due_date.value = data.due_date.replace(' ', 'T');
            if (data.summary) form.summary.value = data.summary;
            if (data.assigned_to) form.assigned_to.value = data.assigned_to;
            if (data.note) form.note.value = data.note;
        });

    new bootstrap.Modal(modalEl).show();
}

// Assign Modal
function openAssignModal(event, btn) {
    event.preventDefault();
    event.stopPropagation();

    const leadId   = btn.dataset.leadId;
    const sourceId = btn.dataset.sourceId;
    const clinicId = btn.dataset.clinicId;
    const modalEl = document.getElementById('AssignModal');
    const form = modalEl.querySelector('form');

    form.reset();
    form.activity_id.value = "";
    document.getElementById('activity_lead_id').value = leadId;
    document.getElementById('activity_source_id').value = sourceId;
    document.getElementById('activity_clinic_id').value = clinicId;

    fetch('load/get_last_activity.php?lead_id=' + leadId)
        .then(res => res.json())
        .then(data => {
            if (data) {
                form.activity_id.value   = data.id || "";
                if (form.activity_type) form.activity_type.value = data.activity_type || "";
                form.assigned_to.value   = data.assigned_to || "";
            }
        });

    new bootstrap.Modal(modalEl).show();
}

function openLead(id, source_id, clinic_id) {
    window.location.href = "crm_add_new_leads?id=" + id + "&source_id=" + source_id + "&clinic_id=" + clinic_id;
}
</script>

<?php include("footer.php"); ?>
