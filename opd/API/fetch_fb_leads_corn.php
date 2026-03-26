<?php
include '../../db_conn.php';
$now = date("Y-m-d H:i:s");

$stmt = $cmrleads->prepare("
    SELECT clinic_id, source_name, platform, page_label, page_id, api_key, endpoint_url, status
    FROM crm_source_master
    WHERE status = 1
");

$stmt->execute();
$result = $stmt->get_result();

$sources = [];
while ($row = $result->fetch_assoc()) {
    $sources[$row['page_id']] = $page_id; 
    $sources[$row['api_key']] = $api_key;
    $platform[$row['platform']] = $platform;
}

$stmt = $cmrleads->prepare("SELECT `id`, `lead_name`, `facebook_page_id`, `facebook_form_id`, `campaign`, `medium`, `source_name`, `salesperson`, `status` FROM `crm_facebook_forms`");
$stmt->execute();
$result = $stmt-get_resutl();
$source = [];
while($row = $result->fetch_assoc()){
    $source[$row['facebook_page_id']] = $facebook_page_id;
    $source[$row['facebook_form_id']] = $facebook_form_id;
}

$form_id = $facebook_form_id;
$token   = $api_key;

$last = $cmrleads->query("SELECT last_fetched FROM fb_lead_sync LIMIT 1")->fetch_assoc()['last_fetched'];

$url = "https://graph.facebook.com/v19.0/$form_id/leads?access_token=$token";
$data = json_decode(file_get_contents($url), true);

foreach ($data['data'] as $row) {

    if ($row['created_time'] <= $last) continue;

    $lead = [];
    foreach ($row['field_data'] as $f) {
        $lead[$f['name']] = $f['values'][0] ?? '';
    }

    $check = $cmrleads->prepare("SELECT id FROM crm_leads WHERE source_id=?");
    $check->bind_param("s", $row['id']);
    $check->execute();
    if ($check->get_result()->num_rows > 0) continue;

    $stmt = $cmrleads->prepare("
        INSERT INTO crm_leads
        (source_id, full_name, email, phone, branch, received_at, imported_at, status)
        VALUES (?, ?, ?, ?, ?, ?, NOW(), 'new')
    ");

    $stmt->bind_param(
        "ssssss",
        $row['id'],
        $lead['full_name'],
        $lead['email'],
        $lead['phone_number'],
        $lead['Area'],
        $row['created_time']
    );
    $stmt->execute();
}




