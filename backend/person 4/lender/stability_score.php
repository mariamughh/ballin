<?php
// Stability score functions (Person 4).
// The score says how steady a worker's income is: 100 = the same every week.

require_once __DIR__ . '/../../includes/db.php';

/**
 * Returns the worker's score from 0 to 100, or null for "not enough data".
 */
function calculate_stability_score($worker_id)
{
    return stability_score_from_totals(get_worker_weekly_totals($worker_id));
}

/**
 * Reads the worker's earnings and returns the weekly totals behind the score.
 */
function get_worker_weekly_totals($worker_id)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT earned_on, amount FROM earnings WHERE worker_id = ?");
    $stmt->execute([$worker_id]);

    return get_weekly_totals($stmt->fetchAll(), date('Y-m-d'));
}

/**
 * Adds up earnings per week (Monday to Sunday), oldest week first.
 *
 * It covers the last 8 finished weeks. The current week is left out, because
 * a half-finished week would make a steady worker look unsteady.
 * Weeks with no earnings count as 0, but only from the worker's first earning
 * onward, so a new worker is not punished for weeks before they joined.
 *
 * $earnings: a list of rows like ['earned_on' => '2026-12-01', 'amount' => 500]
 * $today:    a date like '2026-12-22'
 *
 * Returns the total of each week, with the Monday as the key:
 * ['2026-12-07' => 1200, '2026-12-14' => 900]
 */
function get_weekly_totals($earnings, $today)
{
    if (count($earnings) === 0) {
        return [];
    }

    // Find the Monday of the worker's first week.
    $first_date = min(array_column($earnings, 'earned_on'));
    $first_monday = date('Y-m-d', strtotime('monday this week', strtotime($first_date)));

    // Start every week at 0, from 8 weeks ago up to last week.
    $this_monday = strtotime('monday this week', strtotime($today));
    $totals = [];
    for ($i = 8; $i >= 1; $i--) {
        $monday = date('Y-m-d', strtotime("-$i weeks", $this_monday));
        if ($monday >= $first_monday) {
            $totals[$monday] = 0;
        }
    }

    // Add each earning to its week. Earnings outside these weeks are skipped.
    foreach ($earnings as $earning) {
        $monday = date('Y-m-d', strtotime('monday this week', strtotime($earning['earned_on'])));
        if (isset($totals[$monday])) {
            $totals[$monday] += $earning['amount'];
        }
    }

    return $totals;
}

/**
 * The formula: 100 - (standard deviation / average * 100), kept from 0 to 100
 * and rounded to a whole number. Returns null with fewer than 4 weeks.
 */
function stability_score_from_totals($weekly_totals)
{
    $weeks = count($weekly_totals);
    if ($weeks < 4) {
        return null;
    }

    $average = array_sum($weekly_totals) / $weeks;
    if ($average == 0) {
        return 0;
    }

    // Standard deviation: how far the weeks usually are from the average.
    // We divide by the number of weeks (n, not n - 1).
    $sum_of_squares = 0;
    foreach ($weekly_totals as $total) {
        $sum_of_squares += ($total - $average) ** 2;
    }
    $spread = sqrt($sum_of_squares / $weeks);

    $score = 100 - ($spread / $average * 100);
    return (int) round(max(0, min(100, $score)));
}
