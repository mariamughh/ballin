<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

// Only logged-in workers can access this file
require_role('worker');

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method not allowed.");
}

// Check CSRF token
csrf_check();

$worker_id = current_user_id();

try {

    // Get percentages from the form
    $percentages = [
        'spending_pct' => $_POST['spending_pct'] ?? null,
        'insurance_pct' => $_POST['insurance_pct'] ?? null,
        'bills_pct' => $_POST['bills_pct'] ?? null,
        'savings_pct' => $_POST['savings_pct'] ?? null,
        'wages_pct' => $_POST['wages_pct'] ?? null
    ];

    // Validate that all values are numeric and non-negative
    foreach ($percentages as $name => $value) {

        if (
            $value === null ||
            !is_numeric($value) ||
            !is_finite((float)$value) ||
            (float)$value < 0
        ) {
            throw new Exception("Invalid percentage: " . $name);
        }
    }

    // Check that the total equals 100
    $total = array_sum(array_map('floatval', $percentages));

    if (abs($total - 100) > 0.000001) {
        throw new Exception("The total percentages must equal 100%.");
    }

    // Save settings
    $stmt = $pdo->prepare("
        INSERT INTO box_settings (
            worker_id,
            spending_pct,
            insurance_pct,
            bills_pct,
            savings_pct,
            wages_pct
        )
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            spending_pct = VALUES(spending_pct),
            insurance_pct = VALUES(insurance_pct),
            bills_pct = VALUES(bills_pct),
            savings_pct = VALUES(savings_pct),
            wages_pct = VALUES(wages_pct)
    ");

    $stmt->execute([
        $worker_id,
        $percentages['spending_pct'],
        $percentages['insurance_pct'],
        $percentages['bills_pct'],
        $percentages['savings_pct'],
        $percentages['wages_pct']
    ]);

    echo "Settings saved successfully!";

} catch (Throwable $e) {

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
    http_response_code(400);
}

echo "Error: " . $e->getMessage();
}
