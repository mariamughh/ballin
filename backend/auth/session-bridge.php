<?php

require_once __DIR__ . '/../includes/security.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Not logged in',
        'csrf_token' => csrf_token() // The register form needs it before login.
    ]);

    exit;
}

echo json_encode([
    'success' => true,
    'user' => [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ],
    'csrf_token' => csrf_token()
]);