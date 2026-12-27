<?php
// Sends the logged-in worker's bills, earliest due date first, as JSON.
// It works like worker/dashboard_data.php, so app.js can load it with fetch().

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/functions.php';

require_role('worker');

header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'success' => true,
    'data' => get_bills(current_user_id())
]);
