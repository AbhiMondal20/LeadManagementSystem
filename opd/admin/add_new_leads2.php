<?php
session_start();
date_default_timezone_set('Asia/Kolkata');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}

$login_username = $_SESSION['username'];
$login_userid = $_SESSION['userid'] ?? 0;
$role = strtolower($_SESSION['role'] ?? '');
$sessionClinicId = intval($_SESSION['clinicId'] ?? 0);
include 'header.php';

// GET LEAD
$leadId = intval($_GET['id']);
$lead = $cmrleads->query("SELECT l.*, s.source_name, s.platform 
                      FROM crm_leads l
                      LEFT JOIN crm_source_master s ON l.source_id = s.id
                      WHERE l.id = $leadId")->fetch_assoc();
                      
                      
// checkPageAccess($conn, 'category_master', 'add');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    // read posted values
    $cate = trim($_POST['cate'] ?? '');
    // centre is stored in hidden field as id
    $clinic_id = intval($_POST['centre'] ?? 0);
    $addedBy = $login_username;

    // basic validation
    if ($cate === '' || $clinic_id <= 0) {
        echo "<script>
            Swal.fire('Validation error','Category and Centre are required (make sure you selected a centre from the list).','error');
        </script>";
    } else {
        // check duplicate for same clinic
        $check = $conn->prepare("SELECT id FROM catemaster WHERE cate = ? AND clinic_id = ? LIMIT 1");
        if (!$check) {
            $err = addslashes($conn->error);
            echo "<script>Swal.fire('DB error','Prepare failed: {$err}','error');</script>";
        } else {
            $check->bind_param("si", $cate, $clinic_id);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                echo "<script>Swal.fire('Exists','Category already exists for selected centre.','warning');</script>";
            } else {
                $ins = $conn->prepare("INSERT INTO catemaster (cate, clinic_id, addedBy, date) VALUES (?, ?, ?, ?)");
                if (!$ins) {
                    $err = addslashes($conn->error);
                    echo "<script>Swal.fire('DB error','Prepare failed: {$err}','error');</script>";
                } else {
                    $now = date('Y-m-d H:i:s');
                    $ins->bind_param("siss", $cate, $clinic_id, $addedBy, $now);
                    if ($ins->execute()) {
                        if (function_exists('logActivity')) {
                            $desc = "Inserted category '{$cate}' for clinic_id {$clinic_id} by {$addedBy}";
                            logActivity($conn, 'Insert Category', $desc);
                        }
                        echo "<script>
                            Swal.fire('Success','Category added successfully.','success').then(()=>{ window.location.href = 'category_master'; });
                        </script>";
                    } else {
                        $err = addslashes($ins->error);
                        echo "<script>Swal.fire('DB error','Insert failed: {$err}','error');</script>";
                    }
                    $ins->close();
                }
            }
            $check->close();
        }
    }
    // stop further processing for this request (we alerted)
    exit;
}

?>


<style>
    /* ==========================================================
   CRM LEAD VIEW — FULL UI REDESIGN (2025 PREMIUM EDITION)
   Theme Colors: #3246d3  |  #1dbfc2
========================================================== */

/* ----------------------------------------------------------
   GLOBAL PAGE LAYOUT
----------------------------------------------------------- */
.content-wrapper {
    background: #f4f7ff !important;
    padding: 20px;
}

/* Card Container */
.box, .main-card {
    background: #ffffff;
    border-radius: 18px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.06);
    border: 1px solid rgba(50,70,211,0.08);
    padding: 22px;
}

