<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

$login_username = $_SESSION['username'];

include("../../../db_conn.php");
include("../../../auth.php");

$leadId = isset($_POST['lead_id']) ? (int)$_POST['lead_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;

if ($leadId > 0 && $rating >= 1 && $rating <= 5) {

    $sql = "UPDATE crm_leads SET rating = ? WHERE id = ?";
    $stmt = $cmrleads->prepare($sql);
    $stmt->bind_param("ii", $rating, $leadId);

    if ($stmt->execute()) {

        logActivity(
            $conn,
            'Leads Rating',
            "Rating: $rating, Lead Id: $leadId, Updated By: $login_username"
        );

        echo "success";

    } else {
        echo "failed";
    }

    $stmt->close();

} else {
    echo "invalid";
}
?>
