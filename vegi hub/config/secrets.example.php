<?php
/**
 * Copy to config/secrets.local.php and fill with real values.
 * This file should not contain production secrets.
 */

define('APP_ENV', 'production');
define('APP_DEBUG', 'false');
define('APP_URL', 'https://your-domain.example');
define('APP_ALLOWED_ORIGINS', 'https://your-domain.example');
define('APP_TIMEZONE', 'Asia/Kolkata');
define('SESSION_COOKIE_SECURE', 'true');
define('SESSION_COOKIE_SAMESITE', 'Lax');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'vegihub_db');
define('DB_USER', 'vegihub_user');
define('DB_PASS', 'replace-with-strong-db-password');

define('MAIL_FROM', 'yourgmail@gmail.com');
define('MAIL_FROM_NAME', 'VegiHub');
define('ADMIN_EMAIL', 'yourgmail@gmail.com');
define('SITE_NAME', 'VegiHub');
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', '587');
define('SMTP_ENCRYPTION', 'tls');
define('SMTP_USERNAME', 'yourgmail@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');

define('GROQ_API_KEY_FALLBACK', '');
define('GROQ_MODEL', 'llama-3.3-70b-versatile');

define('RAZORPAY_KEY_ID', 'rzp_test_xxxxxxxxxx');
define('RAZORPAY_KEY_SECRET', 'xxxxxxxxxxxxxxxxxxxx');
define('RAZORPAY_CURRENCY', 'INR');
