<?php
session_start();
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once "../../db_conn.php";

$clinicId = intval($_SESSION['clinicId'] ?? 0);
$doc_id   = intval($_POST['doc_id'] ?? 0);
$auto     = intval($_POST['auto_assign'] ?? 0);
$patient_id = intval($_POST['patient_id'] ?? 0);

if ($doc_id === 0) {
    echo json_encode(["success"=>false,"message"=>"Doctor not selected"]);
    exit;
}

$assign_time = date('Y-m-d H:i:s');

/* =======================
   AUTO ASSIGN ALL
======================= */
if ($auto === 1) {

    $sql = "
        UPDATE patient_reg
        SET doc_id = $doc_id,
            assign_status = 1,
            assign_time = '$assign_time'
        WHERE clinic_id = $clinicId
          AND (assign_status = 0 OR assign_status IS NULL)
    ";

    if (!mysqli_query($telerad, $sql)) {
        echo json_encode(["success"=>false,"message"=>mysqli_error($telerad)]);
        exit;
    }

    $count = mysqli_affected_rows($telerad);

    echo json_encode([
        "success" => true,
        "message" => "$count patients auto-assigned successfully"
    ]);
    exit;
}

/* =======================
   SINGLE PATIENT
======================= */
$sql = "
    UPDATE patient_reg
    SET doc_id = $doc_id,
        assign_status = 1,
        assign_time = '$assign_time'
    WHERE id = $patient_id
";

mysqli_query($telerad, $sql);

echo json_encode([
    "success" => true,
    "message" => "Patient assigned successfully"
]);
