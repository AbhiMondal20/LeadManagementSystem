<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include('../../../db_conn.php');
mysqli_query($conn, "UPDATE whatsapp_chat_logs SET notification_status = 1 WHERE sender != 'bot'");
?>
