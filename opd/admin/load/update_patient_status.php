<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

include("../../../db_conn.php");

$id = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid ID"]);
    exit;
}

$stmt = $telerad->prepare("
    UPDATE patient_reg 
    SET status = IF(status = 1, 0, 1) 
    WHERE id = ?
");

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Database error"]);
}
