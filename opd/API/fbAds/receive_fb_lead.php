<?php
session_start();
header('Content-Type: application/json');

// ---- CONFIG ----
$secret_key = 'FbSecret123!@#'; 
include('../../../db_conn.php');

// ---- INPUT ----
$input = json_decode(file_get_contents('php://input'), true);
if(!$input){
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Invalid JSON']);
    exit;
}

// ---- AUTH ----
if(!isset($input['fb_key']) || $input['fb_key'] !== $secret_key){
    http_response_code(403);
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

// ---- EXTRACT LEAD DATA ----
$name = $email = $phone = '';
if(isset($input['lead_data']) && is_array($input['lead_data'])){
    foreach($input['lead_data'] as $col){
        switch(strtolower($col['field_name'])){
            case 'first_name': $name = trim($col['value']) . ' ' . ($name ?? ''); break;
            case 'last_name':  $name = trim(($name ?? '') . ' ' . $col['value']); break;
            case 'email':      $email = trim($col['value']); break;
            case 'phone_number': $phone = trim($col['value']); break;
        }
    }
}

// Optional: clinic ID or source info
$clinicId = intval($input['clinicId'] ?? 2); 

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

// Facebook Ads source ID = 5
$source_id = 5;
$message = "Clinic ID: $clinicId (FB Lead)";
$status = 3; // new lead

$stmt->bind_param("issssi", $source_id, $name, $email, $phone, $message, $status);

// ---- EXECUTE INSERT ----
if($stmt->execute()){
    echo json_encode(['status'=>'success','message'=>'FB Lead saved successfully']);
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
