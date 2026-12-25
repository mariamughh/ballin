<?php

require_once __DIR__ . '/../bills/functions.php';

$worker_id = 2;

$result = add_bill(
    $worker_id,
    'Insufficient Balance Test',
    200,
    '2026-12-24'
);

echo "ADD BILL TEST:\n";
print_r($result);