# Test checklist

Tested on 27 December 2026 against the team repo (commit d5966dd) with Person 4's finished files added, with a new database made from `schema.sql` and the demo accounts from `demo_data.php`. The PHP was tested by sending the forms directly, because several screens are not connected to it yet. The dashboard, earnings and lender screens were also opened in Chrome.

**The repo itself still has the first, empty versions of Person 4's files.** Until the finished files are added, rows 11, 17 to 20, 23 and 24 fail there. With the empty version, an earning of 1,000 EGP puts 100 EGP in the insurance box, but `insurance_payments` stays empty and the dashboard shows 0 EGP insurance paid.

- **Pass**: works.
- **Back end only**: the PHP works, but the screen still uses the browser's fake data.
- **Fail**: see the bug number below.
- **Not ready**: a part is missing.

| # | Feature | Result |
|---|---|---|
| 1 | A worker can register | Back end only (bug 6) |
| 2 | A user can log in, and a wrong password is refused | Pass |
| 3 | After login, each role lands on its own page | Pass for worker and admin, fail for lender (bug 3) |
| 4 | Each role sees only its own PHP pages | Pass |
| 5 | The site's HTML pages need a login | Fail (bug 5) |
| 6 | An earning of 1,000 EGP updates the five boxes: 400, 100, 200, 200, 100 | Pass |
| 7 | An earning with a future date is refused | Pass |
| 8 | Percentages save, and a total other than 100 is refused | Back end pass, screen connected but not tried |
| 9 | The weekly salary saves the extra in a good week and uses savings in a slow week | Back end only: the button does not call the PHP (bug 4) |
| 10 | A second salary run in the same week changes nothing | Back end only |
| 11 | Each earning records its insurance share | Pass: the recorded total equals the insurance box |
| 12 | A bill that is overdue or due within 3 days is in the reminders | Back end only |
| 13 | Paying a bill lowers the bills box, and a bill larger than the box is refused | Fail (bug 1) |
| 14 | Paying a helper lowers the wages box, and a payment larger than the box is refused | Fail (bug 1) |
| 15 | Dashboard data: income, boxes, salary, insurance, reminders | Pass |
| 16 | Box history lists every move | Back end pass, screen connected but not tried |
| 17 | A worker sends an advance or loan request and sees its status | Back end only (bug 11) |
| 18 | The lender sees the workers with a stability score | Pass on the plain page (bug 11) |
| 19 | The lender opens a worker and approves or rejects a request | Pass on the plain page (bug 11) |
| 20 | An approved amount is added to the spending box, once only | Pass |
| 21 | The admin can list, add and delete users, and change a role | Pass on the plain PHP page |
| 22 | The admin cannot delete their own account | Pass |
| 23 | Arabic and English switch, with no key missing in `ar.php` | Not ready: `lang/en.php` and `t()` do not exist in PHP yet |
| 24 | The demo data script works on an empty database, and can run twice | Pass |
| 25 | Security: `' OR '1'='1` as the password fails | Pass |
| 26 | Security: a form without the CSRF token is refused | Pass for login and requests, other forms not tried |
| 27 | Every page looks right on a phone | Not tested |
| 28 | The demo was rehearsed twice on the final version | Not done |

## Bugs

**1. Paying a bill or a helper always fails** (Person 1)
- Page: `backend/bills/pay_bill.php` and `backend/wages/pay_helper.php`
- Steps: log in as Ahmed and pay the car licence, 2,600 EGP, with 3,440 EGP in the bills box.
- Expected: "Bill paid successfully!" and the box goes down to 840.
- Actual: "Bill payment failed." The server log says `Call to undefined function debit_box()`.
- Fix, tested on a copy: add this line under the other `require_once` lines in both files:
  `require_once __DIR__ . '/../worker/money_functions.php';`

**2. A worker gets "Not Found" after login**: fixed by the team on 25 December.

**3. A lender gets "Not Found" after login** (Person 1)
- Page: `backend/auth/login.php`
- Steps: log in as Layla.
- Expected: the workers list opens.
- Actual: it goes to `backend/lender/workers.php`, but Person 4's folders are inside `backend/person 4/`.
- Fix, tested on a copy: change `../lender/workers.php` to `../person 4/lender/workers.php`.

**4. The "Run this week's salary" button does not use the PHP** (Person 3)
- Page: `worker-dashboard.html`
- Steps: log in as Ahmed and press the button.
- Expected: it posts `week_start` (this week's Monday) and the CSRF token to `backend/worker/run_weekly_salary.php`, which now exists.
- Actual: nothing is sent. It says "Your salary starts after your first earning."

**5. The site's HTML pages open without a login** (Person 3)
- Page: every `worker-*.html`, `lender-*.html` and `admin-users.html`
- Steps: open `worker-dashboard.html` without logging in.
- Expected: the login page opens.
- Actual: the page opens with fake numbers. The dashboard, earnings and boxes pages now read the PHP after login. Bills, helpers, requests, lender and admin still show fake data.

**6. The register page does not create a real account** (Person 3)
- Page: `register.html`
- Expected: the form posts to `backend/auth/register.php`, with the CSRF token.
- Actual: the account is saved only in the browser, so it cannot log in through the new login page.

**7. The Log in links are broken** (Person 3)
- Page: `index.html`, `about.html`, `contact.html`, `privacy.html`, `forgot.html`, `register.html`
- Steps: press Log in.
- Expected: the login page opens.
- Actual: "Not Found". The links go to `login.html`, which was replaced by `login.php`.

**8. Two PHP redirects go to missing pages** (Person 1)
- Page: `backend/includes/auth_check.php` and `backend/auth/logout.php`
- Steps: open a protected page without logging in, or log out.
- Expected: the login page opens.
- Actual: "Not Found". They go to `/IrregularIncome/auth/login.php` and `backend/pages/login.php`, and neither file exists.

**9. A user changed to worker has no boxes** (Person 1)
- Page: `backend/admin/update_user.php`
- Steps: as admin, change a lender's role to worker.
- Expected: the account gets its default percentages and five empty boxes, as in `register.php`.
- Actual: only the role changes. The code creates no box rows, so `split_earning()` will refuse the worker's first earning. Found by reading the code.

**10. Blank line before `<?php`** (Person 1, Person 2)
- Page: several files, such as `includes/db.php` and `includes/auth_check.php`
- Expected: nothing is printed before the session starts.
- Actual: a blank line is printed first. It works while PHP output buffering is on, and can break login where it is off.
- Fix: delete the empty first line.

**11. The requests and lender screens are not connected** (Person 3)
- Page: `worker-requests.html`, `lender-workers.html` and `lender-worker.html`
- Steps: log in as Ahmed and send a request, then log in as Layla.
- Expected: the request is saved in the database and Layla can approve it.
- Actual: nothing is sent to the PHP, and the screens show fake data.
- Ready to use, inside `backend/person 4/`:
  - `requests/requests_data.php` returns the worker's requests as JSON.
  - `requests/create_request.php` takes `type`, `amount` and `csrf_token`.
  - `lender/lender_data.php` returns the workers list, and `lender_data.php?id=5` returns one worker.
  - `lender/decide_request.php` takes `request_id`, `decision` (approved or rejected) and `csrf_token`.
