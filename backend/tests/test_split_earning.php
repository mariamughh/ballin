
<?php
require_once __DIR__ . '/../worker/money_functions.php';

$worker_id = 5;
$earning_id = 3;
$amount = 1000;

// Test split_earning
$result = split_earning($worker_id, $earning_id, $amount);

echo "SPLIT EARNING TEST:\n";
print_r($result);

// Get all box balances
$stmt = $pdo->prepare("
    SELECT box_name, balance
    FROM box_balances
    WHERE worker_id = ?
    ORDER BY FIELD(
        box_name,
        'spending',
        'insurance',
        'bills',
        'savings',
        'wages'
    )
");

$stmt->execute([$worker_id]);
$boxes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "\nBOX BALANCES:\n";

foreach ($boxes as $box) {
    echo ucfirst($box['box_name']) . ": "
        . $box['balance'] . " EGP\n";
}
