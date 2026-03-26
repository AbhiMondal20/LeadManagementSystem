<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

include('../../db_conn.php');

date_default_timezone_set("Asia/Kolkata");
ini_set('display_errors', 1);
error_reporting(E_ALL);

$dateTime = date("Y-m-d H:i:s");

// Check connection
if ($telerad->connect_error) {
    echo json_encode([
        "status" => false,
        "message" => "Database Connection Failed"
    ]);
    exit();
}

// Optional filters (you can send from React Native)
$centre_id = isset($_GET['centre_id']) ? $_GET['centre_id'] : "";
$status    = isset($_GET['status']) ? $_GET['status'] : "";

// Base Query
$sql = "SELECT * FROM patient_reg";

// Apply filters if available
if (!empty($centre_id)) {
    $sql .= " AND centre_id = '".$telerad->real_escape_string($centre_id)."'";
}

if (!empty($status)) {
    $sql .= " AND status = '".$telerad->real_escape_string($status)."'";
}

$sql .= " ORDER BY id DESC";

$result = $telerad->query($sql);

$data = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode([
        "status" => true,
        "count" => count($data),
        "data" => $data
    ]);
} else {
    echo json_encode([
        "status" => false,
        "message" => "No Data Found"
    ]);
}

$telerad->close();
?>
