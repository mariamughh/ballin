<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../worker/money_functions.php';

// Only workers can pay their bills
require_role(['worker']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

csrf_check();

$bill_id = filter_input(INPUT_POST, 'bill_id', FILTER_VALIDATE_INT);

if (!$bill_id) {
    http_response_code(400);
    exit("Invalid bill ID.");
}

$result = pay_bill(
    current_user_id(),
    $bill_id
);

if (!$result['ok']) {
    $message = $result['error'];

    if (isset($result['missing']) && $result['missing'] > 0) {
        $message .= " Missing amount: " . $result['missing'] . " EGP.";
    }

    http_response_code(400);
    exit(htmlspecialchars($message));
}

echo "Bill paid successfully!";
