<?php
declare(strict_types=1);

/**
 * --- DB CONNECTION: TWO OPTIONS ---
 *
 * In-memory:  new PDO('sqlite::memory:')
 *   - Recreated every request (php -S spawns a fresh process each time)
 *   - Must run schema + seed on every request
 *   - No cleanup needed
 *
 * File-based: new PDO('sqlite:' . __DIR__ . '/../data.db')
 *   - Persists between requests -- seed once, query many times
 *   - Use IF NOT EXISTS on CREATE TABLE
 *   - Guard seed with a row count check so you don't double-insert
 *   - Delete data.db to reset
 *   - You can inspect it: sqlite3 data.db "SELECT * FROM employees;"
 *
 * For this challenge: file-based is better. You'll call api.php multiple
 * times (page load, sort, filter) and don't want to re-seed each time.
 */

// Reuse the same connection within a single request.
// PHP is share-nothing: each HTTP request = fresh process, so this
// is per-request only. No connection pooling needed.
$__dbInstance = null; // This is per request re-created.

function getDatabase(): PDO
{
    global $__dbInstance;
    if ($__dbInstance !== null) {
        return $__dbInstance;
    }

    $__dbInstance = new PDO('sqlite:' . __DIR__ . '/../data.db');

    // ERRMODE_EXCEPTION: PDO throws on errors instead of silently returning false
    $__dbInstance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // SQLite ignores foreign key constraints by default -- always turn on
    $__dbInstance->exec('PRAGMA foreign_keys = ON');

    return $__dbInstance;
}

