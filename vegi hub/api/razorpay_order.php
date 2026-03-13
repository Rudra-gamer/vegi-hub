<?php
/**
 * Razorpay Order API - Vegi Hub
 * POST: Create Razorpay order for online payment
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/razorpay.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$pdo = getDB();
$userId = $_SESSION['user_id'];

$data = json_decode(file_get_contents('php://input'), true);
$data = is_array($data) ? $data : [];
$orderId = intval($data['order_id'] ?? 0);

if (!isRazorpayConfigured()) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Payment gateway is not configured yet.']);
    exit;
}

if (!$orderId) {
    // Calculate from cart
    $cartStmt = $pdo->prepare("
        SELECT SUM(p.price * c.quantity) as subtotal
        FROM cart c JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $cartStmt->execute([$userId]);
    $cart = $cartStmt->fetch();
    $subtotal = floatval($cart['subtotal'] ?? 0);

    if ($subtotal <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Cart is empty.']);
        exit;
    }

    $shipping = $subtotal >= 500 ? 0 : 40;
    $tax = round($subtotal * 0.05, 2);
    $amount = round($subtotal + $shipping + $tax, 2);
} else {
    // Get amount from existing order
    $stmt = $pdo->prepare("SELECT total_amount FROM orders WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();

    if (!$order) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }

    $amount = floatval($order['total_amount']);
}

// Create Razorpay order via cURL
$amountInPaise = intval($amount * 100);

$orderData = [
    'amount'   => $amountInPaise,
    'currency' => RAZORPAY_CURRENCY,
    'receipt'  => 'vh_' . time() . '_' . $userId,
    'notes'    => [
        'user_id' => $userId,
        'platform' => 'VegiHub'
    ]
];

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($ch, [
    CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode($orderData),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($response === false || $curlError !== '') {
    error_log('Razorpay order request failed: ' . ($curlError ?: 'unknown cURL error'));
    http_response_code(502);
    echo json_encode(['success' => false, 'message' => 'Payment gateway request failed. Please try again.']);
    exit;
}

$razorpayOrder = json_decode($response, true);

if (!in_array($httpCode, [200, 201], true) || empty($razorpayOrder['id'])) {
    error_log('Razorpay order creation failed with status ' . $httpCode . ': ' . $response);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to create payment order. Please try again.']);
    exit;
}

// If order exists, update it with Razorpay order ID
if ($orderId) {
    $stmt = $pdo->prepare("UPDATE orders SET razorpay_order_id = ? WHERE id = ?");
    $stmt->execute([$razorpayOrder['id'], $orderId]);
}

// Fetch user info for prefill
$userStmt = $pdo->prepare("SELECT first_name, last_name, email, mobile FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

echo json_encode([
    'success' => true,
    'razorpay_order_id' => $razorpayOrder['id'],
    'amount' => $amountInPaise,
    'currency' => RAZORPAY_CURRENCY,
    'key_id' => RAZORPAY_KEY_ID,
    'prefill' => [
        'name'    => $user['first_name'] . ' ' . $user['last_name'],
        'email'   => $user['email'],
        'contact' => $user['mobile']
    ]
]);
