<?php
/**
 * Mail Configuration - Vegi Hub
 * Uses Gmail SMTP via PHPMailer
 */

require_once __DIR__ . '/app.php';

require_once __DIR__ . '/../vendor/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

defined('MAIL_FROM') || define('MAIL_FROM', configValue('MAIL_FROM', ''));
defined('MAIL_FROM_NAME') || define('MAIL_FROM_NAME', configValue('MAIL_FROM_NAME', 'VegiHub'));
defined('ADMIN_EMAIL') || define('ADMIN_EMAIL', configValue('ADMIN_EMAIL', ''));
defined('SITE_URL') || define('SITE_URL', rtrim(configValue('APP_URL', 'http://localhost'), '/'));
defined('SITE_NAME') || define('SITE_NAME', configValue('SITE_NAME', 'VegiHub'));

defined('SMTP_HOST') || define('SMTP_HOST', configValue('SMTP_HOST', 'smtp.gmail.com'));
defined('SMTP_PORT') || define('SMTP_PORT', configValue('SMTP_PORT', '587'));
defined('SMTP_ENCRYPTION') || define('SMTP_ENCRYPTION', configValue('SMTP_ENCRYPTION', 'tls'));
defined('SMTP_USERNAME') || define('SMTP_USERNAME', configValue('SMTP_USERNAME', ''));
defined('SMTP_PASSWORD') || define('SMTP_PASSWORD', configValue('SMTP_PASSWORD', ''));

function getMailConfigValue(string $name): string
{
    return configValue($name, '');
}

/**
 * Send an email using Gmail SMTP.
 */
function sendMail($to, $subject, $htmlBody) {
    $host = getMailConfigValue('SMTP_HOST');
    $username = getMailConfigValue('SMTP_USERNAME');
    $password = getMailConfigValue('SMTP_PASSWORD');
    $from = getMailConfigValue('MAIL_FROM');
    $replyTo = getMailConfigValue('ADMIN_EMAIL') ?: $from;

    if ($host === '' || $username === '' || $password === '' || $from === '') {
        return false;
    }

    $mailer = new PHPMailer(true);

    try {
        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->SMTPAuth = true;
        $mailer->Username = $username;
        $mailer->Password = $password;
        $mailer->SMTPSecure = getMailConfigValue('SMTP_ENCRYPTION');
        $mailer->Port = (int) (getMailConfigValue('SMTP_PORT') ?: 587);
        $mailer->CharSet = 'UTF-8';

        $mailer->setFrom($from, MAIL_FROM_NAME);
        $mailer->addAddress($to);
        $mailer->addReplyTo($replyTo, SITE_NAME);
        $mailer->isHTML(true);
        $mailer->Subject = $subject;
        $mailer->Body = $htmlBody;

        return $mailer->send();
    } catch (Exception $e) {
        error_log('Mail send failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Send verification email with code and link
 */
function sendVerificationEmail($email, $name, $code, $token) {
    $verifyLink = SITE_URL . "/verify.html?token=" . urlencode($token);
    
    $subject = "Verify Your VegiHub Account";
    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='text-align: center; padding: 20px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 12px 12px 0 0;'>
            <h1 style='color: white; margin: 0;'>VegiHub</h1>
        </div>
        <div style='padding: 30px; background: #f8fafc; border: 1px solid #e2e8f0;'>
            <h2 style='color: #1e293b;'>Hello, {$name}!</h2>
            <p style='color: #475569; font-size: 16px;'>Welcome to VegiHub! Please verify your email address to get started.</p>
            
            <div style='text-align: center; margin: 30px 0;'>
                <p style='color: #64748b; margin-bottom: 8px;'>Your verification code:</p>
                <div style='font-size: 36px; font-weight: bold; color: #10b981; letter-spacing: 8px; padding: 15px; background: white; border-radius: 8px; border: 2px dashed #10b981;'>{$code}</div>
            </div>
            
            <p style='color: #475569; text-align: center;'>Or click the button below:</p>
            <div style='text-align: center; margin: 20px 0;'>
                <a href='{$verifyLink}' style='display: inline-block; padding: 14px 40px; background: #10b981; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px;'>Verify Email Address</a>
            </div>
            
            <p style='color: #94a3b8; font-size: 13px; text-align: center; margin-top: 30px;'>If you didn't create a VegiHub account, please ignore this email.</p>
        </div>
        <div style='text-align: center; padding: 15px; color: #94a3b8; font-size: 12px;'>
            &copy; 2026 VegiHub. All rights reserved.
        </div>
    </div>";

    return sendMail($email, $subject, $body);
}

/**
 * Send password reset email with 6-digit code
 */
function sendPasswordResetEmail($email, $name, $code) {
    $subject = "Your VegiHub Password Reset Code";
    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='text-align: center; padding: 20px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 12px 12px 0 0;'>
            <h1 style='color: white; margin: 0;'>VegiHub</h1>
        </div>
        <div style='padding: 30px; background: #f8fafc; border: 1px solid #e2e8f0;'>
            <h2 style='color: #1e293b;'>Hi, {$name}!</h2>
            <p style='color: #475569; font-size: 16px;'>We received a request to reset your password. Use the code below to set a new one.</p>
            
            <div style='text-align: center; margin: 30px 0;'>
                <p style='color: #64748b; margin-bottom: 8px;'>Your password reset code:</p>
                <div style='font-size: 36px; font-weight: bold; color: #f59e0b; letter-spacing: 8px; padding: 15px; background: white; border-radius: 8px; border: 2px dashed #f59e0b;'>{$code}</div>
            </div>
            
            <p style='color: #94a3b8; font-size: 13px; text-align: center;'>This code expires in 15 minutes. If you didn't request this, please ignore this email.</p>
        </div>
        <div style='text-align: center; padding: 15px; color: #94a3b8; font-size: 12px;'>
            &copy; 2026 VegiHub. All rights reserved.
        </div>
    </div>";

    return sendMail($email, $subject, $body);
}

/**
 * Send order confirmation email
 */
function sendOrderConfirmationEmail($email, $name, $orderId, $total) {
    $subject = "Order Confirmed! #VH-{$orderId}";
    $body = "
    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px;'>
        <div style='text-align: center; padding: 20px; background: linear-gradient(135deg, #10b981, #059669); border-radius: 12px 12px 0 0;'>
            <h1 style='color: white; margin: 0;'>VegiHub</h1>
        </div>
        <div style='padding: 30px; background: #f8fafc; border: 1px solid #e2e8f0;'>
            <h2 style='color: #1e293b;'>Order Confirmed!</h2>
            <p style='color: #475569; font-size: 16px;'>Hi {$name}, your order <strong>#VH-{$orderId}</strong> has been placed successfully!</p>
            
            <div style='text-align: center; margin: 20px 0; padding: 20px; background: white; border-radius: 8px; border: 1px solid #e2e8f0;'>
                <p style='color: #64748b; margin: 0;'>Total Amount</p>
                <p style='font-size: 32px; font-weight: bold; color: #10b981; margin: 5px 0;'>₹{$total}</p>
            </div>
            
            <p style='color: #475569;'>Your fresh vegetables are on their way! You can track your order from your dashboard.</p>
        </div>
        <div style='text-align: center; padding: 15px; color: #94a3b8; font-size: 12px;'>
            &copy; 2026 VegiHub. All rights reserved.
        </div>
    </div>";

    return sendMail($email, $subject, $body);
}
