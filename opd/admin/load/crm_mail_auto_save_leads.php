<?php
include("../../../db_conn.php");
include("../../../auth.php");

$lead_id = intval($_POST['lead_id'] ?? 0);
$field   = str_replace("[]", "", trim($_POST['field'] ?? ''));
$value   = $_POST['value'] ?? '';

if ($lead_id <= 0 || $field == '') {
    echo "error";
    exit;
}

$allowed_fields = [
    'full_name','email','phone','message','expected_revenue','probability',
    'customer','contact_person','closing_date','project','branch_pin',
    'parent_id','salesperson','tag'
];

if (!in_array($field, $allowed_fields)) {
    echo "invalid_field";
    exit;
}
// MULTI SELECT (tag, salesperson)
if (is_array($value)) {
    $value_clean = json_encode($value, JSON_UNESCAPED_UNICODE);
} else {
    $value_clean = mysqli_real_escape_string($cmrleads, $value);
}
// UPDATE
$sql = "UPDATE crm_mail_parser_leads SET `$field`=? WHERE id=?";
$stmt = $cmrleads->prepare($sql);
$stmt->bind_param("si", $value_clean, $lead_id);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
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
} else {
    echo "db_error";
}
?>
