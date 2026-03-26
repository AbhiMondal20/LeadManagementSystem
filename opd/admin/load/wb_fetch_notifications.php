<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

include('../../../db_conn.php');

$role     = $_SESSION['role'] ?? '';
$clinicId = intval($_SESSION['clinicId'] ?? 0);
$date     = date('Y-m-d');
$response = ["count" => 0, "html" => ""];

$notif_query = "SELECT id, user_id, sender, message, filename, message_type, clinic_id, notification_status, created_at 
    FROM whatsapp_chat_logs
    WHERE sender != 'bot' AND clinic_id = $clinicId
    ORDER BY id DESC
    LIMIT 10";
    
$notif_result = mysqli_query($conn, $notif_query);
if ($notif_result && mysqli_num_rows($notif_result) > 0) {
    $html = "";
    $unread_count = 0;
    while ($row = mysqli_fetch_assoc($notif_result)) {
        // Count unread
        if ($row['notification_status'] == 0) {
            $unread_count++;
        }
        // ICON CHECK
        $msg_icon = "fa-comment-dots text-info";
        if ($row['message_type'] == 'image') $msg_icon = "fa-image text-warning";
        if ($row['message_type'] == 'document') $msg_icon = "fa-file text-success";
        if ($row['message_type'] == 'audio') $msg_icon = "fa-microphone text-danger";
        $isUnread = ($row['notification_status'] == 0);

        // HTML BLOCK
        $html .= '
        <li class="' . ($isUnread ? 'bg-light' : '') . '">
            <a href="wb_chat?user_id=' . $row['user_id'] . '&notif_id=' . $row['id'] . '" 
               class="d-block p-2 border-bottom" onclick="markAsRead(' . $row['id'] . ')">
                <div class="d-flex align-items-center">
                    <i class="fa ' . $msg_icon . ' fa-lg me-2"></i>
                    <div>
                        <strong>' . htmlspecialchars($row['user_id']) . '</strong><br>
                        <small>' . htmlspecialchars(substr($row['message'], 0, 40)) . '...</small>
                        <div><small class="text-muted">'
                          . date("d M, h:i A", strtotime($row['created_at'])) .
                        '</small></div>
                    </div>

                </div>
            </a>
        </li>';
    }

    $response['count'] = $unread_count;
    $response['html'] = $html;

} else {

    $response['html'] = '
        <li><div class="text-center text-muted py-3">No new messages</div></li>
    ';
}

header('Content-Type: application/json');
echo json_encode($response);
?>
