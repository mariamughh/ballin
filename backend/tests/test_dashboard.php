<?php

require_once __DIR__ . '/../worker/money_functions.php';

$worker_id = 1;

$result = get_dashboard_data($worker_id);

echo "DASHBOARD TEST:\n";
print_r($result);