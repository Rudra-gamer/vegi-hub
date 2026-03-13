<?php
/**
 * AI (Groq) Configuration - Vegi Hub
 */

require_once __DIR__ . '/app.php';

define('AI_PROVIDER', 'groq');
define('GROQ_API_URL', configValue('GROQ_API_URL', 'https://api.groq.com/openai/v1/chat/completions'));
define('GROQ_MODEL', configValue('GROQ_MODEL', 'llama-3.3-70b-versatile'));
defined('GROQ_API_KEY_FALLBACK') || define('GROQ_API_KEY_FALLBACK', configValue('GROQ_API_KEY_FALLBACK', ''));

define('AI_SYSTEM_PROMPT', 'You are VegiBot, the friendly AI assistant for VegiHub, an online fresh vegetable marketplace in India. You help customers with vegetable information, recipe suggestions, order and delivery questions, and health or diet advice related to vegetables. Keep responses concise, friendly, and in simple English. Use emojis sparingly. If asked about something unrelated to vegetables, food, or the platform, politely redirect the conversation.');

function getAiApiKey(): string
{
    static $apiKey = null;

    if ($apiKey !== null) {
        return $apiKey;
    }

    $candidates = [
        getenv('GROQ_API_KEY') ?: null,
        $_ENV['GROQ_API_KEY'] ?? null,
        $_SERVER['GROQ_API_KEY'] ?? null,
    ];

    foreach ($candidates as $candidate) {
        $candidate = is_string($candidate) ? trim($candidate) : '';
        if ($candidate !== '') {
            $apiKey = $candidate;
            return $apiKey;
        }
    }

    $fallbackKey = trim(GROQ_API_KEY_FALLBACK);
    if ($fallbackKey !== '') {
        $apiKey = $fallbackKey;
        return $apiKey;
    }

    $apiKey = '';
    return $apiKey;
}

function callAiModel(string $prompt, array $options = [], ?string $systemInstruction = null): array
{
    $apiKey = getAiApiKey();
    if ($apiKey === '') {
        return [
            'success' => false,
            'status_code' => 500,
            'error' => 'Groq API key is not configured.',
        ];
    }

    if (!function_exists('curl_init')) {
        return [
            'success' => false,
            'status_code' => 500,
            'error' => 'cURL extension is not available.',
        ];
    }

    $messages = [];
    $systemInstruction = trim((string) $systemInstruction);
    if ($systemInstruction !== '') {
        $messages[] = [
            'role' => 'system',
            'content' => $systemInstruction,
        ];
    }

    $messages[] = [
        'role' => 'user',
        'content' => $prompt,
    ];

    $requestBody = [
        'model' => $options['model'] ?? GROQ_MODEL,
        'messages' => $messages,
        'temperature' => $options['temperature'] ?? 0.7,
        'max_tokens' => $options['max_tokens'] ?? 300,
    ];

    if (isset($options['top_p'])) {
        $requestBody['top_p'] = $options['top_p'];
    }

    $ch = curl_init(GROQ_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($requestBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
    ]);

    $response = curl_exec($ch);
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $curlError !== '') {
        return [
            'success' => false,
            'status_code' => $statusCode ?: 500,
            'error' => $curlError !== '' ? $curlError : 'Unknown cURL error.',
        ];
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        return [
            'success' => false,
            'status_code' => $statusCode ?: 500,
            'error' => 'Groq returned invalid JSON.',
            'raw_response' => $response,
        ];
    }

    if ($statusCode !== 200) {
        $errorMessage = $decoded['error']['message'] ?? 'Groq request failed.';
        return [
            'success' => false,
            'status_code' => $statusCode,
            'error' => $errorMessage,
            'raw_response' => $decoded,
        ];
    }

    $text = trim($decoded['choices'][0]['message']['content'] ?? '');
    if ($text === '') {
        return [
            'success' => false,
            'status_code' => 502,
            'error' => 'Groq returned an empty response.',
            'raw_response' => $decoded,
        ];
    }

    return [
        'success' => true,
        'status_code' => 200,
        'text' => $text,
        'raw_response' => $decoded,
    ];
}
