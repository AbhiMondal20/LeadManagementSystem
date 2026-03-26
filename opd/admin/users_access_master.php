<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../login';</script>";
    exit;
}
include('header.php');
checkPageAccess($conn, 'users_access_master', 'add');
// Fetch users
$login_username = $_SESSION['username'];
$role = $_SESSION['role'];
$clinicId = $_SESSION['clinicId'];

// USER QUERY
if ($role === 'superadmin') {
    $users = $conn->query("
        SELECT d.userid, d.UNAME, d.regmod, c.clinic_name
        FROM dba d
        LEFT JOIN clinic_info c ON d.clinicId = c.id
        ORDER BY d.UNAME
    ");
} else {
    $users = $conn->query("
        SELECT d.userid, d.UNAME, d.regmod, c.clinic_name
        FROM dba d
        LEFT JOIN clinic_info c ON d.clinicId = c.id
        WHERE c.id = $clinicId
        ORDER BY d.UNAME
    ");
}

$selected_user = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$selected_user_text = '';

// 🔥 IMPORTANT: loop once & store all users
$userData = [];
while ($u = $users->fetch_assoc()) {
    $display_text = $u['UNAME'].' → '.$u['regmod'].' → '.$u['clinic_name'];

    if ($selected_user === (int)$u['userid']) {
        $selected_user_text = $display_text;
    }

    $userData[] = [
        'id' => $u['userid'],
        'text' => $display_text
    ];
}

// Save permissions
if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['user_id'])) {
    $user_id = intval($_POST['user_id']);
    $conn->query("DELETE FROM user_access WHERE user_id = {$user_id}");

    if (!empty($_POST['access'])) {
        foreach ($_POST['access'] as $page => $perm) {
            $view = isset($perm['view']) ? 1 : 0;
            $add = isset($perm['add']) ? 1 : 0;
            $edit = isset($perm['edit']) ? 1 : 0;
            $delete = isset($perm['delete']) ? 1 : 0;
            $stmt = $conn->prepare("INSERT INTO user_access (user_id, page_name, can_view, can_add, can_edit, can_delete) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isiiii", $user_id, $page, $view, $add, $edit, $delete);
            $stmt->execute();
        }
    }
    echo "<script>
        Swal.fire({
            title: 'Success!',
            text: 'User Access Updated Successfully',
            icon: 'success',
            confirmButtonText: 'OK'
        }).then(() => {
            window.location = '?user_id={$user_id}';
        });
        </script>";
    exit;
}

// Load existing access for selected user
$access_data = [];
if ($selected_user > 0) {
    $res = $conn->query("SELECT `id`, `user_id`, `page_name`, `can_view`, `can_add`, `can_edit`, `can_delete`, `updated_at`, `clinic_id` FROM `user_access` WHERE user_id = $selected_user");
    while ($r = $res->fetch_assoc()) {
        $access_data[$r['page_name']] = $r;
    }
}

// Helper to make safe keys for IDs/classes
function keyify($s){
    $k = preg_replace('/[^A-Za-z0-9_]/','_', $s);
    return $k;
}


