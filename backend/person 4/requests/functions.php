<?php
// Advance and loan requests, worker side (Person 4).

require_once __DIR__ . '/../../includes/db.php';

/**
 * Saves a new request with status pending.
 * $type is 'advance' or 'loan'.
 */
function create_request($worker_id, $type, $amount)
{
    global $pdo;

    if (!in_array($type, ['advance', 'loan'], true)) {
        return ['ok' => false, 'error' => 'Choose an advance or a loan.'];
    }

    // The amount column is DECIMAL(10,2), so 99,999,999.99 is the most it can hold.
    $amount = is_numeric($amount) ? round((float) $amount, 2) : 0;
    if ($amount <= 0 || $amount > 99999999.99) {
        return ['ok' => false, 'error' => 'Enter a valid amount greater than zero.'];
    }

    $stmt = $pdo->prepare(
        "INSERT INTO requests (worker_id, type, amount, status)
         VALUES (?, ?, ?, 'pending')"
    );
    $stmt->execute([$worker_id, $type, $amount]);

    return ['ok' => true, 'id' => $pdo->lastInsertId()];
}

/**
 * Returns all requests of one worker, newest first.
 */
function get_requests_for_worker($worker_id)
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT id, type, amount, status, created_at, decided_at
         FROM requests
         WHERE worker_id = ?
         ORDER BY created_at DESC, id DESC"
    );
    $stmt->execute([$worker_id]);

    return $stmt->fetchAll();
}
