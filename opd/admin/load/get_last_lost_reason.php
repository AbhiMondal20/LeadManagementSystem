<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

include("../../../db_conn.php");

$leadId = (int)($_GET['lead_id'] ?? 0);

if ($leadId <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid lead"]);
    exit;
}

$res = $cmrleads->query("
    SELECT lost_reason, lost_note
    FROM crm_lost_reasons
    WHERE lead_id = $leadId
    ORDER BY id DESC
    LIMIT 1
");

if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo json_encode([
        "status" => "success",
        "lost_reason" => $row['lost_reason'] ?? "",
        "lost_note"   => $row['lost_note'] ?? ""
    ]);
} else {
    echo json_encode([
        "status" => "success",
        "lost_reason" => "",
        "lost_note"   => ""
    ]);
}