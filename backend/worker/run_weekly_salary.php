<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/money_functions.php';

require_role('worker');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);
    exit;
}

csrf_check();

try {
    $worker_id = current_user_id();
    $week_start = $_POST['week_start'] ?? '';

    // Only the current week: a run for a later week would save 0 and block it.
    if ($week_start !== date('Y-m-d', strtotime('monday this week'))) {
        throw new Exception("The salary can only be run for the current week.");
    }

    $result = calculate_weekly_salary($worker_id, $week_start);

    if (!$result['ok']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $result['error']
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Weekly salary calculated successfully.',
        'data' => [
            'salary' => $result['salary'],
            'moved_to_savings' => $result['moved_to_savings'],
            'taken_from_savings' => $result['taken_from_savings']
        ]
    ]);

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
