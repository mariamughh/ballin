<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../worker/money_functions.php';

$worker_id = 7;

$test_earnings = [
    ['2026-11-23', 3000, 'Weekly salary test 1'],
    ['2026-11-30', 1000,  'Weekly salary test 2'],
    ['2026-12-07', 3000, 'Weekly salary test 3'],
    ['2026-12-14', 1000,  'Weekly salary test 4'],
    ['2026-12-21', 1000, 'Weekly salary test 5']
];

try {
    $pdo->beginTransaction();

    // Prevent duplicate test data
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM earnings
        WHERE worker_id = ?
          AND note LIKE 'Weekly salary test %'
    ");
    $stmt->execute([$worker_id]);

    if ((int)$stmt->fetchColumn() > 0) {
        throw new Exception("Test earnings already exist. Nothing was added.");
    }

    foreach ($test_earnings as $earning) {
        [$date, $amount, $note] = $earning;

        $stmt = $pdo->prepare("
            INSERT INTO earnings (worker_id, amount, earned_on, note)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$worker_id, $amount, $date, $note]);

        $earning_id = $pdo->lastInsertId();

        $result = split_earning($worker_id, $earning_id, $amount);

        if (!$result['ok']) {
            throw new Exception($result['error']);
        }
    }

    $pdo->commit();

    echo "Test earnings added successfully!\n";

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Error: " . $e->getMessage() . "\n";
}
