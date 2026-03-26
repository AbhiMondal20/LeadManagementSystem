<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../login';</script>";
    exit;
}

include("../../../db_conn.php");
$role = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date = date('Y-m-d');

$from = $_POST['from'] ?? '';
$to   = $_POST['to'] ?? '';
if (!empty($from) && !empty($to)) {

// Date + Clinic filter
$sql = "SELECT 
            id, rno, opid, rdate, rtime,
            CONCAT(rfname,' ',COALESCE(rmname,''),' ',COALESCE(rlname,'')) AS fullname,
            rsex, rage, phone, radd1, rcity, wamt, uploadPrescription, clinic_id
        FROM registration
        WHERE DATE(rdate) BETWEEN ? AND ? 
          AND clinic_id = ?
        ORDER BY rdate DESC, rtime DESC";
        
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $from, $to, $clinicId);
} else {
    // Only clinic filter (no date)
    $sql = "SELECT 
                id, rno, opid, rdate, rtime,
                CONCAT(rfname,' ',COALESCE(rmname,''),' ',COALESCE(rlname,'')) AS fullname,
                rsex, rage, phone, radd1, rcity, wamt, uploadPrescription, clinic_id
            FROM registration
            WHERE clinic_id = ?
            ORDER BY rdate DESC, rtime DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $clinicId);
}

$stmt->execute();
$res = $stmt->get_result();
$data = [];

while ($row = $res->fetch_assoc()) {
/******************************
      ACTION BUTTONS
******************************/
$action = "<div class='d-flex gap-1 justify-content-center action-icons'>";

/* Print */
$action .= "
<a href='reg-pdf?opid={$row['opid']}&rno={$row['rno']}'
   target='_blank'
   class='icon-btn icon-primary'
   title='Print'>
   <i class='fa fa-print'></i>
</a>";

/* Visit Doctor */
$action .= "
<a href='visit-doctor?id={$row['id']}&rno={$row['rno']}'
   class='icon-btn icon-primary'
   title='Visit Doctor'>
   <i class='fa-solid fa-user-doctor'></i>
</a>";

/* Edit Patient */
$action .= "
<a href='update_opd_patient?id={$row['id']}&rno={$row['rno']}'
   class='icon-btn icon-primary'
   title='Edit'>
   <i class='fa fa-pencil'></i>
</a>";

/* OPD Billing */
$action .= "
<a href='opd_billing?id={$row['id']}&rno={$row['rno']}'
   class='icon-btn icon-primary'
   title='OPD Billing'>
   <i class='fa-solid fa-file-invoice-dollar'></i>
</a>";

/* Generate Prescription */
$action .= "
<a href='opd_prescription_generate?id={$row['id']}&rno={$row['rno']}&clinic_id={$row['clinic_id']}'
   class='icon-btn icon-primary'
   title='Generate Prescription'>
   <i class='fa-solid fa-prescription'></i>
</a>";

/* Upload / View Prescription */
if ($row['uploadPrescription'] == NULL) {

    $action .= "
    <a href='upload-prescription?id={$row['id']}&rno={$row['rno']}'
       target='_blank'
       class='icon-btn icon-primary'
       title='Upload Prescription'>
       <i class='fa-solid fa-upload'></i>
    </a>";

} else {

    $action .= "
    <a href='uploadPrescriptionPreview?rno={$row['rno']}&opid={$row['opid']}'
       target='_blank'
       class='icon-btn icon-primary'
       title='View Prescription'>
       <i class='fa-solid fa-prescription'></i>
    </a>";
}

$regDate = $row['rdate']." / ".$row['rtime'];
$action .= "</div>";
    $data[] = [
        "action" => $action,
         "rno" =>
            "<strong style='font-size:12px;'>{$row['rno']}</strong><br>
             <span style='font-size:11px;'>{$regDate}</span>",
          "patient_info" =>
            "<strong style='font-size:12px;'>{$row['fullname']}</strong><br>
             <span style='font-size:11px;'>Gender: {$row['rsex']} | Age: {$row['rage']}</span>",
        "phone" => $row['phone'],
        "wamt" => $row['wamt'],
        "rcity" => $row['radd1']
    ];
    
    
    
    
}

echo json_encode(["data" => $data]);
exit;
?>
