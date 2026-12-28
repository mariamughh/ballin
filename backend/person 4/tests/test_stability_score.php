<?php
// Tests the score formula with fixed numbers. Run: php test_stability_score.php
// It only reads fixed numbers, but the files it loads connect to the database.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this test from the terminal.");
}

require __DIR__ . '/../lender/stability_score.php';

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

// The formula
check('same income every week gives 100', stability_score_from_totals([2000, 2000, 2000, 2000]), 100);
check('up and down income gives 50', stability_score_from_totals([3000, 1000, 3000, 1000]), 50);
check('3 weeks is not enough data', stability_score_from_totals([2000, 2000, 2000]), null);
check('average of 0 gives 0', stability_score_from_totals([0, 0, 0, 0]), 0);
check('score never goes below 0', stability_score_from_totals([8000, 0, 0, 0, 0, 0, 0, 0]), 0);

// Grouping by week. Today is Tuesday 2026-12-22, so this week began on 2026-12-21.
$today = '2026-12-22';

check('no earnings gives no weeks', get_weekly_totals([], $today), []);

check('Monday and Sunday are the same week, empty weeks count as 0', get_weekly_totals([
    ['earned_on' => '2026-11-23', 'amount' => 500],  // Monday
    ['earned_on' => '2026-11-29', 'amount' => 700],  // Sunday of the same week
    ['earned_on' => '2026-11-30', 'amount' => 900],  // Monday of the next week
], $today), ['2026-11-23' => 1200, '2026-11-30' => 900, '2026-12-07' => 0, '2026-12-14' => 0]);

check('this week is left out', get_weekly_totals([
    ['earned_on' => '2026-12-20', 'amount' => 800],  // last Sunday
    ['earned_on' => '2026-12-21', 'amount' => 300],  // this Monday
], $today), ['2026-12-14' => 800]);

check('only the last 8 finished weeks count', get_weekly_totals([
    ['earned_on' => '2026-10-25', 'amount' => 999],  // Sunday, 9 weeks ago
    ['earned_on' => '2026-10-26', 'amount' => 100],  // Monday, 8 weeks ago
], $today), [
    '2026-10-26' => 100, '2026-11-02' => 0, '2026-11-09' => 0, '2026-11-16' => 0,
    '2026-11-23' => 0, '2026-11-30' => 0, '2026-12-07' => 0, '2026-12-14' => 0,
]);

// The database returns DECIMAL amounts as text, so this test uses text too.
check('dates to score, all together', stability_score_from_totals(get_weekly_totals([
    ['earned_on' => '2026-11-24', 'amount' => '3000.00'],
    ['earned_on' => '2026-12-01', 'amount' => '1000.00'],
    ['earned_on' => '2026-12-08', 'amount' => '3000.00'],
    ['earned_on' => '2026-12-15', 'amount' => '1000.00'],
], $today)), 50);

echo $failed === 0 ? "\nAll tests passed.\n" : "\n$failed test(s) failed.\n";
exit($failed === 0 ? 0 : 1);
