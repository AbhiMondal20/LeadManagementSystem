<?php
include('../../../db_conn.php');

$code = $_GET['code'] ?? '';
if (!$code) {
    die("Invalid callback: missing code");
}

// Meta App Credentials
$client_id = "672426042255450";
$client_secret = "9bef696cc16b0579cc38e1938888bbaf";
$redirect_uri = "https://rhythm.abhitechbot.in/opd/admin/load/wa_callback.php";

$token_url = "https://graph.facebook.com/v20.0/oauth/access_token?"
           . "client_id=$client_id"
           . "&redirect_uri=" . urlencode($redirect_uri)
           . "&client_secret=$client_secret"
           . "&code=$code";

$token_response = json_decode(file_get_contents($token_url), true);

if (!$token_response || !isset($token_response['access_token'])) {
    die("Failed to fetch access token");
}

$access_token = $token_response['access_token'];

$me_url = "https://graph.facebook.com/v20.0/me?fields=id,name&access_token=$access_token";
$me_res = json_decode(file_get_contents($me_url), true);
$waba_id = $me_res['id'] ?? '';

if (!$waba_id) die("WABA ID not found");


// 4. Get Phone Numbers linked to WABA
$phone_url = "https://graph.facebook.com/v20.0/$waba_id/phone_numbers?fields=id,display_phone_number&access_token=$access_token";
$phone_res = json_decode(file_get_contents($phone_url), true);

if (!isset($phone_res['data'][0])) {
    die("No phone number found in WABA");
}

$phone_id     = $phone_res['data'][0]['id'];
$phone_number = $phone_res['data'][0]['display_phone_number'];

$created_at = date("Y-m-d H:i:s");

// 5. Insert into database
$stmt = $conn->prepare("
    INSERT INTO wb_whatsapp_accounts
    (waba_id, phone_id, phone_number, access_token, created_at)
    VALUES (?, ?, ?, ?, ?)
");

$stmt->bind_param("sssss",
    $waba_id,
    $phone_id,
    $phone_number,
    $access_token,
    $created_at
);

if ($stmt->execute()) {
    echo "<script>
        alert('WhatsApp API Setup Successful!');
        window.location.href='wa_embedded_signup';
    </script>";
} else {
    echo "Database Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
