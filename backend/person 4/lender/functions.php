<?php
// What the lender can see and do (Person 4).

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../worker/money_functions.php';
require_once __DIR__ . '/stability_score.php';

/**
 * Returns every worker with: id, name, last_earning (a date or null),
 * pending_requests (a number) and score (0 to 100, or null for "not enough data").
 */
function get_workers_for_lender()
{
    global $pdo;

    $workers = $pdo->query(
        "SELECT id, name,
                (SELECT MAX(earned_on) FROM earnings WHERE worker_id = users.id) AS last_earning,
                (SELECT COUNT(*) FROM requests
                 WHERE worker_id = users.id AND status = 'pending') AS pending_requests
         FROM users
         WHERE role = 'worker'
         ORDER BY name"
    )->fetchAll();

    foreach ($workers as $i => $worker) {
        $workers[$i]['score'] = calculate_stability_score($worker['id']);
    }

    return $workers;
}

/**
 * Returns everything on the lender's page for one worker, or null if there is
 * no worker with this id: id, name, earnings (newest first), weekly_totals
 * (Monday => total, the last 8 finished weeks), score, requests (all of them,
 * newest first) and pending_requests (only those waiting for a decision).
 */
function get_worker_detail($worker_id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'worker'");
    $stmt->execute([$worker_id]);
    $worker = $stmt->fetch();

    if (!$worker) {
        return null;
    }

    $worker['earnings'] = get_earnings($worker_id)['earnings'];
    $worker['weekly_totals'] = get_worker_weekly_totals($worker_id);
    $worker['score'] = stability_score_from_totals($worker['weekly_totals']);

    $stmt = $pdo->prepare(
        "SELECT id, type, amount, created_at
         FROM requests
         WHERE worker_id = ? AND status = 'pending'
         ORDER BY created_at, id"
    );
    $stmt->execute([$worker_id]);
    $worker['pending_requests'] = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        "SELECT id, type, amount, status, created_at
         FROM requests
         WHERE worker_id = ?
         ORDER BY created_at DESC, id DESC"
    );
    $stmt->execute([$worker_id]);
    $worker['requests'] = $stmt->fetchAll();

    return $worker;
}

/**
 * Approves or rejects a pending request. $decision is 'approved' or 'rejected'.
 *
 * An approved amount goes into the worker's spending box. Both changes are in
 * one database transaction, so either both are saved or neither is.
 */
function decide_request($request_id, $decision, $lender_id)
{
    global $pdo;

    if (!in_array($decision, ['approved', 'rejected'], true)) {
        return ['ok' => false, 'error' => 'Invalid decision.'];
    }

    try {
        $pdo->beginTransaction();

        // FOR UPDATE makes a second lender wait, so a request is never decided twice.
        $stmt = $pdo->prepare(
            "SELECT worker_id, amount, status FROM requests WHERE id = ? FOR UPDATE"
        );
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if (!$request) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Request not found.'];
        }

        if ($request['status'] !== 'pending') {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'This request was already decided.'];
        }

        $stmt = $pdo->prepare(
            "UPDATE requests SET status = ?, lender_id = ?, decided_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$decision, $lender_id, $request_id]);

        if ($decision === 'approved') {
            $credit = credit_box(
                $request['worker_id'],
                'spending',
                $request['amount'],
                'advance',
                $request_id
            );

            if (!$credit['ok']) {
                throw new Exception($credit['error']);
            }
        }

        $pdo->commit();

        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log($e->getMessage());

        return ['ok' => false, 'error' => 'The decision could not be saved.'];
    }
}
