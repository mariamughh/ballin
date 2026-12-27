<?php
// The lender's list of workers (Person 4).
// A plain working page, like admin/users.php, until Person 3's design is connected.

require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/functions.php';

require_role('lender');

$workers = get_workers_for_lender();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ballin | Workers</title>
</head>
<body>

    <h1>Workers</h1>
    <p>The stability score shows how steady the last 8 weeks of income were. 100 means the same every week.</p>

    <?php if (count($workers) === 0): ?>
        <p>There are no workers yet.</p>
    <?php else: ?>
        <table border="1" cellpadding="10">
            <tr>
                <th>Name</th>
                <th>Last earning</th>
                <th>Stability score</th>
                <th>Pending requests</th>
                <th></th>
            </tr>
            <?php foreach ($workers as $worker): ?>
                <tr>
                    <td><?= clean($worker['name']) ?></td>
                    <td><?= clean($worker['last_earning'] ?? 'No earnings yet') ?></td>
                    <td><?= clean($worker['score'] ?? 'Not enough data') ?></td>
                    <td><?= clean($worker['pending_requests']) ?></td>
                    <td><a href="worker.php?id=<?= (int) $worker['id'] ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

</body>
</html>
