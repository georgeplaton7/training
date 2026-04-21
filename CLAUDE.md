# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Repository purpose

This is a personal training/practice repo of self-contained coding exercises. Each top-level folder holds a family of challenges; each numbered subfolder is an independent mini-project (no shared build, no shared dependencies). There is no repo-wide package manager, test runner, linter, or CI.

Top-level split:
- `JS/` — vanilla HTML/CSS/JS exercises (games, UI widgets, small apps). No frameworks, no npm, no bundler. Usually just `index.html`, one JS file, one CSS file. See `JS/01-MemoryCardGame/challenge.txt` for the style of constraint these are written under ("Vanilla HTML, CSS, and JavaScript only. No jQuery, no frameworks, no libraries, no npm. Just open index.html in a browser.").
- `Php/` — PHP backend + vanilla JS frontend full-stack exercises. Each project has `index.html`, `app.js`, `styles.css`, and a `backend/` folder with PHP API + SQLite (or MySQL) DB.
- `SQL/` — PHP-hosted exercises focused on SQL queries. Same shape as `Php/` projects but the interesting logic lives in the SQL written inside `backend/services.php`.

Projects are numbered (e.g. `31-orderSubmissionSystem`, `54-AnalyticsDashboard`). The same number across `JS/` and `Php/` is usually the same challenge solved in different stacks (e.g. `JS/54-analytics-dashboard` ↔ `Php/54-AnalyticsDashboard`).

## Running projects

### JS/ projects
Open `index.html` directly in a browser. No server needed unless the project contains a `proxy.php` / `proxy.js` (a couple do — e.g. `JS/39-expense-tx-table`, `JS/12-expense-tracker` — for proxying to external APIs and bypassing CORS).

### Php/ and SQL/ projects
Run PHP's built-in server from the project root:
```
php -S localhost:8000
```
Then open `http://localhost:8000/index.html`. The frontend's `app.js` calls `backend/api.php` at the same origin. `SQL/1.1-Expense-Report-Summary/start.sh` is the canonical startup script (and shows the optional `rm -rf data.db` reset trick, commented out).

### Resetting database state
- SQLite (most `Php/` and all `SQL/` projects): `rm backend/data.db` — it will be recreated and reseeded on the next request.
- MySQL (only `Php/54-AnalyticsDashboard` uses MySQL; see `backend/db.php`): drop/recreate the `php_analytics_dashboard` database. The schema is created on first request via `CREATE TABLE IF NOT EXISTS`.

There is no test suite. Verify behavior by exercising the UI in the browser.

## Backend architecture (PHP projects)

Most `Php/` and `SQL/` projects share one recurring shape — understanding it once applies to ~all of them:

**Entry point: `backend/api.php`**
- Requires `db.php` and the per-resource service files (e.g. `transactions-service.php`, `categories-service.php`).
- Initializes the DB connection with `$db = initDb()` (or `initializeDatabase()`), which also creates tables and seeds on first call.
- Sets CORS + JSON headers, handles `OPTIONS` preflight.
- Routes requests and delegates to service functions, then calls a local `respond($data)` helper that converts `['error' => ...]` returns into non-2xx responses.

**Routing styles — two patterns coexist** (often in the same file):
1. **`cmd=` query-string dispatch** (older/simpler): a big `switch ($_GET['cmd'])` maps string constants like `ROUTE_GET_TRANSACTIONS` to service functions. See `Php/54-AnalyticsDashboard/backend/api.php`, `SQL/1.1-Expense-Report-Summary/backend/api.php`.
2. **Path-based dispatch** (newer): uses `$_SERVER['PATH_INFO']` or `parse_url(... PHP_URL_PATH)` + `str_contains` / `preg_match` checks against `/api/<resource>`. See `Php/55-DoubleEntryLedger/backend/api.php`, `Php/56-AuthSystem/backend/api.php`. Requires hitting URLs like `backend/api.php/api/login`.

When adding routes to an existing project, follow whichever style the file already uses rather than mixing.

**Service layer: `backend/<resource>-service.php`**
- Procedural PHP (free functions, not classes). The OOP exception is `Php/31-orderSubmissionSystem`, which uses an `spl_autoload_register` namespace autoloader and Controller/Service/Repository classes in `order/`, `orderItem/`, `product/`.
- Functions take `PDO $db` as the first arg and return arrays (success) or `['error' => '...']` (failure).
- SQL is written inline with prepared statements.

**DB layer: `backend/db.php`**
- `initDb()` is idempotent (guarded by a module-level `$db`) and handles: connecting, `PRAGMA foreign_keys = ON` for SQLite, creating tables with `IF NOT EXISTS`, and seeding via per-table `seedXTable()` functions guarded by `SELECT COUNT(*)` checks so reseeding is safe across requests.
- Money is stored as integer cents (`amount_cents`, `balance_cents`, `budget_monthly_cents`, etc.) — never floats. Frontend has `centsToDollars()` helpers.
- Status/role/type enums are stored as uppercase TEXT (`'DRAFT'`, `'APPROVED'`, `'USER'`, `'ADMIN'`, `'CHECKING'`, etc.).

**PHP is share-nothing per request** (see the long comment in `SQL/1.1-Expense-Report-Summary/backend/db.php`): each HTTP request spawns a fresh process under `php -S`, so there is no connection pooling and the `$db` singleton is per-request only. File-based SQLite is the default because in-memory would require reseeding on every request.

## Frontend architecture (Php/ and SQL/ projects)

Vanilla JS — no build step, no modules (script loaded with `<script src="app.js" defer>`). `app.js` is usually a single file that:
- Defines a base URL constant like `const URL = "http://localhost:8000/backend/api.php?cmd=";` (for `cmd=`-routed backends) or calls fetch with path-style URLs (for path-routed backends).
- Often defines a config object keyed by DOM container id (e.g. the `TABLES` object in `Php/54-AnalyticsDashboard/app.js`) that maps a tab → `{ apiCmd, tableHeaders, tableRows }`, then a single render function loops through it. This is the main "clever" pattern — prefer extending that object over writing bespoke per-tab code.
- Uses `fetch` + template literals to build HTML; no framework, no virtual DOM.

## Snake game has multiple versions

`JS/03-snake-game/` contains `v2/`, `v3/`, `v4/` subfolders — iterative rewrites of the same challenge. Each is self-contained. When asked to modify "the snake game," confirm which version.
