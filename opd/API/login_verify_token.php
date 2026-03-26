<?php

require_once '../../db_conn.php';

$headers = getallheaders();

if(!isset($headers['Authorization'])){
    echo json_encode(["status"=>false,"message"=>"Token missing"]);
    exit;
}

$token = str_replace("Bearer ","",$headers['Authorization']);

$stmt = $conn->prepare("
SELECT user_id FROM user_tokens WHERE token=? LIMIT 1
");

$stmt->bind_param("s",$token);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows == 0){
    echo json_encode(["status"=>false,"message"=>"Invalid token"]);
    exit;
}

$user = $res->fetch_assoc();
$currentUserId = $user['user_id'];
