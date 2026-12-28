<?php
// Creates the demo accounts and their data (Person 4).
//
// Run it in the browser on your own computer, or with: php demo_data.php
// It is safe to run again: it deletes the four demo accounts and everything
// that belongs to them, then creates them from the start. Other accounts stay.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../worker/money_functions.php';
require_once __DIR__ . '/../../wages/functions.php';
require_once __DIR__ . '/../requests/functions.php';

// Anyone who opens this page resets the demo, so only this computer may do it.
if (PHP_SAPI !== 'cli' && !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit("Run this script on the computer that has the database.");
}

const DEMO_PASSWORD = 'demo1234';

const DEMO_USERS = [
    'ahmed@ballin.app'  => ['Ahmed', 'worker'],
    'hassan@ballin.app' => ['Hassan', 'worker'],
    'layla@ballin.app'  => ['Layla', 'lender'],
    'admin@ballin.app'  => ['Mariam', 'admin'],
];

// Stops the script when a team function reports an error.
function must_work($result)
{
    if (!$result['ok']) {
        exit("Demo data stopped: " . $result['error'] . "\n");
    }
    return $result;
}

// Creates one account. A worker also gets the default percentages and five
// empty boxes, the same as in auth/register.php.
function create_demo_user($email, $name, $role)
{
    global $pdo;

    $stmt = $pdo->prepare(
        "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$name, $email, password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT), $role]);
    $id = $pdo->lastInsertId();

    if ($role === 'worker') {
        $pdo->prepare("INSERT INTO box_settings (worker_id) VALUES (?)")->execute([$id]);

        $stmt = $pdo->prepare("INSERT INTO box_balances (worker_id, box_name) VALUES (?, ?)");
        foreach (['spending', 'insurance', 'bills', 'savings', 'wages'] as $box) {
            $stmt->execute([$id, $box]);
        }
    }

    return $id;
}

// Adds one finished week: the earning, its split, and that week's salary.
// $weeks_ago is 1 for last week. An amount of 0 is a week with no work.
function add_demo_week($worker_id, $weeks_ago, $amount, $note)
{
    global $pdo;

    $monday = date('Y-m-d', strtotime("monday this week -$weeks_ago weeks"));
    $wednesday = date('Y-m-d', strtotime("$monday +2 days"));
    $sunday = date('Y-m-d', strtotime("$monday +6 days"));

    if ($amount > 0) {
        $stmt = $pdo->prepare(
            "INSERT INTO earnings (worker_id, amount, earned_on, note) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$worker_id, $amount, $wednesday, $note]);
        $earning_id = $pdo->lastInsertId();

        must_work(split_earning($worker_id, $earning_id, $amount));

        // The team's functions save today's date. Move it back to the day of the earning.
        $pdo->prepare("UPDATE insurance_payments SET paid_on = ? WHERE earning_id = ?")
            ->execute([$wednesday, $earning_id]);
        $pdo->prepare(
            "UPDATE box_transactions SET created_at = ?
             WHERE worker_id = ? AND source_type = 'earning' AND source_id = ?"
        )->execute(["$wednesday 18:00:00", $worker_id, $earning_id]);
    }

    must_work(calculate_weekly_salary($worker_id, $monday));

    $pdo->prepare(
        "UPDATE box_transactions SET created_at = ?
         WHERE worker_id = ? AND source_type = 'salary'
           AND source_id = (SELECT id FROM weekly_salaries WHERE worker_id = ? AND week_start = ?)"
    )->execute(["$sunday 20:00:00", $worker_id, $worker_id, $monday]);
}

// A database made before the job column was in schema.sql gets it here.
$pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS job VARCHAR(100) NOT NULL DEFAULT ''");

// 1. Delete the old demo accounts. The database deletes their other rows with them.
$stmt = $pdo->prepare("DELETE FROM users WHERE email = ?");
foreach (array_keys(DEMO_USERS) as $email) {
    $stmt->execute([$email]);
}

// 2. Create the accounts.
$ids = [];
foreach (DEMO_USERS as $email => [$name, $role]) {
    $ids[$name] = create_demo_user($email, $name, $role);
}

// 3. Ahmed, a taxi driver: eight weeks that go up and down, oldest first.
$ahmed_weeks = [
    [3000, 'Holiday trips'],
    [1000, 'Slow week'],
    [2800, 'Wedding hire'],
    [1200, 'Hotel transfers'],
    [3200, 'Airport runs'],
    [900, 'Car in the garage'],
    [3000, 'Weekend trips'],
    [1100, 'Evening shifts'],
];
foreach ($ahmed_weeks as $i => [$amount, $note]) {
    add_demo_week($ids['Ahmed'], 8 - $i, $amount, $note);
}

// 4. Hassan, a carpenter: paid in lumps when a job is finished.
$hassan_weeks = [
    [2000, 'Bookshelf'],
    [4500, 'Bedroom set'],
    [0, ''],
    [3800, 'Office desks'],
    [0, ''],
    [5200, 'Wardrobe order'],
    [1500, 'Door frames'],
    [3000, 'Kitchen cabinets'],
];
foreach ($hassan_weeks as $i => [$amount, $note]) {
    add_demo_week($ids['Hassan'], 8 - $i, $amount, $note);
}

// 5. Two bills and one pending request for Ahmed, one helper payment for Hassan.
must_work(add_bill($ids['Ahmed'], 'Car licence', 2600, date('Y-m-d', strtotime('-3 days'))));
must_work(add_bill($ids['Ahmed'], 'Garage rent', 900, date('Y-m-d', strtotime('+2 days'))));
must_work(create_request($ids['Ahmed'], 'advance', 1500));
must_work(pay_helper($ids['Hassan'], 'Karim', 300, 'Help with the kitchen cabinets'));

// 6. Show the logins.
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}
echo "Demo data created. The password for every account is " . DEMO_PASSWORD . "\n\n";
foreach (DEMO_USERS as $email => [$name, $role]) {
    echo str_pad($name, 8) . str_pad($role, 8) . $email . "\n";
}
