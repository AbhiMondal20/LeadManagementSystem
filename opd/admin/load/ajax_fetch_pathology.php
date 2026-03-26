<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../../index");
    exit;
}
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

include('../../../db_conn.php');

$role     = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date     = date('Y-m-d');

$from = $_POST['from'] ?? $date;
$to   = $_POST['to'] ?? $date;


$sql = "
SELECT 
    b.id,
    b.rno,
    b.opid,
    b.billdate,
    b.billno,
    b.pname,
    b.uname,
    b.servname,
    r.rsex,
    r.rage,
    r.rdocname,
    r.phone,
    b.report_status AS report_uploaded,
    MAX(bd.returnStatus) AS returnStatus
FROM billing AS b
INNER JOIN registration AS r ON b.rno = r.rno
INNER JOIN billingdetails AS bd ON bd.billno = b.billno
INNER JOIN servmaster AS s ON b.servname = s.servname
LEFT JOIN usgreport AS ur ON b.billno = ur.billno
WHERE s.dept_id = ?
  AND DATE(b.billdate) BETWEEN ? AND ?
  AND bd.clinic_id = ?
GROUP BY b.id
ORDER BY b.id DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(["error" => $conn->error]);
    exit;
}

$deptId = 6; // Pathology / USG
$stmt->bind_param("issi", $deptId, $from, $to, $clinicId);

$stmt->execute();
$res = $stmt->get_result();

$data = [];

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {

        /******************************
          ROW COLOR LOGIC
        ******************************/
        if ($row['returnStatus'] == '1') {
            $rowClass = "row-cancel";
        } elseif (!empty($row['report_uploaded'])) {
            $rowClass = "row-uploaded";
        } else {
            $rowClass = "row-pending";
        }

     /******************************
      ACTION BUTTONS
******************************/
$action  = "<div class='d-flex gap-1 justify-content-center flex-wrap'>";

/* Upload Report */
$action .= "
<a href='upload_report?billingid={$row['id']}&rno={$row['rno']}&billno={$row['billno']}'
   class='btn btn-sm btn-upload'
   target='_blank'
   title='Upload Report'>
   <i class='fa-solid fa-upload'></i>
</a>";

/* If report uploaded */
if (!empty($row['report_uploaded'])) {

    $msg  = urlencode("Hi {$row['pname']}, please download your report:");
    $link = urlencode("https://rhythm.abhitechbot.in/opd/admin/wb_report_share_pt?billingid={$row['id']}&rno={$row['rno']}&billno={$row['billno']}");

    $action .= "
    <a href='usgPDF?billingid={$row['id']}&rno={$row['rno']}&billno={$row['billno']}'
       class='btn btn-sm btn-download'
       target='_blank'
       title='Download Report'>
       <i class='fa-solid fa-download'></i>
    </a>

    <a href='https://wa.me/+91{$row['phone']}?text={$msg}%0A{$link}'
       class='btn btn-sm btn-whatsapp'
       target='_blank'
       title='Share on WhatsApp'>
       <i class='fa-brands fa-whatsapp'></i>
    </a>";

} else {

    $action .= "
    <button class='btn btn-sm btn-disabled' disabled title='No report uploaded'>
        <i class='fa-solid fa-ban'></i>
    </button>";
}

$action .= "</div>";


        /******************************
          FINAL DATA TO SEND
        ******************************/
        $data[] = [
            "DT_RowClass" => $rowClass,
            "rno"        => $row['rno'],
            "billno"     => $row['billno'],
            "billdate"   => $row['billdate'],
            "pname"      => $row['pname'] . " (" . $row['rage'] . ")",
            "rsex"       => $row['rsex'],
            "servname"   => "<a href='uploadReportPreview?billingid={$row['id']}&rno={$row['rno']}&billno={$row['billno']}' target='_blank'>{$row['servname']}</a>",
            "rdocname"   => $row['rdocname'],
            "action"     => $action
        ];
    }
}

/****************************************
 ✅ OUTPUT JSON FOR DATATABLE
*****************************************/
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    "status" => true,
    "data"   => $data
]);
exit;
?>
