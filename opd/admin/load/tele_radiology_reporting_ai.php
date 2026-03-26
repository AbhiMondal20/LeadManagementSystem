<?php
$data = json_decode(file_get_contents("php://input"), true);

$test = $data['test'] ?? '';
$age  = $data['age'] ?? '';
$name = $data['name'] ?? '';

$apiKey = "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";

$prompt = "
Generate a professional radiology report.

Patient: $name
Age: $age
Test: $test

Format:
- Technique
- Findings
- Impression
";

$ch = curl_init("https://api.openai.com/v1/chat/completions");

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer $apiKey",
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode([
        "model" => "gpt-4o-mini",
        "messages" => [
            ["role" => "system", "content" => "You are a professional radiologist."],
            ["role" => "user", "content" => $prompt]
        ],
        "temperature" => 0.4
    ])
]);

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);

echo json_encode([
    "report" => $result['choices'][0]['message']['content'] ?? 'Error generating report'
]);