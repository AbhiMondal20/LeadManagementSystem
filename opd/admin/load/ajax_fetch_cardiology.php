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
    b.clinic_id,
    r.rsex,
    r.rage,
    r.rdocname,
    r.phone,
    b.report_status AS report_uploaded,
    s.dept_id,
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
ORDER BY b.id DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(["error" => $conn->error]);
    exit;
}

$deptId = 28;
$stmt->bind_param("issi", $deptId, $from, $to, $clinicId);

$stmt->execute();
$res = $stmt->get_result();
$data = [];

if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        
        if ($row['returnStatus'] == '1') {
            $rowClass = "row-cancel";
        } elseif (!empty($row['report_uploaded'])) {
            $rowClass = "row-uploaded";
        } else {
            $rowClass = "row-pending";
        }

        $action  = "<div class='d-flex gap-1 flex-wrap'>";

        /* Upload button (always visible) */
        $action .= "
        <a href='cardio_upload_report?billingid={$row['id']}&rno={$row['rno']}&billno={$row['billno']}&servname={$row['servname']}&dept_id={$row['dept_id']}&clinic_id={$row['clinic_id']}'
           class='btn btn-sm btn-primary' target='_blank'>
           <i class='fa-solid fa-upload'></i>
        </a>";
        
        /* If report uploaded */
        if (!empty($row['report_uploaded'])) {
        
            $msg  = urlencode("Hi {$row['pname']}, please download your report:");
            $link = urlencode("https://rhythm.abhitechbot.in/opd/admin/wb_report_share_pt?billingid={$row['id']}&rno={$row['rno']}&billno={$row['billno']}");
        
            $action .= "
            <a href='cardio_upload_report_pdf?billingid={$row['id']}&rno={$row['rno']}&billno={$row['billno']}'
               class='btn btn-sm btn-success' target='_blank'>
               <i class='fa-solid fa-download'></i>
            </a>
        
            <a href='https://wa.me/+91{$row['phone']}?text={$msg}%0A{$link}'
               class='btn btn-sm btn-success' target='_blank'>
               <i class='fa-brands fa-whatsapp'></i>
            </a>";
        
        } else {
        
            $action .= "
            <button class='btn btn-sm btn-danger' disabled>
                <i class='fa fa-times'></i>
            </button>";
        }
        
        $action .= "</div>";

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

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    "status" => true,
    "data"   => $data
]);
exit;
?>
