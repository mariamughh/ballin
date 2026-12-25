<?php

require_once __DIR__ . '/../worker/money_functions.php';

$amount = 1000;

$percentages = [
    'spending'  => 40,
    'insurance' => 10,
    'bills'     => 20,
    'savings'   => 20,
    'wages'     => 10
];

$result = calculate_split($amount, $percentages);

echo "Earning: $amount EGP\n";
echo "-------------------------\n";

foreach ($result as $box => $value) {
    echo ucfirst($box) . ": $value EGP\n";
}

echo "-------------------------\n";
echo "Total: " . array_sum($result) . " EGP\n";
