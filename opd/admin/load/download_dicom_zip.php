<?php
session_start();

if (empty($_SESSION['login'])) {
    http_response_code(403);
    exit('Unauthorized');
}

// INPUT
$study_iuid = trim($_GET['study'] ?? '');
$token      = trim($_GET['token'] ?? '');
$pname      = trim($_GET['pname'] ?? 'Patient');

// SAFE FILE NAME
$pname = preg_replace('/[^a-zA-Z0-9_-]/', '_', $pname);
$filename = $pname . "_DICOM.zip";

// CLEAR BUFFER
while (ob_get_level()) {
    ob_end_clean();
}

$url = "https://image.imapdr.com/studies/$study_iuid/archive?token=" . urlencode($token);

// FORCE DOWNLOAD NAME ONLY
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// CURL
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_RETURNTRANSFER => false,
    CURLOPT_HEADER         => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_FILE           => fopen("php://output", "wb"),
    CURLOPT_BUFFERSIZE     => 8192,
]);

curl_exec($ch);

if (curl_errno($ch)) {
    http_response_code(500);
    echo "Download failed: " . curl_error($ch);
}

curl_close($ch);
exit;
