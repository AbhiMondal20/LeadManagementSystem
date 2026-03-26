<?php

require 'vendor/autoload.php';

use Google\Ads\GoogleAds\Lib\V17\GoogleAdsClientBuilder;
use Google\Ads\GoogleAds\Util\V17\ResourceNames;
use Google\Ads\GoogleAds\V17\Services\GoogleAdsServiceClient;

$customerId = 'YOUR_CUSTOMER_ID'; // Without dashes

$googleAdsClient = (new GoogleAdsClientBuilder())
    ->fromFile('google_ads_php.ini')
    ->build();

// GAQL Query → Fetch Lead Form Submissions
$gaql = "
    SELECT
        lead_form_submission_data.resource_name,
        lead_form_submission_data.lead_form_id,
        lead_form_submission_data.ad_group_ad,
        lead_form_submission_data.campaign,
        lead_form_submission_data.customized_lead_form_answers
    FROM lead_form_submission_data
    ORDER BY lead_form_submission_data.resource_name DESC
";

$googleAdsService = $googleAdsClient->getGoogleAdsServiceClient();

// Run query
$response = $googleAdsService->search($customerId, $gaql);

// Output leads
foreach ($response->iterateAllElements() as $row) {
    echo "Lead Received:\n";
    echo "Lead Form ID: " . $row->getLeadFormSubmissionData()->getLeadFormId() . "\n";
    echo "Campaign: " . $row->getLeadFormSubmissionData()->getCampaign() . "\n";

    $answers = $row->getLeadFormSubmissionData()->getCustomizedLeadFormAnswers();

    foreach ($answers as $answer) {
        echo $answer->getQuestionText() . ": " . $answer->getUserInput() . "\n";
    }

    echo "------------------------\n";
}
