<?php
/**
 * AI Chat API - Vegi Hub
 * POST: Send message to Groq AI, get response
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$data = is_array($data) ? $data : [];
$userMessage = trim($data['message'] ?? '');

if (empty($userMessage)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message is required.']);
    exit;
}

$result = callAiModel($userMessage, [
    'temperature' => 0.7,
    'max_tokens' => 300,
    'top_p' => 0.9,
], AI_SYSTEM_PROMPT);

if (!$result['success']) {
    $errorMessage = $result['error'] ?? 'Groq request failed.';
    $statusCode = (int) ($result['status_code'] ?? 0);
    $isQuotaError = $statusCode === 429 || stripos($errorMessage, 'quota') !== false || stripos($errorMessage, 'resource_exhausted') !== false;

    if ($isQuotaError) {
        $reply = "AI requests are temporarily unavailable because the Groq API quota or rate limit has been exceeded. Please retry later or update the Groq usage limits.";
    } else {
        $fallbackResponses = [
            "I'm having trouble connecting right now. Try asking about our fresh vegetables when I'm back online!",
            "My AI brain is taking a short break! Meanwhile, check out our shop for amazing deals on fresh veggies.",
            "I can't process that right now. Feel free to browse our categories for fresh produce."
        ];
        $reply = $fallbackResponses[array_rand($fallbackResponses)];
    }

    echo json_encode([
        'success' => true,
        'reply' => $reply,
        'is_fallback' => true,
        'error' => $errorMessage,
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'reply' => $result['text'],
    'is_fallback' => false
]);
