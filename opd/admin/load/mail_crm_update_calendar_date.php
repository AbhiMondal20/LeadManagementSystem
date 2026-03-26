<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include("../../../db_conn.php");

$leadId = intval($_POST['lead_id']);
$date   = $_POST['date'];

// $leadId = 3;
// $date = 2025-12-09;
if ($leadId > 0) {
    $sql = "UPDATE crm_mail_parser_leads SET reminder_date=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $date, $leadId);
    $stmt->execute();
    echo "success";
} else {
    echo "invalid";
}
?>
