<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include("../../../db_conn.php");

$leadId = intval($_POST['lead_id']);
$rating = intval($_POST['rating']);

if ($leadId > 0 && $rating >= 1 && $rating <= 5) {
    $sql = "UPDATE crm_mail_parser_leads SET rating=? WHERE id=?";
    $stmt = $cmrleads->prepare($sql);
    $stmt->bind_param("ii", $rating, $leadId);
    $stmt->execute();
    echo "success";
} else {
    echo "invalid";
}
?>
