<?php
// Tests insurance, requests and the lender functions on the real database.
// Run: php test_person4.php
// It creates its own test accounts and deletes them at the end.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this test from the terminal.");
}

require_once __DIR__ . '/../lender/functions.php';
require_once __DIR__ . '/../requests/functions.php';

$failed = 0;

function check($name, $actual, $expected)
{
    global $failed;
    if ($actual === $expected) {
        echo "PASS  $name\n";
    } else {
        $failed++;
        echo "FAIL  $name: expected " . json_encode($expected) . ', got ' . json_encode($actual) . "\n";
    }
}

function delete_test_users()
{
    global $pdo;
    $pdo->exec("DELETE FROM users WHERE email IN ('p4worker@example.com', 'p4lender@example.com')");
}

function add_test_user($email, $role)
{
    global $pdo;
    $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES ('P4 test', ?, 'x', ?)")
        ->execute([$email, $role]);
    return (int) $pdo->lastInsertId();
}

function add_test_earning($worker_id, $amount, $date)
{
    global $pdo;
    $pdo->prepare("INSERT INTO earnings (worker_id, amount, earned_on) VALUES (?, ?, ?)")
        ->execute([$worker_id, $amount, $date]);
    $id = (int) $pdo->lastInsertId();
    split_earning($worker_id, $id, $amount);
    return $id;
}

function spending_balance($worker_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT balance FROM box_balances WHERE worker_id = ? AND box_name = 'spending'");
    $stmt->execute([$worker_id]);
    return $stmt->fetchColumn();
}

delete_test_users();
$worker = add_test_user('p4worker@example.com', 'worker');
$lender = add_test_user('p4lender@example.com', 'lender');
$pdo->prepare("INSERT INTO box_settings (worker_id) VALUES (?)")->execute([$worker]);
foreach (['spending', 'insurance', 'bills', 'savings', 'wages'] as $box) {
    $pdo->prepare("INSERT INTO box_balances (worker_id, box_name) VALUES (?, ?)")->execute([$worker, $box]);
}

// Insurance
check('new worker has no score', calculate_stability_score($worker), null);
$earning = add_test_earning($worker, 1000, date('Y-m-d'));
$stmt = $pdo->prepare("SELECT amount FROM insurance_payments WHERE earning_id = ?");
$stmt->execute([$earning]);
check('an earning of 1,000 creates one insurance row of 100', $stmt->fetchAll(PDO::FETCH_COLUMN), ['100.00']);
add_test_earning($worker, 333.33, date('Y-m-d'));
$stmt = $pdo->prepare(
    "SELECT (SELECT SUM(amount) FROM insurance_payments WHERE worker_id = ?),
            (SELECT balance FROM box_balances WHERE worker_id = ? AND box_name = 'insurance')"
);
$stmt->execute([$worker, $worker]);
check('recorded insurance equals the insurance box', $stmt->fetch(PDO::FETCH_NUM), ['133.33', '133.33']);
check('a 0 share is accepted and records nothing', record_insurance_payment($worker, $earning, 0), true);
check('a wrong earning id returns false', record_insurance_payment($worker, 0, 100), false);

// Stability score: 3000, 1000, 3000, 1000 in the last four finished weeks
foreach ([3000, 1000, 3000, 1000] as $i => $amount) {
    add_test_earning($worker, $amount, date('Y-m-d', strtotime('monday this week -' . (4 - $i) . ' weeks')));
}
check('score from the database is 50', calculate_stability_score($worker), 50);

// Requests
check('a wrong type is refused', create_request($worker, 'gift', 100)['ok'], false);
foreach (['0', '-5', 'abc', '', '0.001', '1e12'] as $bad) {
    check("amount '$bad' is refused", create_request($worker, 'loan', $bad)['ok'], false);
}
$first = create_request($worker, 'advance', '250.50')['id'];
$second = create_request($worker, 'loan', 100)['id'];
$list = get_requests_for_worker($worker);
check('a new request is pending', $list[1]['status'], 'pending');
check('newest request is first', (int) $list[0]['id'], (int) $second);

// Lender
$detail = get_worker_detail($worker);
check('worker page has two pending requests', count($detail['pending_requests']), 2);
check('worker page has six earnings', count($detail['earnings']), 6);
check('worker page score', $detail['score'], 50);
check('a lender id is not a worker', get_worker_detail($lender), null);
$row = array_values(array_filter(get_workers_for_lender(), fn ($w) => (int) $w['id'] === $worker))[0];
check('workers list shows the last earning', $row['last_earning'], date('Y-m-d'));
check('workers list shows the score', $row['score'], 50);

// Decisions. Spending starts at 40% of 9,000 plus 133.33 of 333.33 = 3,733.33.
check('a wrong decision is refused', decide_request($first, 'maybe', $lender)['ok'], false);
check('an unknown request is refused', decide_request(0, 'approved', $lender)['ok'], false);
check('approve works', decide_request($first, 'approved', $lender)['ok'], true);
check('the amount is in the spending box', spending_balance($worker), '3983.83');
check('approving twice is refused', decide_request($first, 'approved', $lender)['ok'], false);
check('and does not add the money twice', spending_balance($worker), '3983.83');
check('reject works', decide_request($second, 'rejected', $lender)['ok'], true);
check('a rejected request adds nothing', spending_balance($worker), '3983.83');
$list = get_requests_for_worker($worker);
check('worker sees approved and rejected', [$list[1]['status'], $list[0]['status']], ['approved', 'rejected']);
check('the decision time is saved', $list[1]['decided_at'] !== null, true);

// If the box cannot be credited, the request must stay pending.
$third = create_request($worker, 'advance', 75)['id'];
$pdo->prepare("DELETE FROM box_balances WHERE worker_id = ? AND box_name = 'spending'")->execute([$worker]);
check('approve fails without a spending box', decide_request($third, 'approved', $lender)['ok'], false);
check('and the request is still pending', get_requests_for_worker($worker)[0]['status'], 'pending');

delete_test_users();

echo $failed === 0 ? "\nAll tests passed.\n" : "\n$failed test(s) failed.\n";
exit($failed === 0 ? 0 : 1);
