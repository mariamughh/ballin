<?php

require_once __DIR__ . '/../worker/money_functions.php';

$worker_id = 5;
$week_start = '2026-12-21';

$result = calculate_weekly_salary($worker_id, $week_start);

echo "WEEKLY SALARY TEST:\n";
print_r($result);

echo "\nBOX BALANCES:\n";

$stmt = $pdo->prepare("
    SELECT box_name, balance
    FROM box_balances
    WHERE worker_id = ?
");

$stmt->execute([$worker_id]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $box) {
    echo ucfirst($box['box_name']) . ": "
        . $box['balance'] . " EGP\n";
}