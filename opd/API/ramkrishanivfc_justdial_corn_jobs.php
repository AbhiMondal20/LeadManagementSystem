<?php
/**
 * CRON: Justdial Lead Fetch
 * Run every 5 / 10 / 30 minutes
 */

require_once __DIR__ . '/../db_conn.php';

date_default_timezone_set('Asia/Kolkata');

$q = $cmrleads->query("
    SELECT *
    FROM crm_justdial_integration
    WHERE status = 1
      AND fetch_type = 'auto'
");

while ($cfg = $q->fetch_assoc()) {

    $clinicId   = (int)$cfg['clinic_id'];
    $clientId   = $cfg['jd_client_id'];
    $apiKey     = $cfg['jd_api_key'];
    $categoryId = $cfg['jd_category_id'];

    if (!$clientId || !$apiKey) {
        continue;
    }

    $url = "https://api.justdial.com/leads?"
         . "client_id={$clientId}"
         . "&api_key={$apiKey}"
         . "&category={$categoryId}";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    if (!$response) continue;

    $result = json_decode($response, true);
    if (!isset($result['leads'])) continue;

    foreach ($result['leads'] as $lead) {

        $name   = trim($lead['name'] ?? '');
        $mobile = trim($lead['mobile'] ?? '');
        $email  = trim($lead['email'] ?? '');
        $jdId   = trim($lead['lead_id'] ?? '');

        if (!$mobile) continue;

        $dup = $cmrleads->prepare("
            SELECT id FROM crm_leads
            WHERE clinic_id=? AND mobile=?
            LIMIT 1
        ");
        $dup->bind_param("is", $clinicId, $mobile);
        $dup->execute();
        $dup->store_result();

        if ($dup->num_rows > 0) {
            continue;
        }

        $ins = $cmrleads->prepare("
            INSERT INTO crm_leads
            (
                clinic_id,
                lead_name,
                mobile,
                email,
                source,
                source_ref_id,
                priority,
                assigned_to,
                created_at
            )
            VALUES (?,?,?,?,?,?,?,?,NOW())
        ");

        $source = 'Justdial';

        $ins->bind_param(
            "isssssis",
            $clinicId,
            $name,
            $mobile,
            $email,
            $source,
            $jdId,
            $cfg['priority'],
            $cfg['assign_to']
        );

        $ins->execute();
        $ins->close();

        if ($cfg['notify_sms']) {
            // sendSMS($mobile);
        }

        if ($cfg['notify_whatsapp']) {
            // sendWhatsApp($mobile);
        }

        if ($cfg['notify_email']) {
            // sendEmail($email);
        }
    }
}

echo "Justdial Cron Completed @ ".date('Y-m-d H:i:s');
