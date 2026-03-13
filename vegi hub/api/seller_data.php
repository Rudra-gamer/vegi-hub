<?php
/**
 * Seller Dashboard Data API - Vegi Hub
 */
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'seller') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Seller access required.']);
    exit;
}

$sellerId = $_SESSION['user_id'];

$action = $_GET['action'] ?? 'overview';

switch ($action) {
    case 'overview':
        // Revenue
        $rev = $pdo->prepare("
            SELECT COALESCE(SUM(oi.price * oi.quantity), 0) as total
            FROM order_items oi JOIN orders o ON oi.order_id = o.id
            WHERE oi.seller_id = ? AND o.status IN ('paid','processing','shipped','delivered')
        ");
        $rev->execute([$sellerId]);
        $totalRevenue = $rev->fetch()['total'];

        // Product count
        $prodCount = $pdo->prepare("SELECT COUNT(*) FROM products WHERE seller_id = ? AND is_active = 1");
        $prodCount->execute([$sellerId]);
        $totalProducts = $prodCount->fetchColumn();

        // Order count
        $orderCount = $pdo->prepare("SELECT COUNT(DISTINCT oi.order_id) FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE oi.seller_id = ?");
        $orderCount->execute([$sellerId]);
        $totalOrders = $orderCount->fetchColumn();

        // Pending orders
        $pendingCount = $pdo->prepare("SELECT COUNT(DISTINCT oi.order_id) FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE oi.seller_id = ? AND o.status IN ('pending','paid','processing')");
        $pendingCount->execute([$sellerId]);
        $pendingOrders = $pendingCount->fetchColumn();

        // Today revenue
        $todayRev = $pdo->prepare("
            SELECT COALESCE(SUM(oi.price * oi.quantity), 0) 
            FROM order_items oi JOIN orders o ON oi.order_id = o.id
            WHERE oi.seller_id = ? AND DATE(o.created_at) = CURDATE() AND o.status IN ('paid','processing','shipped','delivered')
        ");
        $todayRev->execute([$sellerId]);
        $todayRevenue = $todayRev->fetchColumn();

        // Recent orders
        $recentStmt = $pdo->prepare("
            SELECT o.id, o.total_amount, o.status, o.created_at, o.payment_method,
                   u.first_name, u.last_name, u.email
            FROM orders o
            JOIN order_items oi ON o.id = oi.order_id
            JOIN users u ON o.user_id = u.id
            WHERE oi.seller_id = ?
            GROUP BY o.id
            ORDER BY o.created_at DESC LIMIT 10
        ");
        $recentStmt->execute([$sellerId]);
        $recentOrders = $recentStmt->fetchAll();

        echo json_encode([
            'success' => true,
            'stats' => [
                'total_revenue' => round($totalRevenue, 2),
                'total_products' => $totalProducts,
                'total_orders' => $totalOrders,
                'pending_orders' => $pendingOrders,
                'today_revenue' => round($todayRevenue, 2)
            ],
            'recent_orders' => $recentOrders
        ]);
        break;

    case 'products':
        $stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? ORDER BY created_at DESC");
        $stmt->execute([$sellerId]);
        echo json_encode(['success' => true, 'products' => $stmt->fetchAll()]);
        break;
}
