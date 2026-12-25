
<?php

require_once __DIR__ . '/../includes/db.php';

// Pay a helper from the wages box
function pay_helper($worker_id, $helper_name, $amount, $note = '') {
    global $pdo;

    $helper_name = trim($helper_name);
    $note = trim($note);

    // Validate helper name
    if ($helper_name === '' || strlen($helper_name) > 100) {
        return [
            'ok' => false,
            'error' => 'Please enter a valid helper name.'
        ];
    }

    // Validate amount
    if (!is_numeric($amount) || $amount <= 0) {
        return [
            'ok' => false,
            'error' => 'Amount must be greater than zero.'
        ];
    }

    if (strlen($note) > 500) {
        return [
            'ok' => false,
            'error' => 'Note is too long.'
        ];
    }

    try {
        $pdo->beginTransaction();

        // Create payment record first to get its ID
        $stmt = $pdo->prepare(
            "INSERT INTO wage_payments
             (worker_id, helper_name, amount, paid_on, note)
             VALUES (?, ?, ?, CURDATE(), ?)"
        );

        $stmt->execute([
            $worker_id,
            $helper_name,
            $amount,
            $note
        ]);

        $payment_id = $pdo->lastInsertId();

        // Deduct money from wages box
        // debit_box() is provided by Person 2
        if (!function_exists('debit_box')) {
            throw new Exception('debit_box() function is not available.');
        }

        $result = debit_box(
            $worker_id,
            'wages',
            $amount,
            'wage',
            $payment_id
        );

        if (!$result['ok']) {
            $pdo->rollBack();

            return [
                'ok' => false,
                'error' => $result['error'] ?? 'Not enough money in wages box.',
                'missing' => $result['missing'] ?? 0
            ];
        }

        $pdo->commit();

        return [
            'ok' => true,
            'id' => $payment_id
        ];

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        return [
            'ok' => false,
            'error' => 'Wage payment failed.'
        ];
    }
}


// Get all wage payments for a worker
function get_wage_payments($worker_id) {
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT id, worker_id, helper_name, amount, paid_on, note
         FROM wage_payments
         WHERE worker_id = ?
         ORDER BY paid_on DESC, id DESC"
    );

    $stmt->execute([$worker_id]);

    return $stmt->fetchAll();
}
