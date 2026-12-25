<?php

require_once __DIR__ . '/../worker/money_functions.php';
require_once __DIR__ . '/../bills/functions.php';

$worker_id = 1;
$bill_id = 2;

$result = pay_bill($worker_id, $bill_id);

echo "PAY BILL TEST:\n";
print_r($result);