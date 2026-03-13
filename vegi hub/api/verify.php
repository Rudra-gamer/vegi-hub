<?php
/**
 * Verify Email API - Vegi Hub
 * GET: Verify via token link
 * POST: Verify via 6-digit code
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

$pdo = getDB();

// Link-based verification (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['token'])) {
    $token = $_GET['token'];
    
    $stmt = $pdo->prepare("SELECT id, is_verified FROM users WHERE verification_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Invalid verification link.']);
        exit;
    }

    if ($user['is_verified']) {
        echo json_encode(['success' => true, 'message' => 'Email already verified. You can login.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, verification_code = NULL, verification_token = NULL WHERE id = ?");
    $stmt->execute([$user['id']]);

    echo json_encode(['success' => true, 'message' => 'Email verified successfully! You can now login.']);
    exit;
}

// Code-based verification (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    // Resend verification code
    if (!empty($data['resend'])) {
        $email = trim($data['email'] ?? '');

        if (empty($email)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email is required.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, first_name, last_name, is_verified FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Account not found.']);
            exit;
        }

        if ($user['is_verified']) {
            echo json_encode(['success' => true, 'message' => 'Email is already verified. You can login.']);
            exit;
        }

        $verificationCode = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $verificationToken = bin2hex(random_bytes(32));

        $updateStmt = $pdo->prepare("UPDATE users SET verification_code = ?, verification_token = ? WHERE id = ?");
        $updateStmt->execute([$verificationCode, $verificationToken, $user['id']]);

        $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        $sendResult = sendVerificationEmail($email, $fullName ?: 'User', $verificationCode, $verificationToken);

        if (!$sendResult) {
            http_response_code(502);
            echo json_encode([
                'success' => false,
                'message' => 'Failed to send verification email.',
            ]);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'A new verification code has been sent to your email.']);
        exit;
    }

    $email = trim($data['email'] ?? '');
    $code  = trim($data['code'] ?? '');

    if (empty($email) || empty($code)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Email and verification code are required.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, is_verified, verification_code FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Account not found.']);
        exit;
    }

    if ($user['is_verified']) {
        echo json_encode(['success' => true, 'message' => 'Email already verified.']);
        exit;
    }

    if ($user['verification_code'] !== $code) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid verification code.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, verification_code = NULL, verification_token = NULL WHERE id = ?");
    $stmt->execute([$user['id']]);

    echo json_encode([
        'success' => true, 
        'message' => 'Email verified successfully! You can now login.',
        'redirect' => 'login.html'
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
