<?php
error_reporting(0);
header('Content-Type: application/json');

include('../../../db_conn.php'); // correct
// DB object is $telerad

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode([
        'success' => true,
        'history' => '',
        'attachments' => []
    ]);
    exit;
}

$stmt = $telerad->prepare("
    SELECT history, u_history 
    FROM patient_reg 
    WHERE id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

/* ✅ HANDLE NEW / EMPTY DATA */
$history = $row['history'] ?? '';
$files   = [];

if (!empty($row['u_history'])) {
    $decoded = json_decode($row['u_history'], true);
    if (is_array($decoded)) {
        $files = $decoded;
    }
}

echo json_encode([
    'success'     => true,
    'history'     => $history,
    'attachments' => $files
]);
exit;
