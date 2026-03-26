<?php
include("../../../db_conn.php");
include("../../../auth.php");

$clinicId     = $_SESSION['clinicId'] ?? 0;
$clinic_name  = $_SESSION['clinic_name'] ?? 'Unknown Clinic';
$clinic_logo  = "";
$leadId       = isset($_GET['id']) ? intval($_GET['id']) : 0;
$login_username = $_SESSION['username'];
$lead_id = isset($_POST['lead_id']) ? (int)$_POST['lead_id'] : 0;
$field   = trim($_POST['field'] ?? '');
$value   = $_POST['value'] ?? '';

$allowed_fields = [
    'source_id', 'full_name', 'email', 'phone', 'message',
    'expected_revenue', 'probability', 'city',
    'customer', 'contact_person', 'closing_date',
    'project', 'branch_pin', 'parent_id',
    'salesperson', 'tag'
];

if ($lead_id <= 0 || $field === '' || !in_array($field, $allowed_fields, true)) {
    exit("invalid_field");
}

// MULTI SELECT → JSON
if (is_array($value)) {
    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
}

$stmt = $cmrleads->prepare("
    UPDATE crm_leads SET `$field` = ? WHERE id = ?
");

$stmt->bind_param("si", $value, $lead_id);

if ($stmt->execute()) {

    logActivity(
        $conn,
        'Lead Inline Update',
        "Field: $field, Lead Id: $lead_id, Updated By: $login_username"
    );

    $user = $_SESSION['username'] ?? 'System';
    $log_msg = ucfirst($field) . " updated";
    $date = date("Y-m-d H:i:s");
    
    $sql = "
        INSERT INTO crm_activity_log (lead_id, user_name, activity_type, message, created_at)
        SELECT ?, ?, 'update', ?, ?
        FROM DUAL
        WHERE NOT EXISTS (
            SELECT 1 FROM crm_activity_log
            WHERE lead_id = ?
            AND message = ?
            AND created_at >= NOW() - INTERVAL 2 SECOND
        )
    ";

    $stmt = $cmrleads->prepare($sql);
    $stmt->bind_param("isssis", $lead_id, $user, $log_msg, $date, $lead_id, $log_msg);
    $stmt->execute();
    $stmt->close();
    echo "success";



    echo "success";

} else {

    logActivity(
        $conn,
        'Lead Inline Update Error',
        "Lead Id: $lead_id, Field: $field, Error: " . $stmt->error
    );

    echo "update_error";
}

$stmt->close();
