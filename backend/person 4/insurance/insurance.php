<?php
// Insurance functions (Person 4).

require_once __DIR__ . '/../../includes/db.php';

/**
 * Records the insurance taken from one earning, with today's date.
 *
 * It does not change any box balance, because split_earning() already adds
 * the insurance part to the insurance box.
 *
 * $amount is the insurance share, not the full earning.
 * Example: for an earning of 1,000 EGP at 10%, pass 100.
 *
 * Returns true, or false if the row could not be saved. split_earning()
 * undoes the whole earning when it gets false.
 */
function record_insurance_payment($worker_id, $earning_id, $amount)
{
    global $pdo;

    // A worker who set insurance to 0% has nothing to record.
    if ($amount <= 0) {
        return true;
    }

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO insurance_payments (worker_id, earning_id, amount, paid_on)
             VALUES (?, ?, ?, CURDATE())"
        );
        $stmt->execute([$worker_id, $earning_id, $amount]);

        return true;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return false;
    }
}
