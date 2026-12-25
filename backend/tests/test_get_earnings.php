<?php

require_once __DIR__ . '/../worker/money_functions.php';

$worker_id = 1;

$result = get_earnings($worker_id);

echo "EARNINGS TEST:\n";
print_r($result);