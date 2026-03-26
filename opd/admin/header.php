<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../index';</script>";
    exit;
}

date_default_timezone_set("Asia/Kolkata");
include('../../db_conn.php');
include('../../function.php');
$login_username = $_SESSION['username'];
$user_id = $_SESSION['user_id'] ?? 0;
$login_id = $_SESSION['userid '] ?? 0;
$username = $_SESSION['username'] ?? '';
$login_username = $_SESSION['username'] ?? '';;
$clinicId  = $_SESSION['clinicId'] ?? 0;
$clinic_name = $_SESSION['clinic_name'] ?? 'Unknown Clinic';
$clinic_logo   = "";
$uname = $_SESSION['UNAME'] ?? 'User';
$user_access = [];


$query = "SELECT `UNAME`, `img`, regmod FROM `dba` WHERE `dUSERNAME` = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $login_username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$username = htmlspecialchars($user['UNAME'] ?? $login_username);
$img = $user['img'] ?? '';
$role = $user['regmod'];
$_SESSION['role'] = $role;  

if ($user_id > 0) {
    $stmt = $conn->prepare("
        SELECT page_name 
        FROM user_access 
        WHERE user_id = ? AND (
            can_view = 1 OR can_add = 1 OR can_edit = 1 OR can_delete = 1
        )
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $user_access[] = strtolower($row['page_name']);
    }
    $stmt->close();
}

