<?php
session_start();

include('../../../db_conn.php');
$role     = $_SESSION['role'] ?? '';
$userId   = (int)($_SESSION['user_id'] ?? 0);
$clinicId = (int)($_SESSION['clinicId'] ?? 0);

if ($role === 'superadmin') {

    $sql = "
        SELECT la.*, u.dUSERNAME
        FROM log_activity la
        LEFT JOIN dba u ON la.user_id = u.userid
        ORDER BY la.log_date DESC
    ";
    $stmt = $conn->prepare($sql);

} else {

    $sql = "
        SELECT la.*, u.dUSERNAME
        FROM log_activity la
        LEFT JOIN dba u ON la.user_id = u.userid
        WHERE u.clinicId = ? AND la.user_id = ?
        ORDER BY la.log_date DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $clinicId, $userId);
}

$stmt->execute();
$result = $stmt->get_result();
$count = 0;
while ($row = $result->fetch_assoc()) {
    $data[] = [
        $count++,
        htmlspecialchars($row['dUSERNAME'] ?? 'Unknown'),
        htmlspecialchars($row['role']),
        htmlspecialchars($row['action']),
        htmlspecialchars($row['description']),
        htmlspecialchars($row['ip_address']),
        htmlspecialchars($row['browser']),
        htmlspecialchars($row['device']),
        htmlspecialchars($row['page']),
        htmlspecialchars($row['log_date']),
        '<span class="badge bg-' . ($row['status'] === 'success' ? 'success' : 'danger') . '">' .
        ucfirst($row['status']) . '</span>'
    ];
}

echo json_encode([
    "data" => $data
]);
