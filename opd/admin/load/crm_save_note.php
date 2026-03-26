<?php
include("../../../db_conn.php");
include("../../../auth.php");
$lead_id = intval($_POST['lead_id'] ?? 0);
// FIX TAG[] HERE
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

if (is_array($value)) {
    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
}

$value_clean = mysqli_real_escape_string($cmrleads, $value);

$sql = "UPDATE crm_leads SET `$field`='$value_clean' WHERE id=?";
$stmt = $cmrleads->prepare($sql);
$stmt->bind_param("i", $lead_id);
$done = $stmt->execute();
$stmt->close();

if ($done) {
    $user = $_SESSION['username'] ?? 'System';
    $log_msg = ucfirst($field) . " updated to: " . $value;
    $date = date("Y-m-d H:i:s");

    $stmt = $cmrleads->prepare("
        INSERT INTO crm_activity_log 
        (lead_id, user_name, activity_type, message, created_at)
        VALUES (?, ?, 'update', ?, ?)
    ");
    $stmt->bind_param("isss", $lead_id, $user, $log_msg, $date);
    $stmt->execute();
    $stmt->close();

    echo "success";
} else {
    echo "db_error";
}
?>
