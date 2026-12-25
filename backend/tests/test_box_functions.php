
<?php
require_once __DIR__ . '/../worker/money_functions.php';

$worker_id = 5;

// Test credit_box: Add 500 EGP to spending
$credit = credit_box(
    $worker_id,
    'spending',
    500,
    'earning',
    1
);

echo "CREDIT TEST:\n";
print_r($credit);

// Test debit_box: Withdraw 200 EGP from spending
$debit = debit_box(
    $worker_id,
    'spending',
    200,
    'salary',
    1
);

echo "\nDEBIT TEST:\n";
print_r($debit);

// Check final balance
$stmt = $pdo->prepare("
    SELECT balance
    FROM box_balances
    WHERE worker_id = ? AND box_name = 'spending'
");

$stmt->execute([$worker_id]);
$balance = $stmt->fetchColumn();

echo "\nFinal spending balance: $balance EGP\n";


echo "\nINSUFFICIENT BALANCE TEST:\n";

$result = debit_box(
    $worker_id,
    'spending',
    1000,
    'salary',
    2
);

print_r($result);

// Check balance again
$stmt = $pdo->prepare("
    SELECT balance
    FROM box_balances
    WHERE worker_id = ? AND box_name = 'spending'
");

$stmt->execute([$worker_id]);
$balance = $stmt->fetchColumn();

echo "\nSpending balance after failed withdrawal: $balance EGP\n";
