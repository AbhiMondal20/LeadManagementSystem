/* ================= EXPORT CSV MODE ================= */
$isExport = (isset($_GET['export']) && $_GET['export'] === 'csv');

if ($isExport) {
  // For export, read filters from GET (fallback to REQUEST)
  $from   = trim($_GET['from'] ?? $_REQUEST['from'] ?? '');
  $to     = trim($_GET['to'] ?? $_REQUEST['to'] ?? '');
  $centre = trim($_GET['centre'] ?? $_REQUEST['centre'] ?? '');
  $search = trim($_GET['search'] ?? $_REQUEST['search'] ?? '');

  if ($from === '' || $to === '') {
    $from = date('Ymd');
    $to   = date('Ymd');
  }

  $fromYmd = preg_replace('/[^0-9]/', '', $from);
  $toYmd   = preg_replace('/[^0-9]/', '', $to);

  if (strlen($fromYmd) !== 8 || strlen($toYmd) !== 8) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["error" => "Invalid date format. Expected YYYY-MM-DD or YYYYMMDD"]);
    exit;
  }

  // Build WHERE (same as DataTables)
  $whereExport  = " WHERE pr.centre_id = ? ";
  $paramsExport = [$clinicId];
  $typesExport  = "i";

  if ($role !== 'admin') {
    $whereExport .= " AND pr.user_id = ? ";
    $paramsExport[] = $userId;
    $typesExport .= "i";
  }

  $whereExport .= " AND pr.reg_date BETWEEN ? AND ? ";
  $paramsExport[] = $fromYmd;
  $paramsExport[] = $toYmd;
  $typesExport   .= "ss";

  if ($centre !== '') {
    $whereExport .= " AND pr.centre_name = ? ";
    $paramsExport[] = $centre;
    $typesExport   .= "s";
  }

  $searchSqlExport = "";
  if ($search !== '') {
    $searchSqlExport = " AND (pr.p_name LIKE ? OR pr.test LIKE ? OR pr.centre_name LIKE ? OR pr.doc_id LIKE ?) ";
    $like = "%{$search}%";
    array_push($paramsExport, $like, $like, $like, $like);
    $typesExport .= "ssss";
  }

  // ✅ Total amount for export (use SAME join as export data)
  $sqlSumExport = "
    SELECT COALESCE(SUM(x.final_price),0) AS totalAmount
    FROM (
      SELECT MAX(COALESCE(tm.price,0)) AS final_price
      FROM patient_reg pr
      INNER JOIN (
          SELECT centre_id, centre_name, test_name, MAX(code) AS code, MAX(price) AS price
          FROM test_master
          GROUP BY centre_id, centre_name, test_name
      ) tm
        ON tm.centre_id   = pr.centre_id
       AND tm.centre_name = pr.centre_name
       AND tm.test_name   = pr.test
      {$whereExport}
      " . ($searchSqlExport ? $searchSqlExport : "") . "
      GROUP BY pr.centre_name, pr.reg_id, pr.test, pr.reg_date
    ) x
  ";

  $stmtSE = $telerad->prepare($sqlSumExport);
  $stmtSE->bind_param($typesExport, ...$paramsExport);
  $stmtSE->execute();
  $totalAmountExport = (float)($stmtSE->get_result()->fetch_assoc()['totalAmount'] ?? 0);
  $stmtSE->close();

  // ✅ Export query (NO LIMIT/OFFSET)
  $sqlExport = "
  SELECT
    MIN(pr.id) AS id,
    pr.reg_id,
    MAX(pr.p_name) AS p_name,
    MAX(pr.p_gender) AS p_gender,
    MAX(pr.p_age) AS p_age,
    pr.test,
    MAX(pr.doc_id) AS doc_id,
    pr.reg_date,
    pr.centre_name,
    MAX(tm.code) AS code,
    MAX(COALESCE(tm.price,0)) AS final_price
  FROM patient_reg pr
  INNER JOIN (
      SELECT
        centre_id,
        centre_name,
        test_name,
        MAX(code)  AS code,
        MAX(price) AS price
      FROM test_master
      GROUP BY centre_id, centre_name, test_name
  ) tm
    ON tm.centre_id   = pr.centre_id
   AND tm.centre_name = pr.centre_name
   AND tm.test_name   = pr.test
  {$whereExport}
  " . ($searchSqlExport ? $searchSqlExport : "") . "
  GROUP BY
    pr.centre_name,
    pr.reg_id,
    pr.test,
    pr.reg_date
  ORDER BY pr.id DESC
  ";

  $stmtE = $telerad->prepare($sqlExport);
  $stmtE->bind_param($typesExport, ...$paramsExport);
  $stmtE->execute();
  $rsE = $stmtE->get_result();

  // Output CSV
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="telerad_billing_' . date('Ymd_His') . '.csv"');

  $out = fopen('php://output', 'w');
  fputcsv($out, ['Reg ID','Patient','Gender','Age','Test','Code','Amount','Doctor ID','Centre','Reg Date']);

  while ($row = $rsE->fetch_assoc()) {
    fputcsv($out, [
      $row['reg_id'] ?? '',
      $row['p_name'] ?? '',
      $row['p_gender'] ?? '',
      $row['p_age'] ?? '',
      $row['test'] ?? '',
      $row['code'] ?? '',
      number_format((float)($row['final_price'] ?? 0), 2, '.', ''),
      $row['doc_id'] ?? '',
      $row['centre_name'] ?? '',
      $row['reg_date'] ?? '',
    ]);
  }

  // Total row
  fputcsv($out, []);
  fputcsv($out, ['','','','','','','TOTAL', number_format($totalAmountExport, 2, '.', ''),'','']);

  fclose($out);
  $stmtE->close();
  exit;
}
/* ================= END EXPORT ================= */