$modules = [
    "Dashboard" => [],

    "OPD" => [
        "Master" => [
            "clinic_information_master","dept_master","doctor_master",
            "instruction_master","dosage_master","template_master",
            "users","users_access_master","LogActivity"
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

    "Pharmacy" => [
        "Master" => ["pharma_category_master","pharma_medicine_master","pharma_vendor_master","pharma_stock_master"],
        "Transactions" => ["pharma_sales","pharma_purchase","pharma_return"],
        "Reports" => ["pharma_stock_report","pharma_sales_report","pharma_expiry_report"]
    ],

    "Cardiology" => [
        "Master" => ["cardio_test_master", "cardio_package_master"],
        "Transactions" => ["cardio_appointment_entry", "cardio_result_entry"],
        "Reports" => ["cardio_daily_report", "cardio_summary_report"]
    ],
    
    "Nursing" => [
        "Master" => ["nursing_procedure_master","nursing_checklist_master"],
        "Transactions" => ["nursing_daily_care","nursing_progress_notes"],
        "Reports" => ["nursing_summary_report","nursing_service_report"]
    ],

    "Billing" => [
        "Master" => ["billing_head_master"],
        "Transactions" => [ "opd_billing", "billing_generate","billing_payment"],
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
        "Master" => ["role_master","user_setting","system_config", "log_activity"]
    ]
];

function hasAccess(string $key): bool
{
    global $user_access, $modules;

    $keyLower = strtolower($key);

    // If this is a defined module (OPD, IPD, etc.)
    if (isset($modules[$key])) {
        $moduleDef = $modules[$key];

        // No submodules/pages (e.g., Dashboard as a single page)
        if (empty($moduleDef)) {
            return in_array($keyLower, $user_access);
        }

        // Flatten categories → pages
        foreach ($moduleDef as $category => $pages) {
            foreach ($pages as $pageName) {
                if (in_array(strtolower($pageName), $user_access)) {
                    return true;
                }
            }
        }
        return false;
    }

    // Not a module name → treat key as direct page_name
    return in_array($keyLower, $user_access);
}

$sql = "SELECT userid, img FROM dba WHERE dUSERNAME = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $login_username);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $img = $row["img"];
}
$stmt->close();


if ($role == 'administrator' || $role == 'superadmin') {
    $clinic_logo = "../images/logo-letter.png";
} else {
    if ($clinicId > 0) {
        $sql = "SELECT logo FROM clinic_info WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $clinicId);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {
            $clinic_logo = $row["logo"];
        }
        $stmt->close();
    }

    // If no clinic logo found → use default
    if (empty($clinic_logo)) {
        $clinic_logo = "../images/logo-letter.png";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description"
        content="E-Clinic Solutions by Abhitechbot offers advanced healthcare software services, including patient management systems, online appointment bookings, diagnostic tools, and more to streamline medical operations efficiently.">
    <meta name="keywords"
        content="E-Clinic Solutions, Abhitechbot, Healthcare Software, Patient Management System, Online Appointment Booking, Diagnostic Software, Clinic Management, Healthcare IT, Medical Software, Digital Healthcare">
    <meta name="author" content="Abhitechbot">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="icon" href="../images/favicon.ico">
    <title>
        <?php
            if($clinicId == 2){
                echo 'Ramkrishna IVF CRM';
            }else{
                echo 'Rhythm E-Clinic Solutions';
            }
        ?>
        
        </title>
    <!-- CSS -->
    <link rel="stylesheet" href="css/vendors_css.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/skin_color.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
    <!-- jQuery -->
    <script src="js/jquery-3.7.1.js"></script>
    <!-- SweetAlert -->
    <script src="js/sweetalert.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Select2 CSS & JS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    
    <!--Echarts-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/echarts/6.0.0/echarts.min.js" integrity="sha512-4/g9GAdOdTpUP2mKClpKsEzaK7FQNgMjq+No0rX8XZlfrCGtbi4r+T/p5fnacsEC3zIAmHKLJUL7sh3/yVA4OQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    
    <!--InputMask Js-->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.9/jquery.inputmask.min.js" integrity="sha512-F5Ul1uuyFlGnIT1dk2c4kB4DBdi5wnBJjVhL7gQlGh46Xn0VhvD8kgxLtjdZ5YN83gybk/aASUAlpdoWUjRR3g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>
        /* Action icon buttons */
        .action-icons .icon-btn {
            width: 32px;
            height: 32px;
            border: 1px solid #4c63ff;
            color: #4c63ff;
            border-radius: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        /* Hover */
        .action-icons .icon-btn:hover {
            background: #4c63ff;
            color: #fff;
        }
        
        /* PDF (Red) */
        .action-icons .icon-danger {
            border-color: #ff4d4f;
            color: #ff4d4f;
        }
        
        .action-icons .icon-danger:hover {
            background: #ff4d4f;
            color: #fff;
        }
        
    
    /*Date range style*/
    .gmail-select {
        height: 44px;
        padding: 10px 14px;
        border-radius: 8px;
        border: 1px solid #dadce0;
        font-size: 14px;
        color: #202124;
        background-color: #fff;
        transition: all 0.2s ease;
    }
    
    .gmail-select:focus {
        border-color: #1a73e8;
        box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.2);
        outline: none;
    }
    
    .gmail-select option {
        font-size: 14px;
    }
    
    /* Gmail-style input wrapper */
    .gmail-input {
        position: relative;
        width: 100%;
    }
    
    /* Input */
    .gmail-input input {
        width: 100%;
        height: 46px;
        padding: 12px 10px;
        font-size: 14px;
        border-radius: 6px;
        border: 1px solid #dadce0;
        outline: none;
        background: #fff;
    }
    
    /* Focus */
    .gmail-input input:focus {
        border-color: #1a73e8;
    }
    
    /* Floating label */
    .gmail-input label {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: #fff;
        padding: 0 5px;
        color: #5f6368;
        font-size: 14px;
        pointer-events: none;
        transition: 0.2s ease;
    }
    
    /* Float on focus or value */
    .gmail-input input:focus + label,
    .gmail-input input:not(:placeholder-shown) + label {
        top: -6px;
        font-size: 12px;
        color: #1a73e8;
    }
    
    /* Select & Button match */
    .gmail-select {
        height: 46px;
        border-radius: 6px;
    }
    
    .gmail-btn {
        height: 46px;
        border-radius: 6px;
        font-weight: 500;
    }
    
    .flatpickr-calendar {
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        border: none;
    }
    
    .flatpickr-day.selected,
    .flatpickr-day.startRange,
    .flatpickr-day.endRange {
        background: #1a73e8;
        border-color: #1a73e8;
    }
    
    .flatpickr-day.today {
        border-color: #1a73e8;
    }
    
    
    
    /*Index page Ads slider*/
       .greeting-widget{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:14px;
    }
    
    .greet-right{
      min-width: 480px;          /* adjust */
      max-width: 560px;          /* adjust */
    }
    
    .ads-slider{
      position: relative;
      width: 100%;
      height: 90px;              /* adjust */
      border-radius: 12px;
      overflow: hidden;
      background: #f3f4f6;
      border: 1px solid #e5e7eb;
    }
    
    .ads-slide{
      position:absolute;
      inset:0;
      opacity:0;
      transition: opacity .45s ease;
      display:block;
    }
    
    .ads-slide.active{ opacity:1; }
    
    .ads-slide img{
      width:100%;
      height:100%;
      object-fit: cover;
      display:block;
    }
    
    .ads-nav{
      position:absolute;
      top:50%;
      transform:translateY(-50%);
      width:28px;
      height:28px;
      border-radius:999px;
      border:0;
      cursor:pointer;
      background: rgba(0,0,0,.35);
      color:#fff;
      font-size:18px;
      line-height:28px;
      display:flex;
      align-items:center;
      justify-content:center;
    }
    
    .ads-nav.prev{ left:8px; }
    .ads-nav.next{ right:8px; }
    
    .ads-dots{
      position:absolute;
      bottom:6px;
      left:0;
      right:0;
      display:flex;
      gap:6px;
      justify-content:center;
    }
    
    .ads-dots button{
      width:7px;
      height:7px;
      border-radius:999px;
      border:0;
      cursor:pointer;
      opacity:.55;
    }
    
    .ads-dots button.active{ opacity:1; }
    
    </style>
    </head>

<body class="hold-transition light-skin sidebar-mini theme-success fixed dashboard-zoom" id="body">
    <!--<div class="dashboard-zoom">-->
    <div class="wrapper">
        <?php require_once('../../auth.php');?>
        <header class="main-header" style="box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);">
            <div class="d-flex align-items-center logo-box justify-content-start">
                <!-- Logo -->
                <!--<a href="index" class="logo">-->
                <!--    <div class="logo-mini w-50">-->
                <!--        <span class="light-logo"><img src="../images/logo-letter.png" alt="logo"></span>-->
                <!--        <span class="dark-logo"><img src="../images/logo-letter.png" alt="logo"></span>-->
                <!--    </div>-->
                <!--    <div class="logo-lg">-->
                <!--        <span class="light-logo"><img src="../images/logo-dark-text.png" alt="logo"></span>-->
                <!--        <span class="dark-logo"><img src="../images/logo-light-text.png" alt="logo"></span>-->
                <!--    </div>-->
                <!--</a>-->
                <a href="index" class="logo">
                    <!--<div class="logo-mini w-50">-->
                    <!--    <span class="light-logo">-->
                    <!--        <img src="<?= htmlspecialchars($clinic_logo) ?>" alt="logo">-->
                    <!--    </span>-->
                    <!--    <span class="dark-logo">-->
                    <!--        <img src="<?= htmlspecialchars($clinic_logo) ?>" alt="logo">-->
                    <!--    </span>-->
                    <!--</div>-->
                
                    <div class="logo-lg">
                        <span class="light-logo">
                            <img src="<?= htmlspecialchars($clinic_logo) ?>" alt="logo">
                        </span>
                        <span class="dark-logo">
                            <img src="<?= htmlspecialchars($clinic_logo) ?>" alt="logo">
                        </span>
                    </div>
                </a>

            </div>

            <!-- Header Navbar -->
            <nav class="navbar navbar-static-top">
                <div class="app-menu">
                    <ul class="header-megamenu nav">
                        <li class="btn-group nav-item">
                            <a href="#" class="waves-effect waves-light nav-link push-btn btn-primary-light"
                                data-toggle="push-menu" role="button">
                                <i class="fa-solid fa-bars"></i>
                            </a>
                        </li>
                        <li class="btn-group d-lg-inline-flex d-none">
                            <div class="app-menu">
                                <div class="search-bx mx-5">
                                    <form autocomplete="off">
                                        <div class="input-group">
                                            <input type="search" id="searchInput" class="form-control"
                                                placeholder="Search...">
                                        </div>
                                        <div id="suggestion-box" class="list-group position-absolute"></div>
                                    </form>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="navbar-custom-menu r-side">
                    <ul class="nav navbar-nav">
                        <!--Main Menu-->
                        <li class="btn-group nav-item d-lg-inline-flex d-none">
                            <a href="#" class="waves-effect waves-light push-btn btn btn-primary-light"
                                data-bs-toggle="modal" data-bs-target="#main-menu-modal">
                                <i class="fa-solid fa-layer-group"></i>
                            </a>
                        </li>
                        <!-- Full Screen -->
                        <li class="btn-group nav-item d-lg-inline-flex d-none">
                            <a href="#" data-provide="fullscreen"
                                class="waves-effect waves-light nav-link full-screen btn-warning-light"
                                title="Full Screen">
                                <i class="fa-solid fa-expand"></i>
                            </a>
                        </li>
                        <?php if (hasAccess('WhatsappChat')): ?>
                        <!-- Notifications -->
                            <li class="dropdown notifications-menu">
                            <a href="#"
                                class="position-relative d-flex align-items-center justify-content-center dropdown-toggle"
                                data-bs-toggle="dropdown" title="Notifications"
                                style="background: #00c8ff; width: 50px; height: 50px; border-radius: 12px; box-shadow: 0 3px 6px rgba(0,0,0,0.1);">
                                <i class="fa-solid fa-bell fa-lg text-white"></i>
                                <span id="notif-badge"
                                    class="position-absolute bg-danger text-white rounded-circle fw-bold shadow-sm"
                                    style="display:none; top:2px; left:50%; transform:translateX(-50%);
                                          font-size:0.65rem; width:18px; height:18px;
                                          align-items:center; justify-content:center; border:2px solid #00c8ff;">
                                </span>
                            </a>
                            <ul class="dropdown-menu animated bounceIn" id="notifications"
                                style="width:320px; max-height:420px; overflow-y:auto;">
                                <li class="header">
                                    <div class="p-2 px-3 d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">Notifications</h5>
                                        <a href="#" class="text-danger" onclick="clearNotifications()">Clear All</a>
                                    </div>
                                </li>
                                <li>
                                    <ul class="menu sm-scrol" id="notif-list">
                                        <li><div class="text-center text-muted py-3">Loading...</div></li>
                                    </ul>
                                </li>
                                <li class="footer text-center py-2">
                                    <a href="wb_chat">View all</a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <div class="navbar-custom-menu r-side">
                    <ul class="nav navbar-nav">
                        <!-- Theme toggle -->
                        <li class="nav-item d-flex align-items-center px-2">
                            <button class="btn btn-sm" style="background-color: #1DBFC1;" id="themeToggle"
                                title="Toggle Theme">
                                <i class="fa-solid fa-moon" id="themeIcon"></i>
                            </button>
                        </li>
                        <!-- User Account-->
                        <li class="dropdown user user-menu">
                            <a href="#" class="waves-effect waves-light dropdown-toggle w-auto l-h-12 bg-transparent py-0 no-shadow"
                                data-bs-toggle="dropdown" title="User">
                                <div class="d-flex pt-5">
                                    <div class="text-end me-10">
                                        <p class="pt-5 fs-14 mb-0 fw-700 text-primary"
                                            style="text-transform: capitalize;">
                                            <?php echo $login_username; ?>
                                        </p>
                                    </div>
                                    <img src="upload/<?php echo (!empty($img)) ? htmlspecialchars($img) : '../../assets/imsges/avatar/avatar-1.png'; ?>"
                                        class="avatar rounded-10 bg-primary-light h-40 w-40" alt="" />
                                </div>
                            </a>
                            <ul class="dropdown-menu animated flipInX">
                                <li class="user-body">
                                    <a class="dropdown-item" href="profile"><i class="fa-solid fa-user"></i>
                                        Profile</a>
                                    <?php if (hasAccess('log_activity')): ?>
                                    <a class="dropdown-item" href="log_activity"><i
                                            class="fa-solid fa-font-awesome"></i>
                                        Logs</a>
                                    <?php endif; ?>
                                    
                                     <?php
                                        if ($clinicId == 2){
                                   
                                        }else{
                                            echo '<a class="dropdown-item" href="help"><i class="fa-solid fa-headset"></i>
                                        Help</a>';
                                        }
                                        ?>
                                        <?php
                                        if ($clinicId == 2){
                                   
                                        }else{
                                             echo '<a class="dropdown-item" href="#" data-bs-toggle="modal"
                                        data-bs-target=".kryboardshortcuts"><i class="fa-solid fa-keyboard"></i>
                                        Keyboard Shortcuts</a>';
                                        }
                                        ?>
                                         <?php
                                        if ($clinicId == 2){
                                            echo '<a class="dropdown-item" href="documentation" target="_BLANK"><i class="fa-brands fa-readme"></i>
                                        Documentation</a>';
                                        }
                                        ?>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="../../logout"><i class="fa-solid fa-lock"></i>Logout</a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>

        <!-- Main Menu Modal -->
        <div class="modal fade" id="main-menu-modal" tabindex="-1">
            <div class="modal-dialog modal-fullscreen">
                <div class="modal-content">
                    <div class="modal-header border-0">
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body custom-scroll">
                        <!-- Search Bar -->
                        <div class="search-box mb-4">
                            <input type="text" class="form-control search-input" placeholder="Search">
                        </div>
                        <!-- App Grid -->
                        <div class="app-grid">
                            <?php if (hasAccess('Dashboard')): ?>
                            <a href="index" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/dashboard.png" alt="dashboard" class="icon-invert">
                                </div>
                                <div class="app-title">Dashboard</div>
                            </a>
                            <?php endif; ?>
                            <?php if (hasAccess('OPD')): ?>
                            <a href="opd/admin/" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/opd.png" alt="OPD">
                                </div>
                                <div class="app-title">OPD</div>
                            </a>
                            <?php endif; ?>

                            <?php if (hasAccess('IPD')): ?>
                            <a href="IPD_dashboard" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/ipd.png" alt="IPD">
                                </div>
                                <div class="app-title">IPD</div>
                            </a>
                            <?php endif; ?>

                            <?php if (hasAccess('Pharmacy')): ?>
                            <a href="../pharmacy/" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/pharmacy.png" alt="Pharmacy">
                                </div>
                                <div class="app-title">Pharmacy</div>
                            </a>
                            <?php endif; ?>

                            <?php if (hasAccess('OT')): ?>
                            <a href="ot/admin/" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/ot.png" alt="OT">
                                </div>
                                <div class="app-title">OT</div>
                            </a>
                            <?php endif; ?>

                            <?php if (hasAccess('Radiology')): ?>
                            <a href="radiology_report_upload" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/radiology.png" alt="Radiology">
                                </div>
                                <div class="app-title">Radiology</div>
                            </a>
                            <?php endif; ?>

                            <?php if (hasAccess('Pathology')): ?>
                            <a href="pathology/admin" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/pathology.png" alt="pathology">
                                </div>
                                <div class="app-title">Pathology</div>
                            </a>
                            <?php endif; ?>
                            
                            <?php if (hasAccess('Cardiology')): ?>
                            <a href="cardiology_dashboard" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/cardiology.png" alt="cardiology">
                                </div>
                                <div class="app-title">Cardiology</div>
                            </a>
                            <?php endif; ?>

                            <?php if (hasAccess('Contacts')): ?>
                            <a href="contact/" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/contact.png" alt="Contacts">
                                </div>
                                <div class="app-title">Contacts</div>
                            </a>
                            <?php endif; ?>

                            <?php if (hasAccess('CRM')): ?>
                            <a href="crm_dashboard" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/crm.png" alt="CRM">
                                </div>
                                <div class="app-title">CRM</div>
                            </a>
                            <?php endif; ?>
                            
                            
                            
                            <?php if (hasAccess('Telerad')): ?>
                            <a href="telerad_dashboard" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/telerad.jpg" alt="Telerad">
                                </div>
                                <div class="app-title">Telerad</div>
                            </a>
                            <?php endif; ?>
                            
                            <?php if (hasAccess('Expense Management')): ?>
                                <a href="expense_dashboard" class="app-item">
                                    <div class="app-icon">
                                        <img src="../images/main-menu/expense-management.png" alt="expense">
                                    </div>
                                    <div class="app-title">Expense Management</div>
                                </a>
                            <?php endif; ?>
                            <?php if (hasAccess('Renewals')): ?>
                                <a href="renewals_dashboard" class="app-item">
                                    <div class="app-icon">
                                        <img src="../images/main-menu/Renewals.jpg" alt="Renewals">
                                    </div>
                                    <div class="app-title">Renewals</div>
                                </a>
                            <?php endif; ?>
                            <?php if (hasAccess('Whatsapp')): ?>
                            <a href="wb_chat" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/whatsapp.png" alt="Whatsapp">
                                </div>
                                <div class="app-title">Whatsapp</div>
                            </a>
                            <?php endif; ?>
                            <?php if (hasAccess('Calender')): ?>
                            <a href="calendar/" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/calendar.png" alt="Calendar">
                                </div>
                                <div class="app-title">Calendar</div>
                            </a>
                            <?php endif; ?>
                            <?php if (hasAccess('Settings')): ?>
                            <a href="settings/" class="app-item">
                                <div class="app-icon">
                                    <img src="../images/main-menu/settings.png" alt="Settings">
                                </div>
                                <div class="app-title">Settings</div>
                            </a>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <aside class="main-sidebar" style="box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);">
            <section class="sidebar position-relative">
                <div class="help-bt">
                    <a href="tel:+918101202074" class="d-flex align-items-center">
                        <div class="bg-danger rounded10 h-50 w-50 l-h-50 text-center me-15">
                            <i data-feather="mic"></i>
                            <img src="../images/emergency.png" height="40px">
                        </div>
                        <h4 class="mb-0">Emergency<br>help</h4>
                    </a>
                </div>
                <div class="multinav">
                    <div class="multinav-scroll" style="height: 100%;">
                        <!-- sidebar menu-->
                        <ul class="sidebar-menu" data-widget="tree">
                            <?php if (hasAccess('Dashboard')): ?>
                            <li>
                                <a href="index">
                                    <i class="fa-solid fa-desktop"></i>
                                    <span>Dashboard</span>
                                </a>
                            </li>
                            <?php endif; ?>
                            <!-- ===================== MASTER (NEW STRUCTURE) ===================== -->
                            <?php if (
                                hasAccess('OPD') ||
                                hasAccess('IPD') ||
                                hasAccess('OT') ||
                                hasAccess('Radiology') ||
                                hasAccess('Pathology') ||
                                hasAccess('Cardiology') ||
                                hasAccess('Pharmacy') ||
                                hasAccess('Nursing') ||
                                hasAccess('Billing') ||
                                hasAccess('Whatsapp')
                            ): ?>
                            <li class="treeview">
                                <a href="#">
                                    <i class="fa-solid fa-server"></i>
                                    <span>Master</span>
                                    <i class="fa-solid fa-angle-right pull-right"></i>
                                </a>
                                <ul class="treeview-menu">
                                    <!-- *************** OPD MASTER *************** -->
                                    <?php if (hasAccess('OPD')): ?>
                                    <li class="treeview">
                                        <a href="#">
                                            <i class="fa-solid fa-stethoscope"></i> OPD
                                            <i class="fa-solid fa-angle-right pull-right"></i>
                                        </a>
                                        <ul class="treeview-menu">
                                            <?php
                                            $opdMaster = [
                                                "clinic_information_master" => "Clinic Info",
                                                "dept_master" => "Dept Master",
                                                "doctor_master" => "Doctor Master",
                                                "test_master" => "Test Master",
                                                "category_master" => "Category Master",
                                                "payment_mode" => "Payment Mode",
                                                "doctor_share" => "Doctor Share",
                                                "centre_share" => "Centre Share",
                                                "instruction_master" => "Instruction Master",
                                                "dosage_master" => "Dosage Master",
                                                "users" => "User Master",
                                                "users_access_master" => "Users Access Master"
                                            ];
                                            foreach ($opdMaster as $key => $label):
                                                if (hasAccess($key)):
                                            ?>
                                            <li>
                                                <a href="<?php echo $key; ?>">
                                                    <i class="fa-solid fa-code-commit me-2"></i><?php echo $label; ?>
                                                </a>
                                            </li>
                                            <?php
                                                endif;
                                            endforeach;
                                            ?>
                                        </ul>
                                    </li>
                                    <?php endif; ?>
                                    <!-- *************** IPD MASTER *************** -->
                                    <?php if (hasAccess('IPD')): ?>
                                    <li class="treeview">
                                        <a href="#">
                                            <i class="fa-solid fa-hospital-user"></i> IPD
                                            <i class="fa-solid fa-angle-right pull-right"></i>
                                        </a>
                                        <ul class="treeview-menu">
                                            <?php
                                            $ipdMaster = [
                                                "ipd_room_master" => "Room Master",
                                                "ipd_bed_master" => "Bed Master",
                                                "ipd_charge_master" => "Charge Master",
                                                "ipd_treatment_master" => "Treatment Master",
                                                "ipd_department_master" => "Dept Master"
                                            ];
                                            foreach ($ipdMaster as $key => $label):
                                                if (hasAccess($key)):
                                            ?>
                                            <li>
                                                <a href="<?php echo $key; ?>">
                                                    <i class="fa-solid fa-code-commit me-2"></i><?php echo $label; ?>
                                                </a>
                                            </li>
                                            <?php
                                                endif;
                                            endforeach;
                                            ?>
                                        </ul>
                                    </li>
                                    <?php endif; ?>

                                    <!-- *************** OT MASTER *************** -->
                                    <?php if (hasAccess('OT')): ?>
                                    <li class="treeview">
                                        <a href="#">
                                            <i class="fa-solid fa-hospital-user"></i> OT
                                            <i class="fa-solid fa-angle-right pull-right"></i>
                                        </a>
                                        <ul class="treeview-menu">
                                            <?php
                                            $otMaster = [
                                                "ipd_room_master" => "Room Master",
                                                "ipd_bed_master" => "Bed Master",
                                                "ipd_charge_master" => "Charge Master",
                                                "ipd_treatment_master" => "Treatment Master",
                                                "ipd_department_master" => "Dept Master"
                                            ];
                                            foreach ($otMaster as $key => $label):
                                                if (hasAccess($key)):
                                            ?>
                                            <li>
                                                <a href="<?php echo $key; ?>">
                                                    <i class="fa-solid fa-code-commit me-2"></i><?php echo $label; ?>
                                                </a>
                                            </li>
                                            <?php
                                                endif;
                                            endforeach;
                                            ?>
                                        </ul>
                                    </li>
                                    <?php endif; ?>

                                    <!-- *************** Settings MASTER *************** -->
                                    <?php if (hasAccess('Settings')): ?>
                                    <li class="treeview">
                                        <a href="#">
                                           <i class="fa-solid fa-gear"></i> Settings
                                            <i class="fa-solid fa-angle-right pull-right"></i>
                                        </a>
                                        <ul class="treeview-menu">
                                            <?php
                                            $SettingsMaster = [
                                                "system_config" => "System Config",
                                                "prescription_template_master" => "Prescription Template Master"
                                            ];
                            
                                            foreach ($SettingsMaster as $key => $label):
                                                if (hasAccess($key)):
                                            ?>
                                            <li>
                                                <a href="<?php echo $key; ?>">
                                                    <i class="fa-solid fa-code-commit me-2"></i><?php echo $label; ?>
                                                </a>
                                            </li>
                                            <?php
                                                endif;
                                            endforeach;
                                            ?>
                                        </ul>
                                    </li>
                                    <?php endif; ?>
                                    
                                </ul>
                            </li>
                            <?php endif; ?>
                            <!-- ================= END MASTER (NEW STRUCTURE) ================= -->
                            <!-- OPD Patients -->
                            <?php if (hasAccess('OPD')): ?>
                              <?php if (canPerformAction($conn, 'opd_patient_registration', 'view')): ?>
                              <li><a href="opd_patient_registration_list"><i class="fa-solid fa-hospital-user"></i><span>Patient
                                          List</span></a></li>
                              <?php endif; ?>
                              <?php if (canPerformAction($conn, 'opd_patient_registration', 'add')): ?>
                              <li><a href="opd_patient_registration"><i class="fa-solid fa-file-circle-plus"></i><span>New
                                          Registration</span></a></li>
                              <?php endif; ?>
                              <?php if (canPerformAction($conn, 'opd_appointments', 'view')): ?>
                              <li><a href="opd_appointments"><i class="fa-solid fa-calendar-check"></i><span>Appointments</span></a></li>
                              <?php endif; ?>
                            <?php endif; ?>

                             <!--*************** Billing *************** -->
                            <?php if (hasAccess('Billing')): ?>
                                <li class="treeview">
                                    <a href="#">
                                       <i class="fa-solid fa-file-invoice-dollar"></i>Billing<i class="fa-solid fa-angle-right pull-right"></i>
                                    </a>
                                    <ul class="treeview-menu">
                                        <?php
                                        $Billing = [
                                            "opd_billing" => "OPD Billing",
                                            "money_receipt_list" => "Money Receipt List",
                                            "bill_return" => "Bill Return",
                                            "due_payment" => "Due Payment",
                                            "opd_billing_report" => "OPD Billing Report"
                                        ];
                                        foreach ($Billing as $key => $label):
                                            if (hasAccess($key)):
                                        ?>
                                        <li>
                                            <a href="<?php echo $key; ?>">
                                                <i class="fa-solid fa-code-commit me-2"></i><?php echo $label; ?>
                                            </a>
                                        </li>
                                        <?php
                                            endif;
                                        endforeach;
                                        ?>
                                    </ul>
                                </li>
                            <?php endif; ?>


                            <!-- Radiology -->
                            <?php if (hasAccess('Radiology')): ?>
                            <li class="treeview">
                                <a href="#"><i class="fa-solid fa-x-ray"></i><span>Radiology</span>
                                    <i class="fa-solid fa-angle-right pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <?php if (canPerformAction($conn, 'radiology_report_upload', 'view')): ?>
                                            <a href="radiology_report_upload"><i class="fa-solid fa-code-commit"></i>Radiology Reports</a>
                                        <?php endif; ?>
                                    </li>
                                </ul>
                            </li>
                            <?php endif ?>
                            
                            <!-- Pathology -->
                            <?php if (hasAccess('Pathology')): ?>
                            <li class="treeview">
                                    <a href="#"><i class="fa-solid fa-microscope"></i><span>Pathology</span><i class="fa-solid fa-angle-right pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <?php if (canPerformAction($conn, 'path_result_entry', 'view')): ?>
                                            <a href="path_result_entry"><i class="fa-solid fa-code-commit"></i>Pathology  Reports</a>
                                        <?php endif; ?>
                                    </li>
                                </ul>
                            </li>
                            <?php endif ?>
                            
                            <!-- Pathology -->
                            <?php if (hasAccess('Cardiology')): ?>
                            <li class="treeview">
                                    <a href="#"><i class="fa-solid fa-heart-circle-bolt"></i><span>Cardiology</span><i class="fa-solid fa-angle-right pull-right"></i></a>
                                <ul class="treeview-menu">
                                    <li>
                                        <?php if (canPerformAction($conn, 'cardio_result_entry', 'view')): ?>
                                            <a href="cardio_result_entry"><i class="fa-solid fa-code-commit"></i>Cardiology Reports</a>
                                        <?php endif; ?>
                                    </li>
                                </ul>
                            </li>
                            <?php endif ?>
                            <!-- CRM -->
                            <?php
                                if (
                                    hasAccess('crm_dashboard') ||
                                    hasAccess('crm_platform_master') ||
                                    hasAccess('crm_facebook_forms') ||
                                    hasAccess('crm_source_master') ||
                                    hasAccess('crm_stage_master') ||
                                    hasAccess('crm_tag_master') ||
                                    hasAccess('crm_user_master') ||
                                    hasAccess('crm_user_access_master') ||
                                    hasAccess('clinic_information_master') ||
                                    hasAccess('crm_team_master') ||
                                    hasAccess('crm_mail_parser_setup') ||
                                    hasAccess('crm_justdial_integration') ||
                                    hasAccess('crm_mail_parser_leads') ||
                                    hasAccess('crm_activity_type') ||
                                    hasAccess('crm_leads') ||
                                    hasAccess('crm_lead_activity') ||
                                    hasAccess('crm_deals') ||
                                    hasAccess('crm_dashboard_report') ||
                                    hasAccess('crm_lead_summary_report') ||
                                    hasAccess('crm_conversion_report') ||
                                    hasAccess('crm_source_performance_report')
                                ):
                            ?>
                            <li class="treeview">
                                <a href="#">
                                    <i class="fa-solid fa-book-tanakh"></i>
                                    <span>CRM</span>
                                    <i class="fa-solid fa-angle-right pull-right"></i>
                                </a>
                                <ul class="treeview-menu">
                                    <?php if (hasAccess('crm_dashboard')): ?>
                                    <li><a href="crm_dashboard"><i class="fa-solid fa-code-commit me-2"></i>Dashboard</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_user_master')): ?>
                                    <li><a href="crm_user_master"><i class="fa-solid fa-code-commit me-2"></i>User Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_user_access_master')): ?>
                                    <li><a href="crm_user_access_master"><i class="fa-solid fa-code-commit me-2"></i>User Access Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('clinic_information_master')): ?>
                                    <li><a href="clinic_information_master"><i class="fa-solid fa-code-commit me-2"></i>Clinic Info Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_platform_master')): ?>
                                    <li><a href="crm_platform_master"><i class="fa-solid fa-code-commit me-2"></i>Platform Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_source_master')): ?>
                                    <li><a href="crm_source_master"><i class="fa-solid fa-code-commit me-2"></i>Source Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_facebook_forms')): ?>
                                    <li><a href="crm_facebook_forms"><i class="fa-solid fa-code-commit me-2"></i>Facebook Forms</a></li>
                                    <?php endif; ?>
                                    <?php if(hasAccess('crm_justdial_integration')): ?>
                                    <li><a href="crm_justdial_integration"><i class="fa-solid fa-code-commit me-2"></i>Justdial Integration</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_stage_master')): ?>
                                    <li><a href="crm_stage_master"><i class="fa-solid fa-code-commit me-2"></i>Stage Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_tag_master')): ?>
                                    <li><a href="crm_tag_master"><i class="fa-solid fa-code-commit me-2"></i>Tag Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_team_master')): ?>
                                    <li><a href="crm_team_master"><i class="fa-solid fa-code-commit me-2"></i>Team Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_mail_parser_setup')): ?>
                                    <li><a href="crm_mail_parser_setup"><i class="fa-solid fa-code-commit me-2"></i>Mail Parser Setup</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_mail_parser_leads')): ?>
                                    <li><a href="crm_mail_parser_leads"><i class="fa-solid fa-code-commit me-2"></i>Mail Parser Leads</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_activity_type')): ?>
                                    <li><a href="crm_activity_type"><i class="fa-solid fa-code-commit me-2"></i>Activity Type</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_leads')): ?>
                                    <li><a href="crm_leads"><i class="fa-solid fa-code-commit me-2"></i>Leads</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_dashboard_report')): ?>
                                    <li><a href="crm_dashboard_report"><i class="fa-solid fa-code-commit me-2"></i>Dashboard Report</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_lead_summary_report')): ?>
                                    <li><a href="crm_lead_summary_report"><i class="fa-solid fa-code-commit me-2"></i>Lead Summary Report</a></li>
                                    <?php endif; ?>
                                     <?php if (hasAccess('crm_conversion_report')): ?>
                                    <li><a href="crm_conversion_report"><i class="fa-solid fa-code-commit me-2"></i>Conversion Report</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('crm_source_performance_report')): ?>
                                    <li><a href="crm_source_performance_report"><i class="fa-solid fa-code-commit me-2"></i>Source Performance Report</a></li>
                                    <?php endif; ?>
                                </ul>
                            </li>
                            <?php endif; ?>
                            <!--Renewals module-->
                            <?php
                            if (
                                hasAccess('renew_dashboard') ||
                                hasAccess('renew_service_master') ||
                                hasAccess('renew_vendor_master') ||
                                hasAccess('renew_client_master') ||
                                hasAccess('renew_subscription_entry') ||
                                hasAccess('renew_subscription_payment') ||
                                hasAccess('renew_expiry_report') ||
                                hasAccess('renew_due_report') ||
                                hasAccess('renew_payment_report')
                            ):
                            ?>
                            <li class="treeview">
                                <a href="#">
                                   <i class="fa-solid fa-arrow-rotate-right"></i>
                                    <span>Renewals</span>
                                    <i class="fa-solid fa-angle-right pull-right"></i>
                                </a>
                                <ul class="treeview-menu">
                                    <?php if (hasAccess('renewals_dashboard')): ?>
                                    <li><a href="renewals_dashboard"><i class="fa-solid fa-code-commit me-2"></i>Dashboard</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('renew_service_master')): ?>
                                    <li><a href="renew_service_master"><i class="fa-solid fa-code-commit me-2"></i>Service Master</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('renew_vendor_master')): ?>
                                    <li><a href="renew_vendor_master"><i class="fa-solid fa-code-commit me-2"></i>Vendor Master</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('renew_client_master')): ?>
                                    <li><a href="renew_client_master"><i class="fa-solid fa-code-commit me-2"></i>Client Master</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('renew_subscription_entry')): ?>
                                    <li><a href="renew_subscription_entry"><i class="fa-solid fa-code-commit me-2"></i>Subscription Entry</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('renew_subscription_payment')): ?>
                                    <li><a href="renew_subscription_payment"><i class="fa-solid fa-code-commit me-2"></i>Subscription Payment</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('renew_expiry_report')): ?>
                                    <li><a href="renew_expiry_report"><i class="fa-solid fa-code-commit me-2"></i>Expiry Report</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('renew_due_report')): ?>
                                    <li><a href="renew_due_report"><i class="fa-solid fa-code-commit me-2"></i>Due Report</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('renew_payment_report')): ?>
                                    <li><a href="renew_payment_report"><i class="fa-solid fa-code-commit me-2"></i>Payment Report</a></li>
                                    <?php endif; ?>
                            
                                </ul>
                            </li>
                            <?php endif; ?>
                             <!-- Expense Management module-->
                            <?php
                            if (
                                hasAccess('expense_dashboard') ||
                                hasAccess('expense_category_master') ||
                                hasAccess('expense_vendor_master') ||
                                hasAccess('expense_entry') ||
                                hasAccess('expense_payment') ||
                                hasAccess('expense_report') ||
                                hasAccess('expense_monthly_report')
                            ):
                            ?>
                            <li class="treeview">
                                <a href="#">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                    <span>Expense</span>
                                    <i class="fa-solid fa-angle-right pull-right"></i>
                                </a>
                                <ul class="treeview-menu">
                                    <?php if (hasAccess('expense_dashboard')): ?>
                                    <li><a href="expense_dashboard"><i class="fa-solid fa-code-commit me-2"></i>Dashboard</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('expense_category_master')): ?>
                                    <li><a href="expense_category_master"><i class="fa-solid fa-code-commit me-2"></i>Category Master</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('expense_vendor_master')): ?>
                                    <li><a href="expense_vendor_master"><i class="fa-solid fa-code-commit me-2"></i>Vendor Master</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('expense_entry')): ?>
                                    <li><a href="expense_entry"><i class="fa-solid fa-code-commit me-2"></i>Entry</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('expense_payment')): ?>
                                    <li><a href="expense_payment"><i class="fa-solid fa-code-commit me-2"></i>Payment</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('expense_report')): ?>
                                    <li><a href="expense_report"><i class="fa-solid fa-code-commit me-2"></i>Report</a></li>
                                    <?php endif; ?>
                            
                                    <?php if (hasAccess('expense_monthly_report')): ?>
                                    <li><a href="expense_monthly_report"><i class="fa-solid fa-code-commit me-2"></i>Monthly Report</a></li>
                                    <?php endif; ?>
                                </ul>
                            </li>
                            <?php endif; ?>
                            
                            
                            <!-- Telerad -->
                            <?php
                                if (
                                    hasAccess('telerad_dashboard') ||
                                    hasAccess('telerad_api_configuration') ||
                                    hasAccess('telerad_test_master') ||
                                    hasAccess('telerad_template_master')||
                                    hasAccess('patient_list') ||
                                    hasAccess('assign_radiologist') ||
                                    hasAccess('update_assignment') ||
                                    hasAccess('radiology_reporting') ||
                                    hasAccess('finalized_reports') ||
                                    hasAccess('deactivated_cases') ||
                                    hasAccess('report_approval') ||
                                    hasAccess('telerad_billing') ||
                                    hasAccess('telerad_billing_report') ||
                                    hasAccess('tele_reports')
                                ):
                            ?>
                            <li class="treeview">
                                <a href="#">
                                    <i class="fa-solid fa-book-tanakh"></i>
                                    <span>Telerad</span>
                                    <i class="fa-solid fa-angle-right pull-right"></i>
                                </a>
                                <ul class="treeview-menu">
                                    <?php if (hasAccess('telerad_dashboard')): ?>
                                    <li><a href="telerad_dashboard"><i class="fa-solid fa-code-commit me-2"></i>Dashboard</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('telerad_api_configuration')): ?>
                                    <li><a href="telerad_api_configuration"><i class="fa-solid fa-code-commit me-2"></i>API Configuration</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('telerad_test_master')): ?>
                                    <li><a href="telerad_test_master"><i class="fa-solid fa-code-commit me-2"></i>Test Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('telerad_template_master')): ?>
                                    <li><a href="telerad_template_master"><i class="fa-solid fa-code-commit me-2"></i>Template Master</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('patient_list')): ?>
                                    <li><a href="tele_patient_list"><i class="fa-solid fa-code-commit me-2"></i>Patient List</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('assign_radiologist')): ?>
                                    <li><a href="tele_assign_radiologist"><i class="fa-solid fa-code-commit me-2"></i>Assign to Radiologist</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('finalized_reports')): ?>
                                    <li><a href="tele_finalized_reports"><i class="fa-solid fa-code-commit me-2"></i>Finalized Reports</a></li>
                                    <?php endif; ?>
                                     <?php if (hasAccess('deactivated_cases')): ?>
                                    <li><a href="tele_deactivated_cases"><i class="fa-solid fa-code-commit me-2"></i>Deactivated Cases</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('tele_reports')): ?>
                                    <li><a href="tele_reports"><i class="fa-solid fa-code-commit me-2"></i>Tele Reports</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('report_approval')): ?>
                                    <li><a href="report_approval"><i class="fa-solid fa-code-commit me-2"></i>Report Approval</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('telerad_billing')): ?>
                                    <li><a href="telerad_billing"><i class="fa-solid fa-code-commit me-2"></i>Tele Billing</a></li>
                                    <?php endif; ?>
                                    <?php if (hasAccess('telerad_billing_report')): ?>
                                    <li><a href="telerad_billing_report"><i class="fa-solid fa-code-commit me-2"></i>Tele Billing Report</a></li>
                                    <?php endif; ?>
                                </ul>
                            </li>
                            <?php endif; ?>

                            <!-- WhatsApp -->
                            <?php if (
                                hasAccess('Whatsapp') ||
                                hasAccess('wa_embedded_signup') ||
                                hasAccess('WhatsappAPI') ||
                                hasAccess('WhatsappWebhook') ||
                                hasAccess('WhatsappWebhookConfigure') ||
                                hasAccess('WhatsappTemplate') ||
                                hasAccess('WhatsappChat') ||
                                hasAccess('WhatsappBlocked')
                            ): ?>
                            <li class="treeview">
                                <a href="#">
                                    <i class="fa-brands fa-whatsapp"></i>
                                    <span>WhatsApp</span>
                                    <i class="fa-solid fa-angle-right pull-right"></i>
                                </a>
                                <ul class="treeview-menu">
                                    <?php if (hasAccess('wa_embedded_signup')): ?>
                                    <li><a href="wa_embedded_signup"><i class="fa-solid fa-code-commit me-2"></i>Signup</a></li>
                                    <?php endif; ?>
                                    
                                    <?php if (hasAccess('WhatsappAPI')): ?>
                                    <li><a href="whatsaapapi"><i class="fa-solid fa-code-commit me-2"></i>API</a></li>
                                    <?php endif; ?>

                                    <?php if (hasAccess('WhatsappWebhook')): ?>
                                    <li><a href="whatsaapwebhook"><i
                                                class="fa-solid fa-code-commit me-2"></i>Webhook</a></li>
                                    <?php endif; ?>
                                    
                                    <?php if (hasAccess('WhatsappWebhookConfigure')): ?>
                                    <li><a href="wa_webhook_configure"><i
                                                class="fa-solid fa-code-commit me-2"></i>Webhook Configure</a></li>
                                    <?php endif; ?>

                                    <?php if (hasAccess('WhatsappTemplate')): ?>
                                    <li><a href="whatsapp_template"><i
                                                class="fa-solid fa-code-commit me-2"></i>Template</a></li>
                                    <?php endif; ?>

                                    <?php if (hasAccess('WhatsappChat')): ?>
                                    <li><a href="wb_chat"><i class="fa-solid fa-code-commit me-2"></i>Chat</a></li>
                                    <?php endif; ?>

                                    <?php if (hasAccess('WhatsappBlocked')): ?>
                                    <li><a href="wb_blocked_numbers"><i class="fa-solid fa-code-commit me-2"></i>Blocked
                                            List</a></li>
                                    <?php endif; ?>
                                </ul>
                            </li>
                            <?php endif; ?>
                        </ul>
                        <div class="sidebar-widgets">
                            <!--<div class="mx-25 mb-30 pb-20 side-bx bg-primary-light rounded20">-->
                            <!--    <div class="text-center">-->
                            <!--        <img src="../images/images.jpg" class="sideimg p-5" style="border-radius: 12px; display:block;" alt="">-->

                            <!--        <h4 class="title-bx text-primary">Make an Appointments</h4>-->
                            <!--        <a href="" target="_BLANK"-->
                            <!--            class="py-10 fs-14 mb-0 text-primary">-->
                            <!--            Best Health Care here <i class="mdi mdi-arrow-right"></i>-->
                            <!--        </a>-->
                            <!--    </div>-->
                            <!--</div>-->
                            <div class="copyright text-center m-25">
                                
                                <?php
                                if($clinicId == 2){
                               
                                }else{
                                    echo '<p><strong class="d-block">Rhythm E-Clinic Solutions</strong> © <script>
                                    document.write(new Date().getFullYear())
                                    </script> All Rights Reserved</p>';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </aside>
        <!-- Notification Sound -->
        <audio id="notif-sound" src="https://rhythm.abhitechbot.in/opd/images/notify.mp3" preload="auto"></audio>
        <!-- Toast Container -->
        <div id="toast-container" style="position: fixed; bottom: 20px; right: 20px; z-index: 99999;"></div>

        <script>
            feather.replace();
            const searchInput = document.getElementById('searchInput');
            const suggestionBox = document.getElementById('suggestion-box');
            if (searchInput) {
                searchInput.addEventListener('keyup', function() {
                    let query = this.value.trim();
                    if (query.length > 1) {
                        fetch('load/search_suggestion.php?q=' + encodeURIComponent(query))
                            .then(response => response.text())
                            .then(data => {
                                suggestionBox.innerHTML = data;
                                suggestionBox.style.display = 'block';
                            });
                    } else {
                        suggestionBox.style.display = 'none';
                    }
                });
            }
    
            document.addEventListener('click', function(e) {
                if (e.target.closest('.suggestion-item')) {
                    const item = e.target.closest('.suggestion-item');
                    const patientName = item.querySelector('strong').innerText;
                    searchInput.value = patientName;
                    suggestionBox.style.display = 'none';
                }
            });
        </script>

        <script>
            let lastNotifIds = [];
            let isFirstLoad = true;
            if (Notification && Notification.permission !== "granted" && Notification.permission !== "denied") {
                Notification.requestPermission();
            }
            
            function showBrowserNotification(title, message) {
                if (!("Notification" in window)) return;
                if (Notification.permission === "granted") {
                    const notification = new Notification(title, {
                        body: message,
                        icon: "../images/logo-letter.png"
                    });
                    notification.onclick = () => {
                        window.focus();
                    };
                }
            }
            
            function isMobile() {
                return /iPhone|iPad|iPod|Android/i.test(navigator.userAgent);
            }
    
            function playNotificationSound() {
                const audio = document.getElementById("notif-sound");
                audio.currentTime = 0;
                audio.play();
            }
    
            function showToast(sender, message) {
                const container = document.getElementById("toast-container");
                const toast = document.createElement("div");
                toast.className = "toast-msg";
                toast.innerHTML = `
                <div style="
                  background: #ffffff;
                  border-left: 5px solid #00bfa5;
                  box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                  border-radius: 10px;
                  padding: 12px 16px;
                  margin-top: 10px;
                  width: 280px;
                  display: flex;
                  align-items: start;
                  animation: slideIn 0.4s ease, fadeOut 5s forwards 3.5s;
                ">
                  <i class="fa-solid fa-whatsapp text-success me-2" style="font-size: 1.3rem; margin-top: 3px;"></i>
                  <div>
                    <strong>${sender}</strong><br>
                    <small>${message}</small>
                  </div>
                </div>
              `;
                container.appendChild(toast);
                setTimeout(() => toast.remove(), 6000);
            }
    
            const style = document.createElement("style");
            style.innerHTML = `
                @keyframes slideIn {
                  from { transform: translateX(120%); opacity: 0; }
                  to { transform: translateX(0); opacity: 1; }
                }
                @keyframes fadeOut {
                  to { opacity: 0; transform: translateX(120%); }
                }
            `;
            document.head.appendChild(style);
    
            function fetchNotifications() {
                fetch('load/wb_fetch_notifications.php')
                    .then(res => res.json())
                    .then(data => {
                        const badge = document.getElementById('notif-badge');
                        if (data.count > 0) {
                            badge.style.display = 'flex';
                            badge.textContent = data.count;
                        } else {
                            badge.style.display = 'none';
                        }
    
                        document.getElementById('notif-list').innerHTML = data.html;
    
                        const parser = new DOMParser();
                        const htmlDoc = parser.parseFromString(data.html, 'text/html');
                        const items = htmlDoc.querySelectorAll('li');
                        let newIds = [];
                        items.forEach(li => {
                            const href = li.querySelector('a');
                            if (href) {
                                const urlParams = new URLSearchParams(href.getAttribute('href').split('?')[1] ||
                                    '');
                                const notifId = urlParams.get('notif_id');
                                if (notifId) newIds.push(notifId);
                            }
                        });
    
                        if (!isFirstLoad) {
                            const newOnes = newIds.filter(id => !lastNotifIds.includes(id));
                            if (newOnes.length > 0) {
                                playNotificationSound();
    
                                const firstNew = htmlDoc.querySelector('li');
                                if (firstNew) {
                                    const sender = firstNew.querySelector('strong')?.innerText || "New Message";
                                    const msg = firstNew.querySelector('small')?.innerText || "";
    
                                    if (!isMobile() && Notification.permission === "granted") {
                                        showBrowserNotification(sender, msg);
                                    } else {
                                        Swal.fire({
                                            icon: 'info',
                                            title: 'New WhatsApp Message',
                                            text: msg,
                                            timer: 4000,
                                            toast: true,
                                            position: 'top-end',
                                            showConfirmButton: false
                                        });
                                    }
    
                                    showToast(sender, msg);
                                }
                            }
                        }
    
                        lastNotifIds = newIds;
                        isFirstLoad = false;
                    })
                    .catch(err => console.error('Error fetching notifications:', err));
            }
    
            setInterval(fetchNotifications, 5000);
            fetchNotifications();
        </script>
        
        <script>
            function markAsRead(id) {
                fetch("load/wb_mark_read.php?id=" + id)
                    .then(() => {
                        const li = document.querySelector(`[data-notif='${id}']`);
                        if (li) li.remove();
                        const badge = document.getElementById("notif-badge");
                        let count = parseInt(badge.textContent || 0);
                        if (count > 0) {
                            badge.textContent = count - 1;
                            if (count - 1 <= 0) badge.style.display = "none";
                        }
                    });
            }
</script>
