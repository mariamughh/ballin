<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Invalid request method.");
}

// Check CSRF protection
csrf_check();

// Get form data
$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

// Validate inputs
if ($name === '' || mb_strlen($name) > 100) {
    http_response_code(400);
    exit("Invalid name.");
}

// The email column holds at most 150 characters.
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    http_response_code(400);
    exit("Invalid email address.");
}

if (strlen($password) < 8) {
    http_response_code(400);
    exit("Password must be at least 8 characters.");
}

if (!in_array($role, ['worker', 'lender'], true)) {
    http_response_code(400);
    exit("Invalid role.");
}

try {

    // Check if email already exists
    $stmt = $pdo->prepare(
        "SELECT id FROM users WHERE email = ?"
    );

    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        http_response_code(409);
        exit("Email already registered.");
    }

    // Hash password
    $password_hash = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Start database transaction
    $pdo->beginTransaction();

    // Insert user
    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role)
         VALUES (?, ?, ?, ?)"
    );

    $stmt->execute([
        $name,
        $email,
        $password_hash,
        $role
    ]);

    $worker_id = $pdo->lastInsertId();

    // Create default boxes for workers
    if ($role === 'worker') {

        $stmt = $pdo->prepare(
            "INSERT INTO box_settings
            (worker_id, spending_pct, insurance_pct,
             bills_pct, savings_pct, wages_pct)
            VALUES (?, 40, 10, 20, 20, 10)"
        );

        $stmt->execute([$worker_id]);

        $boxes = [
            'spending',
            'insurance',
            'bills',
            'savings',
            'wages'
        ];

        $stmt = $pdo->prepare(
            "INSERT INTO box_balances
            (worker_id, box_name, balance)
            VALUES (?, ?, 0)"
        );

        foreach ($boxes as $box) {
            $stmt->execute([$worker_id, $box]);
        }
    }

    // Save everything
    $pdo->commit();

    // Log the new user in, the same way as login.php
    session_regenerate_id(true);
    $_SESSION['user_id'] = $worker_id;
    $_SESSION['name'] = $name;
    $_SESSION['role'] = $role;
    $_SESSION['email'] = $email;

    echo "Registration successful!";

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e->getCode() === '23000') {
        http_response_code(409);
        exit("Email already registered.");
    }

    error_log($e->getMessage());
    http_response_code(500);
    exit("Registration failed. Please try again.");

}
