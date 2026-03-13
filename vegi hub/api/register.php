<?php
/**
 * Register API - Vegi Hub
 * POST: Register a new user with email verification
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get input
$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    $data = $_POST;
}

$firstName = trim($data['first_name'] ?? '');
$lastName  = trim($data['last_name'] ?? '');
$email     = trim($data['email'] ?? '');
$mobile    = trim($data['mobile'] ?? '');
$password  = $data['password'] ?? '';
$role      = $data['role'] ?? 'buyer';
$address   = trim($data['address'] ?? '');
$pincode   = trim($data['pincode'] ?? '');
$latitude  = $data['latitude'] ?? null;
$longitude = $data['longitude'] ?? null;
$profilePhotoUrl = trim($data['profile_photo_url'] ?? '');

// Validation
$errors = [];

if (empty($firstName) || empty($lastName)) {
    $errors[] = 'First name and last name are required.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@gmail.com')) {
    $errors[] = 'A valid Gmail address is required.';
}
if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
    $errors[] = 'A valid 10-digit Indian mobile number is required.';
}
if (strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters.';
}
if (!in_array($role, ['buyer', 'seller'])) {
    $errors[] = 'Invalid role selected.';
}
if (!preg_match('/^[1-9][0-9]{5}$/', $pincode)) {
    $errors[] = 'A valid 6-digit Indian pincode is required.';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit;
}

$pdo = getDB();

// Check if email already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'An account with this email already exists.']);
    exit;
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Generate verification code & token
$verificationCode = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
$verificationToken = bin2hex(random_bytes(32));

try {
    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, mobile, password, role, address, pincode, latitude, longitude, profile_photo_url, verification_code, verification_token) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $firstName, $lastName, $email, $mobile, $hashedPassword, 
        $role, $address, $pincode, $latitude, $longitude,
        $profilePhotoUrl ?: null, $verificationCode, $verificationToken
    ]);

    // Send verification email
    $fullName = $firstName . ' ' . $lastName;
    $sendResult = ['success' => sendVerificationEmail($email, $fullName, $verificationCode, $verificationToken)];

    echo json_encode([
        'success' => true, 
        'message' => $sendResult['success']
            ? 'Registration successful! Please check your email for the verification code.'
            : 'Registration successful, but email delivery failed. Open verification and use resend after fixing mail setup.',
        'redirect' => 'verify.html?email=' . urlencode($email),
        'email_sent' => $sendResult['success'],
        'email_error' => $sendResult['success'] ? null : 'Email delivery failed.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
}
