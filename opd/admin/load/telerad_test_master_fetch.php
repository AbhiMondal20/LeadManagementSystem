<?php
session_start();
include('../../../db_conn.php');
header('Content-Type: application/json');
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
  echo json_encode(["draw"=>0,"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]]);
  exit;
}
if (!isset($telerad) || !($telerad instanceof mysqli)) {
  echo json_encode(["error" => "DB connection variable \$telerad not found. Check db_conn.php"]);
  exit;
}

$clinicId = (int)($_SESSION['clinicId'] ?? 0);
$draw   = (int)($_POST['draw'] ?? 0);
$start  = (int)($_POST['start'] ?? 0);
$length = (int)($_POST['length'] ?? 10);
$searchValue = trim($_POST['search']['value'] ?? '');
$orderColumnIndex = (int)($_POST['order'][0]['column'] ?? 1);
$orderDir = (($_POST['order'][0]['dir'] ?? 'asc') === 'desc') ? 'DESC' : 'ASC';

$columns = [
  0 => 'tm.id',
  1 => 'tm.test_name',
  2 => 'tm.modality',
  3 => 'tm.price',
  4 => 'tm.centre_name',
  5 => 'tm.status',
  6 => 'tm.id'
];

$orderBy = $columns[$orderColumnIndex] ?? 'tm.id';

$where  = " WHERE 1 ";
$params = [];
$types  = "";

/* clinic filter */
if ($clinicId > 0) {
  $where .= " AND tm.centre_id = ? ";
  $params[] = $clinicId;
  $types .= "i";
}

/* search filter */
if ($searchValue !== '') {
  $where .= " AND (tm.test_name LIKE ? OR tm.modality LIKE ? OR tm.centre_name LIKE ? OR tm.code LIKE ?) ";
  $like = "%{$searchValue}%";
  $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
  $types .= "ssss";
}

/* total records (without search) */
$sqlTotal = "SELECT COUNT(*) as cnt FROM test_master tm WHERE 1";
if ($clinicId > 0) $sqlTotal .= " AND tm.centre_id = {$clinicId}";
$totalQ = $telerad->query($sqlTotal);
$recordsTotal = (int)($totalQ->fetch_assoc()['cnt'] ?? 0);

/* filtered records */
$sqlFiltered = "SELECT COUNT(*) as cnt FROM test_master tm $where";
$stmtF = $telerad->prepare($sqlFiltered);

if (!$stmtF) {
  echo json_encode(["error" => "Prepare filtered failed: ".$telerad->error, "sql" => $sqlFiltered]);
  exit;
}

if ($types !== "") $stmtF->bind_param($types, ...$params);

$stmtF->execute();
$resF = $stmtF->get_result();
$recordsFiltered = (int)($resF->fetch_assoc()['cnt'] ?? 0);
$stmtF->close();

/* data query */
$sql = "SELECT 
          tm.id, tm.centre_id, tm.centre_name, tm.code,
          tm.test_name, tm.modality, tm.price, tm.status
        FROM test_master tm
        $where
        ORDER BY $orderBy $orderDir
        LIMIT ?, ?";

$params2 = $params;
$types2  = $types . "ii";
$params2[] = $start;
$params2[] = $length;

$stmt = $telerad->prepare($sql);
if (!$stmt) {
  echo json_encode(["error" => "Prepare data failed: ".$telerad->error, "sql" => $sql]);
  exit;
}

$stmt->bind_param($types2, ...$params2);
$stmt->execute();
$rs = $stmt->get_result();

$data = [];
$sl = $start + 1;

while ($row = $rs->fetch_assoc()) {
  $statusBadge = ((int)$row['status'] === 0)
        ? '<span class="badge bg-success">Active</span>'
        : '<span class="badge bg-secondary">Inactive</span>';
      $action = '<a href="telerad_add_test_master?id='.$row['id'].'" class="btn btn-sm btn-primary">
                  <i class="fa fa-edit"></i> Edit
                </a>';
      $data[] = [
        "slno" => $sl++,
        "test_name" => htmlspecialchars($row['test_name']),
        "modality" => htmlspecialchars($row['modality']),
        "price" => htmlspecialchars($row['price']),
        "centre_name" => $row['centre_name'],
        "status_badge" => $statusBadge,
        "action" => $action
      ];
}
$stmt->close();

echo json_encode([
  "draw" => $draw,
  "recordsTotal" => $recordsTotal,
  "recordsFiltered" => $recordsFiltered,
  "data" => $data
]);
