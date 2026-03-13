<?php
/**
 * Products API - Vegi Hub
 * GET: Fetch products (all or by id)
 * POST: Add product (seller only)
 * PUT: Update product (seller only)
 * DELETE: Delete product (seller only)
 */
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $productId = isset($_GET['id']) ? intval($_GET['id']) : null;
        
        if ($productId) {
            // Single product with seller info
            $stmt = $pdo->prepare("
                SELECT p.*, u.first_name as seller_first_name, u.last_name as seller_last_name, 
                       u.address as seller_address, u.latitude as seller_lat, u.longitude as seller_lng
                FROM products p 
                JOIN users u ON p.seller_id = u.id 
                WHERE p.id = ? AND p.is_active = 1
            ");
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            
            if ($product) {
                echo json_encode(['success' => true, 'product' => $product]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Product not found.']);
            }
        } else {
            // All products with optional filters
            $category = $_GET['category'] ?? '';
            $search   = $_GET['search'] ?? '';
            $minPrice = $_GET['min_price'] ?? 0;
            $maxPrice = $_GET['max_price'] ?? 99999;
            $sellerId = $_GET['seller_id'] ?? '';
            $sort     = $_GET['sort'] ?? 'newest';

            $sql = "SELECT p.*, u.first_name as seller_first_name, u.last_name as seller_last_name,
                           u.address as seller_address, u.latitude as seller_lat, u.longitude as seller_lng
                    FROM products p 
                    JOIN users u ON p.seller_id = u.id 
                    WHERE p.is_active = 1 AND p.price >= ? AND p.price <= ?";
            $params = [$minPrice, $maxPrice];

            if (!empty($category)) {
                $sql .= " AND p.category = ?";
                $params[] = $category;
            }
            if (!empty($search)) {
                $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ?)";
                $searchTerm = "%{$search}%";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            if (!empty($sellerId)) {
                $sql .= " AND p.seller_id = ?";
                $params[] = $sellerId;
            }

            switch ($sort) {
                case 'price_low':  $sql .= " ORDER BY p.price ASC"; break;
                case 'price_high': $sql .= " ORDER BY p.price DESC"; break;
                case 'name':       $sql .= " ORDER BY p.name ASC"; break;
                default:           $sql .= " ORDER BY p.created_at DESC";
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll();

            // Get unique categories for filter sidebar
            $catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category");
            $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

            echo json_encode([
                'success' => true, 
                'products' => $products,
                'categories' => $categories,
                'total' => count($products)
            ]);
        }
        break;

    case 'POST':
        // Add product (seller only)
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'seller') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only sellers can add products.']);
            exit;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $name        = trim($data['name'] ?? '');
        $description = trim($data['description'] ?? '');
        $price       = floatval($data['price'] ?? 0);
        $unit        = trim($data['unit'] ?? 'kg');
        $stock       = intval($data['stock'] ?? 0);
        $category    = trim($data['category'] ?? '');
        $imageUrl    = trim($data['image_url'] ?? '');
        $isOrganic   = intval($data['is_organic'] ?? 0);

        if (empty($name) || $price <= 0 || $stock < 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Product name, valid price, and valid stock are required.']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO products (seller_id, name, description, price, unit, stock, category, image_url, is_organic) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $name, $description, $price, $unit, $stock, $category, $imageUrl, $isOrganic]);

        echo json_encode(['success' => true, 'message' => 'Product added successfully!', 'product_id' => $pdo->lastInsertId()]);
        break;

    case 'PUT':
        // Update product (seller only)
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'seller') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only sellers can update products.']);
            exit;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = [];
        }
        $productId = $data['id'] ?? null;

        if (!$productId || intval($productId) <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Product ID is required.']);
            exit;
        }
        $productId = intval($productId);

        // Verify ownership
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND seller_id = ?");
        $stmt->execute([$productId, $_SESSION['user_id']]);
        if (!$stmt->fetch()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'You can only edit your own products.']);
            exit;
        }

        $fields = [];
        $params = [];
        if (array_key_exists('name', $data)) {
            $name = trim($data['name']);
            if ($name === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Product name cannot be empty.']);
                exit;
            }
            $fields[] = "name = ?";
            $params[] = $name;
        }
        if (array_key_exists('description', $data)) {
            $fields[] = "description = ?";
            $params[] = trim($data['description']);
        }
        if (array_key_exists('price', $data)) {
            $price = floatval($data['price']);
            if ($price <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Price must be greater than zero.']);
                exit;
            }
            $fields[] = "price = ?";
            $params[] = $price;
        }
        if (array_key_exists('unit', $data)) {
            $fields[] = "unit = ?";
            $params[] = trim($data['unit']) ?: 'kg';
        }
        if (array_key_exists('stock', $data)) {
            $stock = intval($data['stock']);
            if ($stock < 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Stock cannot be negative.']);
                exit;
            }
            $fields[] = "stock = ?";
            $params[] = $stock;
        }
        if (array_key_exists('category', $data)) {
            $fields[] = "category = ?";
            $params[] = trim($data['category']);
        }
        if (array_key_exists('image_url', $data)) {
            $fields[] = "image_url = ?";
            $params[] = trim($data['image_url']);
        }
        if (array_key_exists('is_organic', $data)) {
            $fields[] = "is_organic = ?";
            $params[] = intval($data['is_organic']) ? 1 : 0;
        }
        if (array_key_exists('is_active', $data)) {
            $fields[] = "is_active = ?";
            $params[] = intval($data['is_active']) ? 1 : 0;
        }

        if (empty($fields)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No valid fields provided for update.']);
            exit;
        }
        $params[] = $productId;

        $stmt = $pdo->prepare("UPDATE products SET " . implode(', ', $fields) . " WHERE id = ?");
        $stmt->execute($params);

        echo json_encode(['success' => true, 'message' => 'Product updated successfully!']);
        break;

    case 'DELETE':
        // Delete product (seller only)
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'seller') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Only sellers can delete products.']);
            exit;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $data = [];
        }
        $productId = intval($data['id'] ?? $_GET['id'] ?? 0);

        if ($productId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Product ID is required.']);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND seller_id = ?");
        $stmt->execute([$productId, $_SESSION['user_id']]);

        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Product not found or not owned by you.']);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'Product deleted successfully!']);
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
        break;
}
