<?php
/**
 * Admin Dashboard Data API - Vegi Hub
 */
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'overview';

    switch ($action) {
        case 'overview':
            // Total revenue
            $rev = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status IN ('paid','processing','shipped','delivered')")->fetch();
            
            // User counts
            $buyers = $pdo->query("SELECT COUNT(*) as c FROM users WHERE role = 'buyer'")->fetchColumn();
            $sellers = $pdo->query("SELECT COUNT(*) as c FROM users WHERE role = 'seller'")->fetchColumn();
            $admins = $pdo->query("SELECT COUNT(*) as c FROM users WHERE role = 'admin'")->fetchColumn();
            
            // Order counts
            $totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
            $pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
            
            // Today stats
            $todayOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
            $todayRevenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(created_at) = CURDATE() AND status IN ('paid','processing','shipped','delivered')")->fetchColumn();
            $newUsersToday = $pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()")->fetchColumn();

            // Recent transactions
            $recentStmt = $pdo->query("
                SELECT o.id, o.total_amount, o.status, o.payment_method, o.created_at,
                       u.first_name, u.last_name, u.email
                FROM orders o JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC LIMIT 10
            ");
            $recentTransactions = $recentStmt->fetchAll();

            // Product count
            $totalProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE is_active = 1")->fetchColumn();

            echo json_encode([
                'success' => true,
                'stats' => [
                    'total_revenue' => round($rev['total'], 2),
                    'active_buyers' => $buyers,
                    'registered_sellers' => $sellers,
                    'total_admins' => $admins,
                    'total_orders' => $totalOrders,
                    'pending_orders' => $pendingOrders,
                    'today_orders' => $todayOrders,
                    'today_revenue' => round($todayRevenue, 2),
                    'new_users_today' => $newUsersToday,
                    'total_products' => $totalProducts
                ],
                'recent_transactions' => $recentTransactions
            ]);
            break;

        case 'users':
            $roleFilter = $_GET['role'] ?? '';
            $sql = "SELECT id, first_name, last_name, email, mobile, role, is_verified, is_banned, created_at FROM users WHERE 1=1";
            $params = [];
            if ($roleFilter) {
                $sql .= " AND role = ?";
                $params[] = $roleFilter;
            }
            $sql .= " ORDER BY created_at DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['success' => true, 'users' => $stmt->fetchAll()]);
            break;

        case 'messages':
            $stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 20");
            echo json_encode(['success' => true, 'messages' => $stmt->fetchAll()]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            break;
    }
} elseif ($method === 'POST') {
    // Admin actions
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        $data = [];
    }
    $action = $data['action'] ?? '';
    $targetId = intval($data['user_id'] ?? 0);

    if ($targetId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Valid user ID is required.']);
        exit;
    }

    switch ($action) {
        case 'ban_user':
            $stmt = $pdo->prepare("UPDATE users SET is_banned = 1 WHERE id = ? AND role != 'admin'");
            $stmt->execute([$targetId]);
            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'User not found or cannot be banned.']);
                exit;
            }
            echo json_encode(['success' => true, 'message' => 'User banned.']);
            break;

        case 'unban_user':
            $stmt = $pdo->prepare("UPDATE users SET is_banned = 0 WHERE id = ?");
            $stmt->execute([$targetId]);
            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'User not found.']);
                exit;
            }
            echo json_encode(['success' => true, 'message' => 'User unbanned.']);
            break;

        case 'delete_user':
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
            $stmt->execute([$targetId]);
            if ($stmt->rowCount() === 0) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'User not found or cannot be deleted.']);
                exit;
            }
            echo json_encode(['success' => true, 'message' => 'User deleted.']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
}
