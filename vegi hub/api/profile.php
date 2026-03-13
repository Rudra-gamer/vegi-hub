<?php
/**
 * Profile Update API - Vegi Hub
 * GET: Get user profile
 * PUT: Update user profile (mobile, address, pincode, profile_photo_url, password)
 */
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$pdo = getDB();
$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, mobile, address, pincode, profile_photo_url, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if ($user) {
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
        exit;
    }

    $updates = [];
    $params = [];

    // Mobile
    if (isset($data['mobile'])) {
        $mobile = trim($data['mobile']);
        if (!preg_match('/^[6-9]\d{9}$/', $mobile)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid mobile number.']);
            exit;
        }
        $updates[] = "mobile = ?";
        $params[] = $mobile;
    }

    // Address
    if (isset($data['address'])) {
        $updates[] = "address = ?";
        $params[] = trim($data['address']);
    }

    // Pincode
    if (isset($data['pincode'])) {
        $pincode = trim($data['pincode']);
        if (!preg_match('/^[1-9][0-9]{5}$/', $pincode)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid pincode.']);
            exit;
        }
        $updates[] = "pincode = ?";
        $params[] = $pincode;
    }

    // Profile photo URL
    if (isset($data['profile_photo_url'])) {
        $updates[] = "profile_photo_url = ?";
        $params[] = trim($data['profile_photo_url']) ?: null;
    }

    // Password change
    if (!empty($data['new_password'])) {
        if (empty($data['current_password'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Current password is required.']);
            exit;
        }
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!password_verify($data['current_password'], $user['password'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
            exit;
        }

        if (strlen($data['new_password']) < 6) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
            exit;
        }

        $updates[] = "password = ?";
        $params[] = password_hash($data['new_password'], PASSWORD_DEFAULT);
    }

    if (empty($updates)) {
        echo json_encode(['success' => false, 'message' => 'No fields to update.']);
        exit;
    }

    $params[] = $userId;
    $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Profile updated successfully!']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
