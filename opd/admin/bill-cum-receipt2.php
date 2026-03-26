<?php
include('../../../db_conn.php');

// DataTables request params
$draw = intval($_GET['draw'] ?? 0);
$start = intval($_GET['start'] ?? 0);
$length = intval($_GET['length'] ?? 10);
$searchValue = $_GET['search']['value'] ?? '';

// Today's date filter
$today = date('Y-m-d');

// Base query
$baseQuery = "FROM billingdetails AS bd
              INNER JOIN registration AS rs ON bd.rno = rs.rno";

// Search filter
if (!empty($searchValue)) {
    $searchValue = mysqli_real_escape_string($conn, $searchValue);
    $baseQuery .= " AND (
                        bd.billno LIKE '%$searchValue%' 
                        OR bd.rno LIKE '%$searchValue%'
                        OR bd.pname LIKE '%$searchValue%'
                        OR rs.rdocname LIKE '%$searchValue%'
                    )";
}

// Total records
$totalRecordsQuery = mysqli_query($conn, "SELECT COUNT(*) AS total $baseQuery");
$totalRecords = mysqli_fetch_assoc($totalRecordsQuery)['total'] ?? 0;

// Fetch data with limit
$sql = "SELECT bd.id, bd.rno, bd.billno, bd.billdate, bd.pname, bd.totalPrice, 
               bd.totalAdj, bd.discount, bd.billAmount, bd.paidAmount, bd.clinic_id,
               bd.balance, rs.rdocname, bd.returnStatus
        $baseQuery
        ORDER BY bd.id DESC
        LIMIT $start, $length";

$result = mysqli_query($conn, $sql);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    // Determine row CSS class
    $rowClass = '';
    $hasReturn = ($row['returnStatus'] == 1);
    $hasDue = ($row['balance'] > 0);

    if ($hasReturn && $hasDue) {
        $rowClass = 'highlight-due';
    } elseif ($hasReturn) {
        $rowClass = 'highlight';
    } elseif ($hasDue) {
        $rowClass = 'due-balance';
    }

    
    $actionHtml = '
<td class="text-center">
    <div class="btn-group">
        <button class="btn btn-sm btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
            <i class="fa fa-cog"></i>
        </button>

        <div class="dropdown-menu dropdown-menu-end">

            <a href="bill_cum_receipt?rno='.$row['rno'].'&billno='.$row['billno'].'&billdate='.$row['billdate'].'&clinicId='.$row['clinic_id'].'"
               target="_blank" class="dropdown-item">
                <i class="fa fa-print"></i> Bill Cum Receipt (Letterhead)
            </a>

            <a href="bill_cum_receipt2?rno='.$row['rno'].'&billno='.$row['billno'].'&billdate='.$row['billdate'].'&clinicId='.$row['clinic_id'].'"
               target="_blank" class="dropdown-item">
                <i class="fa fa-print"></i> Bill Cum Receipt (No Letterhead)
            </a>

        </div>
    </div>
</td>';


    // Send the class in DataTables row data
    $data[] = [
        'DT_RowClass' => $rowClass, // DataTables will add this class to the <tr>
        $row['billno'],
        $row['rno'],
        $row['billdate'],
        $row['pname'],
        $row['totalPrice'],
        $row['totalAdj'],
        $row['paidAmount'],
        $row['billAmount'],
        $row['balance'],
        $row['rdocname'],
        $actionHtml
    ];
}

// Return JSON
echo json_encode([
    "draw" => $draw,
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $totalRecords,
    "data" => $data
]);
