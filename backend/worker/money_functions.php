<?php

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../bills/functions.php';
require_once __DIR__ . '/../person 4/insurance/insurance.php';

function calculate_split($amount, $percentages) {

    $split = [];

    foreach ($percentages as $box => $percentage) {
        $split[$box] = round($amount * $percentage / 100, 2);
    }

    // Handle rounding differences
    $difference = round($amount - array_sum($split), 2);

    $split['spending'] += $difference;

    return $split;
}


function credit_box($worker_id, $box_name, $amount, $source_type, $source_id) {
    global $pdo;

    $started_transaction = false;

    try {
        if (!is_numeric($amount) || $amount <= 0) {
            throw new Exception("Amount must be greater than zero.");
        }

        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $started_transaction = true;
        }

        // Check that the box exists and lock its row
        $stmt = $pdo->prepare("
            SELECT balance
            FROM box_balances
            WHERE worker_id = ? AND box_name = ?
            FOR UPDATE
        ");

        $stmt->execute([$worker_id, $box_name]);
        $box = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$box) {
            throw new Exception("Box not found.");
        }

        // Add money to the box
        $stmt = $pdo->prepare("
            UPDATE box_balances
            SET balance = balance + ?
            WHERE worker_id = ? AND box_name = ?
        ");

        $stmt->execute([$amount, $worker_id, $box_name]);

        // Record the transaction
        $stmt = $pdo->prepare("
            INSERT INTO box_transactions
            (worker_id, source_type, source_id, box_name, amount, direction)
            VALUES (?, ?, ?, ?, ?, 'in')
        ");

        $stmt->execute([
            $worker_id,
            $source_type,
            $source_id,
            $box_name,
            $amount
        ]);

        if ($started_transaction) {
            $pdo->commit();
        }

        return [
            'ok' => true,
            'error' => null,
            'missing' => 0
        ];

    } catch (Throwable $e) {

        if ($started_transaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return [
            'ok' => false,
            'error' => $e->getMessage(),
            'missing' => 0
        ];
    }
}


function debit_box($worker_id, $box_name, $amount, $source_type, $source_id) {
    global $pdo;

    $started_transaction = false;

    try {
        if (!is_numeric($amount) || $amount <= 0) {
            throw new Exception("Amount must be greater than zero.");
        }

        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $started_transaction = true;
        }

        // Check the box balance and lock its row
        $stmt = $pdo->prepare("
            SELECT balance
            FROM box_balances
            WHERE worker_id = ? AND box_name = ?
            FOR UPDATE
        ");

        $stmt->execute([$worker_id, $box_name]);
        $box = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$box) {
            throw new Exception("Box not found.");
        }

        $balance = (float)$box['balance'];
        $amount = (float)$amount;

        // Check if there is enough money
        if ($balance < $amount) {

            if ($started_transaction) {
                $pdo->rollBack();
            }

            return [
                'ok' => false,
                'error' => "Insufficient balance.",
                'missing' => round($amount - $balance, 2)
            ];
        }

        // Subtract money from the box
        $stmt = $pdo->prepare("
            UPDATE box_balances
            SET balance = balance - ?
            WHERE worker_id = ? AND box_name = ?
        ");

        $stmt->execute([$amount, $worker_id, $box_name]);

        // Record the transaction
        $stmt = $pdo->prepare("
            INSERT INTO box_transactions
            (worker_id, source_type, source_id, box_name, amount, direction)
            VALUES (?, ?, ?, ?, ?, 'out')
        ");

        $stmt->execute([
            $worker_id,
            $source_type,
            $source_id,
            $box_name,
            $amount
        ]);

        if ($started_transaction) {
            $pdo->commit();
        }

        return [
            'ok' => true,
            'error' => null,
            'missing' => 0
        ];

    } catch (Throwable $e) {

        if ($started_transaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return [
            'ok' => false,
            'error' => $e->getMessage(),
            'missing' => 0
        ];
    }
}


function split_earning($worker_id, $earning_id, $amount) {
    global $pdo;

    $started_transaction = false;

    try {
        if (!is_numeric($amount) || $amount <= 0) {
            throw new Exception("Earning amount must be greater than zero.");
        }

        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $started_transaction = true;
        }

        // Get the worker's box percentages
        $stmt = $pdo->prepare("
            SELECT spending_pct, insurance_pct, bills_pct,
                   savings_pct, wages_pct
            FROM box_settings
            WHERE worker_id = ?
        ");

        $stmt->execute([$worker_id]);
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$settings) {
            throw new Exception("Box settings not found.");
        }

        // Prepare percentages
        $percentages = [
            'spending' => $settings['spending_pct'],
            'insurance' => $settings['insurance_pct'],
            'bills' => $settings['bills_pct'],
            'savings' => $settings['savings_pct'],
            'wages' => $settings['wages_pct']
        ];

        // Calculate the split
        $split = calculate_split($amount, $percentages);

        // Add each amount to its box
        foreach ($split as $box_name => $box_amount) {

            if ($box_amount > 0) {
                $result = credit_box(
                    $worker_id,
                    $box_name,
                    $box_amount,
                    'earning',
                    $earning_id
                );

                if (!$result['ok']) {
                    throw new Exception($result['error']);
                }
            }
        }

        // Record the insurance payment when Person 4's function is available
        if (function_exists('record_insurance_payment')) {

            $insurance_result = record_insurance_payment(
                $worker_id,
                $earning_id,
                $split['insurance']
            );

            if ($insurance_result === false) {
                throw new Exception("Insurance payment recording failed.");
            }
        }

        if ($started_transaction) {
            $pdo->commit();
        }

        return [
            'ok' => true,
            'error' => null,
            'split' => $split
        ];

    } catch (Throwable $e) {

        if ($started_transaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return [
            'ok' => false,
            'error' => $e->getMessage(),
            'split' => []
        ];
    }
}


function calculate_weekly_salary($worker_id, $week_start) {
    global $pdo;

    $started_transaction = false;

    try {
        // Validate the week start date
        $date = DateTime::createFromFormat('!Y-m-d', $week_start);

        if (!$date || $date->format('Y-m-d') !== $week_start) {
            throw new Exception("Invalid week start date.");
        }

        // Week must start on Monday
        if ((int)$date->format('N') !== 1) {
            throw new Exception("Week must start on Monday.");
        }

        $week_end = (clone $date)->modify('+7 days')->format('Y-m-d');
        // Get the worker's first earning week
$stmt = $pdo->prepare("
    SELECT MIN(earned_on)
    FROM earnings
    WHERE worker_id = ?
");

$stmt->execute([$worker_id]);
$first_earning_date = $stmt->fetchColumn();

if ($first_earning_date) {
    $first_date = new DateTime($first_earning_date);
    $first_week_start = (clone $first_date)
        ->modify('monday this week')
        ->format('Y-m-d');
} else {
    $first_week_start = $week_start;
}

if ($week_start < $first_week_start) {
    throw new Exception("No earnings available for this week.");
}

        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $started_transaction = true;
        }

        // Check whether salary was already calculated
        $stmt = $pdo->prepare("
            SELECT id
            FROM weekly_salaries
            WHERE worker_id = ? AND week_start = ?
            FOR UPDATE
        ");

        $stmt->execute([$worker_id, $week_start]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            throw new Exception("Weekly salary already calculated.");
        }

        // Get current week's spending income
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(amount), 0)
            FROM box_transactions
            WHERE worker_id = ?
              AND box_name = 'spending'
              AND direction = 'in'
              AND source_type = 'earning'
              AND source_id IN (
    SELECT id
    FROM earnings
    WHERE worker_id = ?
      AND earned_on >= ?
      AND earned_on < ?
)
        ");

        $stmt->execute([
    $worker_id,
    $worker_id,
    $week_start,
    $week_end
]);
        $current_spending = (float)$stmt->fetchColumn();

        // Get spending income for the previous four weeks
      // Get spending income for the previous four weeks
$stmt = $pdo->prepare("
    SELECT
        weeks.week_start AS previous_week_start,
        COALESCE(SUM(bt.amount), 0) AS weekly_spending
    FROM (
        SELECT DATE_SUB(?, INTERVAL 1 WEEK) AS week_start
        UNION ALL
        SELECT DATE_SUB(?, INTERVAL 2 WEEK)
        UNION ALL
        SELECT DATE_SUB(?, INTERVAL 3 WEEK)
        UNION ALL
        SELECT DATE_SUB(?, INTERVAL 4 WEEK)
    ) AS weeks
    LEFT JOIN earnings e
        ON e.worker_id = ?
       AND e.earned_on >= weeks.week_start
       AND e.earned_on < DATE_ADD(weeks.week_start, INTERVAL 7 DAY)
    LEFT JOIN box_transactions bt
        ON bt.worker_id = e.worker_id
       AND bt.source_id = e.id
       AND bt.source_type = 'earning'
       AND bt.box_name = 'spending'
       AND bt.direction = 'in'
    WHERE weeks.week_start >= ?
    GROUP BY weeks.week_start
    ORDER BY weeks.week_start DESC
");

$stmt->execute([
    $week_start,
    $week_start,
    $week_start,
    $week_start,
    $worker_id,
    $first_week_start
]);

$previous_weeks = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate target salary
        if (count($previous_weeks) === 0) {

            // First week: salary equals current spending
            $target_salary = $current_spending;

        } else {

            $total = 0;

            foreach ($previous_weeks as $week) {
                $total += (float)$week['weekly_spending'];
            }

            $target_salary = round(
                $total / count($previous_weeks),
                2
            );
        }

        // Insert weekly salary record
        $stmt = $pdo->prepare("
            INSERT INTO weekly_salaries
            (worker_id, week_start, salary_amount,
             moved_to_savings, taken_from_savings)
            VALUES (?, ?, ?, 0, 0)
        ");

        $stmt->execute([
            $worker_id,
            $week_start,
            $target_salary
        ]);

        $salary_id = $pdo->lastInsertId();

        $moved_to_savings = 0;
        $taken_from_savings = 0;
        $actual_salary = $target_salary;

        // First week has no transfers
        if (count($previous_weeks) > 0) {

            // If current spending is higher than target salary
            if ($current_spending > $target_salary) {

                $extra = round(
                    $current_spending - $target_salary,
                    2
                );

                // Move extra from spending to savings
                $result = debit_box(
                    $worker_id,
                    'spending',
                    $extra,
                    'salary',
                    $salary_id
                );

                if (!$result['ok']) {
                    throw new Exception($result['error']);
                }

                $result = credit_box(
                    $worker_id,
                    'savings',
                    $extra,
                    'salary',
                    $salary_id
                );

                if (!$result['ok']) {
                    throw new Exception($result['error']);
                }

                $moved_to_savings = $extra;

            // If current spending is lower than target salary
            } elseif ($current_spending < $target_salary) {

                $shortage = round(
                    $target_salary - $current_spending,
                    2
                );

                // Get available savings
                $stmt = $pdo->prepare("
                    SELECT balance
                    FROM box_balances
                    WHERE worker_id = ?
                      AND box_name = 'savings'
                    FOR UPDATE
                ");

                $stmt->execute([$worker_id]);
                $available = (float)$stmt->fetchColumn();

                // Take only the amount available
                $amount_to_take = min($shortage, $available);

                if ($amount_to_take > 0) {

                    // Debit savings
                    $result = debit_box(
                        $worker_id,
                        'savings',
                        $amount_to_take,
                        'salary',
                        $salary_id
                    );

                    if (!$result['ok']) {
                        throw new Exception($result['error']);
                    }

                    // Credit spending exactly once
                    $result = credit_box(
                        $worker_id,
                        'spending',
                        $amount_to_take,
                        'salary',
                        $salary_id
                    );

                    if (!$result['ok']) {
                        throw new Exception($result['error']);
                    }
                }

                $taken_from_savings = $amount_to_take;

                // Actual salary cannot exceed available money
                $actual_salary = round(
                    $current_spending + $taken_from_savings,
                    2
                );
            }
        }

        // Update weekly salary record
        $stmt = $pdo->prepare("
            UPDATE weekly_salaries
            SET salary_amount = ?,
                moved_to_savings = ?,
                taken_from_savings = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $actual_salary,
            $moved_to_savings,
            $taken_from_savings,
            $salary_id
        ]);

        if ($started_transaction) {
            $pdo->commit();
        }

        return [
            'ok' => true,
            'error' => null,
            'salary' => $actual_salary,
            'moved_to_savings' => $moved_to_savings,
            'taken_from_savings' => $taken_from_savings
        ];

    } catch (Throwable $e) {

        if ($started_transaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return [
            'ok' => false,
            'error' => $e->getMessage(),
            'salary' => 0,
            'moved_to_savings' => 0,
            'taken_from_savings' => 0
        ];
    }
}

function get_box_history($worker_id) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("
            SELECT
                box_name,
                amount,
                direction,
                source_type,
                source_id,
                created_at
            FROM box_transactions
            WHERE worker_id = ?
            ORDER BY created_at DESC, id DESC
            LIMIT 30
        ");

        $stmt->execute([$worker_id]);

        return [
            'ok' => true,
            'error' => null,
            'transactions' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ];

    } catch (Throwable $e) {
        return [
            'ok' => false,
            'error' => $e->getMessage(),
            'transactions' => []
        ];
    }
}

function get_earnings($worker_id) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("
            SELECT earned_on, amount, note
            FROM earnings
            WHERE worker_id = ?
            ORDER BY earned_on DESC, id DESC
        ");

        $stmt->execute([$worker_id]);

        return [
            'ok' => true,
            'error' => null,
            'earnings' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ];

    } catch (Throwable $e) {
        return [
            'ok' => false,
            'error' => $e->getMessage(),
            'earnings' => []
        ];
    }
}

function get_dashboard_data($worker_id) {
    global $pdo;

    try {
        // 1. Get total income
        $stmt = $pdo->prepare("\n            SELECT COALESCE(SUM(amount), 0)\n            FROM earnings\n            WHERE worker_id = ?\n        ");
        $stmt->execute([$worker_id]);
        $total_income = (float)$stmt->fetchColumn();


        // 2. Get income this week (Monday to Sunday)
        $stmt = $pdo->prepare("\n            SELECT COALESCE(SUM(amount), 0)\n            FROM earnings\n            WHERE worker_id = ?\n              AND earned_on >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)\n              AND earned_on < DATE_ADD(\n                  DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY),\n                  INTERVAL 7 DAY\n              )\n        ");
        $stmt->execute([$worker_id]);
        $income_this_week = (float)$stmt->fetchColumn();


        // 3. Get the five box balances
        $stmt = $pdo->prepare("\n            SELECT box_name, balance\n            FROM box_balances\n            WHERE worker_id = ?\n        ");
        $stmt->execute([$worker_id]);

        $box_balances = [
            'spending' => 0.00,
            'insurance' => 0.00,
            'bills' => 0.00,
            'savings' => 0.00,
            'wages' => 0.00
        ];

        while ($box = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $box_balances[$box['box_name']] = (float)$box['balance'];
        }

        // 3.5 Get box percentages from database
        $stmt = $pdo->prepare("
            SELECT spending_pct, insurance_pct, bills_pct,
                   savings_pct, wages_pct
            FROM box_settings
            WHERE worker_id = ?
        ");

        $stmt->execute([$worker_id]);
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$settings) {
            throw new Exception("Box settings not found.");
        }

        $box_percentages = [
            'spending' => (float)$settings['spending_pct'],
            'insurance' => (float)$settings['insurance_pct'],
            'bills' => (float)$settings['bills_pct'],
            'savings' => (float)$settings['savings_pct'],
            'wages' => (float)$settings['wages_pct']
        ];

        // 3.6 Get box transaction history
        $box_history = get_box_history($worker_id);

        if (!$box_history['ok']) {
            throw new Exception($box_history['error']);
        }


        // 4. Get this week's salary
        $stmt = $pdo->prepare("\n            SELECT salary_amount\n            FROM weekly_salaries\n            WHERE worker_id = ?\n              AND week_start = DATE_SUB(\n                  CURDATE(),\n                  INTERVAL WEEKDAY(CURDATE()) DAY\n              )\n            LIMIT 1\n        ");
        $stmt->execute([$worker_id]);
        $weekly_salary = (float)($stmt->fetchColumn() ?: 0);


        // 5. Get total insurance paid
        $stmt = $pdo->prepare("\n            SELECT COALESCE(SUM(amount), 0)\n            FROM insurance_payments\n            WHERE worker_id = ?\n        ");
        $stmt->execute([$worker_id]);
        $total_insurance_paid = (float)$stmt->fetchColumn();


        // 6. Get weekly earnings for the last 8 weeks
        // Include weeks with zero income so the chart always has 8 weeks.
        $this_monday = new DateTime('monday this week');
        $eight_weeks_ago = (clone $this_monday)->modify('-7 weeks');
        $next_monday = (clone $this_monday)->modify('+7 days');

        $stmt = $pdo->prepare("\n            SELECT\n                DATE_SUB(earned_on, INTERVAL WEEKDAY(earned_on) DAY) AS week_start,\n                COALESCE(SUM(amount), 0) AS total\n            FROM earnings\n            WHERE worker_id = ?\n              AND earned_on >= ?\n              AND earned_on < ?\n            GROUP BY week_start\n            ORDER BY week_start ASC\n        ");
        $stmt->execute([
            $worker_id,
            $eight_weeks_ago->format('Y-m-d'),
            $next_monday->format('Y-m-d')
        ]);
        $weekly_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $weekly_totals = [];
        foreach ($weekly_rows as $row) {
            $weekly_totals[$row['week_start']] = (float)$row['total'];
        }

        $weekly_earnings = [];
        for ($i = 0; $i < 8; $i++) {
            $week_date = (clone $eight_weeks_ago)->modify("+$i weeks");
            $week_start = $week_date->format('Y-m-d');

            $weekly_earnings[] = [
                'week_start' => $week_start,
                'total' => $weekly_totals[$week_start] ?? 0.00
            ];
        }


        // 7. Get the latest 10 earnings
        $stmt = $pdo->prepare("\n            SELECT earned_on, amount, note\n            FROM earnings\n            WHERE worker_id = ?\n            ORDER BY earned_on DESC, id DESC\n            LIMIT 10\n        ");
        $stmt->execute([$worker_id]);
        $latest_earnings = $stmt->fetchAll(PDO::FETCH_ASSOC);


        // 8. Get the next 5 unpaid bills
        $all_bills = get_bills($worker_id);
        $unpaid_bills = array_filter($all_bills, function ($bill) {
            return isset($bill['status']) && $bill['status'] === 'unpaid';
        });
        $upcoming_bills = array_slice(array_values($unpaid_bills), 0, 5);


        // 9. Count overdue bills and bills due within 3 days
        $bill_reminders = get_bill_reminders($worker_id);
        $bill_reminders_count = count($bill_reminders);


        return [
            'ok' => true,
            'error' => null,
            'total_income' => $total_income,
            'income_this_week' => $income_this_week,
            'box_balances' => $box_balances,
            'box_percentages' => $box_percentages,
            'box_history' => $box_history['transactions'],
            'weekly_salary' => $weekly_salary,
            'total_insurance_paid' => $total_insurance_paid,
            'weekly_earnings' => $weekly_earnings,
            'latest_earnings' => $latest_earnings,
            'upcoming_bills' => $upcoming_bills,
            'bill_reminders_count' => $bill_reminders_count
        ];

    } catch (Throwable $e) {
        return [
            'ok' => false,
            'error' => $e->getMessage()
        ];
    }
}
