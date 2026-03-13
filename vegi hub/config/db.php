<?php
/**
 * Database and API bootstrap configuration.
 */

require_once __DIR__ . '/app.php';

date_default_timezone_set(configValue('APP_TIMEZONE', 'Asia/Kolkata'));

defined('DB_HOST') || define('DB_HOST', configValue('DB_HOST', '127.0.0.1'));
defined('DB_PORT') || define('DB_PORT', configValue('DB_PORT', '3306'));
defined('DB_NAME') || define('DB_NAME', configValue('DB_NAME', 'vegihub_db'));
defined('DB_USER') || define('DB_USER', configValue('DB_USER', 'root'));
defined('DB_PASS') || define('DB_PASS', configValue('DB_PASS', ''));

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            $pdo->exec("SET time_zone = '+05:30'");
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database connection failed']);
            exit;
        }
    }
    return $pdo;
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'secure' => boolConfigValue('SESSION_COOKIE_SECURE', requestIsHttps()),
        'samesite' => configValue('SESSION_COOKIE_SAMESITE', 'Lax'),
    ]);
    session_start();
}

applyCommonHeaders();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

