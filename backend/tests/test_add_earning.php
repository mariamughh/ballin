<?php

require_once __DIR__ . '/../includes/security.php';

// Simulate a logged-in test worker
$_SESSION['user_id'] = 5;
$_SESSION['role'] = 'worker';

// Generate a valid CSRF token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Simulate form submission
$_SERVER['REQUEST_METHOD'] = 'POST';

$_POST = [
    'csrf_token' => $_SESSION['csrf_token'],
    'amount' => 1000,
    'earned_on' => date('Y-m-d'),
    'note' => 'Test earning'
];

// Run the actual add_earning handler
require __DIR__ . '/../worker/add_earning.php';

// Check the latest earning
require_once __DIR__ . '/../includes/db.php';

$stmt = $pdo->prepare("
    SELECT id, amount, earned_on, note
    FROM earnings
    WHERE worker_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$stmt->execute([5]);
$earning = $stmt->fetch(PDO::FETCH_ASSOC);

echo "\n\nLATEST EARNING:\n";
print_r($earning);
