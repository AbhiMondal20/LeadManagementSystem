<?php
include('../../../db_conn.php');

date_default_timezone_set("Asia/Kolkata");


$role     = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date     = date('Y-m-d');

// ---- Input Validation ----
$user_id = trim($_POST['user_id'] ?? '');
$message = trim($_POST['message'] ?? '');
$message_type = trim($_POST['message_type'] ?? 'text');


if ($user_id === '') {
    exit("User ID missing");
}
if ($message_type == 'text' && $message === '') {
    exit("Message empty");
}

// ---- Fetch WhatsApp API credentials ----
$q = mysqli_query($conn, "SELECT access_token, phone_number_id FROM whatsappapi ORDER BY id DESC LIMIT 1");
if (!$q || mysqli_num_rows($q) == 0) {
    exit("WhatsApp API credentials not found!");
}

$row = mysqli_fetch_assoc($q);
$access_token    = $row['access_token'];
$phone_number_id = $row['phone_number_id'];

// ---- WhatsApp API URL ----
$url = "https://graph.facebook.com/v19.0/$phone_number_id/messages";

// ---- Build Body ----
$body = [
    "messaging_product" => "whatsapp",
    "to" => $user_id
];

if ($message_type === "text") {
    $body["type"] = "text";
    $body["text"] = ["body" => $message];
}

// ---- cURL CALL ----
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $access_token",
    "Content-Type: application/json"
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// ---- Save message in DB ----
$ins = mysqli_prepare(
    $conn,
    "INSERT INTO  `whatsapp_chat_logs`(`user_id`, `sender`, `message`, `message_type`, `clinic_id`, `created_at`)
     VALUES (?, 'user', ?, 'text', ?, ?)"
);

mysqli_stmt_bind_param($ins, "ssis", $user_id, $message, $clinicId, $date);
mysqli_stmt_execute($ins);

// ---- Return Final Output ----
echo "Sent (HTTP $httpcode): $response";
exit;
