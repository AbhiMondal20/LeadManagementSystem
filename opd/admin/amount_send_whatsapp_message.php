<?php
include('../../db_conn.php');
date_default_timezone_set('Asia/Kolkata');
$date = date('Y-m-d');

try {
    // ----------------------
    // 1️⃣ Fetch Data
    // ----------------------
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM registration WHERE rdate = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $newOPD = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();

    $stmt = $conn->prepare("SELECT SUM(CAST(paidAmount AS DECIMAL(18,2))) AS total FROM billingdetails WHERE DATE(billdate) = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $collection = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();

    $stmt = $conn->prepare("SELECT SUM(CAST(paidAmount AS DECIMAL(18,2))) AS total FROM returnbillingdetails WHERE DATE(billdate) = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $returnAmount = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    $stmt->close();

    $todayCollection = $collection - $returnAmount;
    
    $stmt = $conn->prepare("SELECT SUM(CAST(balance AS DECIMAL(18,2))) AS balance FROM billingdetails WHERE DATE(billdate) = ?");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $dueAmount = $stmt->get_result()->fetch_assoc()['balance'] ?? 0;
    $stmt->close();
    

    // ----------------------
    // 2️⃣ Prepare WhatsApp Message
    // ----------------------
    $message = "📅 *Daily Summary Report - " . date('d M Y') . "*\n\n"
             . "👥 *Today's Patients:* $newOPD\n"
             . "💰 *Total Collection:* ₹" . number_format($collection,2) . "\n"
             . "↩️ *Today's Return Amount:* ₹" . number_format($returnAmount,2) . "\n"
             . "🧾 *Due Amount:* ₹" . number_format($dueAmount,2) . "\n"
             . "Today Collection: ₹" . number_format($todayCollection,2) . "\n\n"
             . "— _SRI Scan Automated Report_";

    // ----------------------
    // 3️⃣ Fetch WhatsApp API credentials
    // ----------------------
    $sql = "SELECT `access_token`, `phone_number_id` FROM `whatsappapi` ORDER BY id DESC LIMIT 1";
    $res = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($res);
    $access_token = $row['access_token'] ?? '';
    $phone_number_id = $row['phone_number_id'] ?? '';

    // ----------------------
    // 4️⃣ Send WhatsApp Message to multiple recipients
    // ----------------------
    $recipients = ["918101202074", "917717763876"];
    
    foreach ($recipients as $to) {
        $response = sendWhatsAppText($phone_number_id, $access_token, $to, $message);

        // Log each recipient's response
        $logMsg = "[".date('Y-m-d H:i:s')."] Summary sent to $to | Patients: $newOPD | Collection: ₹$collection | Return: ₹$returnAmount | Today Collection: ₹$todayCollection | Response: $response\n";
        file_put_contents(__DIR__ . "/cron_log.txt", $logMsg, FILE_APPEND);
    }

    echo json_encode(['status'=>'success']);

} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}

// ----------------------
// WhatsApp API function
// ----------------------
function sendWhatsAppText($phone_number_id, $access_token, $recipient, $message) {
    $url = "https://graph.facebook.com/v20.0/$phone_number_id/messages";
    $data = json_encode([
        "messaging_product" => "whatsapp",
        "to" => $recipient,
        "type" => "text",
        "text" => ["body" => $message]
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $access_token",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}
?>
