<?php
/**
 * Razorpay Configuration - Vegi Hub
 */

require_once __DIR__ . '/app.php';

defined('RAZORPAY_KEY_ID') || define('RAZORPAY_KEY_ID', configValue('RAZORPAY_KEY_ID', ''));
defined('RAZORPAY_KEY_SECRET') || define('RAZORPAY_KEY_SECRET', configValue('RAZORPAY_KEY_SECRET', ''));
defined('RAZORPAY_CURRENCY') || define('RAZORPAY_CURRENCY', configValue('RAZORPAY_CURRENCY', 'INR'));

function isRazorpayConfigured(): bool
{
    return RAZORPAY_KEY_ID !== '' &&
        RAZORPAY_KEY_SECRET !== '' &&
        strpos(RAZORPAY_KEY_ID, 'XXXXXXXX') === false &&
        strpos(RAZORPAY_KEY_SECRET, 'XXXXXXXX') === false;
}
