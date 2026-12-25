<?php

require_once __DIR__ . '/../includes/db.php';

try {
    $pdo->beginTransaction();

    // Create a new test worker
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password_hash, role)
        VALUES (?, ?, ?, 'worker')
    ");

    $stmt->execute([
        'Clean Salary Test Worker 3',
        'cleansalary4@example.com',
        password_hash('Test123456', PASSWORD_DEFAULT)
    ]);

    $worker_id = $pdo->lastInsertId();

    // Create default box settings
    $stmt = $pdo->prepare("
        INSERT INTO box_settings
        (worker_id, spending_pct, insurance_pct, bills_pct, savings_pct, wages_pct)
        VALUES (?, 40, 10, 20, 20, 10)
    ");

    $stmt->execute([$worker_id]);

    // Create the five boxes
    $boxes = ['spending', 'insurance', 'bills', 'savings', 'wages'];

    $stmt = $pdo->prepare("
        INSERT INTO box_balances (worker_id, box_name, balance)
        VALUES (?, ?, 0.00)
    ");

    foreach ($boxes as $box) {
        $stmt->execute([$worker_id, $box]);
    }

    $pdo->commit();

    echo "Clean test worker created successfully!\n";
    echo "Worker ID: " . $worker_id . "\n";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Error: " . $e->getMessage() . "\n";
}