<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "unauthorized";
    exit;
}

include("../../../db_conn.php");
include("../../../auth.php");

$leadId = isset($_POST['lead_id']) ? (int)$_POST['lead_id'] : 0;
$date   = $_POST['date'] ?? null;

if ($leadId > 0 && !empty($date)) {

    $sql = "UPDATE crm_leads SET reminder_date = ? WHERE id = ?";
    $stmt = $cmrleads->prepare($sql);
    $stmt->bind_param("si", $date, $leadId);

    if ($stmt->execute()) {

        logActivity(
            $conn,
            'Calendar Update',
            "Reminder Date: $date, Lead Id: $leadId, Updated By: $login_username"
        );

        echo "success";

    } else {

        logActivity(
            $conn,
            'Calendar Update Error',
            $stmt->error
        );

        echo "failed";
    }

    $stmt->close();

} else {
    echo "invalid";
}
?>
