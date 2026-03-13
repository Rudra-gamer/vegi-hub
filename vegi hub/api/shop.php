<?php
/**
 * Shop API - Vegi Hub
 * GET: Fetch products with location-based vendor filtering (Haversine)
 */
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();

$userLat = floatval($_GET['lat'] ?? 0);
$userLng = floatval($_GET['lng'] ?? 0);
$radius  = floatval($_GET['radius'] ?? 50); // km
$category = $_GET['category'] ?? '';
$search   = $_GET['search'] ?? '';
$minPrice = $_GET['min_price'] ?? 0;
$maxPrice = $_GET['max_price'] ?? 99999;
$sort     = $_GET['sort'] ?? 'nearest';
$isOrganic = $_GET['organic'] ?? '';

// Build base query with Haversine distance if location provided
if ($userLat && $userLng) {
    $sql = "SELECT p.*, u.first_name as seller_first_name, u.last_name as seller_last_name,
                   u.address as seller_address, u.latitude as seller_lat, u.longitude as seller_lng,
                   (6371 * ACOS(
                       COS(RADIANS(?)) * COS(RADIANS(u.latitude)) * 
                       COS(RADIANS(u.longitude) - RADIANS(?)) + 
                       SIN(RADIANS(?)) * SIN(RADIANS(u.latitude))
                   )) AS distance_km
            FROM products p
            JOIN users u ON p.seller_id = u.id
            WHERE p.is_active = 1 
              AND u.role = 'seller'
              AND u.latitude IS NOT NULL 
              AND u.longitude IS NOT NULL
              AND p.price >= ? AND p.price <= ?";
    $params = [$userLat, $userLng, $userLat, $minPrice, $maxPrice];
} else {
    $sql = "SELECT p.*, u.first_name as seller_first_name, u.last_name as seller_last_name,
                   u.address as seller_address, u.latitude as seller_lat, u.longitude as seller_lng,
                   NULL AS distance_km
            FROM products p
            JOIN users u ON p.seller_id = u.id
            WHERE p.is_active = 1 AND u.role = 'seller'
              AND p.price >= ? AND p.price <= ?";
    $params = [$minPrice, $maxPrice];
}

if (!empty($category)) {
    $sql .= " AND p.category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.category LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
}

if ($isOrganic === '1') {
    $sql .= " AND p.is_organic = 1";
}

// Filter by radius if location provided
if ($userLat && $userLng) {
    $sql .= " HAVING distance_km <= ?";
    $params[] = $radius;
}

// Sorting
switch ($sort) {
    case 'nearest':
        $sql .= ($userLat && $userLng) ? " ORDER BY distance_km ASC" : " ORDER BY p.created_at DESC";
        break;
    case 'price_low':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name':
        $sql .= " ORDER BY p.name ASC";
        break;
    case 'newest':
        $sql .= " ORDER BY p.created_at DESC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Round distances
foreach ($products as &$p) {
    if ($p['distance_km'] !== null) {
        $p['distance_km'] = round($p['distance_km'], 1);
    }
}

// Get categories for filter
$catStmt = $pdo->query("SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode([
    'success' => true,
    'products' => $products,
    'categories' => $categories,
    'total' => count($products),
    'location_used' => ($userLat && $userLng) ? true : false
]);
