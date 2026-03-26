<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once '../../db_conn.php';

// Get JSON
$data = json_decode(file_get_contents("php://input"), true);

$username = trim($data['username'] ?? '');
$password = trim($data['password'] ?? '');
$device   = trim($data['device'] ?? 'mobile');

// Validation
if (!$username || !$password) {
    echo json_encode(["status"=>false,"message"=>"Username & Password required"]);
    exit;
}

// Get user
$stmt = $conn->prepare("
    SELECT userid,dUSERNAME,dPASSWORD,UNAME,regmod,phone,email,status,clinicId
    FROM dba
    WHERE dUSERNAME=?
    LIMIT 1
");

$stmt->bind_param("s",$username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if(!$user){
    echo json_encode(["status"=>false,"message"=>"User not found"]);
    exit;
}

// Password verify
if(!password_verify($password,$user['dPASSWORD'])){
    echo json_encode(["status"=>false,"message"=>"Wrong password"]);
    exit;
}

// Status check
if($user['status'] != 1){
    echo json_encode(["status"=>false,"message"=>"Account disabled"]);
    exit;
}

// Load access
$accStmt = $conn->prepare("
SELECT page_name FROM user_access
WHERE user_id=?
AND (can_view=1 OR can_add=1 OR can_edit=1 OR can_delete=1)
");

$accStmt->bind_param("i",$user['userid']);
$accStmt->execute();

$accessRes = $accStmt->get_result();
$access = [];

while($row = $accessRes->fetch_assoc()){
    $access[] = strtolower($row['page_name']);
}

// Generate token
$token = bin2hex(random_bytes(32));

// Save token
$tokenStmt = $conn->prepare("
INSERT INTO user_tokens (user_id,token,device)
VALUES (?,?,?)
");

$tokenStmt->bind_param("iss",$user['userid'],$token,$device);
$tokenStmt->execute();

// Success response
echo json_encode([
    "status"=>true,
    "message"=>"Login successful",
    "token"=>$token,
    "user"=>[
        "userid"=>$user['userid'],
        "username"=>$user['dUSERNAME'],
        "name"=>$user['UNAME'],
        "role"=>$user['regmod'],
        "clinicId"=>$user['clinicId'],
        "phone"=>$user['phone'],
        "email"=>$user['email'],
        "access"=>$access
    ]
]);
