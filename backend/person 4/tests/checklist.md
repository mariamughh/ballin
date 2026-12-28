# Test checklist

Tested on 28 December 2026 on main (commit 139e511) with the fixes of that day added, with a new database made from `schema.sql` and the demo accounts from `demo_data.php`. The forms were sent to the PHP directly, and the main screens were also opened in Chrome. It ran on Linux with MariaDB, not on XAMPP.

| # | Feature | Result |
|---|---|---|
| 1 | A worker can register | Pass |
| 2 | A user can log in, and a wrong password is refused | Pass |
| 3 | After login, each role lands on its own page | Pass |
| 4 | Each role sees only its own data (PHP) | Pass |
| 5 | The site's app pages need a login | Pass |
| 6 | An earning of 1,000 EGP updates the five boxes: 400, 100, 200, 200, 100 | Pass |
| 7 | An earning with a future date is refused | Pass |
| 8 | Percentages save, and a total other than 100 is refused | Pass |
| 9 | The weekly salary saves the extra in a good week and uses savings in a slow week | Pass for a slow week. A good week: pass on 27 december, not repeated |
| 10 | A second salary run in the same week changes nothing | Pass |
| 11 | Each earning records its insurance share | Pass |
| 12 | A bill that is overdue or due within 3 days is in the reminders | Pass on 27 December, not repeated |
| 13 | Paying a bill lowers the bills box, and a bill larger than the box is refused | Pass |
| 14 | Paying a helper lowers the wages box, and a payment larger than the box is refused | Pass |
| 15 | Dashboard data: income, boxes, salary, insurance, reminders | Pass |
| 16 | Box history lists every move | Pass |
| 17 | A worker sends an advance or loan request and sees its status | Pass |
| 18 | The lender sees the workers with a stability score | Pass |
| 19 | The lender opens a worker and approves or rejects a request | Pass |
| 20 | An approved amount is added to the spending box, once only | Pass |
| 21 | The admin can list, add and delete users, and change a role | Pass |
| 22 | The admin cannot delete their own account | Pass |
| 23 | Arabic and English switch | Pass on the screens tried. The site uses the texts in `app.js`; `ar.php` is not used by any page |
| 24 | The demo data script works on an empty database, and can run twice | Pass |
| 25 | Security: `' OR '1'='1` as the password fails | Pass |
| 26 | Security: a form without the CSRF token is refused | Pass for the 8 worker and profile forms |
| 27 | Every page looks right on a phone | Not tested |
| 28 | The demo was rehearsed twice on the final version | Not done |
| 29 | A deleted user is logged out at once, and a changed role works at once | Pass |
| 30 | The salary is refused for any week other than the current one | Pass |
| 31 | A profile name longer than 100 characters is refused | Pass |
| 32 | A changed name shows on the other pages | Pass |
| 33 | If the data cannot be loaded, the dashboard, earnings and boxes pages show no numbers | Pass |
| 34 | The test files cannot be opened in the browser | Pass |

## Bugs

All 11 bugs from the 27 December list are fixed:

| # | Bug | Fixed |
|---|---|---|
| 1 | Paying a bill or a helper always failed | 27 December |
| 2 | A worker got "Not Found" after login | 25 December |
| 3 | A lender got "Not Found" after login | 27 December |
| 4 | The weekly salary button did not use the PHP | 28 December |
| 5 | The app pages opened without a login | 27 and 28 December (the profile page was the last one) |
| 6 | The register page did not create a real account | 28 December |
| 7 | The Log in links were broken | 27 December |
| 8 | Two PHP redirects went to missing pages | 27 December |
| 9 | A user changed to worker had no boxes | 28 December (`backend/admin/api.php`) |
| 10 | Blank line before `<?php` | 28 December |
| 11 | The requests and lender screens were not connected | 27 December |

## Still open

- The contact and forgot-password forms do not send anything. They now say so.
- `lang/ar.php` is not used by any page.
