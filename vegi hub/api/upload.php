<?php
/**
 * File Upload API - Vegi Hub
 * POST: Upload profile photo or product image
 * Params: type = 'profile' | 'product', file = uploaded file
 * Returns: { success, url }
 */
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Registration page uploads profile photo before login, so allow guest profile uploads.
$type = $_POST['type'] ?? 'profile'; // 'profile' or 'product'

if ($type !== 'profile' && !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

if (!in_array($type, ['profile', 'product'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid upload type.']);
    exit;
}

if ($type === 'product' && ($_SESSION['user_role'] ?? '') !== 'seller') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only sellers can upload product images.']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errorMsg = 'No file uploaded.';
    if (isset($_FILES['file'])) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File too large (server limit).',
            UPLOAD_ERR_FORM_SIZE => 'File too large.',
            UPLOAD_ERR_PARTIAL => 'File partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file selected.',
        ];
        $errorMsg = $errors[$_FILES['file']['error']] ?? 'Upload failed.';
    }
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $errorMsg]);
    exit;
}

$file = $_FILES['file'];

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, GIF, and WebP images are allowed.']);
    exit;
}

// Max 5MB
if ($file['size'] > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File must be under 5MB.']);
    exit;
}

// Determine upload directory
$subDir = ($type === 'product') ? 'products' : 'profiles';
$uploadDir = __DIR__ . '/../uploads/' . $subDir . '/';
$baseUploadDir = __DIR__ . '/../uploads/';

if (!is_dir($baseUploadDir) && !mkdir($baseUploadDir, 0777, true) && !is_dir($baseUploadDir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Upload directory is missing and could not be created.']);
    exit;
}

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Upload folder could not be created.']);
    exit;
}

@chmod($baseUploadDir, 0777);
@chmod($uploadDir, 0777);

if (!is_writable($uploadDir)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Upload folder is not writable by the web server.']);
    exit;
}

// Generate unique filename
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
    $ext = 'jpg';
}
$ownerTag = isset($_SESSION['user_id']) ? strval($_SESSION['user_id']) : 'guest';
$filename = $subDir[0] . '_' . $ownerTag . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
$destPath = $uploadDir . $filename;

if (move_uploaded_file($file['tmp_name'], $destPath)) {
    $url = 'uploads/' . $subDir . '/' . $filename;
    echo json_encode([
        'success' => true,
        'message' => 'File uploaded successfully!',
        'url' => $url
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save file. Check folder permissions.']);
}
