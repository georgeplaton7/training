<?php

declare(strict_types=1);

/**
 * accounts: id, name TEXT, type TEXT ('checking','savings','credit_card'), balance INTEGER (cents), created_at TEXT
 *
 * @param PDO $db
 * @param array $batchData
 * @return string[]
 */
function batchImportAccounts(PDO $db, array $batchData): array
{
    try {
        $db->beginTransaction();
        $stmnt = $db->prepare("INSERT INTO accounts(name, type, balance_cents) VALUES(?, ?, ?)");
        $rowCount = 0;

        foreach ($batchData as $row) {
            $stmnt->execute([
                $row["name"],
                $row["type"],
                (int) $row["balance_cents"]
            ]);
            $rowCount++;
        }
        $db->commit();
        return ['rowsImported' => $rowCount, 'status' => 'success'];
    } catch (Throwable $er) {
        $db->rollBack();
        error_log("FAiled to import accounts" . $er->getMessage());
        return ["error" => "Failed to import accounts: " . $er->getMessage()];
    }
}

function getAllAccounts(PDO $db): array
{
    return $db->query("SELECT * FROM accounts ORDER BY created_at")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * For each transaction, show the cumulative balance of that account up to that point.
 * Use SUM() OVER (PARTITION BY account ORDER BY date) — the running total resets per account.
 * Display: date, account name, description, amount, running balance.
 *
 * @param PDO $db
 * @return array
 */
function getRunningBalancePerAccount(PDO $db): array
{
    return $db->query("
        SELECT a.name AS accountName, c.name AS category, t.description,
               t.amount_cents, t.submitted_at, t.created_at,
               SUM(t.amount_cents) OVER (PARTITION BY t.account_id ORDER BY t.submitted_at, t.id) AS runningBalance
        FROM transactions t
        JOIN accounts a ON t.account_id = a.id
        JOIN categories c ON t.category_id = c.id
        ORDER BY a.name, t.submitted_at, t.id
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function getMonthlyTrends(PDO $db): array
{
    return $db->query("
        WITH monthlyBalance AS (
    SELECT
        DATE_FORMAT(t.submitted_at, '%Y-%m') AS month,
        SUM(CASE WHEN t.amount_cents > 0 THEN t.amount_cents ELSE 0 END) AS income,
        SUM(CASE WHEN t.amount_cents < 0 THEN ABS(t.amount_cents) ELSE 0 END) AS expense
    FROM transactions t
    GROUP BY DATE_FORMAT(t.submitted_at, '%Y-%m')
),
changeBalance AS (
    SELECT
        m.month,
        m.income,
        m.expense,
        LAG(m.income) OVER (ORDER BY m.month) AS prev_month_income,
        LAG(m.expense) OVER (ORDER BY m.month) AS prev_month_expense,
        m.income - LAG(m.income) OVER (ORDER BY m.month) AS income_change,
        m.expense - LAG(m.expense) OVER (ORDER BY m.month) AS expense_change
    FROM monthlyBalance m
)
SELECT
    cb.month,
    cb.income,
    cb.expense,
    cb.prev_month_income,
    cb.prev_month_expense,
    cb.income_change,
    cb.expense_change,
    ROUND(
        ((cb.income - cb.prev_month_income) * 100.0) / NULLIF(cb.prev_month_income, 0),
        2
    ) AS income_change_pct,
    ROUND(
        ((cb.expense - cb.prev_month_expense) * 100.0) / NULLIF(cb.prev_month_expense, 0),
        2
    ) AS expense_change_pct
FROM changeBalance cb
ORDER BY cb.month
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * 6. GET /api/analytics/budget-vs-actual — For each category and each month, show how much was budgeted vs actually spent. Calculate variance (budget - actual) and percentage used. Use ROW_NUMBER() to sequence the months per category. This answers: "which categories are over budget and in which months?"
 * @param PDO $db
 * @return array
 */
function getBudgetVsActual(PDO $db): array
{
    return $db->query("
    WITH monthlyCategories AS (
        SELECT c.name, c.budget_monthly_cents AS budget,
               DATE_FORMAT(t.submitted_at, '%Y-%m') AS txMonth,
               SUM(CASE WHEN t.amount_cents < 0 THEN t.amount_cents ELSE 0 END) AS txSpent
        FROM categories c
        LEFT JOIN transactions t ON t.category_id = c.id
        GROUP BY c.name, txMonth, budget
    )
    SELECT m.name, m.budget,
           ABS(m.txSpent) AS actualSpent,
           m.txMonth,
           m.budget - ABS(m.txSpent) AS variance,
           ROUND((ABS(m.txSpent) * 100.0) / NULLIF(m.budget, 0), 2) AS percentageUsed,
           ROW_NUMBER() OVER (PARTITION BY m.name ORDER BY m.txMonth) AS monthSeq
    FROM monthlyCategories m
    ORDER BY m.name, m.txMonth
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function getTopSpendingStreaks(PDO $db): array
{
    return $db->query("
    WITH dailySpending AS (
    SELECT
        DATE_FORMAT(t.submitted_at, '%Y-%m-%d') AS txDay,
        SUM(CASE WHEN t.amount_cents < 0 THEN t.amount_cents ELSE 0 END) AS dailySpent,
        CASE
            WHEN ABS(SUM(CASE WHEN t.amount_cents < 0 THEN t.amount_cents ELSE 0 END)) > 5000 THEN 1
            ELSE 0
        END AS overThreshold
    FROM transactions t
    GROUP BY DATE_FORMAT(t.submitted_at, '%Y-%m-%d')
),
numberedDailySpent AS (
    SELECT
        d.*,
        ROW_NUMBER() OVER (ORDER BY d.txDay) AS flagRow
    FROM dailySpending d
    WHERE d.overThreshold > 0
),
groupedDailySpent AS ( 
  SELECT
      n.*,
      DATE_SUB(n.txDay, INTERVAL n.flagRow DAY) AS groupId
  FROM numberedDailySpent n
)
SELECT 
  MIN(g.txDay) as startDay,
  MAX(g.txDay) as endDay,
  DATEDIFF(MAX(g.txDay), MIN(g.txDay)) as lengthStreak,
  SUM(g.dailySpent) as totalSpent
   
FROM groupedDailySpent g
group by g.groupId 
")->fetchAll(PDO::FETCH_ASSOC);
}

function getAnalyticsSummary(PDO $db): array
{
    return $db->query("
    
    WITH allTimeTotals AS (
  SELECT 
    SUM(CASE WHEN t.amount_cents > 0 THEN t.amount_cents ELSE 0 END) as totalIncome,
    SUM(CASE WHEN t.amount_cents < 0 THEN t.amount_cents ELSE 0 END) as totalExpense
  FROM transactions t
  ORDER BY t.submitted_at
),
  thisMonthSpending as (
    SELECT 
        SUM(CASE WHEN t.amount_cents < 0 THEN t.amount_cents ELSE 0 END) as totalExpense
      FROM transactions t
    WHERE DATE_FORMAT(t.submitted_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')
  ),
  
lastMonthSpending as (
    SELECT 
        SUM(CASE WHEN t.amount_cents < 0 THEN t.amount_cents ELSE 0 END) as totalExpense
      FROM transactions t
    WHERE DATE_FORMAT(t.submitted_at, '%Y-%m') = DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 1 MONTH), '%Y-%m')
  )
SELECT *
FROM allTimeTotals JOIN thisMonthSpending JOIN lastMonthSpending
    
    ")->fetchAll(PDO::FETCH_ASSOC);
}