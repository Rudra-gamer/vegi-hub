<?php
/**
 * AI Recipe Suggestion API - Vegi Hub
 * POST: Get recipe ideas for a vegetable using Groq
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$vegetable = trim($data['vegetable'] ?? '');

if (empty($vegetable)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Vegetable name is required.']);
    exit;
}

$prompt = "Suggest 3 simple and popular Indian recipes using {$vegetable}. For each recipe, provide:
1. Recipe name
2. Cooking time
3. Brief description (1 sentence)
4. Key ingredients (comma-separated)
Format as a clean list. Keep it concise.";

$result = callAiModel($prompt, [
    'temperature' => 0.8,
    'max_tokens' => 500,
    'top_p' => 0.9,
]);

if (!$result['success']) {
    $fallback = [
        ['name' => $vegetable . ' Curry', 'time' => '30 mins', 'description' => 'A classic Indian curry with aromatic spices.', 'ingredients' => $vegetable . ', onion, tomato, ginger, garlic, spices'],
        ['name' => $vegetable . ' Stir Fry', 'time' => '15 mins', 'description' => 'Quick and healthy stir-fry with fresh vegetables.', 'ingredients' => $vegetable . ', oil, garlic, salt, pepper'],
        ['name' => $vegetable . ' Soup', 'time' => '25 mins', 'description' => 'Warm and comforting soup perfect for any season.', 'ingredients' => $vegetable . ', onion, cream, salt, pepper']
    ];
    echo json_encode([
        'success' => true,
        'recipes_text' => '',
        'recipes' => $fallback,
        'is_fallback' => true,
        'error' => $result['error'] ?? 'Groq request failed.',
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'recipes_text' => $result['text'],
    'is_fallback' => false
]);
