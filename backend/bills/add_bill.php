<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/functions.php';

require_role(['worker']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

csrf_check();

$name = trim($_POST['name'] ?? '');
$amount = $_POST['amount'] ?? '';
$due_date = $_POST['due_date'] ?? '';

$result = add_bill(
    current_user_id(),
    $name,
    $amount,
    $due_date
);

if (!$result['ok']) {
    http_response_code(400);
    exit(htmlspecialchars($result['error']));
}

echo "Bill added successfully!";
