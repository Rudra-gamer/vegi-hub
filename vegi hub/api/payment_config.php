<?php
/**
 * Payment configuration status for frontend gating.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/razorpay.php';

echo json_encode([
    'success' => true,
    'online_enabled' => isRazorpayConfigured(),
    'cod_enabled' => true,
    'message' => isRazorpayConfigured()
        ? 'Online payments available.'
        : 'Online payments are temporarily unavailable. Cash on Delivery is still available.'
]);