function createTables(PDO $db): void
{
    // IF NOT EXISTS makes this safe to call on every request (file-based DB)
    $db->exec('
        CREATE TABLE IF NOT EXISTS employees (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL UNIQUE,
            department TEXT NOT NULL,
            manager_id INTEGER REFERENCES employees(id),
            hire_date TIMESTAMP NOT NULL,
            salary_cents INTEGER NOT NULL,
            is_active INTEGER NOT NULL DEFAULT 1
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS policies (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            max_amount_cents INTEGER,
            auto_approve_below_cents INTEGER,
            receipt_required_above_cents INTEGER NOT NULL DEFAULT 2500,
            allowed_categories TEXT NOT NULL
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS employee_policies (
            employee_id INTEGER NOT NULL REFERENCES employees(id),
            policy_id INTEGER NOT NULL REFERENCES policies(id),
            role TEXT NOT NULL DEFAULT \'submitter\',
            PRIMARY KEY (employee_id, policy_id)
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS expense_reports (
            id INTEGER PRIMARY KEY,
            employee_id INTEGER NOT NULL REFERENCES employees(id),
            policy_id INTEGER NOT NULL REFERENCES policies(id),
            title TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT \'OPEN\',
            submitted_at TIMESTAMP,
            approved_at TIMESTAMP,
            approved_by INTEGER REFERENCES employees(id),
            reimbursed_at TIMESTAMP,
            created_at TIMESTAMP NOT NULL DEFAULT (datetime(\'now\')),
            notes TEXT
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY,
            report_id INTEGER NOT NULL REFERENCES expense_reports(id),
            amount_cents INTEGER NOT NULL,
            currency TEXT NOT NULL DEFAULT \'USD\',
            merchant TEXT NOT NULL,
            category TEXT NOT NULL,
            description TEXT,
            receipt_url TEXT,
            transaction_date TIMESTAMP NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT (datetime(\'now\')),
            is_billable INTEGER NOT NULL DEFAULT 0,
            tag TEXT
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS audit_log (
            id INTEGER PRIMARY KEY,
            entity_type TEXT NOT NULL,
            entity_id INTEGER NOT NULL,
            action TEXT NOT NULL,
            performed_by INTEGER NOT NULL REFERENCES employees(id),
            old_value TEXT,
            new_value TEXT,
            created_at TIMESTAMP NOT NULL
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS reimbursements (
            id INTEGER PRIMARY KEY,
            report_id INTEGER NOT NULL REFERENCES expense_reports(id),
            employee_id INTEGER NOT NULL REFERENCES employees(id),
            amount_cents INTEGER NOT NULL,
            method TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT \'PENDING\',
            initiated_at TIMESTAMP NOT NULL DEFAULT (datetime(\'now\')),
            completed_at TIMESTAMP
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS corporate_cards (
            id INTEGER PRIMARY KEY,
            employee_id INTEGER NOT NULL REFERENCES employees(id),
            card_last_four TEXT NOT NULL,
            card_type TEXT NOT NULL,
            monthly_limit_cents INTEGER NOT NULL,
            is_active INTEGER NOT NULL DEFAULT 1
        )
    ');

    $db->exec('
        CREATE TABLE IF NOT EXISTS card_transactions (
            id INTEGER PRIMARY KEY,
            card_id INTEGER NOT NULL REFERENCES corporate_cards(id),
            amount_cents INTEGER NOT NULL,
            merchant TEXT NOT NULL,
            transaction_date TIMESTAMP NOT NULL,
            matched_transaction_id INTEGER REFERENCES transactions(id),
            imported_at TIMESTAMP NOT NULL DEFAULT (datetime(\'now\'))
        )
    ');
}

function seedData(PDO $db): void
{
    seedEmployees($db);
    seedPolicies($db);
    seedEmployeePolicies($db);
    seedExpenseReports($db);
    seedTransactions($db);
    seedAuditLog($db);
    seedReimbursements($db);
    seedCorporateCards($db);
    seedCardTransactions($db);
}

function seedEmployees(PDO $db): bool
{
    // Only seed if empty -- prevents duplicate inserts on file-based DB
    $count = (int) $db->query('SELECT COUNT(*) FROM employees')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec("
        INSERT INTO employees (id, name, email, department, manager_id, hire_date, salary_cents, is_active) VALUES
        (1, 'Alice Chen', 'alice@acme.com', 'Engineering', NULL, '2019-03-15', 15000000, 1),
        (2, 'Bob Martinez', 'bob@acme.com', 'Engineering', 1, '2020-06-01', 12000000, 1),
        (3, 'Carol White', 'carol@acme.com', 'Sales', NULL, '2018-01-10', 13000000, 1),
        (4, 'Dave Kim', 'dave@acme.com', 'Sales', 3, '2021-02-20', 9500000, 1),
        (5, 'Eve Johnson', 'eve@acme.com', 'Finance', NULL, '2017-08-05', 14000000, 1),
        (6, 'Frank Liu', 'frank@acme.com', 'Engineering', 1, '2022-09-12', 11000000, 1),
        (7, 'Grace Park', 'grace@acme.com', 'Sales', 3, '2023-01-30', 8500000, 1),
        (8, 'Henry Adams', 'henry@acme.com', 'Marketing', NULL, '2020-04-15', 11500000, 1),
        (9, 'Irene Costa', 'irene@acme.com', 'Marketing', 8, '2021-11-01', 9000000, 1),
        (10, 'Jack Turner', 'jack@acme.com', 'Engineering', 1, '2019-07-22', 13500000, 0)
    ");

    return true;
}

function seedPolicies(PDO $db): bool
{
    $count = (int) $db->query('SELECT COUNT(*) FROM policies')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec("
        INSERT INTO policies (id, name, max_amount_cents, auto_approve_below_cents, receipt_required_above_cents, allowed_categories) VALUES
        (1, 'Engineering Standard', 50000, 2500, 2500, '[\"meals\",\"travel\",\"software\",\"hardware\",\"conference\"]'),
        (2, 'Sales Travel', 100000, 5000, 2500, '[\"meals\",\"travel\",\"entertainment\",\"lodging\",\"transport\"]'),
        (3, 'Executive', NULL, 10000, 5000, '[\"meals\",\"travel\",\"entertainment\",\"lodging\",\"transport\",\"software\",\"hardware\",\"conference\",\"office\"]')
    ");

    return true;
}

function seedEmployeePolicies(PDO $db): bool
{
    $count = (int) $db->query('SELECT COUNT(*) FROM employee_policies')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec("
        INSERT INTO employee_policies (employee_id, policy_id, role) VALUES
        (1, 1, 'admin'), (2, 1, 'submitter'), (6, 1, 'submitter'), (10, 1, 'submitter'),
        (3, 2, 'admin'), (4, 2, 'submitter'), (7, 2, 'submitter'),
        (5, 3, 'approver'), (8, 3, 'submitter'), (9, 3, 'submitter'),
        (1, 3, 'approver')
    ");

    return true;
}

function seedExpenseReports(PDO $db): bool
{
    // Only seed if empty -- prevents duplicate inserts on file-based DB
    $count = (int) $db->query('SELECT COUNT(*) FROM expense_reports')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec("
        INSERT INTO expense_reports (id, employee_id, policy_id, title, status, submitted_at, approved_at, approved_by, reimbursed_at, created_at) VALUES
        (1, 2, 1, 'Q1 Conference Trip', 'REIMBURSED', '2026-01-20', '2026-01-21', 1, '2026-01-25', '2026-01-15'),
        (2, 4, 2, 'Client Dinner - NYC', 'APPROVED', '2026-02-10', '2026-02-11', 3, NULL, '2026-02-08'),
        (3, 6, 1, 'Home Office Setup', 'SUBMITTED', '2026-03-01', NULL, NULL, NULL, '2026-02-28'),
        (4, 7, 2, 'West Coast Sales Trip', 'OPEN', NULL, NULL, NULL, NULL, '2026-03-10'),
        (5, 9, 3, 'Brand Campaign Shoot', 'REJECTED', '2026-02-15', NULL, 5, NULL, '2026-02-12'),
        (6, 2, 1, 'Team Offsite March', 'SUBMITTED', '2026-03-20', NULL, NULL, NULL, '2026-03-18'),
        (7, 4, 2, 'Q1 Travel Roundup', 'REIMBURSED', '2026-01-05', '2026-01-06', 3, '2026-01-10', '2026-01-02'),
        (8, 8, 3, 'Q1 Marketing Events', 'APPROVED', '2026-03-25', '2026-03-26', 5, NULL, '2026-03-20'),
        (9, 6, 1, 'Software Licenses', 'APPROVED', '2026-02-05', '2026-02-06', 1, NULL, '2026-02-03'),
        (10, 3, 2, 'Client Entertainment Q1', 'REIMBURSED', '2026-03-28', '2026-03-29', 5, '2026-04-02', '2026-03-25')
    ");

    return true;
}

function seedTransactions(PDO $db): bool
{
    // Only seed if empty -- prevents duplicate inserts on file-based DB
    $count = (int) $db->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec("
        INSERT INTO transactions (id, report_id, amount_cents, currency, merchant, category, description, receipt_url, transaction_date, is_billable, tag) VALUES
        (1, 1, 45000, 'USD', 'Delta Airlines', 'travel', 'Flight to SF', 'receipts/001.jpg', '2026-01-16', 0, 'CONF-2026'),
        (2, 1, 18500, 'USD', 'Marriott', 'lodging', 'Hotel 2 nights', 'receipts/002.jpg', '2026-01-17', 0, 'CONF-2026'),
        (3, 1, 3200, 'USD', 'Uber', 'transport', 'Airport transfer', NULL, '2026-01-16', 0, 'CONF-2026'),
        (4, 2, 28500, 'USD', 'Nobu NYC', 'entertainment', 'Client dinner - Acme Corp', 'receipts/004.jpg', '2026-02-09', 1, 'CLIENT-ACME'),
        (5, 2, 6500, 'USD', 'Yellow Cab', 'transport', 'Cab to restaurant', NULL, '2026-02-09', 1, 'CLIENT-ACME'),
        (6, 3, 89900, 'USD', 'Apple Store', 'hardware', 'MacBook Pro M4', 'receipts/006.jpg', '2026-02-27', 0, NULL),
        (7, 3, 15900, 'USD', 'Amazon', 'hardware', 'Monitor + keyboard', 'receipts/007.jpg', '2026-02-27', 0, NULL),
        (8, 4, 52000, 'USD', 'United Airlines', 'travel', 'Flight to LAX', NULL, '2026-03-11', 1, 'SALES-WEST'),
        (9, 4, 22000, 'USD', 'Hilton', 'lodging', 'Hotel 1 night', NULL, '2026-03-12', 1, 'SALES-WEST'),
        (10, 4, 4500, 'USD', 'Lyft', 'transport', 'Airport rideshare', NULL, '2026-03-11', 1, 'SALES-WEST'),
        (11, 5, 250000, 'USD', 'Studio Rentals Inc', 'entertainment', 'Photo studio rental', 'receipts/011.jpg', '2026-02-14', 0, 'MKTG-Q1'),
        (12, 5, 75000, 'USD', 'Catering Co', 'meals', 'Crew catering', 'receipts/012.jpg', '2026-02-14', 0, 'MKTG-Q1'),
        (13, 6, 3500, 'USD', 'Pizza Palace', 'meals', 'Team lunch', 'receipts/013.jpg', '2026-03-19', 0, NULL),
        (14, 6, 2800, 'USD', 'Coffee Shop', 'meals', 'Team coffee', NULL, '2026-03-19', 0, NULL),
        (15, 7, 38000, 'USD', 'American Airlines', 'travel', 'Flight to Chicago', 'receipts/015.jpg', '2026-01-03', 1, 'CLIENT-BETA'),
        (16, 7, 15000, 'USD', 'Hyatt', 'lodging', 'Hotel 1 night', 'receipts/016.jpg', '2026-01-03', 1, 'CLIENT-BETA'),
        (17, 7, 8500, 'USD', 'Gibson Steakhouse', 'meals', 'Client dinner', 'receipts/017.jpg', '2026-01-04', 1, 'CLIENT-BETA'),
        (18, 8, 120000, 'USD', 'Convention Center', 'conference', 'Booth rental - TechExpo', 'receipts/018.jpg', '2026-03-21', 0, 'MKTG-Q1'),
        (19, 8, 35000, 'USD', 'Print Shop', 'office', 'Marketing materials', 'receipts/019.jpg', '2026-03-20', 0, 'MKTG-Q1'),
        (20, 9, 9900, 'USD', 'JetBrains', 'software', 'IntelliJ license', NULL, '2026-02-03', 0, NULL),
        (21, 9, 29900, 'USD', 'GitHub', 'software', 'Enterprise seat', 'receipts/021.jpg', '2026-02-03', 0, NULL),
        (22, 10, 45000, 'USD', 'Nobu LA', 'entertainment', 'Client dinner', 'receipts/022.jpg', '2026-03-26', 1, 'CLIENT-GAMMA'),
        (23, 10, 12000, 'USD', 'Bar Marmont', 'entertainment', 'Client drinks', 'receipts/023.jpg', '2026-03-26', 1, 'CLIENT-GAMMA'),
        (24, 10, 7500, 'USD', 'Uber', 'transport', 'Rides', NULL, '2026-03-26', 1, 'CLIENT-GAMMA')
    ");

    return true;
}

function seedAuditLog(PDO $db): bool
{
    // Only seed if empty -- prevents duplicate inserts on file-based DB
    $count = (int) $db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    // Single-quoted PHP string so JSON double quotes don't terminate the string
    $db->exec('
    INSERT INTO audit_log (id, entity_type, entity_id, action, performed_by, old_value, new_value, created_at) VALUES
        (1, \'report\', 1, \'created\', 2, NULL, \'{"status":"OPEN"}\', \'2026-01-15\'),
        (2, \'report\', 1, \'updated\', 2, \'{"status":"OPEN"}\', \'{"status":"SUBMITTED"}\', \'2026-01-20\'),
        (3, \'report\', 1, \'approved\', 1, \'{"status":"SUBMITTED"}\', \'{"status":"APPROVED"}\', \'2026-01-21\'),
        (4, \'report\', 1, \'reimbursed\', 5, \'{"status":"APPROVED"}\', \'{"status":"REIMBURSED"}\', \'2026-01-25\'),
        (5, \'report\', 5, \'created\', 9, NULL, \'{"status":"OPEN"}\', \'2026-02-12\'),
        (6, \'report\', 5, \'updated\', 9, \'{"status":"OPEN"}\', \'{"status":"SUBMITTED"}\', \'2026-02-15\'),
        (7, \'report\', 5, \'rejected\', 5, \'{"status":"SUBMITTED"}\', \'{"status":"REJECTED"}\', \'2026-02-16\'),
        (8, \'transaction\', 11, \'updated\', 9, \'{"amount_cents":200000}\', \'{"amount_cents":250000}\', \'2026-02-13\'),
        (9, \'report\', 2, \'approved\', 3, \'{"status":"SUBMITTED"}\', \'{"status":"APPROVED"}\', \'2026-02-11\'),
        (10, \'report\', 10, \'reimbursed\', 5, \'{"status":"APPROVED"}\', \'{"status":"REIMBURSED"}\', \'2026-04-02\')
    ');

    return true;
}

function seedReimbursements(PDO $db): bool
{
    $count = (int) $db->query('SELECT COUNT(*) FROM reimbursements')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec('
    INSERT INTO reimbursements (id, report_id, employee_id, amount_cents, method, status, initiated_at, completed_at) VALUES
        (1, 1, 2, 66700, \'ACH\', \'COMPLETED\', \'2026-01-22\', \'2026-01-25\'),
        (2, 7, 4, 61500, \'ACH\', \'COMPLETED\', \'2026-01-07\', \'2026-01-10\'),
        (3, 10, 3, 64500, \'ACH\', \'COMPLETED\', \'2026-03-30\', \'2026-04-02\'),
        (4, 2, 4, 35000, \'ACH\', \'PENDING\', \'2026-03-01\', NULL),
        (5, 8, 8, 155000, \'check\', \'PROCESSING\', \'2026-03-27\', NULL)
    ');

    return true;
}

function seedCorporateCards(PDO $db): bool
{
    $count = (int) $db->query('SELECT COUNT(*) FROM corporate_cards')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec('
    INSERT INTO corporate_cards (id, employee_id, card_last_four, card_type, monthly_limit_cents, is_active) VALUES
        (1, 1, \'4421\', \'visa\', 500000, 1),
        (2, 3, \'8832\', \'amex\', 750000, 1),
        (3, 8, \'1199\', \'visa\', 300000, 1),
        (4, 10, \'5567\', \'mastercard\', 200000, 0)
    ');

    return true;
}

function seedCardTransactions(PDO $db): bool
{
    $count = (int) $db->query('SELECT COUNT(*) FROM card_transactions')->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec('
    INSERT INTO card_transactions (id, card_id, amount_cents, merchant, transaction_date, matched_transaction_id, imported_at) VALUES
        (1, 1, 45000, \'Delta Airlines\', \'2026-01-16\', 1, \'2026-01-17\'),
        (2, 1, 18500, \'Marriott Hotels\', \'2026-01-17\', 2, \'2026-01-18\'),
        (3, 2, 28500, \'Nobu Restaurant\', \'2026-02-09\', 4, \'2026-02-10\'),
        (4, 2, 52000, \'United Airlines\', \'2026-03-11\', NULL, \'2026-03-12\'),
        (5, 3, 120000, \'Convention Center\', \'2026-03-21\', 18, \'2026-03-22\'),
        (6, 3, 35000, \'Office Supply Store\', \'2026-03-20\', NULL, \'2026-03-21\'),
        (7, 1, 15000, \'Amazon.com\', \'2026-03-05\', NULL, \'2026-03-06\'),
        (8, 2, 9500, \'Restaurant XYZ\', \'2026-03-15\', NULL, \'2026-03-16\')
    ');

    return true;
}

/**
 * Single entry point for api.php -- returns a ready-to-query DB.
 */
function initializeDatabase(): PDO
{
    $db = getDatabase();
    createTables($db);
    seedData($db);
    return $db;
}
