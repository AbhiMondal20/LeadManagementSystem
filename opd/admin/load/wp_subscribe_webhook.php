<?php
header("Content-Type: application/json");
include('../../../db_conn.php');

$app_id_query = mysqli_query($conn, "SELECT access_token FROM whatsappapi ORDER BY id DESC LIMIT 1");
$row = mysqli_fetch_assoc($app_id_query);

$app_id_query2 = mysqli_query($conn, "SELECT verify_token, callback_url FROM whatsapp_webhook ORDER BY id DESC LIMIT 1");
$row2 = mysqli_fetch_assoc($app_id_query2);
$access_token = $row['access_token'];
$verify_token = $row2['verify_token'];
$callback_url = $row2['callback_url'];
$app_id = "672426042255450";

$url = "https://graph.facebook.com/v17.0/$app_id/subscriptions";

$payload = [
    "object"        => "whatsapp_business_account",
    "callback_url"  => $callback_url,
    "verify_token"  => $verify_token,
    "fields"        => "messages"
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $access_token"
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo json_encode(["success" => false, "error" => $error]);
    exit;
}

$data = json_decode($response, true);

if (isset($data['success']) && $data['success'] === true) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "error" => json_encode($data)]);
}
?>
