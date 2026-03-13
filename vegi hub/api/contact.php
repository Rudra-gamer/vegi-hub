<?php
/**
 * Contact Form API - Vegi Hub
 * POST: Save contact message and send email to admin
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) $data = $_POST;

$name    = trim($data['name'] ?? '');
$email   = trim($data['email'] ?? '');
$subject = trim($data['subject'] ?? 'General Inquiry');
$message = trim($data['message'] ?? '');

if (empty($name) || empty($email) || empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Name, email, and message are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

$pdo = getDB();

try {
    $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $email, $subject, $message]);

    // Send notification to admin
    $adminBody = "
    <div style='font-family: Arial, sans-serif; padding: 20px;'>
        <h2 style='color: #10b981;'>🌿 New Contact Message on VegiHub</h2>
        <p><strong>From:</strong> {$name} ({$email})</p>
        <p><strong>Subject:</strong> {$subject}</p>
        <p><strong>Message:</strong></p>
        <div style='padding: 15px; background: #f1f5f9; border-radius: 8px; border-left: 4px solid #10b981;'>
            " . nl2br(htmlspecialchars($message)) . "
        </div>
    </div>";

    $mailSent = sendMail(ADMIN_EMAIL, "VegiHub Contact: {$subject}", $adminBody);

    if (!$mailSent) {
        http_response_code(502);
        echo json_encode([
            'success' => false,
            'message' => 'Message saved, but notification email failed. Please try again later.'
        ]);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Thank you for your message! We\'ll get back to you soon.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to send message. Please try again.']);
}
