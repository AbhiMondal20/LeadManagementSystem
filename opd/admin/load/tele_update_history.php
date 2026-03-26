<?php
session_start();
header('Content-Type: application/json');
include('../../../db_conn.php');

$id = intval($_POST['id'] ?? 0);
$history = trim($_POST['history'] ?? '');
$userId = intval($_SESSION['user_id'] ?? 0);

if ($id <= 0 || !$history) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

$uploadDir = __DIR__ . '/../upload/';  // Correct path
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

$newFiles = [];

/* FILE UPLOAD */
if (!empty($_FILES['attachments']['name'][0])) {
    foreach ($_FILES['attachments']['name'] as $i => $name) {
        if ($_FILES['attachments']['error'][$i] !== UPLOAD_ERR_OK) continue;

        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','pdf'];

        if (!in_array($ext, $allowed)) continue;

        $fileName = 'history_' . $id . '_' . time() . '_' . rand(100,999) . '.' . $ext;

        if (move_uploaded_file($_FILES['attachments']['tmp_name'][$i], $uploadDir . $fileName)) {
            $newFiles[] = $fileName;
        }
    }
}

/* MERGE OLD FILES */
$oldFiles = [];
$stmt = $telerad->prepare("SELECT u_history FROM patient_reg WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!empty($row['u_history'])) {
    $decoded = json_decode($row['u_history'], true);
    if (is_array($decoded)) $oldFiles = $decoded;
}

$finalFiles = array_merge($oldFiles, $newFiles);
$fileJson = json_encode($finalFiles);

/* UPDATE */
$stmt = $telerad->prepare("
    UPDATE patient_reg
    SET history=?, u_history=?, modified_by=?, modified_date=NOW()
    WHERE id=?
");
$stmt->bind_param("ssii", $history, $fileJson, $userId, $id);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true]);
