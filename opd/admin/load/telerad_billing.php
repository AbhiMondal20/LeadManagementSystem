<?php
session_start();
include('../../../db_conn.php');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode([
    "draw" => 0,
    "recordsTotal" => 0,
    "recordsFiltered" => 0,
    "totalAmount" => "0.00",
    "data" => []
  ]);
  exit;
}

if (!isset($telerad) || !($telerad instanceof mysqli)) {
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(["error" => "DB connection \$telerad not found"]);
  exit;
}

/* doctor table is in $conn */
if (!isset($conn) || !($conn instanceof mysqli)) {
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(["error" => "DB connection \$conn not found (needed for doctor names)"]);
  exit;
}

$clinicId = (int)($_SESSION['clinicId'] ?? 0);
$role     = $_SESSION['role'] ?? '';
$userId   = (int)($_SESSION['user_id'] ?? 0);

function cleanYmd($v) {
  $v = preg_replace('/[^0-9]/', '', (string)$v);
  return (strlen($v) === 8) ? $v : '';
}

/**
 * Handles reg_date stored as:
 *  - "20260129" (Ymd)
 *  - or "2026-01-29" / "2026-01-29 10:20:30"
 * Returns "29-Jan-2026" or "" if invalid/empty
 */
function formatRegDate($v): string {
  $v = trim((string)$v);
  if ($v === '') return '';

  $digits = preg_replace('/[^0-9]/', '', $v);
  if (strlen($digits) === 8 && ctype_digit($digits)) {
    $dt = DateTime::createFromFormat('Ymd', $digits);
    if ($dt !== false) return $dt->format('d-M-Y');
  }

  $ts = strtotime($v);
  if ($ts !== false) return date('d-M-Y', $ts);

  return '';
}

/* ================= EXPORT TYPE ================= */
$exportType = strtolower(trim($_GET['export'] ?? ''));
$isExport   = in_array($exportType, ['csv', 'excel'], true);

$fromIn   = $isExport ? ($_GET['from'] ?? '')   : ($_POST['from'] ?? '');
$toIn     = $isExport ? ($_GET['to'] ?? '')     : ($_POST['to'] ?? '');
$centre   = $isExport ? ($_GET['centre'] ?? '') : ($_POST['centre'] ?? '');

$fromYmd = cleanYmd($fromIn);
$toYmd   = cleanYmd($toIn);

if ($fromYmd === '' || $toYmd === '') {
  $fromYmd = date('Ymd');
  $toYmd   = date('Ymd');
}

$search = $isExport ? trim($_GET['search'] ?? '') : trim($_POST['search']['value'] ?? '');

$fromSql = "
FROM patient_reg pr
LEFT JOIN (
   SELECT centre_id, test_name,
          MAX(code)  AS code,
          MAX(price) AS price
   FROM test_master
   GROUP BY centre_id, test_name
) tm
  ON tm.centre_id = pr.centre_id
 AND tm.test_name = pr.test
";

$whereNoSearch  = " WHERE pr.centre_id = ? ";
$paramsNoSearch = [$clinicId];
$typesNoSearch  = "i";

if ($role !== 'admin') {
  $whereNoSearch .= " AND pr.user_id = ? ";
  $paramsNoSearch[] = $userId;
  $typesNoSearch .= "i";
}

$whereNoSearch .= " AND pr.reg_date BETWEEN ? AND ? ";
$paramsNoSearch[] = $fromYmd;
$paramsNoSearch[] = $toYmd;
$typesNoSearch   .= "ss";

if ($centre !== '') {
  $whereNoSearch .= " AND pr.centre_name = ? ";
  $paramsNoSearch[] = $centre;
  $typesNoSearch   .= "s";
}

/* search */
$searchSql = "";
$params = $paramsNoSearch;
$types  = $typesNoSearch;

if ($search !== '') {
  $searchSql = " AND (pr.p_name LIKE ? OR pr.test LIKE ? OR pr.centre_name LIKE ? OR pr.doc_id LIKE ?) ";
  $like = "%{$search}%";
  array_push($params, $like, $like, $like, $like);
  $types .= "ssss";
}

