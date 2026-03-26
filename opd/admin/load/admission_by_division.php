<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header("Location: ../../../index");
    exit;
}
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");


include('../../../db_conn.php');

// Ensure the connection is established
if (!$conn) {
    die(json_encode(['error' => 'Failed to connect to the database.']));
}

$role = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date = date('Y-m-d');

// Query to get data
$query = "SELECT servname, COUNT(*) AS total_admissions
FROM billing
WHERE DATE(billdate) = CURDATE() AND clinic_id = $clinicId
GROUP BY servname
ORDER BY total_admissions DESC";

$result = $conn->query($query);

if (!$result) {
    die(json_encode(['error' => 'Query execution failed: ' . $conn->error]));
}

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

header('Content-Type: application/json');
echo json_encode($data);
?>
