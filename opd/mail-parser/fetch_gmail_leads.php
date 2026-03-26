<?php
date_default_timezone_set('Asia/Kolkata');
include('../../db_conn.php');

$clinicId = "2";
// ======================================
// SAFETY / TIMEOUT SETTINGS
// ======================================
ini_set('default_socket_timeout', 10);
ini_set('max_execution_time', 60);

// ======================================
// IMAP LOGIN
// ======================================
$hostname = '{imap.gmail.com:993/imap/ssl/novalidate-cert}INBOX';

    $stmt = $cmrleads->prepare("SELECT `id`, `username`, `password`, `sender_mail`, `status`, `clinic_id` FROM crm_mail_parser_setup WHERE clinic_id=?");
    $stmt->bind_param("i", $clinicId);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $mailusername = $data['username'];
    $mailpassword = $data['password'];
    $sender_mail = $data['sender_mail'];
    
        
    $username = $mailusername;
    $password = $mailpassword;



$inbox = @imap_open($hostname, $username, $password);

if (!$inbox) {
    die("IMAP Error: " . imap_last_error());
}

echo "Connected!<br>";

// ======================================
// CONFIG
// ======================================
$senderFilter = $sender_mail;
$maxProcess = 10;        // Maximum emails per run
$i = 0;                  // Counter

// ======================================
// SEARCH EMAILS BY SENDER
// ======================================
$uids = @imap_search($inbox, 'FROM "' . $senderFilter . '"', SE_UID);

if (!$uids || !is_array($uids) || count($uids) === 0) {
    echo "No emails found from $senderFilter.";
    imap_close($inbox);
    exit;
}

rsort($uids); // Sort by newest first

// ======================================
// PROCESS EMAILS
// ======================================
foreach ($uids as $uid) {
    if ($i >= $maxProcess) break;
    $msgno = imap_msgno($inbox, $uid);
    if ($msgno <= 0) continue;

    $overview = imap_fetch_overview($inbox, $msgno, 0);
    if (!isset($overview[0])) continue;
    
    $fromRaw = $overview[0]->from ?? '';
    $subject = $overview[0]->subject ?? '';
    $msg_id = $overview[0]->message_id ?? uniqid("no-id-");
    $date = $overview[0]->date ?? date("Y-m-d H:i:s");

    // Extract clean email
    if (preg_match('/<([^>]+)>/', $fromRaw, $match)) {
        $fromEmail = $match[1];
    } else {
        $fromEmail = trim($fromRaw);
    }

    // extra safety check
    if (stripos($fromEmail, $senderFilter) === false) {
        continue;
    }

    // ======================================
    // PREVENT DUPLICATE
    // ======================================
    $msg_id_esc = $cmrleads->real_escape_string($msg_id);
    $check = $cmrleads->query("SELECT id FROM crm_mail_parser_leads WHERE message_id='$msg_id_esc'");

    if ($check && $check->num_rows > 0) {
        $i++;
        continue;
    }

    // ======================================
    // FETCH BODY (smart)
    // ======================================
    $body = imap_fetchbody($inbox, $msgno, 2); // HTML part

    if (empty(trim($body))) {
        $body = imap_fetchbody($inbox, $msgno, 1); // Plain text
    }

    if (empty(trim($body))) {
        $body = imap_fetchbody($inbox, $msgno, ""); // Raw
    }
    // decode based on structure
    $structure = imap_fetchstructure($inbox, $msgno);

    if ($structure) {
        if (isset($structure->encoding)) {
            if ($structure->encoding == 3) {         // BASE64
                $body = base64_decode($body);
            } elseif ($structure->encoding == 4) {   // quoted-printable
                $body = quoted_printable_decode($body);
            }
        }

        // multipart emails
        if (isset($structure->parts) && is_array($structure->parts)) {
            foreach ($structure->parts as $index => $part) {
                if ($part->encoding == 3) {
                    $partBody = imap_fetchbody($inbox, $msgno, ($index+1));
                    $body = base64_decode($partBody);
                    break;
                } elseif ($part->encoding == 4) {
                    $partBody = imap_fetchbody($inbox, $msgno, ($index+1));
                    $body = quoted_printable_decode($partBody);
                    break;
                }
            }
        }
    }
    // ======================================
    // INSERT INTO DATABASE
    // ======================================
    $stmt = $cmrleads->prepare("
        INSERT INTO `crm_mail_parser_leads`
        (`source_id`, `clinic_id`, `message_id`, `email`, `full_name`, `message`, `received_at`)
        VALUES (6, ?, ?, ?, ?, ?, ?)
    ");
    if ($stmt) {
        $stmt->bind_param("ssssss", $clinicId, $msg_id, $fromEmail, $subject, $body, $date);
        if ($stmt->execute()) {
            echo "Saved #".($i+1)." => " . htmlspecialchars($subject) . " (from: $fromEmail)<br>";
        } else {
            echo "Execute Error (#$i): " . $stmt->error . "<br>";
        }
        $stmt->close();
    } else {
        echo "DB Prepare failed: " . $cmrleads->error . "<br>";
    }
    
    $i++;
}

// ======================================
// CLOSE CONNECTIONS
// ======================================
imap_close($inbox);
$cmrleads->close();

echo "<br>Done. Processed: $i emails.";
?>
