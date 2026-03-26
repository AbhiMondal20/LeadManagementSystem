<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include('../../../db_conn.php');

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

$role = $_SESSION['role'];
$clinicId = $_SESSION['clinicId'];

if ($role === 'superadmin') {
    $stmt = $conn->prepare(
        "SELECT id, clinic_name FROM clinic_info ORDER BY clinic_name ASC"
    );
} else {
    $stmt = $conn->prepare(
        "SELECT id, clinic_name FROM clinic_info WHERE id = ? ORDER BY clinic_name ASC"
    );
    $stmt->bind_param("i", $clinicId);
}

$stmt->execute();
$result = $stmt->get_result();

$clinics = [];
while ($row = $result->fetch_assoc()) {
    $clinics[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $clinics
]);

$stmt->close();
$conn->close();
