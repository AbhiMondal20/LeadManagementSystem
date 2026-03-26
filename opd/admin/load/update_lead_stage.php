<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include("../../../db_conn.php");

$leadId = $_POST['lead_id'];
$stageId = $_POST['stage_id'];

$stmt = $cmrleads->prepare("UPDATE crm_mail_parser_leads SET status=? WHERE id=?");
$stmt->bind_param("ii", $stageId, $leadId);
$stmt->execute();

echo "success";
