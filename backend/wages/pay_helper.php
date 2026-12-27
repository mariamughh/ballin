
<?php

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../worker/money_functions.php';

require_role(['worker']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

// Check CSRF token
csrf_check();

// Get form data
$helper_name = trim($_POST['helper_name'] ?? '');
$amount = $_POST['amount'] ?? '';
$note = trim($_POST['note'] ?? '');

// Pay helper
$result = pay_helper(
    current_user_id(),
    $helper_name,
    $amount,
    $note
);

// Check result
if (!$result['ok']) {

    $message = $result['error'];

    if (!empty($result['missing'])) {
        $message .= " Missing amount: "
            . $result['missing'] . " EGP.";
    }

    http_response_code(400);
    exit(htmlspecialchars($message));
}

echo "Helper payment completed successfully!";
