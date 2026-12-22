# Ballin front end

One folder, no sub-folders. Open `index.html` in a browser (internet needed for Bootstrap, Chart.js and the Cairo font).

Test logins (password `demo1234`, type them in on the login page): ahmed@ballin.app and hassan@ballin.app (workers), layla@ballin.app (lender), admin@ballin.app (Mariam, main admin), yara@ballin.app, esraa@ballin.app and razan@ballin.app (admins). You can also register a new account: it starts empty, with "add your first earning" screens. Each worker sees only their own data.

## Files
- `index.html`, `login.html`, `register.html`: public pages
- `worker-*.html`, `lender-*.html`, `admin-users.html`: the app pages (one file per page)
- `style.css`: all styles
- `app.js`: all JavaScript in one file: the English and Arabic text (data-i="key" in HTML) at the top, then all behaviour, with one section per page
- `avatar.webp`: the purple avatar used everywhere

## Moving to PHP
Each app page already has a sidebar block and a top-bar block: these become `header.php` / `footer.php`.
The pages only show data and send forms. In `app.js`, section 2 (data and money functions) is what the PHP back end replaces.

## Folder layout and PHP
Everything is in one flat folder for now. When the pages move into `pages/` and the styles and scripts into `assets/`, the links in the HTML (`style.css`, `app.js`, `avatar.webp`, the page links) and the PHP include paths must be changed to match.
The dashboard shows 5 unpaid bills and 10 latest earnings, the same as `get_dashboard_data()` in the plan.

To start again with fresh data while building, clear this site's data in the browser (the saved data lives in localStorage under `ballin_store`).
