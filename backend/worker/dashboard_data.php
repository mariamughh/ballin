<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/money_functions.php';

// Only logged-in workers can access this file
require_role('worker');

// JSON response
header('Content-Type: application/json; charset=utf-8');

try {

    // Get the logged-in worker ID
    $worker_id = current_user_id();

    // Get dashboard data from existing function
    $result = get_dashboard_data($worker_id);

    // Return error if data loading failed
    if (!$result['ok']) {
        http_response_code(500);

        echo json_encode([
            'success' => false,
            'message' => $result['error']
        ]);

        exit;
    }

    // Return dashboard data
    echo json_encode([
        'success' => true,
        'data' => $result
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Could not load dashboard data.'
    ]);
}
