<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header("Content-Type: application/json");
include('../../../db_conn.php');

/* =====================
   SESSION VALUES
===================== */
$role     = $_SESSION['role'] ?? '';
$clinicId = (int)($_SESSION['clinicId'] ?? 0);
$doctorId = (int)($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? '';
$userId = (int)($_SESSION['user_id'] ?? 0);
$response = [];

/* ================= ADMIN ================= */
if ($role === 'admin') {

    /* ===== TOTAL STUDIES ===== */
    $response['totalStudies'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM patient_reg 
            WHERE centre_id = $clinicId
        ")->fetch_assoc()['c'];

    /* ===== TOTAL STUDIES MONTH ===== */
    $response['totalStudiesMonths'] =
    $telerad->query("
        SELECT COUNT(*) c
        FROM patient_reg
        WHERE centre_id = $clinicId
          AND MONTH(reg_date) = MONTH(CURDATE())
          AND YEAR(reg_date) = YEAR(CURDATE())
    ")->fetch_assoc()['c'];
    
    /* ===== PENDING REPORTS ===== */
    $response['pendingReports'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM patient_reg 
            WHERE upload_report = 0 
              AND centre_id = $clinicId
        ")->fetch_assoc()['c'];

    /* ===== REPORTED TODAY ===== */
    $response['reportedToday'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM upload_report 
            WHERE centre_id = $clinicId 
              AND DATE(added_date) = CURDATE()
        ")->fetch_assoc()['c'];

    /* ===== AVG TAT (MINUTES) ===== */
    $tat = $telerad->query("
        SELECT AVG(
            TIMESTAMPDIFF(
                MINUTE,
                pr.reg_date,
                ur.added_date
            )
        ) tat
        FROM patient_reg pr
        JOIN upload_report ur 
            ON ur.p_id = pr.id
        WHERE pr.centre_id = $clinicId
    ")->fetch_assoc()['tat'];

    $response['avgTAT'] = round($tat ?? 0);

    /* ===== ADMIN MODALITY CHART ===== */
    $labels = [];
    $data   = [];

    $q = $telerad->query("
        SELECT modality, COUNT(*) total
        FROM patient_reg
        WHERE centre_id = $clinicId
        GROUP BY modality
        ORDER BY total DESC
    ");

    while ($r = $q->fetch_assoc()) {
        $labels[] = $r['modality'];
        $data[]   = (int)$r['total'];
    }

    $response['adminModalityChart'] = [
        'labels' => $labels,
        'data'   => $data
    ];

    /* ===== ADMIN TAT CHART ===== */
    $tatBuckets = [
        '<30 min'   => 0,
        '30–60 min' => 0,
        '>60 min'   => 0
    ];

    $q = $telerad->query("
        SELECT TIMESTAMPDIFF(
            MINUTE,
            pr.reg_date,
            ur.added_date
        ) tat
        FROM patient_reg pr
        JOIN upload_report ur 
            ON ur.p_id = pr.id
        WHERE pr.centre_id = $clinicId
    ");

    while ($r = $q->fetch_assoc()) {
        $t = (int)$r['tat'];

        if ($t < 30) {
            $tatBuckets['<30 min']++;
        } elseif ($t <= 60) {
            $tatBuckets['30–60 min']++;
        } else {
            $tatBuckets['>60 min']++;
        }
    }

    $response['adminTATChart'] = [
        'labels' => array_keys($tatBuckets),
        'data'   => array_values($tatBuckets)
    ];
}

/* ================= CENTRE ================= */
if ($role === 'centre') {

    $clinicId = (int)$clinicId;
    $userId   = (int)$userId;

    $response['totalStudiesMonths'] =
        $telerad->query("
            SELECT COUNT(*) c
            FROM patient_reg
            WHERE centre_id = $clinicId
              AND user_id = $userId
              AND MONTH(reg_date) = MONTH(CURDATE())
              AND YEAR(reg_date) = YEAR(CURDATE())
        ")->fetch_assoc()['c'];

    $response['centreStudies'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM patient_reg 
            WHERE centre_id = $clinicId 
              AND user_id = $userId
        ")->fetch_assoc()['c'];

    $response['centrePending'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM patient_reg 
            WHERE centre_id = $clinicId 
              AND upload_report = 0 
              AND user_id = $userId
        ")->fetch_assoc()['c'];

    $response['centreReported'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM patient_reg 
            WHERE centre_id = $clinicId 
              AND upload_report = 1 
              AND user_id = $userId
        ")->fetch_assoc()['c'];

    $labels = $data = [];
    $q = $telerad->query("
        SELECT modality, COUNT(*) total
        FROM patient_reg
        WHERE centre_id = $clinicId 
          AND user_id = $userId
        GROUP BY modality
    ");

    while ($r = $q->fetch_assoc()) {
        $labels[] = $r['modality'];
        $data[]   = (int)$r['total'];
    }

    $response['centreModalityChart'] = [
        'labels' => $labels,
        'data'   => $data
    ];

    $tatBuckets = [
        '<30 min'   => 0,
        '30–60 min' => 0,
        '>60 min'   => 0
    ];

    $q = $telerad->query("
        SELECT TIMESTAMPDIFF(MINUTE, pr.reg_date, ur.added_date) tat
        FROM patient_reg pr
        JOIN upload_report ur ON ur.p_id = pr.id
        WHERE pr.centre_id = $clinicId
          AND pr.user_id = $userId
          AND ur.added_date IS NOT NULL
    ");

    while ($r = $q->fetch_assoc()) {
        $t = (int)$r['tat'];

        if ($t < 30) $tatBuckets['<30 min']++;
        elseif ($t <= 60) $tatBuckets['30–60 min']++;
        else $tatBuckets['>60 min']++;
    }

    $response['centreTATChart'] = [
        'labels' => array_keys($tatBuckets),
        'data'   => array_values($tatBuckets)
    ];
}
/* ================= DOCTOR ================= */
if ($role === 'doctor') {

    $response['assignedStudies'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM patient_reg 
            WHERE doc_id=$doctorId
        ")->fetch_assoc()['c'];

    $response['completedReports'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM upload_report 
            WHERE added_by='$username'
        ")->fetch_assoc()['c'];

    $response['todayReports'] =
        $telerad->query("
            SELECT COUNT(*) c 
            FROM upload_report 
            WHERE added_by='$username'
            AND DATE(added_date)=CURDATE()
        ")->fetch_assoc()['c'];

    /* ===== DOCTOR STATUS CHART ===== */
    $response['doctorStatusChart'] = [
        'labels' => ['Pending', 'Completed'],
        'data' => [
            (int)$telerad->query("SELECT COUNT(*) c FROM patient_reg WHERE doc_id=$doctorId AND upload_report=0")->fetch_assoc()['c'],
            (int)$telerad->query("SELECT COUNT(*) c FROM patient_reg WHERE doc_id=$doctorId AND upload_report=1")->fetch_assoc()['c']
        ]
    ];

    /* ===== DOCTOR LAST 7 DAYS REPORTS ===== */
    $labels = $data = [];
    $q = $telerad->query("
        SELECT DATE(added_date) d, COUNT(*) c
        FROM upload_report
        WHERE added_by='$username'
        AND added_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(added_date)
        ORDER BY d
    ");

    while ($r = $q->fetch_assoc()) {
        $labels[] = $r['d'];
        $data[]   = (int)$r['c'];
    }

    $response['doctorDailyChart'] = [
        'labels' => $labels,
        'data'   => $data
    ];
}

/* ================= OUTPUT ================= */
echo json_encode($response, JSON_PRETTY_PRINT);
exit;
