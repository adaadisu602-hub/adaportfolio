<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

verifyCsrf();

// Rate limit: max 5 messages per 10 minutes per IP
checkRateLimit('contact', 5, 600);

$name    = sanitize($_POST['name'] ?? '');
$email   = sanitize($_POST['email'] ?? '');
$phone   = sanitize($_POST['phone'] ?? '');
$subject = sanitize($_POST['subject'] ?? 'General Inquiry');
$message = sanitize($_POST['message'] ?? '');
$service = sanitize($_POST['service'] ?? '');

if (!$name || !$email || !$message) {
    jsonResponse(false, 'Name, email, and message are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Please enter a valid email address.');
}

if (strlen($message) < 10) {
    jsonResponse(false, 'Message is too short.');
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';

try {
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO messages (sender_name, sender_email, sender_phone, subject, message, service_type, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $email, $phone, $subject, $message, $service, $ip]);
    $msgId = $db->lastInsertId();

    addNotification('message', (int)$msgId,
        "New message from $name",
        substr($message, 0, 100) . (strlen($message) > 100 ? '...' : '')
    );

    jsonResponse(true, 'Your message has been sent! I will get back to you soon.');
} catch (Exception $e) {
    jsonResponse(false, 'Failed to send message. Please try again.');
}
