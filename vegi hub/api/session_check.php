<?php
/**
 * Session Check API - Vegi Hub
 * GET: Returns current user session data
 */
require_once __DIR__ . '/../config/db.php';

if (isset($_SESSION['user_id'])) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, role, mobile, address, pincode, profile_photo_url FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if ($user) {
        echo json_encode([
            'logged_in' => true,
            'user' => $user
        ]);
    } else {
        session_destroy();
        echo json_encode(['logged_in' => false]);
    }
} else {
    echo json_encode(['logged_in' => false]);
}