$modules = [
    "Dashboard" => [],

    "OPD" => [
        "Master" => [
           "dept_master","doctor_master","test_master","category_master","payment_mode","doctor_share", "centre_share","medicine_master",
            "instruction_master","dosage_master","drug_interaction_master"
        ],
        "Transactions" => [
            "opd_patient_registration", "opd_appointments","opd_prescription_generate","opd_consultation_notes","opd_follow_up"
        ],
        "Reports" => [
            "opd_daily_register_report","opd_billing_report","opd_doctor_patient_count","opd_revenue_summary"
        ]
    ],

    "IPD" => [
        "Master" => ["ipd_room_master","ipd_bed_master","ipd_charge_master","ipd_treatment_master","ipd_department_master"],
        "Transactions" => ["ipd_admission","ipd_progress_notes","ipd_nursing_charts","ipd_discharge_summary"],
        "Reports" => ["ipd_admission_report","ipd_discharge_report","ipd_billing_report"]
    ],

    "OT" => [
        "Master" => ["ot_surgery_master","ot_equipment_master","ot_operation_type"],
        "Transactions" => ["ot_surgery_booking","ot_surgery_notes","ot_anesthesia_notes"],
        "Reports" => ["ot_surgery_report"]
    ],

    "Radiology" => [
        "Master" => ["rad_test_master","rad_machine_master"],
        "Transactions" => ["radiology_test_request","radiology_report_upload"],
        "Reports" => ["radiology_test_report","radiology_summary_report"]
    ],

    "Pathology" => [
        "Master" => ["path_test_master","path_sample_master"],
        "Transactions" => ["path_sample_collection","path_result_entry"],
        "Reports" => ["path_daily_report","path_lab_summary"]
    ],
    
    "Cardiology" => [
        "Master" => ["cardio_test_master", "cardio_package_master"],
        "Transactions" => ["cardio_appointment_entry", "cardio_result_entry"],
        "Reports" => ["cardio_daily_report", "cardio_summary_report"]
    ],

    "Pharmacy" => [
        "Master" => ["pharma_category_master","pharma_medicine_master","pharma_vendor_master","pharma_stock_master"],
        "Transactions" => ["pharma_sales","pharma_purchase","pharma_return"],
        "Reports" => ["pharma_stock_report","pharma_sales_report","pharma_expiry_report"]
    ],

    "Nursing" => [
        "Master" => ["nursing_procedure_master","nursing_checklist_master"],
        "Transactions" => ["nursing_daily_care","nursing_progress_notes"],
        "Reports" => ["nursing_summary_report","nursing_service_report"]
    ],

    "Billing" => [
        "Master" => ["billing_head_master"],
        "Transactions" => ["opd_billing", "money_receipt_list", "billing_generate","billing_payment","due_payment","bill_return"],
        "Reports" => ["billing_summary_report","patient_payment_history"]
    ],
    "CRM" => [
    "Dashboard" => ["crm_dashboard"],
    "Master" => [
            "crm_source_master",
            "crm_platform_master",
            "crm_facebook_forms",
            "crm_tag_master",
            "crm_stage_master",
            "crm_team_master",
            "crm_user_access_master",
            "crm_user_master",
            "crm_activity_type",
            "crm_mail_parser_leads",
            "crm_mail_parser_setup",
            "crm_justdial_integration"
        ],
    
        "Transactions" => [
            "crm_leads",
            "crm_lead_activity",
            "crm_deals"
        ],
    
        "Reports" => [
            "crm_dashboard_report",
            "crm_lead_summary_report",
            "crm_conversion_report",
            "crm_source_performance_report"
        ]
    ],
    
    "Renewals" => [
        "Dashboard" => ["renewals_dashboard"],
        "Master" => [
            "renew_service_master",
            "renew_vendor_master",
            "renew_client_master"
        ],
        "Transactions" => [
            "renew_subscription_entry",
            "renew_subscription_payment"
        ],
        "Reports" => [
            "renew_expiry_report",
            "renew_due_report",
            "renew_payment_report"
        ]
    ],
    
    "Expense Management" => [
    "Dashboard" => ["expense_dashboard"],

    "Master" => [
        "expense_category_master",
        "expense_vendor_master"
    ],

    "Transactions" => [
        "expense_entry",
        "expense_payment"
    ],

    "Reports" => [
        "expense_report",
        "expense_monthly_report",
        "expense_vendor_report"
    ]
],

    "Telerad" => [
        "Dashboard" => ["telerad_dashboard"],
        "Master" => ["telerad_api_configuration","telerad_test_master","telerad_template_master"],
        "Transactions" => ["patient_list","assign_radiologist","update_assignment","radiology_reporting","telerad_billing","telerad_billing_report"],
        "Status" => ["finalized_reports","deactivated_cases"],
        "Reports" => ["tele_reports"]
    ],

    "HR" => [
        "Master" => ["staff_master","designation_master"],
        "Transactions" => ["attendance","payroll_process"],
        "Reports" => ["salary_report","attendance_report"]
    ],

    "Inventory" => [
        "Master" => ["item_master","item_category"],
        "Transactions" => ["stock_in","stock_out"],
        "Reports" => ["inventory_report","stock_valuation"]
    ],

    "Whatsapp" => [
        "Master" => ["wa_embedded_signup","WhatsappAPI","WhatsappWebhook","WhatsappWebhookConfigure","WhatsappTemplate"],
        "Transactions" => ["WhatsappChat","WhatsappBroadcast"],
        "Reports" => ["WhatsappBlocked","WhatsappLogs"]
    ],

    "Settings" => [
        "Master" => ["system_config", "log_activity", "clinic_information_master","prescription_template_master",
            "users", "users_access_master"]
    ]
];

