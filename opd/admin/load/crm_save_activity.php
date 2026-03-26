<?php
include('../../../db_conn.php');

if (
    isset($_POST['save_activity']) ||
    isset($_POST['save_mark_done']) ||
    isset($_POST['save_done_next'])
) {
    $leadId       = intval($_POST['lead_id']);
    $activityType = $_POST['activity_type'] ?? '';
    $dueDate      = $_POST['due_date'] ?? '';
    $summary      = $_POST['summary'] ?? '';
    $assignedTo   = $_POST['assigned_to'] ?? '';
    $note         = $_POST['note'] ?? '';

    $markDone = isset($_POST['save_mark_done']) ? 1 : 0;
    $doneNext = isset($_POST['save_done_next']) ? 1 : 0;

    $stmt = $cmrleads->prepare("
        INSERT INTO crm_schedule_activities
        (lead_id, activity_type, due_date, summary, assigned_to, note, mark_as_done, done_schedule_next)
        VALUES (?,?,?,?,?,?,?,?)
    ");
    
    $stmt->bind_param(
        "issssiii",
        $leadId,
        $activityType,
        $dueDate,
        $summary,
        $assignedTo,
        $note,
        $markDone,
        $doneNext
    );
    $stmt->execute();

    echo json_encode(['status' => 'success']);
}
