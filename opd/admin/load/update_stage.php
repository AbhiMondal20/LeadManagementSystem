<?php
session_start();
header('Content-Type: application/json');

ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access"
    ]);
    exit;
}

include("../../../db_conn.php");
include("../../../auth.php");

$login_username = $_SESSION['username'] ?? '';
$lostBy = (int)($_SESSION['user_id'] ?? $_SESSION['userid'] ?? 0);

$lead_id     = (int)($_POST['lead_id'] ?? 0);
$stage_id    = (int)($_POST['stage_id'] ?? 0);
$lost_reason = trim($_POST['lost_reason'] ?? '');
$lost_note   = trim($_POST['lost_note'] ?? '');

if ($lead_id <= 0 || $stage_id <= 0) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid lead or stage"
    ]);
    exit;
}

/* Find lost stage id dynamically */
$lostStageId = 0;
$stageRes = $cmrleads->query("SELECT id, name FROM crm_stage ORDER BY sequence ASC");
if ($stageRes) {
    while ($stageRow = $stageRes->fetch_assoc()) {
        if (strtolower(trim($stageRow['name'])) === 'lost') {
            $lostStageId = (int)$stageRow['id'];
            break;
        }
    }
}

if ($lostStageId > 0 && $stage_id === $lostStageId && $lost_reason === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Lost reason is required"
    ]);
    exit;
}

mysqli_report(MYSQLI_REPORT_OFF);

$cmrleads->begin_transaction();

try {
    $leadStmt = $cmrleads->prepare("
        SELECT id, source_id, clinic_id
        FROM crm_leads
        WHERE id = ?
        LIMIT 1
    ");

    if (!$leadStmt) {
        throw new Exception("Lead fetch prepare failed: " . $cmrleads->error);
    }

    $leadStmt->bind_param("i", $lead_id);

    if (!$leadStmt->execute()) {
        throw new Exception("Lead fetch execute failed: " . $leadStmt->error);
    }

    $leadRes = $leadStmt->get_result();
    if (!$leadRes || $leadRes->num_rows === 0) {
        throw new Exception("Lead not found");
    }

    $leadData  = $leadRes->fetch_assoc();
    $source_id = (int)($leadData['source_id'] ?? 0);
    $clinic_id = (int)($leadData['clinic_id'] ?? 0);
    $leadStmt->close();

    $stmt = $cmrleads->prepare("UPDATE crm_leads SET status = ? WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Stage update prepare failed: " . $cmrleads->error);
    }

    $stmt->bind_param("ii", $stage_id, $lead_id);

    if (!$stmt->execute()) {
        throw new Exception("Stage update failed: " . $stmt->error);
    }
    $stmt->close();

    if ($lostStageId > 0 && $stage_id === $lostStageId) {
        $lostStmt = $cmrleads->prepare("
            INSERT INTO crm_lost_reasons
            (lead_id, source_id, clinic_id, lost_reason, lost_note, lost_by, lost_at, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW())
        ");
    
        if (!$lostStmt) {
            throw new Exception("Lost reason prepare failed: " . $cmrleads->error);
        }

        $lostStmt->bind_param(
            "iiissi",
            $lead_id,
            $source_id,
            $clinic_id,
            $lost_reason,
            $lost_note,
            $lostBy
        );

        if (!$lostStmt->execute()) {
            throw new Exception("Lost reason insert failed: " . $lostStmt->error);
        }

        $lostStmt->close();
    }

    if (function_exists('logActivity')) {
        $logText = "Status: $stage_id, Lead Id: $lead_id, Updated By: $login_username";
        if ($lost_reason !== '') {
            $logText .= ", Lost Reason: $lost_reason";
        }
        logActivity($conn, 'Leads Status', $logText);
    }

    $cmrleads->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Stage updated successfully"
    ]);
    exit;

} catch (Exception $e) {
    $cmrleads->rollback();

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
    exit;
}