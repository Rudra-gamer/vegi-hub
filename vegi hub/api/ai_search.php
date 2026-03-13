<?php
/**
 * AI Smart Search API - Vegi Hub
 * POST: Natural language search using Groq to find matching products
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/ai.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$query = trim($data['query'] ?? '');

if (empty($query)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Search query is required.']);
    exit;
}

$pdo = getDB();

// Get available products for context
$prodStmt = $pdo->query("SELECT name FROM products WHERE is_active = 1");
$availableProducts = $prodStmt->fetchAll(PDO::FETCH_COLUMN);
$productList = implode(', ', $availableProducts);

$prompt = "The user is searching for vegetables on VegiHub. Available products: {$productList}. 
User query: \"{$query}\"
Return ONLY the matching product names from the available list as a comma-separated string. If the query is about a recipe, meal type, or dietary need, identify which vegetables would be needed. If no match, return 'none'.";

$result = callAiModel($prompt, [
    'temperature' => 0.3,
    'max_tokens' => 100,
]);

// Fallback to regular search if AI is unavailable
if (!$result['success']) {
    $searchTerm = "%{$query}%";
    $stmt = $pdo->prepare("
        SELECT p.*, u.first_name as seller_first_name, u.last_name as seller_last_name, u.address as seller_address
        FROM products p JOIN users u ON p.seller_id = u.id
        WHERE p.is_active = 1 AND (p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ?)
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    echo json_encode([
        'success' => true,
        'products' => $stmt->fetchAll(),
        'ai_used' => false,
        'error' => $result['error'] ?? 'Groq request failed.',
    ]);
    exit;
}

$aiResponse = trim($result['text'] ?? 'none');

if (strtolower($aiResponse) === 'none' || empty($aiResponse)) {
    echo json_encode(['success' => true, 'products' => [], 'ai_used' => true, 'ai_suggestion' => 'No matching vegetables found for your query.']);
    exit;
}

// Search for the AI-identified vegetables
$veggieNames = array_map('trim', explode(',', $aiResponse));
$placeholders = implode(',', array_fill(0, count($veggieNames), '?'));

$stmt = $pdo->prepare("
    SELECT p.*, u.first_name as seller_first_name, u.last_name as seller_last_name, u.address as seller_address
    FROM products p JOIN users u ON p.seller_id = u.id
    WHERE p.is_active = 1 AND p.name IN ({$placeholders})
");
$stmt->execute($veggieNames);
$products = $stmt->fetchAll();

// If exact match fails, try fuzzy
if (empty($products)) {
    $conditions = [];
    $params = [];
    foreach ($veggieNames as $name) {
        $conditions[] = "p.name LIKE ?";
        $params[] = "%{$name}%";
    }
    $stmt = $pdo->prepare("
        SELECT p.*, u.first_name as seller_first_name, u.last_name as seller_last_name, u.address as seller_address
        FROM products p JOIN users u ON p.seller_id = u.id
        WHERE p.is_active = 1 AND (" . implode(' OR ', $conditions) . ")
    ");
    $stmt->execute($params);
    $products = $stmt->fetchAll();
}

echo json_encode([
    'success' => true,
    'products' => $products,
    'ai_used' => true,
    'ai_suggestion' => $aiResponse
]);
