<?php
/**
 * Orders API - Vegi Hub
 * POST: Place an order (from cart)
 * GET: Fetch order history
 * PUT: Update order status (seller/admin)
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../config/razorpay.php';

$pdo = getDB();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$userId = $_SESSION['user_id'];
$role = $_SESSION['user_role'];
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if ($role === 'admin') {
            // Admin: all orders
            $stmt = $pdo->prepare("
                SELECT o.*, u.first_name, u.last_name, u.email
                FROM orders o JOIN users u ON o.user_id = u.id
                ORDER BY o.created_at DESC
            ");
            $stmt->execute();
        } elseif ($role === 'seller') {
            // Seller: orders containing their products
            $stmt = $pdo->prepare("
                SELECT DISTINCT o.*, u.first_name, u.last_name, u.email
                FROM orders o
                JOIN order_items oi ON o.id = oi.order_id
                JOIN users u ON o.user_id = u.id
                WHERE oi.seller_id = ?
                ORDER BY o.created_at DESC
            ");
            $stmt->execute([$userId]);
        } else {
            // Buyer: their orders
            $stmt = $pdo->prepare("
                SELECT o.* FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC
            ");
            $stmt->execute([$userId]);
        }

        $orders = $stmt->fetchAll();

        // Fetch items for each order
        foreach ($orders as &$order) {
            $itemStmt = $pdo->prepare("
                SELECT oi.*, p.name, p.image_url, p.unit
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = ?
            ");
            $itemStmt->execute([$order['id']]);
            $order['items'] = $itemStmt->fetchAll();
        }

        echo json_encode(['success' => true, 'orders' => $orders]);
        break;

    case 'POST':
        // Place order
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $paymentMethod = $data['payment_method'] ?? 'cod'; // cod, razorpay, upi
        $shippingAddress = trim($data['shipping_address'] ?? '');
        $shippingCity = trim($data['shipping_city'] ?? '');
        $shippingPincode = trim($data['shipping_pincode'] ?? '');
        $orderNotes = trim($data['order_notes'] ?? '');

        $allowedMethods = ['cod'];
        if (isRazorpayConfigured()) {
            $allowedMethods[] = 'upi';
            $allowedMethods[] = 'razorpay';
        }
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => isRazorpayConfigured() ? 'Invalid payment method.' : 'Online payments are not configured. Please use Cash on Delivery.'
            ]);
            exit;
        }

        if ($shippingAddress === '' || $shippingCity === '' || !preg_match('/^[1-9][0-9]{5}$/', $shippingPincode)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid shipping address, city, and 6-digit pincode are required.']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Lock cart+product rows while we validate and create the order
            $cartStmt = $pdo->prepare("
                SELECT c.*, p.price, p.seller_id, p.stock, p.name
                FROM cart c
                JOIN products p ON c.product_id = p.id
                WHERE c.user_id = ? AND p.is_active = 1
                FOR UPDATE
            ");
            $cartStmt->execute([$userId]);
            $cartItems = $cartStmt->fetchAll();

            if (empty($cartItems)) {
                throw new RuntimeException('Your cart is empty.');
            }

            $subtotal = 0;
            foreach ($cartItems as $item) {
                if (intval($item['stock']) < intval($item['quantity'])) {
                    throw new RuntimeException($item['name'] . ' is out of stock for requested quantity.');
                }
                $subtotal += $item['price'] * $item['quantity'];
            }

            $shipping = $subtotal >= 500 ? 0 : 40;
            $tax = round($subtotal * 0.05, 2);
            $total = round($subtotal + $shipping + $tax, 2);

            // Determine initial status based on payment method
            $status = ($paymentMethod === 'cod') ? 'processing' : 'pending';

            // Create order
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_amount, tax_amount, status, payment_method, shipping_address, shipping_city, shipping_pincode, order_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $total, $shipping, $tax, $status, $paymentMethod, $shippingAddress, $shippingCity, $shippingPincode, $orderNotes]);
            $orderId = $pdo->lastInsertId();

            // Create order items & reduce stock
            foreach ($cartItems as $item) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, seller_id, quantity, price) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$orderId, $item['product_id'], $item['seller_id'], $item['quantity'], $item['price']]);

                // Reduce stock
                $stockUpdate = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
                $stockUpdate->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
                if ($stockUpdate->rowCount() === 0) {
                    throw new RuntimeException('Could not reserve stock for ' . $item['name'] . '.');
                }
            }

            if ($paymentMethod === 'cod') {
                $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
            }

            $pdo->commit();

            // Send confirmation immediately only for COD orders.
            $userName = $_SESSION['user_name'] ?? 'Customer';
            $userEmail = $_SESSION['user_email'] ?? '';
            if ($userEmail && $paymentMethod === 'cod') {
                sendOrderConfirmationEmail($userEmail, $userName, $orderId, $total);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Order placed successfully!',
                'order_id' => $orderId,
                'total' => $total,
                'payment_method' => $paymentMethod,
                'status' => $status
            ]);
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to place order. Please try again.']);
        }
        break;

    case 'PUT':
        // Update order status (seller/admin)
        if (!in_array($role, ['seller', 'admin'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Not authorized.']);
            exit;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = [];
        }
        $orderId = intval($data['order_id'] ?? 0);
        $newStatus = $data['status'] ?? '';

        if ($orderId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid order ID is required.']);
            exit;
        }

        $validStatuses = ($role === 'admin')
            ? ['processing', 'shipped', 'delivered', 'cancelled']
            : ['processing', 'shipped', 'delivered'];

        if (!in_array($newStatus, $validStatuses)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid status.']);
            exit;
        }

        if ($role === 'seller') {
            $ownStmt = $pdo->prepare("SELECT 1 FROM order_items WHERE order_id = ? AND seller_id = ? LIMIT 1");
            $ownStmt->execute([$orderId, $userId]);
            if (!$ownStmt->fetch()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'You can update only orders containing your products.']);
                exit;
            }
        }

        $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Order not found.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $orderId]);

        echo json_encode(['success' => true, 'message' => 'Order status updated to ' . $newStatus]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
        break;
}