/* ================= EXPORT CSV / EXCEL ================= */
if ($isExport) {

  $sqlExport = "
    SELECT
      pr.reg_id,
      pr.p_name,
      pr.p_gender,
      pr.p_age,
      pr.test,
      pr.doc_id,
      pr.centre_name,
      pr.reg_date,
      tm.code,
      COALESCE(tm.price,0) AS final_price
    {$fromSql}
    {$whereNoSearch}
    " . ($searchSql ? $searchSql : "") . "
    ORDER BY pr.id DESC";

  $stmt = $telerad->prepare($sqlExport);
  if (!$stmt) {
    die("Prepare failed: " . $telerad->error);
  }

  $stmt->bind_param($types, ...$params);
  $stmt->execute();
  $rs = $stmt->get_result();

  $rows = [];
  $docIds = [];
  while ($r = $rs->fetch_assoc()) {
    $rows[] = $r;
    if (!empty($r['doc_id'])) {
      $docIds[(int)$r['doc_id']] = true;
    }
  }
  $stmt->close();

  /* fetch doctor names from $conn */
  $doctorMap = [];
  if (!empty($docIds)) {
    $ids = array_keys($docIds);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $typesDoc = str_repeat('i', count($ids));

    $sqlDoc = "SELECT userid, UNAME FROM dba WHERE userid IN ($placeholders)";
    $stmtDoc = $conn->prepare($sqlDoc);
    if ($stmtDoc) {
      $stmtDoc->bind_param($typesDoc, ...$ids);
      $stmtDoc->execute();
      $rsDoc = $stmtDoc->get_result();
      while ($d = $rsDoc->fetch_assoc()) {
        $doctorMap[(int)$d['userid']] = $d['UNAME'];
      }
      $stmtDoc->close();
    }
  }

  if ($exportType === 'excel') {
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header('Content-Disposition: attachment; filename="telerad_billing_'.$fromYmd.'_to_'.$toYmd.'.xls"');
  } else {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="telerad_billing_'.$fromYmd.'_to_'.$toYmd.'.csv"');
  }

  header("Pragma: no-cache");
  header("Expires: 0");

  $out = fopen('php://output', 'w');

  /* UTF-8 BOM for Excel proper encoding */
  fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

  fputcsv($out, ['Reg ID','Patient','Gender','Age','Test','Code','Price','Doctor','Centre','Reg Date']);

  foreach ($rows as $r) {
    $docId = (int)($r['doc_id'] ?? 0);
    $docName = ($docId > 0 && isset($doctorMap[$docId]))
      ? $doctorMap[$docId]
      : ($docId > 0 ? ("Dr ID: ".$docId) : "-");

    $regDate = formatRegDate($r['reg_date'] ?? '');

    fputcsv($out, [
      $r['reg_id'] ?? '',
      $r['p_name'] ?? '',
      $r['p_gender'] ?? '',
      $r['p_age'] ?? '',
      $r['test'] ?? '',
      $r['code'] ?? '',
      number_format((float)($r['final_price'] ?? 0), 2, '.', ''),
      $docName,
      $r['centre_name'] ?? '',
      $regDate,
    ]);
  }

  fclose($out);
  exit;
}

/* ================= DATATABLE JSON ================= */
header('Content-Type: application/json; charset=utf-8');

$draw   = (int)($_POST['draw'] ?? 0);
$start  = (int)($_POST['start'] ?? 0);
$length = (int)($_POST['length'] ?? 25);

