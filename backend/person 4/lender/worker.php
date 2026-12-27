<?php
// The lender's page for one worker (Person 4).
// A plain working page, like admin/users.php, until Person 3's design is connected.

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/functions.php';

require_role('lender');

$worker = get_worker_detail((int) ($_GET['id'] ?? 0));

if (!$worker) {
    http_response_code(404);
    exit("Worker not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ballin | <?= clean($worker['name']) ?></title>
</head>
<body>

    <p><a href="workers.php">Back to workers</a></p>
    <h1><?= clean($worker['name']) ?></h1>

    <h2>Stability score: <?= clean($worker['score'] ?? 'Not enough data') ?></h2>
    <p>How steady the last 8 weeks of income were. 100 means the same every week.</p>

    <h2>Pending requests</h2>
    <?php if (count($worker['pending_requests']) === 0): ?>
        <p>No pending requests.</p>
    <?php endif; ?>
    <?php foreach ($worker['pending_requests'] as $request): ?>
        <form action="decide_request.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= clean(csrf_token()) ?>">
            <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
            <?= clean(ucfirst($request['type'])) ?>,
            <?= number_format($request['amount'], 2) ?> EGP,
            sent <?= clean(substr($request['created_at'], 0, 10)) ?>
            <button type="submit" name="decision" value="approved">Approve</button>
            <button type="submit" name="decision" value="rejected">Reject</button>
        </form>
    <?php endforeach; ?>

    <h2>Earnings by week</h2>
    <table border="1" cellpadding="10">
        <tr><th>Week starting</th><th>Total (EGP)</th></tr>
        <?php foreach ($worker['weekly_totals'] as $monday => $total): ?>
            <tr><td><?= clean($monday) ?></td><td><?= number_format($total, 2) ?></td></tr>
        <?php endforeach; ?>
    </table>

    <h2>Earnings history</h2>
    <table border="1" cellpadding="10">
        <tr><th>Date</th><th>Amount (EGP)</th><th>Note</th></tr>
        <?php foreach ($worker['earnings'] as $earning): ?>
            <tr>
                <td><?= clean($earning['earned_on']) ?></td>
                <td><?= number_format($earning['amount'], 2) ?></td>
                <td><?= clean($earning['note']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

</body>
</html>
