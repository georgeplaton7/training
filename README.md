# training

A collection of self-contained coding practice exercises — small games, UI widgets, and full-stack CRUD apps — written as warm-ups and interview prep.

Each numbered folder is an independent mini-project. There is no shared build system, test runner, or dependency manager: each exercise is meant to be opened and run on its own.

## Layout

```
JS/     Vanilla HTML/CSS/JS exercises (no frameworks, no npm, no bundler).
Php/    PHP backend + vanilla JS frontend. SQLite (or MySQL for one project).
SQL/    PHP-hosted exercises focused on the SQL queries in backend/services.php.
```

## Running an exercise

**JS projects** — open `index.html` in a browser. Done.

**PHP / SQL projects** — from the project root:

```sh
php -S localhost:8000
```

Then open `http://localhost:8000/index.html`. The frontend talks to `backend/api.php` at the same origin.

SQLite DBs live at `backend/data.db` and are created + seeded on first request. To reset:

```sh
rm backend/data.db
```

One project (`Php/54-AnalyticsDashboard`) uses MySQL instead — it connects to `localhost` as `root` with an empty password and creates the `php_analytics_dashboard` database on first request.

## Notes

- Seeded demo users all use `@example.com` emails and the password `Test123`. These are not real credentials.
- `JS/39-expense-tx-table` and `JS/12-expense-tracker` contain proxies to the Expensify public API; the `PARTNER_PASSWORD` in `JS/39-expense-tx-table/index.js` is a placeholder — supply your own if you want to run that one.
- Money is stored as integer cents throughout the PHP projects.
- For deeper architectural notes (backend routing patterns, service layer conventions, frontend config-object pattern), see `CLAUDE.md`.
