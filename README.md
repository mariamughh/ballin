# Ballin

A website that helps workers with an irregular income: every earning is split into five boxes, and the worker takes a steady weekly salary. The pages are HTML, Bootstrap and JavaScript. The data is saved in MySQL through the PHP files in `backend/`.

## Run it

1. Copy this folder into `C:\xampp\htdocs\ballin` and start Apache and MySQL in XAMPP.
2. In phpMyAdmin, create a database named `irregular_income` and import `backend/database/schema.sql`.
3. Open http://localhost/ballin/backend/person%204/database/demo_data.php on the same computer. It creates the demo accounts. Open it again any time to reset them (everyone who is logged in to one must log in again).
4. Open http://localhost/ballin/ (internet is needed for Bootstrap, Chart.js and the Cairo font).

**Your database is older than 28 December 2026?** The `job` column is now in `schema.sql`, and the profile page needs it. Opening `demo_data.php` once adds it. To add it without resetting the demo accounts, run this in phpMyAdmin instead:

```sql
ALTER TABLE users ADD COLUMN IF NOT EXISTS job VARCHAR(100) NOT NULL DEFAULT '';
```

## Demo logins

The password for every account is `demo1234`.

| Email | Role |
|---|---|
| ahmed@ballin.app | worker |
| hassan@ballin.app | worker |
| layla@ballin.app | lender |
| admin@ballin.app | main admin (Mariam) |

Only the main admin can add other admins, on the Users page. You can also register a new worker or lender: the account starts empty.

## Files

- `index.html`, `about.html`, `contact.html`, `privacy.html`, `login.php`, `register.html`, `forgot.html`: public pages. The contact and forgot-password forms do not send anything yet, and they say so.
- `worker-*.html`, `lender-*.html`, `admin-users.html`, `profile.html`: the app pages, which need a login
- `style.css`: all styles
- `app.js`: all JavaScript: the English and Arabic text (data-i="key" in HTML) at the top, then one section per page
- `backend/`: the PHP and `database/schema.sql`. `backend/person 4/` holds insurance, requests, the lender functions, the demo data and the tests.

The browser saves only the language and the light or dark theme.

The time zone is Africa/Cairo. It is set in `backend/includes/db.php` for PHP and MySQL, and in `today()` in `app.js` for the browser.
