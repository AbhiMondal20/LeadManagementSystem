<?php
    session_start();
    if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
        echo "<script>location.href='../../../index';</script>";
        exit;
    }
    
    include('../../../db_conn.php');
    
    if (isset($_GET['notif_id'])) {
        $notif_id = intval($_GET['notif_id']);
        mysqli_query($conn, "UPDATE whatsapp_chat_logs SET notification_status = 1 WHERE id = $notif_id");
    }
    
    
    if (!isset($_GET['user_id'])) {
        echo "missing user_id";
        exit;
    }
    
    $user = mysqli_real_escape_string($conn, $_GET['user_id']);
    
    // Mark messages from user as seen
    $sql = "UPDATE whatsapp_chat_logs 
            SET is_seen = 1, is_delivered = 1 
            WHERE user_id = '$user' AND sender = 'user' AND is_seen = 0";
    
    mysqli_query($conn, $sql);

?>
