<?php

require_once __DIR__ . '/../includes/db.php';

// Add a new bill
function add_bill($worker_id, $name, $amount, $due_date) {
    global $pdo;

    $name = trim($name);

    if ($name === '') {
        return ['ok' => false, 'error' => 'Bill name is required.'];
    }

    if (!is_numeric($amount) || $amount <= 0) {
        return ['ok' => false, 'error' => 'Amount must be greater than zero.'];
    }

    // The most the name and amount columns can hold.
    if (mb_strlen($name) > 150 || $amount > 99999999.99) {
        return ['ok' => false, 'error' => 'The name or the amount is too large.'];
    }

    // Validate date
    $date = DateTime::createFromFormat('Y-m-d', $due_date);

    if (!$date || $date->format('Y-m-d') !== $due_date) {
        return ['ok' => false, 'error' => 'Invalid due date.'];
    }

    $stmt = $pdo->prepare(
        "INSERT INTO bills (worker_id, name, amount, due_date, status)
         VALUES (?, ?, ?, ?, 'unpaid')"
    );

    $stmt->execute([
        $worker_id,
        $name,
        $amount,
        $due_date
    ]);

    return ['ok' => true, 'id' => $pdo->lastInsertId()];
}


// Get all bills for a worker
function get_bills($worker_id) {
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT * FROM bills
         WHERE worker_id = ?
         ORDER BY due_date ASC"
    );

    $stmt->execute([$worker_id]);

    return $stmt->fetchAll();
}


// Pay a bill
function pay_bill($worker_id, $bill_id) {
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT id, amount, status
         FROM bills
         WHERE id = ? AND worker_id = ?
         LIMIT 1"
    );

    $stmt->execute([$bill_id, $worker_id]);
    $bill = $stmt->fetch();

    if (!$bill) {
        return ['ok' => false, 'error' => 'Bill not found.'];
    }

    if ($bill['status'] !== 'unpaid') {
        return ['ok' => false, 'error' => 'Bill is already paid.'];
    }

    try {
        $pdo->beginTransaction();

        // Person 2's function: deduct money from bills box
        $result = debit_box(
            $worker_id,
            'bills',
            $bill['amount'],
            'bill',
            $bill_id
        );

        if (!$result['ok']) {
            $pdo->rollBack();

            return [
                'ok' => false,
                'error' => $result['error'] ?? 'Not enough money in bills box.',
                'missing' => $result['missing'] ?? 0
            ];
        }

        $stmt = $pdo->prepare(
            "UPDATE bills
             SET status = 'paid', paid_on = CURDATE()
             WHERE id = ? AND worker_id = ? AND status = 'unpaid'"
        );

        $stmt->execute([$bill_id, $worker_id]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Bill could not be updated.');
        }

        $pdo->commit();

        return ['ok' => true];

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        return ['ok' => false, 'error' => 'Bill payment failed.'];
    }
}


// Get overdue bills and bills due within 3 days
function get_bill_reminders($worker_id) {
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT *
         FROM bills
         WHERE worker_id = ?
           AND status = 'unpaid'
           AND due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
         ORDER BY due_date ASC"
    );

    $stmt->execute([$worker_id]);

    return $stmt->fetchAll();
}