/* Headings */
.card-header {
    background: linear-gradient(135deg,#3246d3,#1dbfc2);
    padding: 14px 20px;
    border-radius: 16px;
    font-size: 19px;
    color: white;
    margin-bottom: 15px;
    box-shadow: 0 4px 12px rgba(29,191,194,0.35);
}

/* ----------------------------------------------------------
   BACK BUTTON + HEADER BUTTONS
----------------------------------------------------------- */
.content-header a {
    font-weight: 600;
    font-size: 14px;
    color: #3246d3;
    padding: 8px 12px;
    border-radius: 8px;
    background: #eef2ff;
    transition: .2s;
}
.content-header a:hover {
    background: #3246d3;
    color: white;
}

/* CRM ACTION BUTTONS */
.btn-sm {
    border-radius: 10px !important;
    padding: 7px 16px !important;
    font-weight: 600 !important;
    border: none !important;
}

.btn-success {
    background: linear-gradient(135deg,#2ecc71,#1dbfc2) !important;
}
.btn-primary {
    background: linear-gradient(135deg,#3246d3,#1dbfc2) !important;
}
.btn-danger {
    background: linear-gradient(135deg,#ff4444,#d63030) !important;
}

.btn-sm:hover {
    transform: translateY(-2px);
}

/* ----------------------------------------------------------
   STAGE BAR (HUBSPOT/OODOO STYLE)
----------------------------------------------------------- */
.stage-bar {
    display: flex;
    gap: 12px;
    padding: 12px 5px;
    overflow-x: auto;
    margin-bottom: 15px;
}

.stage-item {
    padding: 10px 18px;
    background: #e9efff;
    color: #3246d3;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    border: 2px solid transparent;
    transition: .25s;
}

.stage-item:hover {
    background: #dce5ff;
}

.stage-item.active {
    background: linear-gradient(135deg,#3246d3,#1dbfc2);
    color: #fff;
    border-color: #fff;
    box-shadow: 0 4px 12px rgba(50,70,211,.3);
    transform: translateY(-2px);
}

/* ----------------------------------------------------------
   LEAD TITLE INPUT (Modern)
----------------------------------------------------------- */
.large-title-input {
    font-size: 22px;
    font-weight: 700;
    border: none;
    border-bottom: 3px solid #cbd5f0;
    padding: 12px 0;
    outline: none !important;
    width: 100%;
    transition: .3s;
}

.large-title-input:focus {
    border-bottom-color: #3246d3;
}

/* ----------------------------------------------------------
   INPUT GROUPS WITH FLOATING LABEL
----------------------------------------------------------- */
.input-group {
    margin-bottom: 18px;
    position: relative;
}

.input-group label {
    font-size: 14px;
    position: absolute;
    top: -10px;
    left: 10px;
    background: #fff;
    padding: 0 6px;
    color: #3246d3;
    font-weight: 600;
}

.input-group input {
    border-radius: 12px;
    height: 48px;
    padding: 12px 12px;
    font-size: 15px;
    border: 1px solid #d4ddf7;
    transition: .25s;
}

.input-group input:focus {
    border-color: #1dbfc2;
    box-shadow: 0 0 8px rgba(29,191,194,.2);
}

/* ----------------------------------------------------------
   RATING STARS
----------------------------------------------------------- */
.rating .star {
    font-size: 26px;
    color: #ffc107;
    cursor: pointer;
    margin-right: 4px;
    transition: .25s;
}

.rating .star:hover {
    transform: scale(1.25) rotate(-4deg);
}

/* ----------------------------------------------------------
   TABS — Redesigned
----------------------------------------------------------- */
.tab-container {
    margin-top: 25px;
}

.tab-buttons {
    display: flex;
    border-radius: 10px;
    overflow: hidden;
    background: #eef3ff;
}

.tab-btn {
    flex: 1;
    padding: 14px;
    text-align: center;
    cursor: pointer;
    font-weight: 600;
    color: #3246d3;
    transition: .25s;
}

.tab-btn:hover {
    background: #dce5ff;
}

.tab-btn.active {
    background: linear-gradient(135deg,#3246d3,#1dbfc2);
    color: white;
}

.tab-content {
    margin-top: 0;
    padding: 18px;
    background: white;
    border-radius: 0 0 14px 14px;
    border: 1px solid #e3e9ff;
    border-top: none;
}

/* TEXTAREA */
.tab-content textarea {
    width: 100%;
    min-height: 140px;
    resize: vertical;
    border-radius: 12px;
    border: 1px solid #d4ddf7;
    padding: 12px;
}

/* ----------------------------------------------------------
   CHATTER / ACTIVITY TIMELINE
----------------------------------------------------------- */
.d-flex.mb-4 {
    background: #ffffff;
    padding: 15px;
    border-radius: 16px;
    margin-bottom: 15px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}

.d-flex.mb-4 > div:first-child {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    font-size: 20px;
    font-weight: 700;
}

.d-flex.mb-4 div[style*="margin-left"] {
    margin-left: 18px !important;
}

.d-flex.mb-4 ul li {
    padding: 3px 0;
}

/* ----------------------------------------------------------
   MODAL (LOG NOTE)
----------------------------------------------------------- */
#logNoteModal .modal-content {
    border-radius: 18px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.25);
}

#logNoteModal .modal-header {
    background: linear-gradient(135deg,#3246d3,#1dbfc2);
    color: white;
    border-radius: 18px 18px 0 0;
}

/* ----------------------------------------------------------
   RESPONSIVE UI
----------------------------------------------------------- */
@media(max-width: 992px) {
    .large-title-input { font-size: 18px; }
    .tab-buttons { flex-direction: column; }
}

@media(max-width: 576px) {
    .stage-bar { flex-wrap: nowrap; }
    .input-group label { font-size: 12px; }
    .rating .star { font-size: 22px; }
}

</style>
<!-- HTML -->
<div class="content-wrapper">
    <div class="container-full">
        <div class="content-header">
            <a href="#" onclick="history.back()"><i class="fa fa-arrow-left"></i>Back</a>
            <button class="btn btn-success btn-sm">Create Partner</button>
            <button class="btn btn-primary btn-sm">Won</button>
            <button class="btn btn-danger btn-sm">Lost</button>
        </div>
        <section class="content">
            <div class="box">
                    <div class="card-header bg-primary text-white">
                        <i class="fa-solid fa-clipboard-list me-1"></i> Leads
                    </div>
                    <div class="box-body">
                        <form method="POST" novalidate>
                            <div class="row">
                                <div class="stage-bar">
                                    <?php
                                    $stages = $cmrleads->query("SELECT * FROM crm_stage ORDER BY sequence ASC");
                                    while ($s = $stages->fetch_assoc()):
                                    ?>
                                        <div class="stage-item <?= ($lead['status'] == $s['id']) ? 'active' : '' ?>" 
                                             onclick="changeStage(<?= $s['id'] ?>, <?= $leadId ?>)">
                                            <?= $s['name'] ?>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <input type="text" class="large-title-input form-control" value="<?= htmlspecialchars($lead['full_name']) ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-2">
                                    <div class="input-group">
                                        <label>Expected Revenue</label>
                                        <input type="text" class="form-control" value="0.00">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="input-group">
                                        <label>Email</label>
                                        <input type="text" class="form-control" value="<?= $lead['email'] ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="input-group">
                                        <label>Mobile</label>
                                        <input type="text" class="form-control" value="<?= $lead['phone'] ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group">
                                        <label>Salesperson</label>
                                        <input type="text" class="form-control" value="Ramkrishna IVF Siliguri">
                                    </div>
                
                                    <div class="input-group">
                                        <label>Sales Team</label>
                                        <input type="text" class="form-control" value="Ramkrishna IVF Siliguri">
                                    </div>
                
                                    <div class="input-group">
                                        <label>Rating</label>
                                        <div class="rating" data-id="<?= $leadId ?>">
                                            <?php for($i=1; $i<=5; $i++): ?>
                                                <i class="fa<?= ($i <= $lead['rating']) ? '' : '-regular' ?> fa-star star"
                                                   data-star="<?= $i ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- TABS -->
                            <div class="tab-container">
                
                                <div class="tab-buttons">
                                    <div class="tab-btn active" data-tab="notes">Internal Notes</div>
                                    <div class="tab-btn" data-tab="extra">Extra Information</div>
                                    <div class="tab-btn" data-tab="facebook">Facebook Info</div>
                                </div>
                
                                <div class="tab-content" id="tab-notes">
                                    <textarea>
                                        <?= nl2br(htmlspecialchars($lead['message'])) ?>
                                    </textarea>
                                </div>
                
                                <div class="tab-content" id="tab-extra" style="display:none;">
                                    <b>Imported At:</b> <?= $lead['imported_at'] ?><br>
                                    <b>Platform:</b> <?= $lead['platform'] ?><br>
                                </div>
                
                                <div class="tab-content" id="tab-facebook" style="display:none;">
                                    Coming Soon...
                                </div>
                
                            </div>
                            <div class="mt-3">
                                <button type="submit" name="save" class="btn btn-info">SAVE</button>
                            </div>
                        </form>
                    </div>
                    
                    <div class="main-card" style="margin-top: 20px;">
    
                    <!-- CHATTER HEADER -->
                    <div class="d-flex align-items-center mb-3">
                    <button class="btn btn-primary btn-sm me-2" id="btnMessage">Send message</button>
                    <button class="btn btn-secondary btn-sm me-2" id="btnLogNote">Log note</button>
                
                    <div class="dropdown">
                        <button class="btn btn-outline-dark btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                            Activities
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="#">Schedule Activity</a></li>
                            <li><a class="dropdown-item" href="#">Mark Done</a></li>
                        </ul>
                    </div>
                    </div>
            </div>
             <hr>

    <h6 class="text-center text-muted mb-4">Today</h6>
        </section>
    </div>
</div>
<!-- LOG NOTE MODAL -->
<div class="modal fade" id="logNoteModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Log note</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <label class="form-label">Subject</label>
                <input type="text" id="noteSubject" class="form-control mb-3">

                <label class="form-label">Type "/" for commands</label>
                <textarea id="noteMessage" class="form-control" rows="6"></textarea>

                <div class="mt-3">
                    <button class="btn btn-light btn-sm">
                        <i class="fa fa-paperclip"></i> Attachments
                    </button>
                </div>

                <br>

                <label>Load template</label>
                <input type="text" class="form-control" placeholder="Select preload template">
            </div>

            <div class="modal-footer">
                <button class="btn btn-success" id="saveNote">Log</button>
                <button class="btn btn-secondary" data-bs-dismiss="modal">Discard</button>

                <button class="btn btn-light">
                    <i class="fa fa-save"></i> Save Template
                </button>
            </div>
        </div>
    </div>
</div>
 <?php
    $logs = $cmrleads->query("SELECT * FROM crm_activity_log 
                          WHERE lead_id = $leadId
                          ORDER BY created_at DESC");

    while ($log = $logs->fetch_assoc()):
    ?>

    <div class="d-flex mb-4">

        <!-- ICON / AVATAR -->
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
            <?= strtoupper(substr($log['user_name'],0,1)) ?>
        </div>

        <div style="margin-left:15px;">

            <b><?= $log['user_name'] ?></b> 
            <span class="text-muted">– <?= timeAgo($log['created_at']) ?></span>
            <br>

            <!-- Activity Type Rendering -->
            <?php if ($log['activity_type'] == 'stage_change'): ?>
                <div>Stage changed</div>
                <ul>
                    <li><?= $log['old_stage'] ?> → <b><?= $log['new_stage'] ?></b></li>
                </ul>
            <?php endif; ?>

            <?php if ($log['activity_type'] == 'note'): ?>
                <div><b>Note:</b><br><?= nl2br($log['message']) ?></div>
            <?php endif; ?>

            <?php if ($log['activity_type'] == 'message'): ?>
                <div><b>Message:</b><br><?= nl2br($log['message']) ?></div>
            <?php endif; ?>

        </div>
    </div>

    <?php endwhile; ?>
    </div>
    

<script>
    
    // OPEN Modal
    document.getElementById("btnLogNote").onclick = function () {
    let modal = new bootstrap.Modal(document.getElementById("logNoteModal"));
    modal.show();
};

document.getElementById("saveNote").onclick = function () {

    let subject = document.getElementById("noteSubject").value.trim();
    let message = document.getElementById("noteMessage").value.trim();
    let leadId = <?= $leadId ?>;

    if (message === "") {
        alert("Please enter a note");
        return;
    }

    fetch("load/save_note.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "lead_id=" + leadId +
              "&subject=" + encodeURIComponent(subject) +
              "&message=" + encodeURIComponent(message)
    })
    .then(r => r.text())
    .then(d => {
        if (d === "success") {
            location.reload();
        } else {
            alert("Error saving note");
        }
    });
};


// TAB HANDLING
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.onclick = function() {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');

        document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
        document.getElementById("tab-" + this.dataset.tab).style.display = "block";
    };
});

// CHANGE STAGE
function changeStage(stageId, leadId) {
    fetch("load/update_stage.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "lead_id=" + leadId + "&stage_id=" + stageId
    }).then(r => r.text()).then(d => {
        console.log("Stage Changed:", d);
        location.reload();
    });
}

// RATING CLICK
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
