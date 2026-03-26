<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}


include_once('../../../db_conn.php');


$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false]);
    exit;
}

$response = [
    'success' => true,
    'name' => '',
    'form' => '',
    'strength' => ''
];

/********************************
 * 1️⃣ Load from dosage_master (latest)
 ********************************/
$stmt = $conn->prepare("
    SELECT dosage_form, strength
    FROM dosage_master
    WHERE medicine_id = ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $response['form'] = $row['dosage_form'] ?? '';
    $response['strength'] = $row['strength'] ?? '';
}
$stmt->close();

/********************************
 * 2️⃣ Load fallback from ph_med_master (subgroup = dosage_form)
 ********************************/
$stmt = $conn->prepare("
    SELECT item_name, subgroup
    FROM ph_med_master
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $response['name'] = $row['item_name'];

    // If dosage_master didn't provide dosage_form
    if (empty($response['form']) && !empty($row['subgroup'])) {
        $response['form'] = $row['subgroup'];
    }
}

echo json_encode($response);
exit;
?>
