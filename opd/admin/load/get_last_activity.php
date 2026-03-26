<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../index");
    exit;
}

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

include('../../../db_conn.php');


$lead_id = (int)$_GET['lead_id'];

$q = $cmrleads->query("
    SELECT id, activity_type, due_date, summary, assigned_to, note
    FROM crm_schedule_activities
    WHERE lead_id = $lead_id
    ORDER BY id DESC
    LIMIT 1
");


echo ($q && $q->num_rows)
    ? json_encode($q->fetch_assoc())
    : json_encode(null);
