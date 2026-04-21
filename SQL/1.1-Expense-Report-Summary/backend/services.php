<?php

declare(strict_types=1);


/**
 * Fetch all expense reports showing: report title, employee name, status, and total amount (in dollars, 2 decimal places). Order by total amount descending.
 * @return array<int, array{id: int, title: string, employeeName: string, status: string, totalDollars: string}>
 */
function getAllExpenseReports(PDO $db): array
{
    // We want the sum per report, hence we group by report to calculate the sum of each report's transactions
    $dbstmt = $db->query("
        SELECT er.title,
               e.name,
               er.status,
               SUM(tr.amount_cents) AS totalCents
        FROM expense_reports er
        JOIN employees e ON er.employee_id = e.id
        JOIN transactions tr ON er.id = tr.report_id
        GROUP BY er.id, er.title, e.name, er.status
        ORDER BY totalCents DESC
    ");

    return $dbstmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Find the total spending per category across all transactions. Show category name and total in dollars, ordered highest first.
 *
 * @param $db
 * @return array
 */
function getCategorySpending(PDO $db): array
{
    return $db->query('
        SELECT t.category,
               SUM(t.amount_cents) AS totalCents
        FROM transactions t
        GROUP BY t.category
        ORDER BY totalCents DESC
    ')->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Count how many active employees are in each department. Order by count descending.
 * @param $db
 * @return array
 */
function getDepartmentEmployees(PDO $db): array
{
    return $db->query('
        SELECT e.department,
               COUNT(*) AS totalEmployees
        FROM employees e
        WHERE e.is_active = 1
        GROUP BY e.department
        ORDER BY totalEmployees DESC
    ')->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Find all transactions above $500.00. Show the merchant, amount in dollars, category, and the employee who submitted the report. Order by amount descending.
 * @param $db
 * @return array
 */
function getHighValueTx(PDO $db): array
{
    return $db->query('
        SELECT tx.merchant,
               tx.amount_cents AS totalCents,
               tx.currency,
               tx.category,
               e.name AS employee
        FROM transactions tx
        JOIN expense_reports er ON tx.report_id = er.id
        JOIN employees e ON er.employee_id = e.id
        WHERE tx.amount_cents >= 50000
        ORDER BY tx.amount_cents DESC
    ')->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Show a count of expense reports per status. Include the total dollar amount for each status group.
 * @param PDO $db
 * @return array
 */
function getReportsByStatus(PDO $db): array
{
    return $db->query('
        SELECT er.title as name,
               er.status,
               count(*) as totalCount
        FROM expense_reports er
        GROUP BY er.status
        ORDER BY totalCount DESC
    ')->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Find all transactions that require a receipt (amount > the policy's `receipt_required_above_cents`) but have no `receipt_url`. Show: employee name, merchant, amount in dollars, and the policy name.
 * @param PDO $db
 * @return array
 */
function getMissingReceipts(PDO $db): array
{
    return $db->query('
        SELECT ep.name AS employeeName,
               tx.merchant,
               tx.amount_cents AS totalCents,
               tx.currency,
               pl.name AS policyName
        FROM transactions tx
        JOIN expense_reports er ON tx.report_id = er.id
        JOIN policies pl ON er.policy_id = pl.id
        JOIN employees ep ON er.employee_id = ep.id
        WHERE tx.receipt_url IS NULL AND tx.amount_cents > pl.receipt_required_above_cents
        ORDER BY totalCents DESC
    ')->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * List every report that was approved by someone who is NOT the submitter's direct manager. Show: report title, submitter name, approver name, and the submitter's actual manager name.
 * @param PDO $db
 * @return array
 */
function getManagerApprovalAudit(PDO $db): array
{
    return $db->query('
        SELECT er.title AS report,
               submitter.name AS submitterName,
               approver.name AS approverName,
               manager.name AS managerName
        FROM expense_reports er
        JOIN employees submitter ON er.employee_id = submitter.id
        JOIN employees approver ON er.approved_by = approver.id
        JOIN employees manager ON submitter.manager_id = manager.id
        WHERE er.approved_by IS NOT NULL AND er.approved_by != submitter.manager_id
        ORDER BY report DESC
    ')->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * For each department, find the employee who has the highest total submitted expenses
 * (across all their reports, regardless of status). Show: department, employee name, and their total in dollars.
 * @param PDO $db
 * @return array
 */
function getTopSpendersByDepartment(PDO $db): array
{
    // Find first how much each employee spent
    // Then pick from each department the row with max total cents
    // We are partitioning by department and ranking inside by total cents desc, so we can get groups of
    // departemnts with ranks from top spender to less
    return $db->query('
    SELECT 
        calc.department,
        calc.employeeName,
        calc.totalCents
        
        FROM(
            SELECT e.department,                                                                                                                                                                                                                                                                                                                      
                 e.name AS employeeName,                                  
                 SUM(t.amount_cents) AS totalCents,
                 RANK() OVER(
                    PARTITION BY e.department
                    ORDER BY SUM(t.amount_cents) DESC 
                 ) as deptRank
            FROM employees e 
            JOIN expense_reports er on e.id = er.employee_id
            JOIN transactions t on t.report_id = er.id
            GROUP BY e.department, e.name
        ) as calc
    WHERE calc.deptRank = 1
    ORDER by calc.totalCents DESC
    ')->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * ### Challenge 2.4: Unmatched Card Transactions
 *
 * Find all corporate card transactions that haven't been matched to an expense transaction
 * (`matched_transaction_id IS NULL`). Show: cardholder name, card last four, merchant,
 * amount in dollars, and how many days ago the transaction occurred (relative to '2026-04-09').
 * @param PDO $db
 * @return array
 */
function getUnmatchedCardTransactions(PDO $db): array
{
    return $db->query("
    SELECT e.name as cardholderName,
           cc.card_last_four as cardLastFour,
           ct.merchant as merchant,
           ct.amount_cents as totalCents,
           CAST(JULIANDAY(DATE('now')) - JULIANDAY(ct.transaction_date) AS INTEGER) AS daysAgo
    FROM
        corporate_cards cc
        JOIN card_transactions ct ON cc.id = ct.card_id
        JOIN employees e ON cc.employee_id = e.id
    WHERE ct.matched_transaction_id IS NULL
    ORDER by cardholderName ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 2.5: Policy Violating Transactions
 *
 * Find transactions that exceed their report's policy `max_amount_cents`.
 * Show: employee name, merchant, transaction amount in dollars, policy name,
 * and the policy limit in dollars. Exclude policies where `max_amount_cents` is NULL (unlimited).
 * @param PDO $db
 * @return array
 */
function getPolicyViolationsTx(PDO $db): array
{
    return $db->query("
        SELECT e.name as employeeName,
               t.merchant,
               t.amount_cents as transactionAmount,
               p.name as policyName,
               p.max_amount_cents as policyLimit
        FROM transactions t
        JOIN expense_reports er ON t.report_id = er.id
        JOIN policies p ON er.policy_id = p.id
        JOIN employees e ON er.employee_id = e.id
        
        WHERE p.max_amount_cents IS NOT NULL AND t.amount_cents > p.max_amount_cents
        ORDER BY t.amount_cents, e.name
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 3.1: Monthly Expense Trend
 *
 * Show total expenses per month (format: YYYY-MM) across all transactions.
 * Include the number of transactions and average transaction amount in dollars.
 * Only include months with more than 2 transactions.
 * @param PDO $db
 * @return array
 */
function getMonthlyExpenseTrend(PDO $db): array
{
    return $db->query("
    SELECT 
        strftime('%Y-%m', t.created_at) AS txMonth,
        COUNT(t.id) as countTx,
        AVG(t.amount_cents) as avgTxAmount
        
    FROM transactions t
    group by txMonth
    having countTx > 2
    order by txMonth ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 3.2: Slow Approvals
 *
 * Find reports where the time between `submitted_at` and `approved_at` was more than 1 day.
 * Show: report title, submitter name, approver name, submitted date, approved date,
 * and the number of days it took. Order by wait time descending.
 *
 * @param PDO $db
 * @return array
 */
function getSlowApprovals(PDO $db): array
{
    return $db->query("
    SELECT
        er.title AS reportTitle,
        e.name AS submitterName,
        ea.name AS approverName,
        er.submitted_at AS submittedDate,
        er.approved_at AS approvedDate,
        CAST(JULIANDAY(er.approved_at) - JULIANDAY(er.submitted_at) AS INTEGER) AS countDays
    FROM expense_reports er
    JOIN employees e
        ON er.employee_id = e.id
    JOIN employees ea
        ON er.approved_by = ea.id
    WHERE CAST(JULIANDAY(er.approved_at) - JULIANDAY(er.submitted_at) AS INTEGER) > 1
    ORDER BY countDays DESC;

    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 3.3: Department Budget Analysis
 *
 * For each department, calculate: number of employees, total expenses (all statuses), total reimbursed amount,
 * and the outstanding (approved but not yet reimbursed) amount. Show all values in dollars.
 * @param PDO $db
 * @return array
 */
function getDepartmentBudgetAnalysis(PDO $db): array
{
    return $db->query("
    SELECT e.department,
       COUNT(e.id) as totalEmployees,
       SUM(t.amount_cents) as totalExpenses,
       SUM(CASE WHEN er.reimbursed_at IS NOT NULL THEN t.amount_cents ELSE 0 END) as totalReimbursedAmount,
       SUM(CASE WHEN er.reimbursed_at IS NULL and er.approved_at IS NOT NULL THEN t.amount_cents ELSE 0 END) as outstandingAmount

        FROM employees e
        JOIN expense_reports er ON er.employee_id = e.id
        JOIN transactions t ON t.report_id = er.id
        
        GROUP BY e.department
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 3.4: Repeat Merchants
 *
 * Find merchants that appear in transactions from 3 or more different employees.
 * Show: merchant name, number of distinct employees, total amount in dollars, and number of transactions.
 * @param PDO $db
 * @return array
 */
function getRepeatMerchants(PDO $db): array
{
    return $db->query("
    SELECT tx.merchant AS merchantName,
           COUNT(DISTINCT er.employee_id) AS countEmployees,
           SUM(tx.amount_cents) / 100.0 AS totalDollars,
           COUNT(tx.id) AS countTransactions
    FROM transactions tx
    JOIN expense_reports er ON tx.report_id = er.id
    GROUP BY tx.merchant
    HAVING countEmployees >= 3
    ORDER BY totalDollars DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 3.5: Reimbursement Turnaround
 *
 * Calculate the average time (in days) between when a report is submitted and
 * when reimbursement is completed. Break down by reimbursement method (ACH, check, venmo).
 * Only include completed reimbursements.
 * @param PDO $db
 * @return array
 */
function getReimbursementTurnaround(PDO $db): array
{
    return $db->query("
    SELECT
        r.method AS method,
        AVG(JULIANDAY(r.completed_at) - JULIANDAY(er.submitted_at)) AS avgDays
    FROM expense_reports er
    JOIN reimbursements r ON r.report_id = er.id
    WHERE r.completed_at IS NOT NULL
    GROUP BY r.method
    ORDER BY avgDays DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 4.1: Running Expense Total
 *
 * For each employee, show their transactions in date order with a running total.
 * Output: employee name, transaction date, merchant, amount in dollars, and the
 * cumulative total in dollars for that employee.
 * @param PDO $db
 * @return array
 */
function getRunningExpenseTotal(PDO $db): array
{
    return $db->query("
    SELECT
        e.name AS employeeName,
        t.created_at AS createdAt,
        t.merchant,
        t.amount_cents AS amountCents,
        SUM(t.amount_cents) OVER (
            PARTITION BY e.id
            ORDER BY t.created_at
            ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
        ) AS cumulativeTotal
    FROM employees e
    JOIN expense_reports er ON er.employee_id = e.id
    JOIN transactions t ON t.report_id = er.id
    ORDER BY e.name, t.created_at
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 4.2: Rank Employees by Spending
 *
 * Rank all employees by their total expense amount within their department.
 * Show: department, employee name, total expenses in dollars,
 * and their rank within the department (1 = highest spender). Use DENSE_RANK.
 * @param PDO $db
 * @return array
 */
function getRankEmployeesBySpending(PDO $db): array
{
    return $db->query("
    SELECT
        e.department,
        e.name AS employeeName,
        SUM(t.amount_cents) AS totalCents,
        DENSE_RANK() OVER (
            PARTITION BY e.department
            ORDER BY SUM(t.amount_cents) DESC
        ) AS deptRank
    FROM employees e
    JOIN expense_reports er ON er.employee_id = e.id
    JOIN transactions t ON t.report_id = er.id
    GROUP BY e.department, e.name
    ORDER BY e.department, deptRank
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 4.3: Expense vs. Salary Ratio
 *
 * Using a CTE, calculate each employee's total expenses as a percentage of their annual salary.
 * Show: employee name, department, salary in dollars, total expenses in dollars,
 * and the ratio as a percentage (2 decimal places). Order by ratio descending.
 * Only includes transactions from the current year.
 * @param PDO $db
 * @return array
 */
function getExpenseVsSalaryRatio(PDO $db): array
{
    return $db->query("
    WITH employeeExpenses AS (
        SELECT
            e.name AS employeeName,
            e.department,
            e.salary_cents,
            SUM(t.amount_cents) AS totalExpensesCents
        FROM employees e
        JOIN expense_reports er ON er.employee_id = e.id
        JOIN transactions t ON t.report_id = er.id
        WHERE strftime('%Y', t.transaction_date) = strftime('%Y', DATE('now'))
        GROUP BY e.id, e.name, e.department, e.salary_cents
    )
    SELECT
        employeeName,
        department,
        salary_cents / 100.0 AS salaryDollars,
        totalExpensesCents / 100.0 AS totalExpensesDollars,
        ROUND((totalExpensesCents * 100.0) / salary_cents, 2) AS ratioPercent
    FROM employeeExpenses
    ORDER BY ratioPercent DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 4.4: Consecutive Submission Streaks
 *
 * Using window functions, find employees who submitted expense reports in consecutive months.
 * Show: employee name, the start month of their streak, and the streak length.
 * Uses gap-and-island technique: ROW_NUMBER subtracted from month produces same group for consecutive months.
 * @param PDO $db
 * @return array
 */
function getConsecutiveSubmissionStreaks(PDO $db): array
{
    return $db->query("
    WITH distinctMonths AS (
        SELECT e.id,
               e.name,
               strftime('%Y-%m', er.submitted_at) AS txMonth
        FROM employees e
        JOIN expense_reports er ON er.employee_id = e.id
        WHERE er.submitted_at IS NOT NULL
        GROUP BY e.id, txMonth
    ),
    numbered AS (
        SELECT *,
               ROW_NUMBER() OVER (PARTITION BY id ORDER BY txMonth) AS rn
        FROM distinctMonths
    ),
    islands AS (
        SELECT *,
               DATE(txMonth || '-01', '-' || rn || ' months') AS grp
        FROM numbered
    )
    SELECT name AS employeeName,
           MIN(txMonth) AS streakStart,
           COUNT(*) AS streakLength
    FROM islands
    GROUP BY id, grp
    HAVING COUNT(*) >= 2
    ORDER BY streakLength DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 4.5: Month-over-Month Change
 *
 * Calculate the month-over-month change in total spending.
 * Show: month, total spending in dollars, previous month's spending, and the percentage change.
 * Uses LAG window function.
 * @param PDO $db
 * @return array
 */
function getMonthOverMonthChange(PDO $db): array
{
    return $db->query("
    SELECT
        calc.month,
        calc.totalSpending,
        LAG(calc.totalSpending) OVER (ORDER BY calc.month) AS previousMonthSpending,
        ROUND(
            (calc.totalSpending - LAG(calc.totalSpending) OVER (ORDER BY calc.month))
            * 100.0
            / LAG(calc.totalSpending) OVER (ORDER BY calc.month),
        2) AS percentChange
    FROM (
        SELECT strftime('%Y-%m', er.submitted_at) AS month,
               SUM(t.amount_cents) AS totalSpending
        FROM expense_reports er
        JOIN transactions t ON t.report_id = er.id
        GROUP BY strftime('%Y-%m', er.submitted_at)
    ) AS calc
    ORDER BY calc.month
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 5.1: Auto-Approval Eligibility
 *
 * Flag which SUBMITTED reports could be auto-approved.
 * A report qualifies if ALL its transactions are below the policy's auto_approve_below_cents.
 * Show: report title, employee name, policy name, max tx amount, threshold, and can_auto_approve (1 or 0).
 * @param PDO $db
 * @return array
 */
function getAutoApprovalEligibility(PDO $db): array
{
    return $db->query("
    SELECT er.title AS reportTitle,
           e.name AS employeeName,
           p.name AS policyName,
           MAX(t.amount_cents) AS maxTxAmount,
           p.auto_approve_below_cents AS autoApproveThreshold,
           CASE WHEN MAX(t.amount_cents) < p.auto_approve_below_cents
                THEN 1 ELSE 0 END AS canAutoApprove
    FROM expense_reports er
    JOIN transactions t ON t.report_id = er.id
    JOIN policies p ON er.policy_id = p.id
    JOIN employees e ON er.employee_id = e.id
    WHERE er.status = 'SUBMITTED'
    GROUP BY er.id, er.title, e.name, p.name, p.auto_approve_below_cents
    ORDER BY canAutoApprove DESC, maxTxAmount ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Challenge 5.2: Duplicate Detection
 *
 * Find potential duplicate transactions: same employee, same merchant, same amount,
 * within 3 days of each other, across different reports.
 * Show both transaction IDs, employee name, merchant, amount, both dates, and the day gap.
 * @param PDO $db
 * @return array
 */
function getDuplicateDetection(PDO $db): array
{
    return $db->query("
    SELECT t1.id AS txID1,
           t2.id AS txID2,
           e.name AS employeeName,
           t1.merchant,
           t1.amount_cents AS amountCents,
           t1.transaction_date AS date1,
           t2.transaction_date AS date2,
           CAST(ABS(JULIANDAY(t1.transaction_date) - JULIANDAY(t2.transaction_date)) AS INTEGER) AS dayGap
    FROM transactions t1
    JOIN transactions t2
        ON t1.merchant = t2.merchant AND t1.amount_cents = t2.amount_cents
    JOIN expense_reports er1 ON t1.report_id = er1.id
    JOIN expense_reports er2 ON t2.report_id = er2.id
    JOIN employees e ON er1.employee_id = e.id
    WHERE er1.employee_id = er2.employee_id
      AND t1.report_id != t2.report_id
      AND t1.id < t2.id
      AND ABS(JULIANDAY(t1.transaction_date) - JULIANDAY(t2.transaction_date)) <= 3
    ORDER BY dayGap ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
}