$colors = ['primary','success','info','warning','danger','secondary','dark'];
?>
<style>
.permission-card { border-radius:12px; background:#fff; padding:15px; box-shadow:0 3px 8px rgba(0,0,0,0.08); }
.page-block { border:1px solid #eee; padding:8px; border-radius:6px; margin-bottom:8px; background:#fafafa; }
.search-input { margin-bottom:15px; }
.module-header { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.small-label { font-size:13px; color:#555; margin-left:6px; }
</style>

<div class="content-wrapper">
  <div class="container-full">
    <div class="content-header">
      <div class="d-flex align-items-center">
                <div class="me-auto">
                    <a href="#" onclick="history.back()" aria-label="Go back">
                        <i class="fa fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
    </div>
    <section class="content">
        <div class="box">
            <div class="card-header bg-primary text-white">
                <i class="fa-solid fa-clipboard-list me-1"></i> User Access Master
            </div>

            <div class="box-body">
                <div class="row">
                    <div class="col">
                        <!-- SELECT USER -->
                     <form method="GET" class="mb-3">
                        <label class="fw-bold">Select User</label>
                    
                        <input type="text"
                               class="form-control"
                               list="userList"
                               id="user_input"
                               placeholder="Search user..."
                               autocomplete="off"
                               value="<?= htmlspecialchars($selected_user_text) ?>">
                    
                        <input type="hidden"
                               name="user_id"
                               id="user_id"
                               value="<?= $selected_user ?>">
                    
                        <datalist id="userList">
                            <?php foreach ($userData as $u) { ?>
                                <option value="<?= htmlspecialchars($u['text']) ?>"
                                        data-id="<?= $u['id'] ?>">
                                </option>
                            <?php } ?>
                        </datalist>
                    </form>


                        
                        <?php if ($selected_user) { ?>
                
                        <form method="POST" id="accessForm">
                            <input type="hidden" name="user_id" value="<?= $selected_user ?>">
                
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <input type="checkbox" id="globalSelect" class="filled-in chk-col-primary">
                                    <label for="globalSelect" class="fw-bold small-label">Select All</label>
                                </div>
                
                                <div style="width:420px;">
                                    <input type="text" id="moduleSearch" class="form-control search-input" placeholder="Search modules (type to filter)">
                                </div>
                            </div>
                
                            <div class="accordion" id="modulesAccordion">
                                <div class="row">
                                <?php
                                $i = 0;
                                foreach ($modules as $moduleName => $categories):
                                    $color = $colors[$i % count($colors)];
                                    $i++;
                                    $moduleKey = keyify($moduleName);
                                    $hasCategories = !empty($categories);
                                ?>
                                    <div class="col-md-6 mb-4 module-card" data-module-name="<?= htmlspecialchars(strtolower($moduleName)) ?>">
                                        <div class="permission-card">
                
                                            <div class="module-header mb-2">
                                                <div>
                                                    <h5 class="text-<?= $color ?> mb-0" style="display:inline-block;"><?= htmlspecialchars($moduleName) ?></h5>
                                                </div>
                                                <div>
                                                    <input type="checkbox"
                                                        id="module_chk_<?= $moduleKey ?>"
                                                        class="filled-in chk-col-<?= $color ?> module-check"
                                                        data-module="<?= $moduleKey ?>">
                                                    <label for="module_chk_<?= $moduleKey ?>" class="small-label">All</label>
                                                </div>
                                            </div>
                
                                            <div class="accordion-item">
                                                <h2 class="accordion-header" id="heading_<?= $moduleKey ?>">
                                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_<?= $moduleKey ?>" aria-expanded="false" aria-controls="collapse_<?= $moduleKey ?>">
                                                        <small class="text-muted"><?= $moduleName ?></small>
                                                    </button>
                                                </h2>
                
                                                <div id="collapse_<?= $moduleKey ?>" class="accordion-collapse collapse" aria-labelledby="heading_<?= $moduleKey ?>" data-bs-parent="#modulesAccordion">
                                                    <div class="accordion-body">
                
                                                        <?php if ($hasCategories): ?>
                                                            <?php foreach ($categories as $catName => $pages): 
                                                                $catKey = keyify($catName);
                                                            ?>
                                                                <div class="mb-2">
                                                                    <div class="d-flex justify-content-between align-items-center">
                                                                        <strong><?= htmlspecialchars($catName) ?></strong>
                                                                        <div>
                                                                            <input type="checkbox" class="filled-in chk-col-<?= $color ?> category-check" id="catchk_<?= $moduleKey ?>_<?= $catKey ?>" data-module="<?= $moduleKey ?>" data-category="<?= $catKey ?>">
                                                                            <label for="catchk_<?= $moduleKey ?>_<?= $catKey ?>" class="small-label">All</label>
                                                                        </div>
                                                                    </div>
                
                                                                    <?php foreach ($pages as $page): 
                                                                        $pageKey = keyify($page);
                                                                        $perm = $access_data[$page] ?? ['can_view'=>0,'can_add'=>0,'can_edit'=>0,'can_delete'=>0];
                                                                    ?>
                                                                    <div class="page-block">
                                                                        <div class="d-flex justify-content-between align-items-center">
                                                                            <div><strong><?= htmlspecialchars($page) ?></strong></div>
                                                                            <div style="display:flex; gap:10px; align-items:center;">
                                                                                <div>
                                                                                    <input type="checkbox" id="view_<?= $moduleKey ?>_<?= $pageKey ?>" class="filled-in chk-col-<?= $color ?> child-check module-<?= $moduleKey ?> cat-<?= $moduleKey ?>-<?= $catKey ?>" name="access[<?= $page ?>][view]" <?= $perm['can_view'] ? 'checked':'' ?>>
                                                                                    <label for="view_<?= $moduleKey ?>_<?= $pageKey ?>">View</label>
                                                                                </div>
                                                                                <div>
                                                                                    <input type="checkbox" id="add_<?= $moduleKey ?>_<?= $pageKey ?>" class="filled-in chk-col-<?= $color ?> child-check module-<?= $moduleKey ?> cat-<?= $moduleKey ?>-<?= $catKey ?>" name="access[<?= $page ?>][add]" <?= $perm['can_add'] ? 'checked':'' ?>>
                                                                                    <label for="add_<?= $moduleKey ?>_<?= $pageKey ?>">Add</label>
                                                                                </div>
                                                                                <div>
                                                                                    <input type="checkbox" id="edit_<?= $moduleKey ?>_<?= $pageKey ?>" class="filled-in chk-col-<?= $color ?> child-check module-<?= $moduleKey ?> cat-<?= $moduleKey ?>-<?= $catKey ?>" name="access[<?= $page ?>][edit]" <?= $perm['can_edit'] ? 'checked':'' ?>>
                                                                                    <label for="edit_<?= $moduleKey ?>_<?= $pageKey ?>">Edit</label>
                                                                                </div>
                                                                                <div>
                                                                                    <input type="checkbox" id="del_<?= $moduleKey ?>_<?= $pageKey ?>" class="filled-in chk-col-<?= $color ?> child-check module-<?= $moduleKey ?> cat-<?= $moduleKey ?>-<?= $catKey ?>" name="access[<?= $page ?>][delete]" <?= $perm['can_delete'] ? 'checked':'' ?>>
                                                                                    <label for="del_<?= $moduleKey ?>_<?= $pageKey ?>">Delete</label>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <?php endforeach; ?>
                                                                </div>
                                                                <hr>
                                                            <?php endforeach; ?>
                
                                                        <?php else: // leaf module (Dashboard etc.) ?>
                                                            <?php
                                                            $perm = $access_data[$moduleName] ?? ['can_view'=>0,'can_add'=>0,'can_edit'=>0,'can_delete'=>0];
                                                            ?>
                                                            <div class="page-block">
                                                                <strong><?= htmlspecialchars($moduleName) ?></strong><br>
                                                                <input type="checkbox" class="filled-in chk-col-<?= $color ?> child-check module-<?= $moduleKey ?>" id="view_<?= $moduleKey ?>" name="access[<?= $moduleName ?>][view]" <?= $perm['can_view'] ? 'checked':'' ?>>
                                                                <label for="view_<?= $moduleKey ?>">View</label>
                
                                                                <input type="checkbox" class="filled-in chk-col-<?= $color ?> child-check module-<?= $moduleKey ?>" id="add_<?= $moduleKey ?>" name="access[<?= $moduleName ?>][add]" <?= $perm['can_add'] ? 'checked':'' ?>>
                                                                <label for="add_<?= $moduleKey ?>">Add</label>
                
                                                                <input type="checkbox" class="filled-in chk-col-<?= $color ?> child-check module-<?= $moduleKey ?>" id="edit_<?= $moduleKey ?>" name="access[<?= $moduleName ?>][edit]" <?= $perm['can_edit'] ? 'checked':'' ?>>
                                                                <label for="edit_<?= $moduleKey ?>">Edit</label>
                
                                                                <input type="checkbox" class="filled-in chk-col-<?= $color ?> child-check module-<?= $moduleKey ?>" id="del_<?= $moduleKey ?>" name="access[<?= $moduleName ?>][delete]" <?= $perm['can_delete'] ? 'checked':'' ?>>
                                                                <label for="del_<?= $moduleKey ?>">Delete</label>
                                                            </div>
                                                        <?php endif; ?>
                
                                                    </div>
                                                </div>
                                            </div>
                
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                </div>
                            </div>
                
                            <div class="mt-3">
                                <button class="btn btn-primary px-4">Save Access</button>
                            </div>
                        </form>
                
                        <?php } // end selected_user ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
  </div>
</div>


<script>
const input = document.getElementById('user_input');
const hiddenId = document.getElementById('user_id');

input.addEventListener('input', () => {
    hiddenId.value = '';
});

input.addEventListener('change', function () {
    const options = document.querySelectorAll('#userList option');

    for (const opt of options) {
        if (opt.value === this.value) {
            hiddenId.value = opt.dataset.id;
            this.form.submit();
            break;
        }
    }
});
</script>

<script>
// Helpers
function updateGlobalSelect() {
    const allModuleChecks = document.querySelectorAll('.module-check');
    const allChecked = Array.from(allModuleChecks).length > 0 && Array.from(allModuleChecks).every(cb => cb.checked);
    document.getElementById('globalSelect').checked = allChecked;
}
function updateModuleFromChildren(moduleKey) {
    const children = document.querySelectorAll('.module-' + moduleKey);
    const moduleChk = document.querySelector('#module_chk_' + moduleKey);
    if (!moduleChk) return;
    if (children.length === 0) { moduleChk.checked = false; return; }
    moduleChk.checked = Array.from(children).every(c => c.checked);
    updateGlobalSelect();
}
function updateCategoryFromChildren(moduleKey, catKey) {
    const children = document.querySelectorAll('.cat-' + moduleKey + '-' + catKey);
    const catChk = document.querySelector('#catchk_' + moduleKey + '_' + catKey);
    if (!catChk) return;
    catChk.checked = children.length > 0 && Array.from(children).every(c => c.checked);
    updateModuleFromChildren(moduleKey);
}

// Global select toggles all
document.getElementById('globalSelect').addEventListener('change', function() {
    const checked = this.checked;
    document.querySelectorAll('#accessForm input[type="checkbox"]').forEach(cb => cb.checked = checked);
});

// Module-level toggle
document.querySelectorAll('.module-check').forEach(function(mcb) {
    mcb.addEventListener('change', function() {
        const moduleKey = this.dataset.module;
        const checked = this.checked;
        document.querySelectorAll('.module-' + moduleKey).forEach(cb => cb.checked = checked);
        document.querySelectorAll('[id^="catchk_' + moduleKey + '_"]').forEach(cc => cc.checked = checked);
        updateGlobalSelect();
    });
});

// Category-level toggle
document.querySelectorAll('.category-check').forEach(function(ccb) {
    ccb.addEventListener('change', function() {
        const moduleKey = this.dataset.module;
        const catKey = this.dataset.category;
        const checked = this.checked;
        document.querySelectorAll('.cat-' + moduleKey + '-' + catKey).forEach(cb => cb.checked = checked);
        updateModuleFromChildren(moduleKey);
        updateGlobalSelect();
    });
});

// Child checkboxes (View/Add/Edit/Delete) auto-update category and module
document.querySelectorAll('.child-check').forEach(function(cb) {
    cb.addEventListener('change', function() {
        const clsList = Array.from(this.classList);
        const moduleCls = clsList.find(c => c.startsWith('module-'));
        const catCls = clsList.find(c => c.startsWith('cat-'));
        if (moduleCls) {
            const moduleKey = moduleCls.replace('module-','');
            if (catCls) {
                const parts = catCls.split('-');
                const catKey = parts.slice(2).join('_');
                updateCategoryFromChildren(moduleKey, catKey);
            } else {
                updateModuleFromChildren(moduleKey);
            }
        }
        updateGlobalSelect();
    });
});

// Initial sync on load
document.addEventListener('DOMContentLoaded', function() {
    const moduleKeys = new Set();
    document.querySelectorAll('.child-check').forEach(ch => {
        Array.from(ch.classList).forEach(c => {
            if (c.startsWith('module-')) moduleKeys.add(c.replace('module-',''));
        });
    });
    moduleKeys.forEach(mk => updateModuleFromChildren(mk));
    document.querySelectorAll('.category-check').forEach(cc => {
        const moduleKey = cc.dataset.module;
        const catKey = cc.dataset.category;
        updateCategoryFromChildren(moduleKey, catKey);
    });
    updateGlobalSelect();
});

// Search filter
document.getElementById('moduleSearch').addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('.module-card').forEach(card => {
        const name = card.dataset.moduleName || '';
        if (!q || name.indexOf(q) !== -1) card.style.display = ''; else card.style.display = 'none';
    });
});
</script>

<?php include('footer.php'); ?>
