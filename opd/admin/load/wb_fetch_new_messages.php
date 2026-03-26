<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    echo "<script>location.href='../../../index';</script>";
    exit;
}

// fetch_new_messages.php
include('../../../db_conn.php');

$user = isset($_GET['user_id']) ? mysqli_real_escape_string($conn, $_GET['user_id']) : '';
$last_id = isset($_GET['last_id']) ? intval($_GET['last_id']) : 0;

$response = ['success'=>false, 'html'=>'', 'status_updates'=>[]];
if (!$user) { echo json_encode($response); exit; }

// New messages after last_id
$sql = "SELECT * FROM whatsapp_chat_logs WHERE user_id='$user' AND id > $last_id ORDER BY id ASC";
$res = mysqli_query($conn, $sql);
$html = '';
while ($chat = mysqli_fetch_assoc($res)) {
    $alignClass = ($chat['sender'] === 'user') ? 'align-self-start message user' : 'align-self-end message system';
    $message_text = htmlspecialchars($chat['message']);
    $message_text = nl2br($message_text);
    switch ($chat['message_type']) {
        case 'text': $msg = $message_text; break;
        case 'image': $msg = "<div class='chat-media'><a href='".htmlspecialchars($chat['filename'])."' target='_blank'><img src='".htmlspecialchars($chat['filename'])."' alt='image'></a></div>"; break;
        case 'document': $msg = "<div class='chat-media'><a href='".htmlspecialchars($chat['filename'])."' target='_blank' class='btn btn-outline-secondary btn-sm'>📄 ".basename($chat['filename'])."</a></div>"; break;
        case 'audio': $msg = "<div class='chat-media'><audio controls><source src='".htmlspecialchars($chat['filename'])."'></audio></div>"; break;
        default: $msg = "<i class='text-muted'>Unsupported</i>"; break;
    }

    $statusIcon = '';
    if ($chat['sender'] !== 'user') {
        if ($chat['is_seen']) $statusIcon = "<i class='fa-solid fa-check-double text-primary' title='Seen'></i>";
        elseif ($chat['is_delivered']) $statusIcon = "<i class='fa-solid fa-check-double text-muted' title='Delivered'></i>";
        else $statusIcon = "<i class='fa-solid fa-check text-muted' title='Sent'></i>";
    }

    $html .= "<div class='$alignClass shadow-sm' data-msg-id='{$chat['id']}'>$msg<div class='time'>".date('h:i A', strtotime($chat['created_at']))." $statusIcon</div></div>";
}

// Status updates: fetch messages for this user that have changed status (is_delivered or is_seen) and return icons for IDs client already has
// Here we return all statuses for messages with id <= last known ID (client will attempt to update)
$sql2 = "SELECT id, is_delivered, is_seen FROM whatsapp_chat_logs WHERE user_id='$user' AND id <= GREATEST((SELECT COALESCE(MAX(id),0) FROM whatsapp_chat_logs WHERE user_id='$user'), $last_id) ORDER BY id DESC LIMIT 50";
$res2 = mysqli_query($conn, $sql2);
$status_updates = [];
while ($r = mysqli_fetch_assoc($res2)) {
    $icon = '';
    if ($r['is_seen']) $icon = "<i class='fa-solid fa-check-double text-primary' title='Seen'></i>";
    elseif ($r['is_delivered']) $icon = "<i class='fa-solid fa-check-double text-muted' title='Delivered'></i>";
    else $icon = "<i class='fa-solid fa-check text-muted' title='Sent'></i>";
    $status_updates[] = ['id'=>$r['id'], 'icon_html'=>$icon];
}

$response['success'] = true;
$response['html'] = $html;
$response['status_updates'] = $status_updates;
echo json_encode($response);
