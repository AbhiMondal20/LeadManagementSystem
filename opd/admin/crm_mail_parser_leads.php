<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

include("header.php");
checkPageAccess($conn, 'crm_mail_parser_leads', 'view');
$role = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date = date('Y-m-d');

$stagesQ = $cmrleads->query("SELECT * FROM crm_stage ORDER BY sequence ASC");
$stages = [];

while ($row = $stagesQ->fetch_assoc()) {
    $stages[$row['id']] = $row;
}

$sql = "SELECT l.*, s.name AS stage_name, src.source_name
        FROM crm_mail_parser_leads l
        LEFT JOIN crm_stage s ON l.status = s.id
        LEFT JOIN crm_source_master src ON l.source_id = src.id
        ORDER BY l.id DESC";
        
$allLeads = $cmrleads->query($sql);
$events = [];
$leadsCal = $cmrleads->query("
    SELECT id, full_name, reminder_date, imported_at, source_id, clinic_id, message_id 
    FROM crm_mail_parser_leads
    WHERE reminder_date IS NOT NULL OR imported_at IS NOT NULL
");

while ($row = $leadsCal->fetch_assoc()) {
    $events[] = [
        "id"    => $row['id'],
        "title" => $row['full_name'],
        "start" => $row['reminder_date'] ? $row['reminder_date'] : $row['imported_at'],
        "color" => "#4a67ff"
    ];
}
$eventsJson = json_encode($events);
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
<!-- Google Font for Material look -->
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
#kanbanView {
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

</style>

<div class="content-wrapper">
<div class="container-full">
    <div class="content-header">
        <h3>
            <i class="fa fa-list"></i>
            CRM Mail Parser
        </h3>
        <div class="view-toggle">
            <button class="btn-switch active" id="btnKanban">
                <i class="fa fa-columns"></i> KANBAN
            </button>
            <button class="btn-switch" id="btnList">
                <i class="fa fa-table"></i> LIST
            </button>
            <button class="btn-switch" id="btnCalendar">
                <i class="fa fa-calendar"></i> CALENDAR
            </button>
        </div>
    </div>
    <!------------------ KANBAN VIEW ------------------>
    <div id="kanbanView">
        <div class="scroll-wrapper">
            <div class="pipeline-board">
            <?php foreach ($stages as $sid => $stage): ?>
            <?php
                $leads = $cmrleads->query("SELECT 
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
                                s.source_name,
                                s.platform,
                                s.clinic_id,
                                s.api_key,
                                s.endpoint_url,
                                s.status AS source_status,
                                s.created_at AS source_created_at
                            FROM crm_mail_parser_leads AS l
                            INNER JOIN crm_source_master AS s ON l.source_id = s.id
                            WHERE l.status = '$sid' AND l.clinic_id = $clinicId 
                              AND l.source_id = 6
                            ORDER BY l.id DESC;");
                                        ?>
                                <div class="pipeline-column" id="stage-<?= $sid ?>">
                                <div class="pipeline-header">
                                    <span><?= htmlspecialchars($stage['name']) ?></span>
                                    <span><?= $leads->num_rows ?></span>
                                </div>
                                <?php while ($lead = $leads->fetch_assoc()): ?>
                                <div class="lead-card" draggable="true" data-id="<?= $lead['id'] ?>" data-source-id="<?= $lead['source_id'] ?>" data-clinic-id="<?= $lead['clinic_id'] ?>" onclick="openLead(<?= $lead['id'] ?>, <?= $lead['source_id'] ?>, <?= $lead['clinic_id'] ?>)">
                                        <div class="lead-name"><?= htmlspecialchars($lead['full_name']) ?></div>
                                        <small><?= htmlspecialchars($lead['email'] ?: $lead['phone']) ?></small>
                                        <div class="lead-meta">
                                            <?php if (!empty($lead['platform'])): ?>
                                                <span class="lead-chip">
                                                    <i class="fa fa-bullhorn"></i>
                                                    <?= htmlspecialchars($lead['platform']) ?>
                                                </span>
                                            <?php endif; ?>
                                    
                                            <!-- Rating -->
                                            <div class="rating" data-id="<?= $lead['id'] ?>">
                                                <?php for ($i=1; $i<=5; $i++): ?>
                                                    <i class="fa<?= ($i <= $lead['rating']) ? '' : '-regular' ?> fa-star star"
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
                            <a href="crm_mail_add_new_leads?id=<?= $r['id'] ?>&source_id=<?= $r['source_id'] ?>&clinic_id=<?= $r['clinic_id'] ?>" class="btn btn-sm btn-primary">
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
            <div class="card-bodyW">
                <div id="crmCalendar"></div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    /*************** Toggle Views ***************/
    const btnKanban   = document.getElementById("btnKanban");
    const btnList     = document.getElementById("btnList");
    const btnCalendar = document.getElementById("btnCalendar");
    
    const kanbanView   = document.getElementById("kanbanView");
    const listView     = document.getElementById("listView");
    const calendarView = document.getElementById("calendarView");

    function activate(btn) {
        document.querySelectorAll(".btn-switch").forEach(b => b.classList.remove("active"));
        btn.classList.add("active");
    }

    btnKanban.onclick = () => {
        activate(btnKanban);
        kanbanView.style.display = "block";
        listView.style.display = "none";
        calendarView.style.display = "none";
    };

    btnList.onclick = () => {
        activate(btnList);
        listView.style.display = "block";
        kanbanView.style.display = "none";
        calendarView.style.display = "none";
    };

    btnCalendar.onclick = () => {
        activate(btnCalendar);
        calendarView.style.display = "block";
        kanbanView.style.display = "none";
        listView.style.display = "none";
    };

    /******************** KANBAN DRAG & DROP *************************/

    // Add extra CSS in JS (for safety)
    const style = document.createElement("style");
    style.innerHTML = `
    .lead-card {
        transition: all 0.25s ease;
    }
    .lead-card.drop-animate {
        transform: scale(1.02);
        background:#e8f0ff !important;
        box-shadow: 0 10px 22px rgba(59,130,246,0.35);
    }
    .pipeline-column.drop-hover {
        background: linear-gradient(135deg,#eff6ff,#f9fafb);
        border-color:#93c5fd;
    }`;
    document.head.appendChild(style);
    function updateCounters() {
        document.querySelectorAll(".pipeline-column").forEach(col => {
            const count = col.querySelectorAll(".lead-card").length;
            const headerSpan = col.querySelector(".pipeline-header span:last-child");
            if (headerSpan) {
                headerSpan.textContent = count;
            }
        });
    }

    function updateLeadStage(leadId, stageId) {
        fetch("load/mail_crm_update_stage.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "lead_id=" + encodeURIComponent(leadId) + "&stage_id=" + encodeURIComponent(stageId)
            
        })
        .then(r => r.text())
        .then(d => console.log("Stage Updated:", d))
        .catch(err => console.error("Stage update error:", err));
    }

    // DRAG START / END
    document.querySelectorAll(".lead-card").forEach(card => {
        card.addEventListener("dragstart", function(e) {
            e.dataTransfer.setData("lead_id", this.dataset.id);
            this.classList.add("drop-animate");
        });

        card.addEventListener("dragend", function() {
            this.classList.remove("drop-animate");
        });
    });

    // DRAG OVER & DROP
    document.querySelectorAll(".pipeline-column").forEach(col => {
        col.addEventListener("dragover", (e) => {
            e.preventDefault();
            col.classList.add("drop-hover");
        });
        col.addEventListener("dragleave", () => {
            col.classList.remove("drop-hover");
        });
        col.addEventListener("drop", (e) => {
            e.preventDefault();
            col.classList.remove("drop-hover");
            
            const leadId = e.dataTransfer.getData("lead_id");
            const card = document.querySelector(".lead-card[data-id='" + leadId + "']");
            if (!card) return;
            card.classList.add("drop-animate");
            col.appendChild(card);
            setTimeout(() => card.classList.remove("drop-animate"), 300);

            const newStage = col.id.replace("stage-", "");

            updateLeadStage(leadId, newStage);
            updateCounters();
        });

    });

    // Initial counter sync
    updateCounters();

    /*************** FULLCALENDAR ****************/
    let calendarEl = document.getElementById('crmCalendar');
    if (calendarEl) {
        let calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            height: 750,
            selectable: true,
            editable: true,
            eventColor: '#3352ff',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,listWeek'
            },

            events: <?php echo $eventsJson; ?>,

            eventClick: function (info) {
                let leadId = info.event.id;
                let sourceId = info.event.source_id;
                window.location.href = "crm_mail_add_new_leads?id=" + leadId + "source_id=" + sourceId;
            },

            eventDrop: function(info) {
                let leadId = info.event.id;
                let newDate = info.event.startStr;

                fetch("load/mail_crm_update_calendar_date.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "lead_id=" + encodeURIComponent(leadId) + "&date=" + encodeURIComponent(newDate)
                })
                .then(r => r.text())
                .then(d => console.log("Calendar Date Updated:", d))
                .catch(err => console.error("Calendar date update error:", err));
            }
        });

        calendar.render();
    }

    /*************** Search Filter (List View) ***************/
    const searchBox = document.getElementById("searchBox");
    if (searchBox) {
        searchBox.addEventListener("keyup", function() {
            let v = this.value.toLowerCase();
            document.querySelectorAll("#leadBody tr").forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(v) ? "" : "none";
            });
        });
    }

    /*************** Stage Filter (List View) ***************/
    const stageFilter = document.getElementById("stageFilter");
    if (stageFilter) {
        stageFilter.addEventListener("change", function() {
            let v = this.value.toLowerCase();
            document.querySelectorAll("#leadBody tr").forEach(row => {
                let stageCell = row.cells[4] ? row.cells[4].innerText.toLowerCase() : "";
                row.style.display = (!v || stageCell === v) ? "" : "none";
            });
        });
    }

    /*************** CLICKABLE RATING (Both Views) ***************/
    document.querySelectorAll(".rating .star").forEach(star => {
        star.addEventListener("click", function() {

            let rating = this.dataset.star;
            let ratingContainer = this.closest(".rating");
            let leadId = ratingContainer.dataset.id;
            let stars = ratingContainer.querySelectorAll(".star");

            stars.forEach(s => {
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
                headers: {"Content-Type":"application/x-www-form-urlencoded"},
                body: "lead_id=" + encodeURIComponent(leadId) + "&rating=" + encodeURIComponent(rating)
            })
            .then(r => r.text())
            .then(d => console.log("Rating Updated:", d))
            .catch(err => console.error("Rating update error:", err));
        });
    });

});


// scrollbar
const topBar = document.querySelector('.scroll-top');
const mainBar = document.querySelector('.pipeline-board');

topBar.addEventListener('scroll', () => {
  mainBar.scrollLeft = topBar.scrollLeft;
});

mainBar.addEventListener('scroll', () => {
  topBar.scrollLeft = mainBar.scrollLeft;
});


// link

function openLead(id, source_id, clinic_id) {
    window.location.href = "crm_mail_add_new_leads?id=" + id + "&source_id=" + source_id + "&clinic_id=" + clinic_id;
}



</script>



<?php include("footer.php"); ?>
