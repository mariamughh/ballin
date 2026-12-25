<?php

require_once __DIR__ . '/../includes/security.php';

// Simulate logged-in worker
$_SESSION['user_id'] = 5;
$_SESSION['role'] = 'worker';

// Generate CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Simulate POST request
$_SERVER['REQUEST_METHOD'] = 'POST';

$_POST = [
    'csrf_token' => $_SESSION['csrf_token'],
    'spending_pct' => 50,
    'insurance_pct' => 10,
    'bills_pct' => 15,
    'savings_pct' => 15,
    'wages_pct' => 10
];

// Run actual handler
require __DIR__ . '/../worker/save_settings.php';
