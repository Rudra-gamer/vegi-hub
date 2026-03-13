<?php
/**
 * Login API - Vegi Hub
 * POST: Authenticate user and create session
 */
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) {
    $data = $_POST;
}

$email    = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
    exit;
}

$pdo = getDB();

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid email or password.']);
    exit;
}

if ($user['is_banned']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Your account has been suspended. Contact support.']);
    exit;
}

if (!$user['is_verified']) {
    http_response_code(403);
    echo json_encode([
        'success' => false, 
        'message' => 'Please verify your email first.',
        'redirect' => 'verify.html?email=' . urlencode($email)
    ]);
    exit;
}

// Set session
$_SESSION['user_id']    = $user['id'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_name']  = $user['first_name'] . ' ' . $user['last_name'];
$_SESSION['user_role']  = $user['role'];
$_SESSION['first_name'] = $user['first_name'];
$_SESSION['last_name']  = $user['last_name'];

// Role-based redirect
$redirects = [
    'admin'  => 'admin_dashboard.html',
    'seller' => 'seller_dashboard.html',
    'buyer'  => 'buyer_dashboard.html'
];

$redirect = $redirects[$user['role']] ?? 'index.html';

echo json_encode([
    'success'  => true,
    'message'  => 'Login successful!',
    'redirect' => $redirect,
    'user' => [
        'id'    => $user['id'],
        'name'  => $user['first_name'] . ' ' . $user['last_name'],
        'email' => $user['email'],
        'role'  => $user['role']
    ]
]);
