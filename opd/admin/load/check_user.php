<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}


include_once('../../../db_conn.php');
    header('Content-Type: application/json');

    if (isset($_GET['username'])) {
        $username = trim($_GET['username']);
        
        $stmt = $conn->prepare("SELECT userid FROM dba WHERE dUSERNAME = ?");
        $stmt->bind_param("s", $username);
        $exclude = isset($_GET['exclude']) ? intval($_GET['exclude']) : 0;
        
        if ($exclude > 0) {
            $stmt = $conn->prepare("SELECT userid FROM dba WHERE dUSERNAME = ? AND userid != ?");
            $stmt->bind_param("si", $username, $exclude);
        } else {
            $stmt = $conn->prepare("SELECT userid FROM dba WHERE dUSERNAME = ?");
            $stmt->bind_param("s", $username);
        }
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            echo json_encode(["exists" => true]);
        } else {
            echo json_encode(["exists" => false]);
        }
        $stmt->close();
    } else {
        echo json_encode(["exists" => false, "error" => "No username provided"]);
    }


?>