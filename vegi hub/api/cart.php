<?php
/**
 * Cart API - Vegi Hub
 * GET: Fetch cart items
 * POST: Add item to cart
 * PUT: Update quantity
 * DELETE: Remove item
 */
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to manage your cart.']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->prepare("
            SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.unit, p.image_url, p.stock, p.is_organic,
                   u.first_name as seller_name, u.address as seller_address
            FROM cart c
            JOIN products p ON c.product_id = p.id
            JOIN users u ON p.seller_id = u.id
            WHERE c.user_id = ?
            ORDER BY c.created_at DESC
        ");
        $stmt->execute([$userId]);
        $items = $stmt->fetchAll();

        $subtotal = 0;
        foreach ($items as &$item) {
            $item['item_total'] = round($item['price'] * $item['quantity'], 2);
            $subtotal += $item['item_total'];
        }

        $shipping = $subtotal > 0 ? ($subtotal >= 500 ? 0 : 40) : 0;
        $tax = round($subtotal * 0.05, 2); // 5% GST
        $total = $subtotal + $shipping + $tax;

        echo json_encode([
            'success' => true,
            'items' => $items,
            'count' => count($items),
            'subtotal' => $subtotal,
            'shipping' => $shipping,
            'tax' => $tax,
            'total' => round($total, 2),
            'free_shipping_threshold' => 500
        ]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $productId = intval($data['product_id'] ?? 0);
        $quantity  = intval($data['quantity'] ?? 1);

        if ($productId <= 0 || $quantity <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid product or quantity.']);
            exit;
        }

        // Check product exists and has stock
        $stmt = $pdo->prepare("SELECT id, stock, name FROM products WHERE id = ? AND is_active = 1");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Product not found.']);
            exit;
        }

        if ($product['stock'] < $quantity) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Insufficient stock. Available: ' . $product['stock']]);
            exit;
        }

        // Prevent cart quantity from exceeding available stock
        $existingStmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $existingStmt->execute([$userId, $productId]);
        $existing = $existingStmt->fetch();

        $existingQuantity = $existing ? intval($existing['quantity']) : 0;
        $newQuantity = $quantity;
        if ($existing) {
            $newQuantity += $existingQuantity;
        }

        if ($newQuantity > intval($product['stock'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Only ' . $product['stock'] . ' in stock. You already have ' . $existingQuantity . ' in cart.'
            ]);
            exit;
        }

        if ($existing) {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $stmt->execute([$newQuantity, $existing['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt->execute([$userId, $productId, $quantity]);
        }

        // Get updated cart count
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
        $countStmt->execute([$userId]);
        $cartCount = $countStmt->fetchColumn();

        echo json_encode([
            'success' => true, 
            'message' => $product['name'] . ' added to cart!',
            'cart_count' => $cartCount
        ]);
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = [];
        }
        $cartId   = intval($data['cart_id'] ?? 0);
        $quantity = intval($data['quantity'] ?? 1);

        if ($cartId <= 0 || $quantity <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid cart item or quantity.']);
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT c.id, p.stock
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.id = ? AND c.user_id = ?
        ");
        $stmt->execute([$cartId, $userId]);
        $cartItem = $stmt->fetch();

        if (!$cartItem) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
            exit;
        }

        if ($quantity > intval($cartItem['stock'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Only ' . intval($cartItem['stock']) . ' available in stock.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$quantity, $cartId, $userId]);

        echo json_encode(['success' => true, 'message' => 'Cart updated.']);
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = [];
        }
        $cartId = intval($data['cart_id'] ?? $_GET['cart_id'] ?? 0);

        if ($cartId <= 0) {
            // Clear entire cart
            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$userId]);
            echo json_encode(['success' => true, 'message' => 'Cart cleared.']);
        } else {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cartId, $userId]);
            echo json_encode(['success' => true, 'message' => 'Item removed from cart.']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
        break;
}
