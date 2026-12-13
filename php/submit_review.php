<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

verifyCsrf();

// Rate limit: max 3 reviews per 10 minutes per IP
checkRateLimit('review', 3, 600);

$name   = sanitize($_POST['name'] ?? '');
$email  = sanitize($_POST['email'] ?? '');
$role   = sanitize($_POST['role'] ?? '');
$rating = (int)($_POST['rating'] ?? 5);
$text   = sanitize($_POST['review'] ?? '');

if (!$name || !$text) {
    jsonResponse(false, 'Name and review text are required.');
}

if ($rating < 1 || $rating > 5) $rating = 5;

try {
    $db = getDB();
    $stmt = $db->prepare("
        INSERT INTO reviews (reviewer_name, reviewer_email, reviewer_role, rating, review_text)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $email, $role, $rating, $text]);
    $revId = $db->lastInsertId();

    addNotification('review', (int)$revId,
        "New review from $name",
        "Rating: $rating/5 — " . substr($text, 0, 80)
    );

    jsonResponse(true, 'Thank you for your review! It will appear after approval.');
} catch (Exception $e) {
    jsonResponse(false, 'Failed to submit review. Please try again.');
}
