<?php
declare(strict_types=1);

// ============================================================================
// Challenge #55 -- Double-Entry Ledger System
// Run: php -S localhost:8000
// SQLite file: database.db (auto-created on first run)
// ============================================================================

// ---------------------------------------------------------------------------
// Database setup
// ---------------------------------------------------------------------------
$dbFile = __DIR__ . '/database.db';
$isNew  = !file_exists($dbFile);
$pdo    = new PDO("sqlite:$dbFile", null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA journal_mode = WAL');
$pdo->exec('PRAGMA foreign_keys = ON');

if ($isNew) {
    initDatabase($pdo);
}

// ---------------------------------------------------------------------------
// Router
// ---------------------------------------------------------------------------
$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// API routes
if (str_starts_with($uri, '/api/')) {
    header('Content-Type: application/json');

    try {
        if ($uri === '/api/accounts/tree' && $method === 'GET') {
            echo json_encode(getAccountTree($pdo));
        } elseif ($uri === '/api/journal-entries' && $method === 'GET') {
            echo json_encode(getJournalEntries($pdo));
        } elseif ($uri === '/api/journal-entries' && $method === 'POST') {
            $body = json_decode(file_get_contents('php://input'), true);
            echo json_encode(createJournalEntry($pdo, $body));
        } elseif ($uri === '/api/trial-balance' && $method === 'GET') {
            echo json_encode(getTrialBalance($pdo));
        } elseif ($uri === '/api/balance-sheet' && $method === 'GET') {
            echo json_encode(getBalanceSheet($pdo));
        } elseif ($uri === '/api/income-statement' && $method === 'GET') {
            echo json_encode(getIncomeStatement($pdo));
        } elseif (preg_match('#^/api/account/(\d+)/ledger$#', $uri, $m) && $method === 'GET') {
            echo json_encode(getAccountLedger($pdo, (int) $m[1]));
        } elseif ($uri === '/api/audit/unbalanced' && $method === 'GET') {
            echo json_encode(getUnbalancedEntries($pdo));
        } elseif ($uri === '/api/report/category-totals' && $method === 'GET') {
            echo json_encode(getCategoryTotals($pdo));
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
        }
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// Serve embedded frontend for everything else
serveHTML();
exit;

// ===========================================================================
// Database initialisation
// ===========================================================================
function initDatabase(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE accounts (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            parent_id     INTEGER NULL REFERENCES accounts(id),
            code          TEXT UNIQUE NOT NULL,
            name          TEXT NOT NULL,
            type          TEXT NOT NULL CHECK(type IN ('asset','liability','equity','revenue','expense')),
            normal_balance TEXT NOT NULL CHECK(normal_balance IN ('debit','credit')),
            created_at    TEXT NOT NULL DEFAULT (datetime('now'))
        );

        CREATE TABLE journal_entries (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            description TEXT NOT NULL,
            reference   TEXT,
            entry_date  TEXT NOT NULL,
            created_at  TEXT NOT NULL DEFAULT (datetime('now'))
        );

        CREATE TABLE journal_lines (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            entry_id   INTEGER NOT NULL REFERENCES journal_entries(id),
            account_id INTEGER NOT NULL REFERENCES accounts(id),
            debit      INTEGER NOT NULL DEFAULT 0,
            credit     INTEGER NOT NULL DEFAULT 0
        );

        CREATE INDEX idx_jl_entry   ON journal_lines(entry_id);
        CREATE INDEX idx_jl_account ON journal_lines(account_id);
        CREATE INDEX idx_je_date    ON journal_entries(entry_date);
    ");

    // ------------------------------------------------------------------
    // Chart of Accounts seed
    // ------------------------------------------------------------------
    $chart = [
        // [code, parent_code|null, name, type, normal_balance]
        ['1000', null,   'Assets',                  'asset',     'debit'],
        ['1100', '1000', 'Current Assets',          'asset',     'debit'],
        ['1110', '1100', 'Cash',                    'asset',     'debit'],
        ['1120', '1100', 'Accounts Receivable',     'asset',     'debit'],
        ['1130', '1100', 'Prepaid Expenses',        'asset',     'debit'],
        ['1200', '1000', 'Fixed Assets',            'asset',     'debit'],
        ['1210', '1200', 'Equipment',               'asset',     'debit'],
        ['1220', '1200', 'Accumulated Depreciation','asset',     'credit'],
        ['2000', null,   'Liabilities',             'liability', 'credit'],
        ['2100', '2000', 'Current Liabilities',     'liability', 'credit'],
        ['2110', '2100', 'Accounts Payable',        'liability', 'credit'],
        ['2120', '2100', 'Credit Card',             'liability', 'credit'],
        ['2130', '2100', 'Accrued Expenses',        'liability', 'credit'],
        ['3000', null,   'Equity',                  'equity',    'credit'],
        ['3100', '3000', 'Owner\'s Equity',         'equity',    'credit'],
        ['3200', '3000', 'Retained Earnings',       'equity',    'credit'],
        ['4000', null,   'Revenue',                 'revenue',   'credit'],
        ['4100', '4000', 'Service Revenue',         'revenue',   'credit'],
        ['4200', '4000', 'Product Revenue',         'revenue',   'credit'],
        ['5000', null,   'Expenses',                'expense',   'debit'],
        ['5100', '5000', 'Rent Expense',            'expense',   'debit'],
        ['5200', '5000', 'Salary Expense',          'expense',   'debit'],
        ['5300', '5000', 'Office Supplies',         'expense',   'debit'],
        ['5400', '5000', 'Travel Expense',          'expense',   'debit'],
        ['5500', '5000', 'Software Subscriptions',  'expense',   'debit'],
    ];

    // Insert accounts -- first pass to get IDs, then update parent_id
    $codeToId = [];
    $ins = $pdo->prepare("INSERT INTO accounts (parent_id, code, name, type, normal_balance) VALUES (NULL, ?, ?, ?, ?)");
    foreach ($chart as $row) {
        $ins->execute([$row[0], $row[2], $row[3], $row[4]]);
        $codeToId[$row[0]] = (int) $pdo->lastInsertId();
    }
    // Set parent_id
    $upd = $pdo->prepare("UPDATE accounts SET parent_id = ? WHERE id = ?");
    foreach ($chart as $row) {
        if ($row[1] !== null) {
            $parentId = $codeToId[$row[1]] ?? null;
            $upd->execute([$parentId, $codeToId[$row[0]]]);
        }
    }

    // ------------------------------------------------------------------
    // Helper: look up account id by code
    // ------------------------------------------------------------------
    $acct = function (string $code) use ($codeToId): int {
        return $codeToId[$code];
    };

    // ------------------------------------------------------------------
    // Seed journal entries (25 balanced entries over 3 months)
    // All amounts in cents.
    // ------------------------------------------------------------------
    $entries = [
        // 1. Owner invests cash
        ['2026-01-02', 'Owner initial investment', 'INV-001', [
            [$acct('1110'), 5000000, 0],  // debit Cash 50,000.00
            [$acct('3100'), 0, 5000000],  // credit Owner's Equity
        ]],
        // 2. Received payment for services
        ['2026-01-05', 'Consulting payment from Acme Corp', 'RCV-001', [
            [$acct('1110'), 750000, 0],   // debit Cash 7,500.00
            [$acct('4100'), 0, 750000],   // credit Service Revenue
        ]],
        // 3. Paid January rent
        ['2026-01-05', 'Office rent - January', 'RENT-001', [
            [$acct('5100'), 250000, 0],   // debit Rent Expense 2,500.00
            [$acct('1110'), 0, 250000],   // credit Cash
        ]],
        // 4. Office supplies on credit card
        ['2026-01-08', 'Office supplies - paper, toner', 'CC-001', [
            [$acct('5300'), 15000, 0],    // debit Office Supplies 150.00
            [$acct('2120'), 0, 15000],    // credit Credit Card
        ]],
        // 5. Client invoice for product
        ['2026-01-10', 'Invoice to Beta Inc for widgets', 'INV-002', [
            [$acct('1120'), 320000, 0],   // debit Accounts Receivable 3,200.00
            [$acct('4200'), 0, 320000],   // credit Product Revenue
        ]],
        // 6. Software subscription
        ['2026-01-12', 'GitHub Team annual subscription', 'SUB-001', [
            [$acct('5500'), 45000, 0],    // debit Software Subscriptions 450.00
            [$acct('1110'), 0, 45000],    // credit Cash
        ]],
        // 7. Paid salaries
        ['2026-01-15', 'January payroll - first half', 'PAY-001', [
            [$acct('5200'), 800000, 0],   // debit Salary Expense 8,000.00
            [$acct('1110'), 0, 800000],   // credit Cash
        ]],
        // 8. Received payment from Beta Inc
        ['2026-01-20', 'Payment received from Beta Inc', 'RCV-002', [
            [$acct('1110'), 320000, 0],   // debit Cash
            [$acct('1120'), 0, 320000],   // credit Accounts Receivable
        ]],
        // 9. Travel expense
        ['2026-01-22', 'Flight to client meeting - NYC', 'TRV-001', [
            [$acct('5400'), 48000, 0],    // debit Travel Expense 480.00
            [$acct('2120'), 0, 48000],    // credit Credit Card
        ]],
        // 10. Paid credit card bill
        ['2026-01-25', 'Credit card payment', 'CC-PAY-001', [
            [$acct('2120'), 63000, 0],    // debit Credit Card (reduce liability)
            [$acct('1110'), 0, 63000],    // credit Cash
        ]],
        // 11. Prepaid insurance
        ['2026-01-28', 'Prepaid business insurance - 6 months', 'PRE-001', [
            [$acct('1130'), 180000, 0],   // debit Prepaid Expenses 1,800.00
            [$acct('1110'), 0, 180000],   // credit Cash
        ]],
        // 12. Service revenue
        ['2026-02-01', 'Monthly retainer - Gamma LLC', 'RCV-003', [
            [$acct('1110'), 500000, 0],   // debit Cash 5,000.00
            [$acct('4100'), 0, 500000],   // credit Service Revenue
        ]],
        // 13. February rent
        ['2026-02-03', 'Office rent - February', 'RENT-002', [
            [$acct('5100'), 250000, 0],   // debit Rent Expense
            [$acct('1110'), 0, 250000],   // credit Cash
        ]],
        // 14. Equipment purchase
        ['2026-02-05', 'New laptop for development', 'EQ-001', [
            [$acct('1210'), 220000, 0],   // debit Equipment 2,200.00
            [$acct('1110'), 0, 220000],   // credit Cash
        ]],
        // 15. Payroll
        ['2026-02-15', 'February payroll', 'PAY-002', [
            [$acct('5200'), 800000, 0],   // debit Salary Expense
            [$acct('1110'), 0, 800000],   // credit Cash
        ]],
        // 16. Product sale on account
        ['2026-02-18', 'Invoice to Delta Corp for services', 'INV-003', [
            [$acct('1120'), 450000, 0],   // debit Accounts Receivable 4,500.00
            [$acct('4100'), 0, 450000],   // credit Service Revenue
        ]],
        // 17. Office supplies
        ['2026-02-20', 'Standing desk and monitor arm', 'CC-002', [
            [$acct('5300'), 65000, 0],    // debit Office Supplies 650.00
            [$acct('2120'), 0, 65000],    // credit Credit Card
        ]],
        // 18. Software subscriptions
        ['2026-02-22', 'AWS monthly bill', 'SUB-002', [
            [$acct('5500'), 38000, 0],    // debit Software Subscriptions 380.00
            [$acct('1110'), 0, 38000],    // credit Cash
        ]],
        // 19. Travel expense
        ['2026-02-25', 'Hotel for conference', 'TRV-002', [
            [$acct('5400'), 72000, 0],    // debit Travel Expense 720.00
            [$acct('2120'), 0, 72000],    // credit Credit Card
        ]],
        // 20. Accrued expenses
        ['2026-02-28', 'Accrued utilities - February', 'ACC-001', [
            [$acct('5300'), 12000, 0],    // debit Office Supplies (utilities) 120.00
            [$acct('2130'), 0, 12000],    // credit Accrued Expenses
        ]],
        // 21. Received from Delta Corp
        ['2026-03-01', 'Payment received from Delta Corp', 'RCV-004', [
            [$acct('1110'), 450000, 0],   // debit Cash
            [$acct('1120'), 0, 450000],   // credit Accounts Receivable
        ]],
        // 22. March rent
        ['2026-03-03', 'Office rent - March', 'RENT-003', [
            [$acct('5100'), 250000, 0],   // debit Rent Expense
            [$acct('1110'), 0, 250000],   // credit Cash
        ]],
        // 23. Service revenue
        ['2026-03-05', 'Sprint delivery payment - Epsilon Inc', 'RCV-005', [
            [$acct('1110'), 680000, 0],   // debit Cash 6,800.00
            [$acct('4100'), 0, 680000],   // credit Service Revenue
        ]],
        // 24. Credit card payment
        ['2026-03-10', 'Credit card payment - February charges', 'CC-PAY-002', [
            [$acct('2120'), 137000, 0],   // debit Credit Card (reduce liability)
            [$acct('1110'), 0, 137000],   // credit Cash
        ]],
        // 25. March payroll
        ['2026-03-15', 'March payroll', 'PAY-003', [
            [$acct('5200'), 800000, 0],   // debit Salary Expense
            [$acct('1110'), 0, 800000],   // credit Cash
        ]],
    ];

    $insEntry = $pdo->prepare("INSERT INTO journal_entries (description, reference, entry_date) VALUES (?, ?, ?)");
    $insLine  = $pdo->prepare("INSERT INTO journal_lines (entry_id, account_id, debit, credit) VALUES (?, ?, ?, ?)");

    $pdo->beginTransaction();
    foreach ($entries as [$date, $desc, $ref, $lines]) {
        $insEntry->execute([$desc, $ref, $date]);
        $entryId = (int) $pdo->lastInsertId();
        foreach ($lines as [$accountId, $debit, $credit]) {
            $insLine->execute([$entryId, $accountId, $debit, $credit]);
        }
    }
    $pdo->commit();
}

// ===========================================================================
// API handlers
// ===========================================================================

function getAccountTree(PDO $pdo): array
{
    return $pdo->query("
        WITH RECURSIVE account_tree AS (
            SELECT id, parent_id, code, name, type, normal_balance, 0 AS depth, code AS path
            FROM accounts WHERE parent_id IS NULL
            UNION ALL
            SELECT a.id, a.parent_id, a.code, a.name, a.type, a.normal_balance,
                   at.depth + 1, at.path || '.' || a.code
            FROM accounts a
            INNER JOIN account_tree at ON a.parent_id = at.id
        )
        SELECT * FROM account_tree ORDER BY path
    ")->fetchAll();
}

function getJournalEntries(PDO $pdo): array
{
    $dateFrom = $_GET['from'] ?? null;
    $dateTo   = $_GET['to']   ?? null;

    $sql = "
        SELECT je.id, je.description, je.reference, je.entry_date, je.created_at,
               jl.id AS line_id, jl.account_id, a.code AS account_code, a.name AS account_name,
               jl.debit, jl.credit
        FROM journal_entries je
        INNER JOIN journal_lines jl ON jl.entry_id = je.id
        INNER JOIN accounts a ON a.id = jl.account_id
    ";
    $params = [];
    $where  = [];
    if ($dateFrom) { $where[] = "je.entry_date >= ?"; $params[] = $dateFrom; }
    if ($dateTo)   { $where[] = "je.entry_date <= ?"; $params[] = $dateTo; }
    if ($where)    { $sql .= " WHERE " . implode(' AND ', $where); }
    $sql .= " ORDER BY je.entry_date DESC, je.id DESC, jl.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Group lines under entries
    $entries = [];
    foreach ($rows as $r) {
        $eid = $r['id'];
        if (!isset($entries[$eid])) {
            $entries[$eid] = [
                'id'          => (int) $r['id'],
                'description' => $r['description'],
                'reference'   => $r['reference'],
                'entry_date'  => $r['entry_date'],
                'created_at'  => $r['created_at'],
                'lines'       => [],
            ];
        }
        $entries[$eid]['lines'][] = [
            'line_id'      => (int) $r['line_id'],
            'account_id'   => (int) $r['account_id'],
            'account_code' => $r['account_code'],
            'account_name' => $r['account_name'],
            'debit'        => (int) $r['debit'],
            'credit'       => (int) $r['credit'],
        ];
    }

    return array_values($entries);
}

function createJournalEntry(PDO $pdo, ?array $body): array
{
    if (!$body || empty($body['lines']) || empty($body['description']) || empty($body['entry_date'])) {
        http_response_code(400);
        return ['error' => 'Missing required fields: description, entry_date, lines'];
    }

    $totalDebit  = 0;
    $totalCredit = 0;
    foreach ($body['lines'] as $line) {
        $totalDebit  += (int) ($line['debit']  ?? 0);
        $totalCredit += (int) ($line['credit'] ?? 0);
    }
    if ($totalDebit !== $totalCredit) {
        http_response_code(400);
        return [
            'error'        => 'Entry is not balanced',
            'total_debit'  => $totalDebit,
            'total_credit' => $totalCredit,
        ];
    }
    if ($totalDebit === 0) {
        http_response_code(400);
        return ['error' => 'Entry has no amounts'];
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO journal_entries (description, reference, entry_date) VALUES (?, ?, ?)");
        $stmt->execute([$body['description'], $body['reference'] ?? null, $body['entry_date']]);
        $entryId = (int) $pdo->lastInsertId();

        $ins = $pdo->prepare("INSERT INTO journal_lines (entry_id, account_id, debit, credit) VALUES (?, ?, ?, ?)");
        foreach ($body['lines'] as $line) {
            $ins->execute([$entryId, (int) $line['account_id'], (int) ($line['debit'] ?? 0), (int) ($line['credit'] ?? 0)]);
        }
        $pdo->commit();

        return ['id' => $entryId, 'message' => 'Journal entry created'];
    } catch (\Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getTrialBalance(PDO $pdo): array
{
    $dateFrom = $_GET['from'] ?? null;
    $dateTo   = $_GET['to']   ?? null;

    $dateFilter = '';
    $params     = [];
    if ($dateFrom) { $dateFilter .= " AND je.entry_date >= ?"; $params[] = $dateFrom; }
    if ($dateTo)   { $dateFilter .= " AND je.entry_date <= ?"; $params[] = $dateTo; }

    $sql = "
        SELECT a.id, a.code, a.name, a.type, a.normal_balance,
               COALESCE(SUM(jl.debit), 0) AS total_debits,
               COALESCE(SUM(jl.credit), 0) AS total_credits,
               COALESCE(SUM(jl.debit), 0) - COALESCE(SUM(jl.credit), 0) AS balance
        FROM accounts a
        LEFT JOIN journal_lines jl ON a.id = jl.account_id
        LEFT JOIN journal_entries je ON jl.entry_id = je.id $dateFilter
        GROUP BY a.id
        HAVING total_debits > 0 OR total_credits > 0
        ORDER BY a.code
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $sumDebits  = 0;
    $sumCredits = 0;
    foreach ($rows as &$r) {
        $r['total_debits']  = (int) $r['total_debits'];
        $r['total_credits'] = (int) $r['total_credits'];
        $r['balance']       = (int) $r['balance'];
        $sumDebits  += $r['total_debits'];
        $sumCredits += $r['total_credits'];
    }
    unset($r);

    return [
        'accounts'      => $rows,
        'total_debits'  => $sumDebits,
        'total_credits' => $sumCredits,
        'is_balanced'   => $sumDebits === $sumCredits,
    ];
}

function getBalanceSheet(PDO $pdo): array
{
    $rows = $pdo->query("
        WITH account_balances AS (
            SELECT a.id, a.code, a.name, a.type, a.parent_id, a.normal_balance,
                CASE WHEN a.normal_balance = 'debit'
                    THEN COALESCE(SUM(jl.debit), 0) - COALESCE(SUM(jl.credit), 0)
                    ELSE COALESCE(SUM(jl.credit), 0) - COALESCE(SUM(jl.debit), 0)
                END AS balance
            FROM accounts a
            LEFT JOIN journal_lines jl ON a.id = jl.account_id
            GROUP BY a.id
        ),
        hierarchy AS (
            SELECT ab.*, 0 AS depth, ab.code AS path FROM account_balances ab WHERE parent_id IS NULL
            UNION ALL
            SELECT ab.*, h.depth + 1, h.path || '.' || ab.code
            FROM account_balances ab
            INNER JOIN hierarchy h ON ab.parent_id = h.id
        )
        SELECT * FROM hierarchy
        WHERE type IN ('asset','liability','equity')
        ORDER BY path
    ")->fetchAll();

    $assets      = [];
    $liabilities = [];
    $equity      = [];
    $totalAssets      = 0;
    $totalLiabilities = 0;
    $totalEquity      = 0;

    foreach ($rows as &$r) {
        $r['balance'] = (int) $r['balance'];
        $r['depth']   = (int) $r['depth'];
        // Sum only leaf accounts (those without children in our result set)
        $isParent = false;
        foreach ($rows as $other) {
            if ((int) $other['parent_id'] === (int) $r['id']) {
                $isParent = true;
                break;
            }
        }
        switch ($r['type']) {
            case 'asset':
                $assets[] = $r;
                if (!$isParent) $totalAssets += $r['balance'];
                break;
            case 'liability':
                $liabilities[] = $r;
                if (!$isParent) $totalLiabilities += $r['balance'];
                break;
            case 'equity':
                $equity[] = $r;
                if (!$isParent) $totalEquity += $r['balance'];
                break;
        }
    }
    unset($r);

    return [
        'assets'            => $assets,
        'liabilities'       => $liabilities,
        'equity'            => $equity,
        'total_assets'      => $totalAssets,
        'total_liabilities' => $totalLiabilities,
        'total_equity'      => $totalEquity,
        'is_balanced'       => $totalAssets === ($totalLiabilities + $totalEquity),
    ];
}

function getIncomeStatement(PDO $pdo): array
{
    $dateFrom = $_GET['from'] ?? null;
    $dateTo   = $_GET['to']   ?? null;

    $dateFilter = '';
    $params     = [];
    if ($dateFrom) { $dateFilter .= " AND je.entry_date >= ?"; $params[] = $dateFrom; }
    if ($dateTo)   { $dateFilter .= " AND je.entry_date <= ?"; $params[] = $dateTo; }

    $sql = "
        WITH account_balances AS (
            SELECT a.id, a.code, a.name, a.type, a.parent_id,
                CASE WHEN a.normal_balance = 'debit'
                    THEN COALESCE(SUM(jl.debit), 0) - COALESCE(SUM(jl.credit), 0)
                    ELSE COALESCE(SUM(jl.credit), 0) - COALESCE(SUM(jl.debit), 0)
                END AS balance
            FROM accounts a
            LEFT JOIN journal_lines jl ON a.id = jl.account_id
            LEFT JOIN journal_entries je ON jl.entry_id = je.id $dateFilter
            WHERE a.type IN ('revenue', 'expense')
            GROUP BY a.id
        )
        SELECT * FROM account_balances WHERE balance != 0 ORDER BY code
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $revenue  = [];
    $expenses = [];
    $totalRevenue  = 0;
    $totalExpenses = 0;

    foreach ($rows as &$r) {
        $r['balance'] = (int) $r['balance'];
        if ($r['type'] === 'revenue') {
            $revenue[] = $r;
            // Only sum leaf accounts
            if ($r['parent_id'] !== null) {
                $totalRevenue += $r['balance'];
            }
        } else {
            $expenses[] = $r;
            if ($r['parent_id'] !== null) {
                $totalExpenses += $r['balance'];
            }
        }
    }
    unset($r);

    return [
        'revenue'        => $revenue,
        'expenses'       => $expenses,
        'total_revenue'  => $totalRevenue,
        'total_expenses' => $totalExpenses,
        'net_income'     => $totalRevenue - $totalExpenses,
    ];
}

function getAccountLedger(PDO $pdo, int $accountId): array
{
    // Verify account exists
    $acct = $pdo->prepare("SELECT * FROM accounts WHERE id = ?");
    $acct->execute([$accountId]);
    $account = $acct->fetch();
    if (!$account) {
        http_response_code(404);
        return ['error' => 'Account not found'];
    }

    $rows = $pdo->prepare("
        SELECT je.entry_date, je.description, je.reference,
               jl.debit, jl.credit,
               SUM(CASE WHEN a.normal_balance = 'debit'
                   THEN jl.debit - jl.credit
                   ELSE jl.credit - jl.debit END)
               OVER (ORDER BY je.entry_date, je.id) AS running_balance
        FROM journal_lines jl
        INNER JOIN journal_entries je ON jl.entry_id = je.id
        INNER JOIN accounts a ON jl.account_id = a.id
        WHERE jl.account_id = ?
        ORDER BY je.entry_date, je.id
    ");
    $rows->execute([$accountId]);
    $lines = $rows->fetchAll();

    foreach ($lines as &$l) {
        $l['debit']           = (int) $l['debit'];
        $l['credit']          = (int) $l['credit'];
        $l['running_balance'] = (int) $l['running_balance'];
    }
    unset($l);

    return [
        'account' => $account,
        'lines'   => $lines,
    ];
}

function getUnbalancedEntries(PDO $pdo): array
{
    return $pdo->query("
        SELECT je.id, je.description, je.entry_date,
               SUM(jl.debit) AS total_debit,
               SUM(jl.credit) AS total_credit,
               SUM(jl.debit) - SUM(jl.credit) AS imbalance
        FROM journal_entries je
        INNER JOIN journal_lines jl ON je.id = jl.entry_id
        GROUP BY je.id
        HAVING ABS(SUM(jl.debit) - SUM(jl.credit)) > 0
    ")->fetchAll();
}

function getCategoryTotals(PDO $pdo): array
{
    return $pdo->query("
        SELECT parent.name AS category, parent.code,
            SUM(CASE WHEN child.normal_balance = 'debit'
                THEN COALESCE(d.debit, 0) - COALESCE(d.credit, 0)
                ELSE COALESCE(d.credit, 0) - COALESCE(d.debit, 0) END) AS total
        FROM accounts parent
        INNER JOIN accounts child ON child.parent_id = parent.id
        LEFT JOIN journal_lines d ON child.id = d.account_id
        WHERE parent.type = 'expense'
        GROUP BY parent.id
        ORDER BY total DESC
    ")->fetchAll();
}

// ===========================================================================
// Embedded HTML frontend
// ===========================================================================
function serveHTML(): void
{
    header('Content-Type: text/html; charset=utf-8');
    echo <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Double-Entry Ledger System</title>
<style>
:root {
    --bg: #f8f9fa;
    --surface: #ffffff;
    --border: #dee2e6;
    --text: #212529;
    --text-muted: #6c757d;
    --primary: #0d6efd;
    --primary-hover: #0a58ca;
    --success: #198754;
    --danger: #dc3545;
    --warning: #ffc107;
    --asset: #0d6efd;
    --liability: #dc3545;
    --equity: #6f42c1;
    --revenue: #198754;
    --expense: #fd7e14;
    --font-mono: 'SF Mono', 'Cascadia Code', 'Fira Code', 'Consolas', monospace;
    --font-sans: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    --radius: 8px;
    --shadow: 0 1px 3px rgba(0,0,0,0.08), 0 1px 2px rgba(0,0,0,0.06);
    --shadow-lg: 0 4px 12px rgba(0,0,0,0.1);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: var(--font-sans);
    background: var(--bg);
    color: var(--text);
    line-height: 1.5;
    font-size: 14px;
}
.app {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}
header {
    text-align: center;
    padding: 24px 0 16px;
    border-bottom: 2px solid var(--border);
    margin-bottom: 20px;
}
header h1 {
    font-size: 24px;
    font-weight: 700;
    letter-spacing: -0.5px;
}
header p {
    color: var(--text-muted);
    font-size: 13px;
    margin-top: 4px;
}

/* Navigation tabs */
.tabs {
    display: flex;
    gap: 4px;
    border-bottom: 2px solid var(--border);
    margin-bottom: 20px;
    overflow-x: auto;
    padding-bottom: 0;
}
.tab {
    padding: 10px 16px;
    border: none;
    background: none;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    color: var(--text-muted);
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    white-space: nowrap;
    transition: color 0.15s, border-color 0.15s;
}
.tab:hover { color: var(--text); }
.tab.active {
    color: var(--primary);
    border-bottom-color: var(--primary);
}

/* Cards */
.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 20px;
    margin-bottom: 16px;
}
.card h2 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.card h3 {
    font-size: 14px;
    font-weight: 600;
    margin: 16px 0 8px;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Tables */
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
th, td {
    padding: 8px 12px;
    text-align: left;
    border-bottom: 1px solid var(--border);
}
th {
    font-weight: 600;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    background: var(--bg);
    position: sticky;
    top: 0;
}
.num {
    text-align: right;
    font-family: var(--font-mono);
    font-size: 13px;
}
.total-row {
    font-weight: 700;
    border-top: 2px solid var(--text);
    background: var(--bg);
}
.total-row td { padding-top: 10px; }

/* Amount formatting */
.debit { color: var(--danger); }
.credit { color: var(--success); }
.zero { color: var(--text-muted); }

/* Type badges */
.badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.badge-asset      { background: #e7f1ff; color: var(--asset); }
.badge-liability  { background: #f8d7da; color: var(--liability); }
.badge-equity     { background: #f0e5ff; color: var(--equity); }
.badge-revenue    { background: #d1e7dd; color: var(--revenue); }
.badge-expense    { background: #fff3cd; color: var(--expense); }

/* Account tree */
.tree-row {
    display: flex;
    align-items: center;
    padding: 6px 12px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background 0.1s;
}
.tree-row:hover { background: #f0f4ff; }
.tree-code {
    font-family: var(--font-mono);
    color: var(--text-muted);
    width: 60px;
    flex-shrink: 0;
    font-size: 12px;
}
.tree-name {
    flex: 1;
    font-weight: 500;
}
.tree-type { margin-left: auto; }

/* Balance check */
.balance-check {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 20px;
    font-weight: 600;
    font-size: 13px;
}
.balanced { background: #d1e7dd; color: #0f5132; }
.unbalanced { background: #f8d7da; color: #842029; }

/* Form */
.form-row {
    display: flex;
    gap: 12px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
    flex: 1;
    min-width: 150px;
}
.form-group label {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
}
input, select {
    padding: 8px 12px;
    border: 1px solid var(--border);
    border-radius: 6px;
    font-size: 13px;
    font-family: inherit;
    background: var(--surface);
    transition: border-color 0.15s;
}
input:focus, select:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(13,110,253,0.15);
}
input.num-input {
    font-family: var(--font-mono);
    text-align: right;
    width: 120px;
}
button {
    padding: 8px 16px;
    border: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s, transform 0.1s;
    font-family: inherit;
}
button:active { transform: scale(0.97); }
.btn-primary {
    background: var(--primary);
    color: #fff;
}
.btn-primary:hover { background: var(--primary-hover); }
.btn-danger {
    background: var(--danger);
    color: #fff;
    padding: 6px 10px;
    font-size: 12px;
}
.btn-outline {
    background: var(--surface);
    color: var(--primary);
    border: 1px solid var(--primary);
}
.btn-outline:hover { background: #e7f1ff; }
.btn-sm {
    padding: 4px 10px;
    font-size: 12px;
}

/* Journal lines editor */
.lines-table th, .lines-table td {
    padding: 6px 8px;
}
.lines-total {
    font-family: var(--font-mono);
    font-weight: 700;
    font-size: 14px;
    text-align: right;
    padding: 4px 8px;
}
.lines-total.error { color: var(--danger); }
.lines-total.ok    { color: var(--success); }

/* Journal entry cards */
.je-card {
    border: 1px solid var(--border);
    border-radius: var(--radius);
    margin-bottom: 12px;
    overflow: hidden;
}
.je-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px;
    background: var(--bg);
    border-bottom: 1px solid var(--border);
    font-size: 13px;
}
.je-header strong { font-weight: 600; }
.je-ref {
    font-family: var(--font-mono);
    color: var(--text-muted);
    font-size: 12px;
}
.je-date { color: var(--text-muted); font-size: 12px; }

/* Section panels for balance sheet & income statement */
.section-panel {
    border: 1px solid var(--border);
    border-radius: var(--radius);
    margin-bottom: 16px;
    overflow: hidden;
}
.section-header {
    padding: 10px 16px;
    font-weight: 700;
    font-size: 14px;
    border-bottom: 1px solid var(--border);
}
.section-header.asset-header      { background: #e7f1ff; color: var(--asset); }
.section-header.liability-header  { background: #f8d7da; color: var(--liability); }
.section-header.equity-header     { background: #f0e5ff; color: var(--equity); }
.section-header.revenue-header    { background: #d1e7dd; color: var(--revenue); }
.section-header.expense-header    { background: #fff3cd; color: var(--expense); }

/* Ledger view */
.ledger-back {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: var(--primary);
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 12px;
    background: none;
    border: none;
    padding: 0;
}
.ledger-back:hover { text-decoration: underline; }

/* Audit */
.audit-ok {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 20px;
    color: var(--success);
    font-weight: 600;
    font-size: 16px;
}

/* Summary stats row */
.stats-row {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.stat-card {
    flex: 1;
    min-width: 160px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 14px 16px;
    box-shadow: var(--shadow);
}
.stat-label {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    margin-bottom: 4px;
}
.stat-value {
    font-family: var(--font-mono);
    font-size: 20px;
    font-weight: 700;
}

/* Equation display */
.equation {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 16px;
    font-family: var(--font-mono);
    font-size: 16px;
    font-weight: 600;
    flex-wrap: wrap;
}
.equation .operator { color: var(--text-muted); }

/* Page sections */
.page { display: none; }
.page.active { display: block; }

/* Loading */
.loading {
    text-align: center;
    padding: 40px;
    color: var(--text-muted);
}

/* Responsive */
@media (max-width: 768px) {
    .app { padding: 12px; }
    .tabs { gap: 0; }
    .tab { padding: 8px 10px; font-size: 12px; }
    .form-row { flex-direction: column; }
    .stats-row { flex-direction: column; }
}
</style>
</head>
<body>
<div class="app">
    <header>
        <h1>Double-Entry Ledger System</h1>
        <p>Challenge #55 &mdash; Recursive CTEs, self-joins, and financial SQL with SQLite</p>
    </header>

    <nav class="tabs">
        <button class="tab active" data-page="chart">Chart of Accounts</button>
        <button class="tab" data-page="journal">Journal Entries</button>
        <button class="tab" data-page="trial">Trial Balance</button>
        <button class="tab" data-page="balance">Balance Sheet</button>
        <button class="tab" data-page="income">Income Statement</button>
        <button class="tab" data-page="categories">Category Totals</button>
        <button class="tab" data-page="audit">Audit</button>
    </nav>

    <!-- Chart of Accounts -->
    <div id="page-chart" class="page active">
        <div class="card">
            <h2>&#128209; Chart of Accounts</h2>
            <p style="color:var(--text-muted);font-size:12px;margin-bottom:12px">Click any leaf account to view its ledger.</p>
            <div id="account-tree"></div>
        </div>
    </div>

    <!-- Journal Entries -->
    <div id="page-journal" class="page">
        <div class="card">
            <h2>&#128221; New Journal Entry</h2>
            <form id="je-form">
                <div class="form-row">
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" id="je-date" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <input type="text" id="je-desc" placeholder="e.g. Office rent payment" required>
                    </div>
                    <div class="form-group" style="flex:0.5">
                        <label>Reference</label>
                        <input type="text" id="je-ref" placeholder="e.g. INV-001">
                    </div>
                </div>
                <table class="lines-table">
                    <thead>
                        <tr>
                            <th>Account</th>
                            <th style="text-align:right;width:130px">Debit</th>
                            <th style="text-align:right;width:130px">Credit</th>
                            <th style="width:40px"></th>
                        </tr>
                    </thead>
                    <tbody id="je-lines"></tbody>
                    <tfoot>
                        <tr>
                            <td style="text-align:right;font-weight:600">Totals:</td>
                            <td id="je-total-debit" class="lines-total">0.00</td>
                            <td id="je-total-credit" class="lines-total">0.00</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
                <div style="display:flex;gap:8px;margin-top:12px;align-items:center">
                    <button type="button" class="btn-outline btn-sm" onclick="addJELine()">+ Add Line</button>
                    <div style="flex:1"></div>
                    <span id="je-balance-status"></span>
                    <button type="submit" class="btn-primary">Save Entry</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>&#128218; Journal Entries</h2>
            <div class="form-row" style="margin-bottom:12px">
                <div class="form-group" style="flex:0 0 auto">
                    <label>From</label>
                    <input type="date" id="filter-from">
                </div>
                <div class="form-group" style="flex:0 0 auto">
                    <label>To</label>
                    <input type="date" id="filter-to">
                </div>
                <div class="form-group" style="flex:0 0 auto;justify-content:flex-end">
                    <label>&nbsp;</label>
                    <button class="btn-outline btn-sm" onclick="loadJournalEntries()">Filter</button>
                </div>
            </div>
            <div id="je-list"></div>
        </div>
    </div>

    <!-- Trial Balance -->
    <div id="page-trial" class="page">
        <div class="card">
            <h2>&#9878;&#65039; Trial Balance</h2>
            <div id="trial-balance"></div>
        </div>
    </div>

    <!-- Balance Sheet -->
    <div id="page-balance" class="page">
        <div class="card">
            <h2>&#127974; Balance Sheet</h2>
            <div id="balance-sheet"></div>
        </div>
    </div>

    <!-- Income Statement -->
    <div id="page-income" class="page">
        <div class="card">
            <h2>&#128200; Income Statement</h2>
            <div id="income-statement"></div>
        </div>
    </div>

    <!-- Category Totals -->
    <div id="page-categories" class="page">
        <div class="card">
            <h2>&#128202; Expense Category Totals</h2>
            <div id="category-totals"></div>
        </div>
    </div>

    <!-- Audit -->
    <div id="page-audit" class="page">
        <div class="card">
            <h2>&#128269; Audit &mdash; Unbalanced Entries</h2>
            <div id="audit-results"></div>
        </div>
    </div>

    <!-- Account Ledger (overlay) -->
    <div id="page-ledger" class="page">
        <div class="card">
            <button class="ledger-back" onclick="closeLedger()">&larr; Back</button>
            <h2 id="ledger-title">Account Ledger</h2>
            <div id="ledger-content"></div>
        </div>
    </div>
</div>

<script>
// =========================================================================
// State
// =========================================================================
let accounts = [];       // flat list from tree endpoint
let leafAccounts = [];   // only leaf accounts (for dropdowns)
let previousPage = 'chart';

// =========================================================================
// Helpers
// =========================================================================
function fmt(cents) {
    if (cents == null) return '0.00';
    const val = (cents / 100).toFixed(2);
    return Number(val).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function fmtSigned(cents) {
    const s = fmt(Math.abs(cents));
    return cents < 0 ? `(${s})` : s;
}

function amtClass(cents) {
    if (cents > 0) return 'debit';
    if (cents < 0) return 'credit';
    return 'zero';
}

function badgeHTML(type) {
    return `<span class="badge badge-${type}">${type}</span>`;
}

async function api(url, opts) {
    const res = await fetch(url, opts);
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'API error');
    return data;
}

// =========================================================================
// Navigation
// =========================================================================
document.querySelectorAll('.tab').forEach(tab => {
    tab.addEventListener('click', () => {
        const page = tab.dataset.page;
        switchPage(page);
    });
});

function switchPage(page) {
    document.querySelectorAll('.tab').forEach(t => t.classList.toggle('active', t.dataset.page === page));
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + page).classList.add('active');

    // Load data
    switch (page) {
        case 'chart':   loadAccountTree(); break;
        case 'journal': loadJournalEntries(); break;
        case 'trial':   loadTrialBalance(); break;
        case 'balance': loadBalanceSheet(); break;
        case 'income':  loadIncomeStatement(); break;
        case 'categories': loadCategoryTotals(); break;
        case 'audit':   loadAudit(); break;
    }
}

// =========================================================================
// Chart of Accounts
// =========================================================================
async function loadAccountTree() {
    const el = document.getElementById('account-tree');
    el.innerHTML = '<div class="loading">Loading...</div>';

    const data = await api('/api/accounts/tree');
    accounts = data;
    leafAccounts = data.filter(a => !data.some(b => b.parent_id === a.id));

    let html = '';
    data.forEach(a => {
        const indent = a.depth * 24;
        const isLeaf = !data.some(b => b.parent_id === a.id);
        const weight = a.depth === 0 ? 'font-weight:700;font-size:14px' : (a.depth === 1 ? 'font-weight:600' : '');
        html += `<div class="tree-row" style="padding-left:${12 + indent}px;${weight}"
                      ${isLeaf ? `onclick="openLedger(${a.id}, 'chart')"` : ''}>
            <span class="tree-code">${a.code}</span>
            <span class="tree-name">${a.name}</span>
            <span class="tree-type">${badgeHTML(a.type)}</span>
        </div>`;
    });
    el.innerHTML = html;
}

// =========================================================================
// Account Ledger
// =========================================================================
async function openLedger(accountId, fromPage) {
    previousPage = fromPage || 'chart';
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-ledger').classList.add('active');
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));

    const el = document.getElementById('ledger-content');
    el.innerHTML = '<div class="loading">Loading...</div>';

    const data = await api(`/api/account/${accountId}/ledger`);
    const acct = data.account;
    document.getElementById('ledger-title').innerHTML =
        `${acct.code} &mdash; ${acct.name} ${badgeHTML(acct.type)}`;

    if (data.lines.length === 0) {
        el.innerHTML = '<p style="color:var(--text-muted);padding:20px 0">No transactions for this account.</p>';
        return;
    }

    let html = `<table>
        <thead><tr>
            <th>Date</th><th>Description</th><th>Reference</th>
            <th class="num">Debit</th><th class="num">Credit</th><th class="num">Balance</th>
        </tr></thead><tbody>`;

    data.lines.forEach(l => {
        html += `<tr>
            <td>${l.entry_date}</td>
            <td>${l.description}</td>
            <td class="je-ref">${l.reference || ''}</td>
            <td class="num">${l.debit ? fmt(l.debit) : ''}</td>
            <td class="num">${l.credit ? fmt(l.credit) : ''}</td>
            <td class="num" style="font-weight:600">${fmt(l.running_balance)}</td>
        </tr>`;
    });
    html += '</tbody></table>';
    el.innerHTML = html;
}

function closeLedger() {
    switchPage(previousPage);
}

// =========================================================================
// Journal Entries
// =========================================================================
async function loadJournalEntries() {
    // Ensure accounts loaded for form dropdowns
    if (accounts.length === 0) {
        const data = await api('/api/accounts/tree');
        accounts = data;
        leafAccounts = data.filter(a => !data.some(b => b.parent_id === a.id));
    }

    // Populate form lines if empty
    if (document.getElementById('je-lines').children.length === 0) {
        addJELine();
        addJELine();
    }

    // Set default date
    if (!document.getElementById('je-date').value) {
        document.getElementById('je-date').value = new Date().toISOString().slice(0, 10);
    }

    // Load entries list
    const fromVal = document.getElementById('filter-from').value;
    const toVal = document.getElementById('filter-to').value;
    let url = '/api/journal-entries';
    const params = [];
    if (fromVal) params.push('from=' + fromVal);
    if (toVal) params.push('to=' + toVal);
    if (params.length) url += '?' + params.join('&');

    const entries = await api(url);
    const el = document.getElementById('je-list');

    if (entries.length === 0) {
        el.innerHTML = '<p style="color:var(--text-muted)">No entries found.</p>';
        return;
    }

    let html = '';
    entries.forEach(e => {
        html += `<div class="je-card">
            <div class="je-header">
                <div><strong>${e.description}</strong></div>
                <div style="display:flex;gap:12px;align-items:center">
                    <span class="je-ref">${e.reference || ''}</span>
                    <span class="je-date">${e.entry_date}</span>
                </div>
            </div>
            <table>
                <thead><tr><th>Account</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead>
                <tbody>`;
        let td = 0, tc = 0;
        e.lines.forEach(l => {
            td += l.debit; tc += l.credit;
            html += `<tr>
                <td><span style="color:var(--text-muted);font-family:var(--font-mono);font-size:12px">${l.account_code}</span> ${l.account_name}</td>
                <td class="num">${l.debit ? fmt(l.debit) : ''}</td>
                <td class="num">${l.credit ? fmt(l.credit) : ''}</td>
            </tr>`;
        });
        html += `</tbody>
            <tfoot><tr class="total-row">
                <td style="text-align:right">Total</td>
                <td class="num">${fmt(td)}</td>
                <td class="num">${fmt(tc)}</td>
            </tr></tfoot>
            </table></div>`;
    });
    el.innerHTML = html;
}

function addJELine() {
    const tbody = document.getElementById('je-lines');
    const tr = document.createElement('tr');

    let options = '<option value="">Select account...</option>';
    leafAccounts.forEach(a => {
        options += `<option value="${a.id}">${a.code} - ${a.name}</option>`;
    });

    tr.innerHTML = `
        <td><select class="je-acct" style="width:100%">${options}</select></td>
        <td><input type="number" class="num-input je-debit" min="0" step="0.01" placeholder="0.00"></td>
        <td><input type="number" class="num-input je-credit" min="0" step="0.01" placeholder="0.00"></td>
        <td><button type="button" class="btn-danger btn-sm" onclick="removeJELine(this)">&times;</button></td>
    `;

    // Mutual exclusion: entering debit clears credit and vice versa
    const debitInput = tr.querySelector('.je-debit');
    const creditInput = tr.querySelector('.je-credit');
    debitInput.addEventListener('input', () => {
        if (debitInput.value && parseFloat(debitInput.value) > 0) creditInput.value = '';
        updateJETotals();
    });
    creditInput.addEventListener('input', () => {
        if (creditInput.value && parseFloat(creditInput.value) > 0) debitInput.value = '';
        updateJETotals();
    });

    tbody.appendChild(tr);
    updateJETotals();
}

function removeJELine(btn) {
    btn.closest('tr').remove();
    updateJETotals();
}

function updateJETotals() {
    let totalD = 0, totalC = 0;
    document.querySelectorAll('.je-debit').forEach(i => totalD += parseFloat(i.value || 0));
    document.querySelectorAll('.je-credit').forEach(i => totalC += parseFloat(i.value || 0));

    const dEl = document.getElementById('je-total-debit');
    const cEl = document.getElementById('je-total-credit');
    dEl.textContent = totalD.toFixed(2);
    cEl.textContent = totalC.toFixed(2);

    const balanced = Math.abs(totalD - totalC) < 0.001 && totalD > 0;
    const cls = balanced ? 'ok' : 'error';
    dEl.className = 'lines-total ' + cls;
    cEl.className = 'lines-total ' + cls;

    const status = document.getElementById('je-balance-status');
    if (totalD === 0 && totalC === 0) {
        status.innerHTML = '';
    } else if (balanced) {
        status.innerHTML = '<span class="balance-check balanced">&#10003; Balanced</span>';
    } else {
        const diff = Math.abs(totalD - totalC).toFixed(2);
        status.innerHTML = `<span class="balance-check unbalanced">&#10007; Off by $${diff}</span>`;
    }
}

document.getElementById('je-form').addEventListener('submit', async (e) => {
    e.preventDefault();

    const lines = [];
    document.querySelectorAll('#je-lines tr').forEach(tr => {
        const acctId = tr.querySelector('.je-acct').value;
        const debit = Math.round(parseFloat(tr.querySelector('.je-debit').value || 0) * 100);
        const credit = Math.round(parseFloat(tr.querySelector('.je-credit').value || 0) * 100);
        if (acctId && (debit || credit)) {
            lines.push({ account_id: parseInt(acctId), debit, credit });
        }
    });

    if (lines.length < 2) {
        alert('At least two lines are required.');
        return;
    }

    try {
        await api('/api/journal-entries', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                description: document.getElementById('je-desc').value,
                reference: document.getElementById('je-ref').value || null,
                entry_date: document.getElementById('je-date').value,
                lines,
            }),
        });

        // Reset form
        document.getElementById('je-desc').value = '';
        document.getElementById('je-ref').value = '';
        document.getElementById('je-lines').innerHTML = '';
        addJELine();
        addJELine();
        updateJETotals();

        loadJournalEntries();
    } catch (err) {
        alert('Error: ' + err.message);
    }
});

// =========================================================================
// Trial Balance
// =========================================================================
async function loadTrialBalance() {
    const el = document.getElementById('trial-balance');
    el.innerHTML = '<div class="loading">Loading...</div>';

    const data = await api('/api/trial-balance');

    let html = `<div style="margin-bottom:12px">
        <span class="balance-check ${data.is_balanced ? 'balanced' : 'unbalanced'}">
            ${data.is_balanced ? '&#10003; Trial balance is balanced' : '&#10007; Trial balance is NOT balanced'}
        </span>
    </div>`;

    html += `<table>
        <thead><tr>
            <th>Code</th><th>Account</th><th>Type</th>
            <th class="num">Debits</th><th class="num">Credits</th><th class="num">Balance</th>
        </tr></thead><tbody>`;

    data.accounts.forEach(a => {
        html += `<tr style="cursor:pointer" onclick="openLedger(${a.id}, 'trial')">
            <td style="font-family:var(--font-mono)">${a.code}</td>
            <td>${a.name}</td>
            <td>${badgeHTML(a.type)}</td>
            <td class="num">${fmt(a.total_debits)}</td>
            <td class="num">${fmt(a.total_credits)}</td>
            <td class="num" style="font-weight:600;color:${a.balance >= 0 ? 'var(--text)' : 'var(--danger)'}">${fmtSigned(a.balance)}</td>
        </tr>`;
    });

    html += `</tbody><tfoot>
        <tr class="total-row">
            <td colspan="3" style="text-align:right;font-weight:700">Totals</td>
            <td class="num">${fmt(data.total_debits)}</td>
            <td class="num">${fmt(data.total_credits)}</td>
            <td class="num">${fmtSigned(data.total_debits - data.total_credits)}</td>
        </tr>
    </tfoot></table>`;

    el.innerHTML = html;
}

// =========================================================================
// Balance Sheet
// =========================================================================
async function loadBalanceSheet() {
    const el = document.getElementById('balance-sheet');
    el.innerHTML = '<div class="loading">Loading...</div>';

    const data = await api('/api/balance-sheet');

    function renderSection(items, label, headerClass) {
        let h = `<div class="section-panel">
            <div class="section-header ${headerClass}">${label}</div>
            <table><tbody>`;
        items.forEach(a => {
            const indent = a.depth * 20;
            const isParent = items.some(b => b.parent_id === a.id);
            const weight = isParent ? 'font-weight:600' : '';
            h += `<tr style="${weight};cursor:${isParent ? 'default' : 'pointer'}"
                     ${!isParent ? `onclick="openLedger(${a.id}, 'balance')"` : ''}>
                <td style="padding-left:${12 + indent}px">
                    <span style="font-family:var(--font-mono);color:var(--text-muted);font-size:12px;margin-right:8px">${a.code}</span>
                    ${a.name}
                </td>
                <td class="num" style="width:140px">${a.balance !== 0 || !isParent ? fmt(a.balance) : ''}</td>
            </tr>`;
        });
        h += '</tbody></table></div>';
        return h;
    }

    let html = '';
    html += renderSection(data.assets, 'Assets', 'asset-header');
    html += renderSection(data.liabilities, 'Liabilities', 'liability-header');
    html += renderSection(data.equity, 'Equity', 'equity-header');

    // Summary
    html += `<div class="stats-row">
        <div class="stat-card">
            <div class="stat-label">Total Assets</div>
            <div class="stat-value" style="color:var(--asset)">$${fmt(data.total_assets)}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Liabilities</div>
            <div class="stat-value" style="color:var(--liability)">$${fmt(data.total_liabilities)}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Equity</div>
            <div class="stat-value" style="color:var(--equity)">$${fmt(data.total_equity)}</div>
        </div>
    </div>`;

    // Accounting equation
    const totalLE = data.total_liabilities + data.total_equity;
    html += `<div class="equation">
        <span style="color:var(--asset)">Assets: $${fmt(data.total_assets)}</span>
        <span class="operator">=</span>
        <span style="color:var(--liability)">Liabilities: $${fmt(data.total_liabilities)}</span>
        <span class="operator">+</span>
        <span style="color:var(--equity)">Equity: $${fmt(data.total_equity)}</span>
    </div>`;
    html += `<div style="text-align:center;margin-top:8px">
        <span class="balance-check ${data.is_balanced ? 'balanced' : 'unbalanced'}">
            ${data.is_balanced ? '&#10003; A = L + E verified' : '&#10007; Equation does NOT balance'}
        </span>
    </div>`;

    el.innerHTML = html;
}

// =========================================================================
// Income Statement
// =========================================================================
async function loadIncomeStatement() {
    const el = document.getElementById('income-statement');
    el.innerHTML = '<div class="loading">Loading...</div>';

    const data = await api('/api/income-statement');

    function renderItems(items) {
        let h = '';
        items.forEach(a => {
            const isParent = a.parent_id === null;
            if (isParent) return; // skip top-level category headers in detail
            h += `<tr style="cursor:pointer" onclick="openLedger(${a.id}, 'income')">
                <td style="padding-left:20px">
                    <span style="font-family:var(--font-mono);color:var(--text-muted);font-size:12px;margin-right:8px">${a.code}</span>
                    ${a.name}
                </td>
                <td class="num" style="width:140px">${fmt(a.balance)}</td>
            </tr>`;
        });
        return h;
    }

    let html = '';

    // Revenue
    html += `<div class="section-panel">
        <div class="section-header revenue-header">Revenue</div>
        <table><tbody>`;
    html += renderItems(data.revenue);
    html += `</tbody><tfoot><tr class="total-row">
        <td style="text-align:right">Total Revenue</td>
        <td class="num">${fmt(data.total_revenue)}</td>
    </tr></tfoot></table></div>`;

    // Expenses
    html += `<div class="section-panel">
        <div class="section-header expense-header">Expenses</div>
        <table><tbody>`;
    html += renderItems(data.expenses);
    html += `</tbody><tfoot><tr class="total-row">
        <td style="text-align:right">Total Expenses</td>
        <td class="num">${fmt(data.total_expenses)}</td>
    </tr></tfoot></table></div>`;

    // Net Income
    const niClass = data.net_income >= 0 ? 'success' : 'danger';
    html += `<div class="stats-row">
        <div class="stat-card" style="border-left:4px solid var(--${niClass})">
            <div class="stat-label">Net Income</div>
            <div class="stat-value" style="color:var(--${niClass})">$${fmtSigned(data.net_income)}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Revenue</div>
            <div class="stat-value" style="color:var(--revenue)">$${fmt(data.total_revenue)}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total Expenses</div>
            <div class="stat-value" style="color:var(--expense)">$${fmt(data.total_expenses)}</div>
        </div>
    </div>`;

    // Equation
    html += `<div class="equation">
        <span style="color:var(--revenue)">Revenue: $${fmt(data.total_revenue)}</span>
        <span class="operator">&minus;</span>
        <span style="color:var(--expense)">Expenses: $${fmt(data.total_expenses)}</span>
        <span class="operator">=</span>
        <span style="color:var(--${niClass})">Net Income: $${fmtSigned(data.net_income)}</span>
    </div>`;

    el.innerHTML = html;
}

// =========================================================================
// Category Totals
// =========================================================================
async function loadCategoryTotals() {
    const el = document.getElementById('category-totals');
    el.innerHTML = '<div class="loading">Loading...</div>';

    const data = await api('/api/report/category-totals');

    if (data.length === 0) {
        el.innerHTML = '<p style="color:var(--text-muted)">No expense data.</p>';
        return;
    }

    const maxTotal = Math.max(...data.map(d => d.total));

    let html = '<table><thead><tr><th>Category</th><th>Code</th><th class="num">Total</th><th style="width:40%">Distribution</th></tr></thead><tbody>';
    data.forEach(d => {
        const pct = maxTotal > 0 ? (d.total / maxTotal * 100) : 0;
        html += `<tr>
            <td style="font-weight:600">${d.category}</td>
            <td style="font-family:var(--font-mono);color:var(--text-muted)">${d.code}</td>
            <td class="num">${fmt(d.total)}</td>
            <td>
                <div style="background:#fee2cc;border-radius:4px;height:20px;width:100%;overflow:hidden">
                    <div style="background:var(--expense);height:100%;width:${pct}%;border-radius:4px;transition:width 0.3s"></div>
                </div>
            </td>
        </tr>`;
    });
    html += '</tbody></table>';
    el.innerHTML = html;
}

// =========================================================================
// Audit
// =========================================================================
async function loadAudit() {
    const el = document.getElementById('audit-results');
    el.innerHTML = '<div class="loading">Loading...</div>';

    const data = await api('/api/audit/unbalanced');

    if (data.length === 0) {
        el.innerHTML = '<div class="audit-ok">&#10003; All journal entries are balanced. No anomalies found.</div>';
        return;
    }

    let html = '<table><thead><tr><th>ID</th><th>Description</th><th>Date</th><th class="num">Debits</th><th class="num">Credits</th><th class="num">Imbalance</th></tr></thead><tbody>';
    data.forEach(d => {
        html += `<tr style="background:#fff5f5">
            <td>${d.id}</td>
            <td>${d.description}</td>
            <td>${d.entry_date}</td>
            <td class="num">${fmt(d.total_debit)}</td>
            <td class="num">${fmt(d.total_credit)}</td>
            <td class="num" style="color:var(--danger);font-weight:700">${fmtSigned(d.imbalance)}</td>
        </tr>`;
    });
    html += '</tbody></table>';
    el.innerHTML = html;
}

// =========================================================================
// Init
// =========================================================================
loadAccountTree();
</script>
</body>
</html>
HTML;
}
