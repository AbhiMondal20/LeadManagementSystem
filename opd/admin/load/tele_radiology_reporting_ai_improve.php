<?php
$data = json_decode(file_get_contents("php://input"), true);

$report = $data['report'] ?? '';

$apiKey = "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";

$prompt = "
Improve this radiology report professionally.
Fix grammar, structure, and clarity.

Report:
$report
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
        "temperature" => 0.3
    ])
]);

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);

echo json_encode([
    "report" => $result['choices'][0]['message']['content'] ?? 'Error improving report'
]);