$orderColIndex = (int)($_POST['order'][0]['column'] ?? 0);
$orderDir      = (($_POST['order'][0]['dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';

$orderable = [
  0 => "pr.id",
  1 => "pr.test",
  2 => "final_price",
  3 => "pr.doc_id",
  4 => "pr.centre_name",
];
$orderBy = $orderable[$orderColIndex] ?? "pr.id";

/* totals */
$sqlTotal = "SELECT COUNT(DISTINCT pr.id) AS cnt {$fromSql} {$whereNoSearch}";
$stmtTotal = $telerad->prepare($sqlTotal);
$stmtTotal->bind_param($typesNoSearch, ...$paramsNoSearch);
$stmtTotal->execute();
$recordsTotal = (int)($stmtTotal->get_result()->fetch_assoc()['cnt'] ?? 0);
$stmtTotal->close();

$sqlFiltered = "SELECT COUNT(DISTINCT pr.id) AS cnt {$fromSql} {$whereNoSearch} " . ($searchSql ? $searchSql : "");
$stmtF = $telerad->prepare($sqlFiltered);
$stmtF->bind_param($types, ...$params);
$stmtF->execute();
$recordsFiltered = (int)($stmtF->get_result()->fetch_assoc()['cnt'] ?? 0);
$stmtF->close();

$sqlSum = "SELECT SUM(COALESCE(tm.price,0)) AS totalAmount {$fromSql} {$whereNoSearch} " . ($searchSql ? $searchSql : "");
$stmtS = $telerad->prepare($sqlSum);
$stmtS->bind_param($types, ...$params);
$stmtS->execute();
$totalAmount = (float)($stmtS->get_result()->fetch_assoc()['totalAmount'] ?? 0);
$stmtS->close();

/* data */
$sqlData = "
  SELECT
    pr.id,
    pr.reg_id,
    pr.p_name, pr.p_gender, pr.p_age,
    pr.test, pr.doc_id, pr.centre_name,
    pr.reg_date,
    tm.code,
    COALESCE(tm.price,0) AS final_price
  {$fromSql}
  {$whereNoSearch}
  " . ($searchSql ? $searchSql : "") . "
  ORDER BY {$orderBy} {$orderDir}
  LIMIT ? OFFSET ?
";

$paramsData = $params;
$typesData  = $types;
$paramsData[] = $length;
$paramsData[] = $start;
$typesData   .= "ii";

$stmt = $telerad->prepare($sqlData);
$stmt->bind_param($typesData, ...$paramsData);
$stmt->execute();
$rs = $stmt->get_result();

/* collect rows + doc ids */
$rows = [];
$docIds = [];
while ($r = $rs->fetch_assoc()) {
  $rows[] = $r;
  if (!empty($r['doc_id'])) {
    $docIds[(int)$r['doc_id']] = true;
  }
}
$stmt->close();

/* fetch doctor names from $conn */
$doctorMap = [];
if (!empty($docIds)) {
  $ids = array_keys($docIds);
  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $typesDoc = str_repeat('i', count($ids));

  $sqlDoc = "SELECT userid, UNAME FROM dba WHERE userid IN ($placeholders)";
  $stmtDoc = $conn->prepare($sqlDoc);
  if ($stmtDoc) {
    $stmtDoc->bind_param($typesDoc, ...$ids);
    $stmtDoc->execute();
    $rsDoc = $stmtDoc->get_result();
    while ($d = $rsDoc->fetch_assoc()) {
      $doctorMap[(int)$d['userid']] = $d['UNAME'];
    }
    $stmtDoc->close();
  }
}

/* build datatable rows */
$data = [];
foreach ($rows as $row) {

  $regDate = strtoupper(formatRegDate($row['reg_date'] ?? ''));

  $patientInfo =
    htmlspecialchars($row['p_name'] ?? '', ENT_QUOTES, 'UTF-8') . "<br>" .
    "<small>" . htmlspecialchars($regDate, ENT_QUOTES, 'UTF-8') . "<br>" .
    htmlspecialchars($row['p_gender'] ?? '', ENT_QUOTES, 'UTF-8') . " | " .
    htmlspecialchars($row['p_age'] ?? '', ENT_QUOTES, 'UTF-8') .
    "</small>";

  $testInfo = htmlspecialchars($row['test'] ?? '', ENT_QUOTES, 'UTF-8');
  if (!empty($row['code'])) {
    $testInfo .= "<br><small>Code: " . htmlspecialchars($row['code'], ENT_QUOTES, 'UTF-8') . "</small>";
  }

  $finalPrice = (float)($row['final_price'] ?? 0);

  $docId = (int)($row['doc_id'] ?? 0);
  $docName = ($docId > 0 && isset($doctorMap[$docId])) ? $doctorMap[$docId] : '';
  $doctor = ($docName !== '')
    ? htmlspecialchars($docName, ENT_QUOTES, 'UTF-8')
    : ($docId > 0 ? "Dr ID: " . htmlspecialchars((string)$docId, ENT_QUOTES, 'UTF-8') : "-");

  $centreName = htmlspecialchars($row['centre_name'] ?? '-', ENT_QUOTES, 'UTF-8');

  $data[] = [
    "patient_info" => $patientInfo,
    "test_info"    => $testInfo,
    "amount"       => "₹ " . number_format($finalPrice, 2),
    "doctor"       => $doctor,
    "centre"       => $centreName,
  ];
}

echo json_encode([
  "draw" => $draw,
  "recordsTotal" => $recordsTotal,
  "recordsFiltered" => $recordsFiltered,
  "totalAmount" => number_format($totalAmount, 2),
  "data" => $data
]);