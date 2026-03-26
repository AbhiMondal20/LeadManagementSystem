<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include("../../../db_conn.php");

global $cmrleads;

$lead_id  = intval($_POST['lead_id']);
$stage_id = intval($_POST['stage_id']);

if ($lead_id <= 0 || $stage_id <= 0) {
    echo "invalid_data";
    exit;
}

$sql = "UPDATE crm_mail_parser_leads SET status=? WHERE id=?";
$stmt = $cmrleads->prepare($sql);

if (!$stmt) {
    echo "prepare_failed: " . $cmrleads->error;
    exit;
}

$stmt->bind_param("ii", $stage_id, $lead_id);

if ($stmt->execute()) {
    echo "success";
} else {
    echo "db_error: " . $stmt->error;
}


?>
