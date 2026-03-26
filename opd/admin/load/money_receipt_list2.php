<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo json_encode([
        "draw"=>0,
        "recordsTotal"=>0,
        "recordsFiltered"=>0,
        "data"=>[]
    ]);
    exit;
}

include('../../../db_conn.php');

$clinicId = intval($_SESSION['clinicId'] ?? 0);

$draw   = intval($_POST['draw'] ?? 0);
$start  = intval($_POST['start'] ?? 0);
$length = intval($_POST['length'] ?? 10);

/* =========================
   FILTER VALUES
========================= */

$dateFilter    = $_POST['dateFilter'] ?? 'today';
$from          = $_POST['from'] ?? '';
$to            = $_POST['to'] ?? '';
$patientSearch = trim($_POST['patientSearch'] ?? '');

/* =========================
   DATE FILTER
========================= */

$dateSql = "";
$params = [$clinicId];
$types  = "i";

switch ($dateFilter) {

    case "today":
        $dateSql = " AND DATE(bd.billdate)=CURDATE() ";
        break;

    case "yesterday":
        $dateSql = " AND DATE(bd.billdate)=DATE_SUB(CURDATE(),INTERVAL 1 DAY)";
        break;

    case "last7":
        $dateSql = " AND DATE(bd.billdate)>=DATE_SUB(CURDATE(),INTERVAL 7 DAY)";
        break;

    case "last30":
        $dateSql = " AND DATE(bd.billdate)>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)";
        break;

    case "custom":

        if($from!='' && $to!=''){
            $dateSql = " AND DATE(bd.billdate) BETWEEN ? AND ? ";
            $params[] = $from;
            $params[] = $to;
            $types .= "ss";
        }

        break;
}

/* =========================
   SEARCH FILTER
========================= */

$searchSql="";

if($patientSearch!=''){

    $words = preg_split('/\s+/', strtolower($patientSearch));

    foreach($words as $word){

        $searchSql .= " AND (
        LOWER(bd.billno) LIKE ?
        OR LOWER(bd.rno) LIKE ?
        OR LOWER(bd.pname) LIKE ?
        OR LOWER(rs.rdocname) LIKE ?
        )";

        $like="%{$word}%";

        $params[]=$like;
        $params[]=$like;
        $params[]=$like;
        $params[]=$like;

        $types.="ssss";
    }

}

/* =========================
   ORDER
========================= */

$orderColIndex = intval($_POST['order'][0]['column'] ?? 2);
$orderDir      = ($_POST['order'][0]['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$columnsMap=[
0=>"bd.billno",
1=>"bd.pname",
2=>"bd.billdate",
3=>"rs.rdocname",
4=>"bd.id"
];

$orderBy=$columnsMap[$orderColIndex] ?? "bd.billdate";

/* =========================
   BASE QUERY
========================= */

$baseQuery="

FROM billingdetails bd
LEFT JOIN registration rs 
ON bd.rno=rs.rno 
AND bd.clinic_id=rs.clinic_id

WHERE bd.clinic_id=?
$dateSql
$searchSql

";

/* =========================
   TOTAL RECORDS
========================= */

$stmtTotal=$conn->prepare("
SELECT COUNT(*) total 
FROM billingdetails 
WHERE clinic_id=?
");

$stmtTotal->bind_param("i",$clinicId);
$stmtTotal->execute();

$totalRecords=$stmtTotal->get_result()->fetch_assoc()['total'] ?? 0;
$stmtTotal->close();

/* =========================
   FILTERED RECORDS
========================= */

$stmtFiltered=$conn->prepare("SELECT COUNT(*) total $baseQuery");
$stmtFiltered->bind_param($types,...$params);
$stmtFiltered->execute();

$recordsFiltered=$stmtFiltered->get_result()->fetch_assoc()['total'] ?? 0;
$stmtFiltered->close();

/* =========================
   FETCH DATA
========================= */

$dataSql="

SELECT
bd.id,
bd.billno,
bd.rno,
bd.billdate,
bd.pname,
bd.totalPrice,
bd.totalAdj,
bd.paidAmount,
bd.billAmount,
bd.balance,
bd.returnStatus,
bd.clinic_id,
rs.rdocname

$baseQuery

ORDER BY $orderBy $orderDir
LIMIT ?,?

";

$params2=$params;
$types2=$types."ii";

$params2[]=$start;
$params2[]=$length;

$stmt=$conn->prepare($dataSql);
$stmt->bind_param($types2,...$params2);
$stmt->execute();

$result=$stmt->get_result();

$data=[];

while($row=$result->fetch_assoc()){

$balance=floatval($row['balance']);
$returnStatus=intval($row['returnStatus']);

$rowClass="";

if($returnStatus==1 && $balance>0){
$rowClass="highlight-due";
}
elseif($returnStatus==1){
$rowClass="highlight";
}
elseif($balance>0){
$rowClass="due-balance";
}

/* ACTION */

$rno=urlencode($row['rno']);
$billno=urlencode($row['billno']);
$billdate=urlencode($row['billdate']);
$clinic=urlencode($row['clinic_id']);

$action="<div class='d-flex gap-1'>";

$action.="
<a href='opd_patient_assign_to_lab?rno={$rno}&billno={$billno}&billdate={$billdate}&clinicId={$clinic}'
class='btn btn-sm btn-info'>
<i class='fa fa-flask'></i>
</a>";

$action.="
<a target='_blank'
href='bill_cum_receipt?rno={$rno}&billno={$billno}&billdate={$billdate}&clinicId={$clinic}'
class='btn btn-sm btn-primary'  title='Receipt (Letterhead)'>
<i class='fa fa-print'></i>
</a>";

$action.="
<a target='_blank'
href='bill_cum_receipt2?rno={$rno}&billno={$billno}&billdate={$billdate}&clinicId={$clinic}'
class='btn btn-sm btn-primary' title='Receipt (No Letterhead)'>
<i class='fa fa-print'></i>
</a>";

$action.="</div>";

$data[] = [

"bill_info" =>
"<strong>{$row['billno']}</strong><br>
{$row['rno']}<br>
{$row['billdate']}",

"pname"=>$row['pname'],

"bill_details" =>
"<strong>{$row['totalPrice']}</strong><br>
<span style='font-size:11px;'>Dis.: {$row['totalAdj']} | Paid: {$row['paidAmount']}</span>",
"balance"=>$row['balance'],
"billAmount"=>$row['billAmount'],
"rdocname"=>$row['rdocname'],

"action"=>$action,

"DT_RowClass"=>$rowClass

];

}

$stmt->close();
$conn->close();

echo json_encode([
"draw"=>$draw,
"recordsTotal"=>$totalRecords,
"recordsFiltered"=>$recordsFiltered,
"data"=>$data
]);