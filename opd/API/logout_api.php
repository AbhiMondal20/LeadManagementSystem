<?php

header("Content-Type: application/json");
require_once '../../db_conn.php';

$headers = getallheaders();

if(!isset($headers['Authorization'])){
    echo json_encode(["status"=>false,"message"=>"Token missing"]);
    exit;
}

$token = str_replace("Bearer ","",$headers['Authorization']);

$stmt = $conn->prepare("DELETE FROM user_tokens WHERE token=?");
$stmt->bind_param("s",$token);
$stmt->execute();

echo json_encode([
    "status"=>true,
    "message"=>"Logout successful"
]);
