<?php
/**
 * Forgot Password API - Vegi Hub
 * POST with email: Send 6-digit reset code
 * POST with email + reset_code + new_password: Reset password
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) $data = $_POST;

$pdo = getDB();

// Reset password with code
if (!empty($data['reset_code']) && !empty($data['new_password']) && !empty($data['email'])) {
    $code = trim($data['reset_code']);
    $email = trim($data['email']);
    $newPassword = $data['new_password'];

    if (strlen($newPassword) < 6) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_token_expiry > NOW()");
    $stmt->execute([$email, $code]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired reset code.']);
        exit;
    }

    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
    $stmt->execute([$hashedPassword, $user['id']]);

    echo json_encode(['success' => true, 'message' => 'Password reset successfully! You can now login.']);
    exit;
}

// Request reset code
if (!empty($data['email'])) {
    $email = trim($data['email']);

    $stmt = $pdo->prepare("SELECT id, first_name FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        // Don't reveal if email exists
        echo json_encode(['success' => true, 'message' => 'If an account exists with this email, a reset code has been sent.']);
        exit;
    }

    // Generate 6-digit code
    $resetCode = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
    $stmt->execute([$resetCode, $expiry, $user['id']]);

    $mailSent = sendPasswordResetEmail($email, $user['first_name'], $resetCode);

    if (!$mailSent) {
        $stmt = $pdo->prepare("UPDATE users SET reset_token = NULL, reset_token_expiry = NULL WHERE id = ?");
        $stmt->execute([$user['id']]);
        http_response_code(502);
        echo json_encode(['success' => false, 'message' => 'Unable to send reset email right now. Please try again later.']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'If an account exists with this email, a reset code has been sent.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Email is required.']);
