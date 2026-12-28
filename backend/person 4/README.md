# Person 4 code

These folders go in `backend/person 4/` in the team repo, where the team already keeps Person 4's files. If you move them somewhere else, the `require_once` paths at the top of each file must change.

## Files

| File | What it does |
|---|---|
| `insurance/insurance.php` | `record_insurance_payment()`, called by Person 2's `split_earning()` |
| `lender/stability_score.php` | `calculate_stability_score()` and the weekly totals behind it |
| `lender/functions.php` | `get_workers_for_lender()`, `get_worker_detail()`, `decide_request()` |
| `lender/workers.php`, `lender/worker.php` | Plain lender pages, a backup now that the designed `lender-workers.html` and `lender-worker.html` are connected |
| `lender/decide_request.php` | Handles the Approve and Reject buttons |
| `requests/functions.php` | `create_request()`, `get_requests_for_worker()` |
| `requests/requests_data.php`, `lender/lender_data.php` | The same data as JSON, for Person 3's `fetch()` calls |
| `requests/create_request.php` | Handles the worker's request form |
| `lang/ar.php` | The Arabic texts |
| `database/demo_data.php` | Creates the demo accounts |
| `tests/` | The test checklist with the bug list, and two test files |

## Run it

1. Import `backend/database/schema.sql` into a database named `irregular_income`.
2. Open `backend/person 4/database/demo_data.php` in the browser. It prints the logins. Run it again any time to reset the demo.
3. To run the tests: `php test_stability_score.php` and `php test_person4.php`, inside `tests/`. They only run from the terminal, not in the browser.

## Earnings saved before these files were added

The first version of `record_insurance_payment()` was empty, so older earnings have no insurance row. Resetting the demo data fixes the demo accounts. For other accounts, run this once in phpMyAdmin:

```sql
INSERT INTO insurance_payments (worker_id, earning_id, amount, paid_on)
SELECT t.worker_id, t.source_id, t.amount, DATE(t.created_at)
FROM box_transactions t
JOIN earnings e ON e.id = t.source_id AND e.worker_id = t.worker_id
LEFT JOIN insurance_payments p ON p.earning_id = e.id
WHERE t.box_name = 'insurance' AND t.source_type = 'earning' AND p.id IS NULL;
```

## Choices to confirm with the team

- The demo script creates one admin (`admin@ballin.app`), as in the plan. That admin can add others on the Users page.
- An approved **loan** also adds money to the spending box, the same as an advance. The plan and the site do this. The report mentions advances only.
- The site's extra lending rules (request limits, lender balance, repayment from earnings) are **not** in the PHP. The plan has no repayment, the report puts repayment schedules out of scope, and `schema.sql` has no columns for them.
- The stability score uses the last 8 **finished** weeks. The current week is left out, so an earning added during the demo does not change the score.
- Weeks with no earnings count as 0, but only after the worker's first earning.
