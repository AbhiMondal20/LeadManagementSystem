<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}


include_once('../../../db_conn.php');

$q = $_GET['q'] ?? "";

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

$q = "%$q%";

$stmt = $conn->prepare("
    SELECT id, item_name 
    FROM ph_med_master 
    WHERE item_name LIKE ?
    ORDER BY item_name ASC 
    LIMIT 20
");
$stmt->bind_param("s", $q);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
