
<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/money_functions.php';

// Only logged-in workers can access this file
require_role('worker');

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method not allowed.");
}

// Check CSRF token
csrf_check();

$worker_id = current_user_id();

try {

    // Get form data
    $amount = $_POST['amount'] ?? '';
    $earned_on = $_POST['earned_on'] ?? '';
    $note = trim($_POST['note'] ?? '');

    // Validate amount
    if (!is_numeric($amount) || $amount <= 0) {
        throw new Exception("Amount must be greater than zero.");
    }

    // Validate date format
    if (!is_string($earned_on)) {
    throw new Exception("Invalid earning date.");
}

$date = DateTime::createFromFormat('!Y-m-d', $earned_on);

if (!$date || $date->format('Y-m-d') !== $earned_on) {
    throw new Exception("Invalid earning date.");
}

    // Date cannot be in the future
    if ($earned_on > date('Y-m-d')) {
        throw new Exception("Earning date cannot be in the future.");
    }

    // Start database transaction
    $pdo->beginTransaction();

    // Insert earning
    $stmt = $pdo->prepare("
        INSERT INTO earnings (worker_id, amount, earned_on, note)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $worker_id,
        $amount,
        $earned_on,
        $note
    ]);

    // Get the new earning ID
    $earning_id = $pdo->lastInsertId();

    // Split the earning into the five boxes
    $result = split_earning(
        $worker_id,
        $earning_id,
        $amount
    );

    // Stop if splitting failed
    if (!$result['ok']) {
        throw new Exception($result['error']);
    }

    // Save everything
    $pdo->commit();

    echo "Earning added and split successfully!";

} catch (Throwable $e) {

    // Undo everything if something failed
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);
    echo "Error: " . $e->getMessage();
}
