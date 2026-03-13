<?php
/**
 * Razorpay Verify API - Vegi Hub
 * POST: Verify Razorpay payment signature
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/razorpay.php';
require_once __DIR__ . '/../config/mail.php';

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

$data = json_decode(file_get_contents('php://input'), true);
$data = is_array($data) ? $data : [];

$razorpayOrderId   = $data['razorpay_order_id'] ?? '';
$razorpayPaymentId = $data['razorpay_payment_id'] ?? '';
$razorpaySignature = $data['razorpay_signature'] ?? '';
$orderId           = intval($data['order_id'] ?? 0);

if (empty($razorpayOrderId) || empty($razorpayPaymentId) || empty($razorpaySignature)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payment verification data missing.']);
    exit;
}

if ($orderId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Order ID is required for verification.']);
    exit;
}

if (!isRazorpayConfigured()) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Payment gateway is not configured yet.']);
    exit;
}

// Verify signature
$generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, RAZORPAY_KEY_SECRET);

if (!hash_equals($generatedSignature, $razorpaySignature)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payment verification failed. Signature mismatch.']);
    exit;
}

$pdo = getDB();

// Validate order ownership and Razorpay order mapping
$orderStmt = $pdo->prepare("SELECT id, total_amount, razorpay_order_id, status FROM orders WHERE id = ? AND user_id = ?");
$orderStmt->execute([$orderId, $_SESSION['user_id']]);
$order = $orderStmt->fetch();

if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit;
}

if (!in_array($order['status'], ['pending', 'paid'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Order is not in a payable state.']);
    exit;
}

if (!empty($order['razorpay_order_id']) && $order['razorpay_order_id'] !== $razorpayOrderId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payment order mismatch.']);
    exit;
}

$stmt = $pdo->prepare("UPDATE orders SET status = 'paid', razorpay_order_id = ?, razorpay_payment_id = ?, razorpay_signature = ? WHERE id = ? AND user_id = ?");
$stmt->execute([$razorpayOrderId, $razorpayPaymentId, $razorpaySignature, $orderId, $_SESSION['user_id']]);

// Clear cart
$pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$_SESSION['user_id']]);

// Send confirmation email
$userName = $_SESSION['user_name'] ?? 'Customer';
$userEmail = $_SESSION['user_email'] ?? '';
if ($userEmail && $orderId) {
    if ($order) {
        sendOrderConfirmationEmail($userEmail, $userName, $orderId, $order['total_amount']);
    }
}

echo json_encode([
    'success' => true,
    'message' => 'Payment verified successfully! Your order is confirmed.',
    'redirect' => 'buyer_dashboard.html'
]);
