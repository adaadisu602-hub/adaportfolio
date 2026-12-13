<?php
// config.php already starts the session with correct cookie params.
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Regenerate a fresh CSRF token on each request
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
echo json_encode(['token' => $_SESSION['csrf_token']]);
