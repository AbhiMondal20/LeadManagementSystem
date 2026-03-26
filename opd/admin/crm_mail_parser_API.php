<?php
require_once __DIR__ . '/googleAuth/vendor/autoload.php';

/* ======================================
   CONFIGURATION – REPLACE THESE
====================================== */
$clientID     = '1083877264624-figck7pf9321irh8n4e7c90f3ftcg1i8.apps.googleusercontent.com';
$clientSecret = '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';
$redirectUri  = 'https://rhythm.abhitechbot.in/opd/admin/crm_mail_parser_API';
$userEmail    = 'abhisrdtech@gmail.com';
/* ======================================
   GOOGLE CLIENT
====================================== */

$client = new Google_Client();
$client->setClientId($clientID);
$client->setClientSecret($clientSecret);
$client->setRedirectUri($redirectUri);
$client->addScope(Google_Service_Gmail::MAIL_GOOGLE_COM);
$client->setAccessType('offline');

/* ======================================
   AUTH PROCESS
====================================== */

if (!isset($_GET['code'])) {
    // Login with Google
    $authUrl = $client->createAuthUrl();
    echo "<h2>Connect Gmail</h2>";
    echo "<a href='$authUrl'>Login with Google</a>";
    exit;

} else {

    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    $client->setAccessToken($token);
}

/* ======================================
   GMAIL SERVICE
====================================== */

$service = new Google_Service_Gmail($client);

/*
 Search Query:
 - from: justdial
 - subject: justdial
 - contains: justdial
*/

$query = 'justdial OR lead';

$emails = $service->users_messages->listUsersMessages('me', [
    'q' => $query,
    'maxResults' => 20
]);

echo "<h2>Justdial Gmail Leads</h2><hr>";

if (count($emails->getMessages()) == 0) {
    echo "No Justdial Leads Found.";
    exit;
}

/* ======================================
   FUNCTION TO GET BODY
====================================== */

function getBody($message)
{
    $payload = $message->getPayload();
    $body = "";

    if ($payload->getParts()) {
        $parts = $payload->getParts();

        foreach($parts as $part) {
            if ($part->mimeType == 'text/plain') {
                $body = $part->body->getData();
            }
        }
    } else {
        $body = $payload->getBody()->getData();
    }

    return base64_decode(str_replace(['-', '_'], ['+', '/'], $body));
}

/* ======================================
   FETCH MESSAGES
====================================== */

foreach ($emails->getMessages() as $email) {

    $message = $service->users_messages->get('me', $email->getId());
    $headers = $message->getPayload()->getHeaders();

    $subject = "No Subject";
    $from = "abhisrdtech@gmail.com";
    $date = "";

    foreach ($headers as $header) {
        if ($header->name == 'Subject') {
            $subject = $header->value;
        }

        if ($header->name == 'From') {
            $from = $header->value;
        }

        if ($header->name == 'Date') {
            $date = $header->value;
        }
    }

    $body = getBody($message);

    // Extract phone
    preg_match('/(\+91[\s-]?\d{10}|\d{10})/', $body, $phoneMatch);
    $phone = $phoneMatch[0] ?? "N/A";

    echo "
    <div style='border:1px solid #ccc;padding:10px;margin:10px'>
        <b>Subject:</b> $subject <br>
        <b>From:</b> $from <br>
        <b>Date:</b> $date <br>
        <b>Phone:</b> $phone <br>
        <b>Message:</b><pre>$body</pre>
    </div>
    ";
}
