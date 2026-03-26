<?php
session_start();
include('../../../db_conn.php');
header('Content-Type: application/json');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo json_encode(["draw"=>0,"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]]);
    exit;
}

/* ✅ USE ONLY ONE CONNECTION */
$db = $telerad ?? $conn ?? null;
if (!$db) {
    echo json_encode(["error" => "Database connection missing"]);
    exit;
}

$clinicId = (int)($_POST['clinicId'] ?? 0);

/* DataTables params */
$draw   = $_POST['draw'] ?? 1;
$start  = (int)($_POST['start'] ?? 0);
$length = (int)($_POST['length'] ?? 10);
$search = $_POST['search']['value'] ?? '';

/* ✅ COLUMN WHITELIST */
$columns = ['id','centre_name','test_name','status'];

$orderColumnIndex = $_POST['order'][0]['column'] ?? 0;
$orderColumn = $columns[$orderColumnIndex] ?? 'id';
$orderDir = ($_POST['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

/* BASE WHERE */
$where = "WHERE centre_id = ?";
$params = [$clinicId];
$types = "i";

/* SEARCH */
if (!empty($search)) {
    $where .= " AND (centre_name LIKE ? OR test_name LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

/* TOTAL */
$stmt = $db->prepare("SELECT COUNT(*) as total FROM report_templates WHERE centre_id=?");
$stmt->bind_param("i", $clinicId);
$stmt->execute();
$totalRecords = $stmt->get_result()->fetch_assoc()['total'];

/* FILTERED */
$stmt = $db->prepare("SELECT COUNT(*) as total FROM report_templates $where");
$stmt->bind_param($types, ...$params);
$stmt->execute();
$filteredRecords = $stmt->get_result()->fetch_assoc()['total'];

/* DATA QUERY */
$sql = "SELECT * FROM report_templates $where 
        ORDER BY $orderColumn $orderDir 
        LIMIT ?, ?";

$params[] = $start;
$params[] = $length;
$types .= "ii";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
$sl = $start + 1;

while ($row = $result->fetch_assoc()) {

    $status = $row['status'] ?? 1;

    $statusBadge = $status == 1
        ? '<span class="badge bg-success">Active</span>'
        : '<span class="badge bg-danger">Inactive</span>';

    $action = '
        <a href="telerad_add_template_master?id='.$row['id'].'" class="btn btn-sm btn-info">Edit</a>
        <a href="?delete='.$row['id'].'" class="btn btn-sm btn-danger" onclick="return confirm(\'Delete?\')">Delete</a>
    ';

    $data[] = [
        "slno" => $sl++,
        "centre_name" => htmlspecialchars($row['centre_name']),
        "test_name" => htmlspecialchars($row['test_name']),
        "status_badge" => $statusBadge,
        "action" => $action
    ];
}

/* FINAL */
echo json_encode([
    "draw" => intval($draw),
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $filteredRecords,
    "data" => $data
]);