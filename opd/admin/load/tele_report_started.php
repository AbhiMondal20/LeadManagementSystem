<?php
session_start();
include("../../../db_conn.php");

if (!isset($_SESSION['login'])) exit;

$db = $telerad ?? $conn ?? null;
if (!$db) exit;

$clinicId = $_SESSION['clinicId'] ?? 0;
$userId   = $_SESSION['user_id'] ?? 0;
$role     = $_SESSION['role'] ?? '';
$addedBy  = $_SESSION['username'] ?? '';
$date     = date("Y-m-d H:i:s");

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) exit;

/* prevent duplicate start logs */
$check = $db->prepare("
    SELECT id FROM report_activity_log
    WHERE patient_id=? AND action_key='REPORT_STARTED'
    LIMIT 1
");

$check->bind_param("i", $id);
$check->execute();
$res = $check->get_result();

if ($res->num_rows > 0) exit;

/* get study uid */
$stmt = $db->prepare("SELECT study_iuid FROM patient_reg WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

$study_iuid = $row['study_iuid'] ?? '';

/* insert log */
$logSql = "
INSERT INTO report_activity_log
(patient_id, study_iuid, action_key, action_label,
 action_by, action_by_role, clinic_id, user_id, created_at)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$actionKey = 'REPORT_STARTED';
$actionLabel = 'Doctor started reporting';

$logStmt = $db->prepare($logSql);
$logStmt->bind_param(
    "issssssis",
    $id,
    $study_iuid,
    $actionKey,
    $actionLabel,
    $addedBy,
    $role,
    $clinicId,
    $userId,
    $date
);
$logStmt->execute();

echo "ok";
