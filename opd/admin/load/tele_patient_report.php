<?php
session_start();
include('../../../db_conn.php');

$draw   = intval($_POST['draw'] ?? 1);
$start  = intval($_POST['start'] ?? 0);
$length = intval($_POST['length'] ?? 10);

$dateFilter = $_POST['dateFilter'] ?? 'today';
$from = $_POST['from'] ?? '';
$to   = $_POST['to'] ?? '';
$type = $_POST['reportType'] ?? 'centre';

$where = " WHERE 1 ";

/* ---------- DATE FILTER ---------- */
switch ($dateFilter) {
    case 'today':
        $where .= " AND DATE(pr.reg_date) = CURDATE() ";
        break;

    case 'yesterday':
        $where .= " AND DATE(pr.reg_date) = CURDATE() - INTERVAL 1 DAY ";
        break;

    case 'last7':
        $where .= " AND DATE(pr.reg_date) >= CURDATE() - INTERVAL 7 DAY ";
        break;

    case 'last30':
        $where .= " AND DATE(pr.reg_date) >= CURDATE() - INTERVAL 30 DAY ";
        break;

    case 'custom':
        if (!empty($from) && !empty($to)) {
            $where .= " AND DATE(pr.reg_date) BETWEEN '$from' AND '$to' ";
        }
        break;
}

/* ---------- REPORT TYPE ---------- */
if ($type === 'centre') {

    $sql = "
        SELECT 
            pr.centre_name AS centre,
            COUNT(*) total
        FROM patient_reg pr
        $where
        GROUP BY pr.centre_name
        LIMIT $start, $length
    ";

    $countSql = "
        SELECT COUNT(DISTINCT pr.centre_name) total
        FROM patient_reg pr
        $where
    ";

} elseif ($type === 'doctor') {

    $sql = "
        SELECT 
            u.name AS doctor,
            COUNT(*) total
        FROM patient_reg pr
        LEFT JOIN users u ON u.id = pr.doc_id
        $where
        GROUP BY pr.doc_id
        LIMIT $start, $length
    ";

    $countSql = "
        SELECT COUNT(DISTINCT pr.doc_id) total
        FROM patient_reg pr
        $where
    ";

} else { // modality

    $sql = "
        SELECT 
            pr.modality,
            COUNT(*) total
        FROM patient_reg pr
        $where
        GROUP BY pr.modality
        LIMIT $start, $length
    ";

    $countSql = "
        SELECT COUNT(DISTINCT pr.modality) total
        FROM patient_reg pr
        $where
    ";
}

/* ---------- EXECUTE ---------- */
$result = mysqli_query($conn, $sql);
$countRes = mysqli_query($conn, $countSql);
$totalRow = mysqli_fetch_assoc($countRes);
$total = $totalRow['total'];

$data = [];

while ($row = mysqli_fetch_assoc($result)) {

    if ($type === 'centre') {
        $data[] = [
            $row['centre'],
            '',
            '',
            '',
            '',
            '',
            $row['total']
        ];
    }

    if ($type === 'doctor') {
        $data[] = [
            '',
            '',
            '',
            '',
            '',
            $row['doctor'],
            $row['total']
        ];
    }

    if ($type === 'modality') {
        $data[] = [
            '',
            '',
            '',
            $row['modality'],
            '',
            '',
            $row['total']
        ];
    }
}

/* ---------- RESPONSE ---------- */
echo json_encode([
    "draw" => $draw,
    "recordsTotal" => $total,
    "recordsFiltered" => $total,
    "data" => $data
]);
