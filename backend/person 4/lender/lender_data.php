<?php
// Sends the lender's data as JSON (Person 4), so app.js can load it with fetch().
// lender_data.php        the list of workers
// lender_data.php?id=5   everything about worker 5

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/functions.php';

require_role('lender');

header('Content-Type: application/json; charset=utf-8');

$data = isset($_GET['id'])
    ? get_worker_detail((int) $_GET['id'])
    : get_workers_for_lender();

if ($data === null) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Worker not found.']);
    exit;
}

echo json_encode(['success' => true, 'data' => $data]);
