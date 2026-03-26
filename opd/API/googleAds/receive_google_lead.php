<?php
session_start();
header('Content-Type: application/json');

// ---- CONFIG ----
$secret_key = 'aB3x9Kp7!ZqL251as:?>Ls2';
include('../../../db_conn.php'); // Make sure this sets $cmrleads as MySQLi connection

// ---- INPUT ----
$input = json_decode(file_get_contents('php://input'), true);
if(!$input){
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Invalid JSON']);
    exit;
}

// ---- AUTH ----
if(!isset($input['google_key']) || $input['google_key'] !== $secret_key){
    http_response_code(403);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

// ---- EXTRACT LEAD DATA ----
$name = $email = $phone = '';
if(isset($input['user_column_data']) && is_array($input['user_column_data'])){
    foreach($input['user_column_data'] as $col){
        switch($col['column_id']){
            case 'FULL_NAME': $name = trim($col['string_value']); break;
            case 'EMAIL': $email = trim($col['string_value']); break;
            case 'PHONE_NUMBER': $phone = trim($col['string_value']); break;
        }
    }
}

$clinicId = intval($input['clinicId'] ?? 2); // optional

if(!$name || !$email || !$phone){
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Missing required fields', 'data'=>$input]);
    exit;
}

// ---- PREPARE INSERT ----
$stmt = $cmrleads->prepare("
    INSERT INTO `crm_leads` 
    (`source_id`, `full_name`, `email`, `phone`, `message`, `status`) 
    VALUES (?, ?, ?, ?, ?, ?)
");

if(!$stmt){
    http_response_code(500);
    echo json_encode([
        'status'=>'error',
        'message'=>'Prepare failed: '.$cmrleads->error
    ]);
    exit;
}

$source_id = 4; // Google Ads
$message = "Clinic ID: $clinicId";
$status = 3; // new lead

$stmt->bind_param("issssi", $source_id, $name, $email, $phone, $message, $status);

// ---- EXECUTE INSERT ----
if($stmt->execute()){
    echo json_encode(['status'=>'success','message'=>'Lead saved successfully']);
}else{
    http_response_code(500);
    echo json_encode([
        'status'=>'error',
        'message'=>'Execute failed: '.$stmt->error
    ]);
}

// ---- CLOSE STATEMENT ----
$stmt->close();
$cmrleads->close();
?>
