<?php

require_once __DIR__ . '/../worker/money_functions.php';

$worker_id = 3;

$result = get_box_history($worker_id);

echo "BOX HISTORY TEST:\n";
print_r($result);

