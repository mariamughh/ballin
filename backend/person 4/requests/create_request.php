<?php
// Handles the worker's "New request" form (Person 4).
// Form fields: csrf_token, type (advance or loan), amount.

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/functions.php';

require_role('worker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

csrf_check();

$result = create_request(
    current_user_id(),
    $_POST['type'] ?? '',
    $_POST['amount'] ?? ''
);

if (!$result['ok']) {
    http_response_code(400);
    exit(clean($result['error']));
}

echo "Request sent successfully!";
