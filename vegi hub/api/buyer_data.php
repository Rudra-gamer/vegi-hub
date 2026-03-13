<?php
/**
 * Buyer Dashboard Data API - Vegi Hub
 */
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'buyer') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Buyer access required.']);
    exit;
}

$buyerId = $_SESSION['user_id'];

// Profile info
$userStmt = $pdo->prepare("SELECT id, first_name, last_name, email, mobile, address, pincode, created_at FROM users WHERE id = ?");
$userStmt->execute([$buyerId]);
$profile = $userStmt->fetch();

// Total spent
$spentStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE user_id = ? AND status IN ('paid','processing','shipped','delivered')");
$spentStmt->execute([$buyerId]);
$totalSpent = $spentStmt->fetch()['total'];

// Order counts
$totalOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$totalOrders->execute([$buyerId]);
$orderCount = $totalOrders->fetchColumn();

$activeOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status IN ('pending','paid','processing','shipped')");
$activeOrders->execute([$buyerId]);
$activeCount = $activeOrders->fetchColumn();

// Recent orders with items
$orderStmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$orderStmt->execute([$buyerId]);
$orders = $orderStmt->fetchAll();

foreach ($orders as &$order) {
    $itemStmt = $pdo->prepare("
        SELECT oi.*, p.name, p.image_url, p.unit
        FROM order_items oi JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $itemStmt->execute([$order['id']]);
    $order['items'] = $itemStmt->fetchAll();
}

// Cart count
$cartStmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
$cartStmt->execute([$buyerId]);
$cartCount = $cartStmt->fetchColumn();

echo json_encode([
    'success' => true,
    'profile' => $profile,
    'stats' => [
        'total_spent' => round($totalSpent, 2),
        'total_orders' => $orderCount,
        'active_orders' => $activeCount,
        'cart_items' => $cartCount
    ],
    'recent_orders' => $orders
]);
