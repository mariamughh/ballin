<?php
// Handles the lender's Approve and Reject buttons (Person 4).
// Form fields: csrf_token, request_id, decision (approved or rejected).

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/functions.php';

require_role('lender');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

csrf_check();

$request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);

if (!$request_id) {
    http_response_code(400);
    exit("Invalid request ID.");
}

$result = decide_request($request_id, $_POST['decision'] ?? '', current_user_id());

if (!$result['ok']) {
    http_response_code(400);
    exit(clean($result['error']));
}

echo "Request " . clean($_POST['decision']) . " successfully!";
echo '<br><a href="workers.php">Back to workers</a>';
