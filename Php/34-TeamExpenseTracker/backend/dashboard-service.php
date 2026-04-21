<?php
declare(strict_types=1);

function getDashboard(PDO $db): array
{
    return [
        'spendingByDepartment' => getSpendingByDepartment($db),
        'statusBreakdown' => getStatusBreakdown($db),
        'topMerchants' => getTopMerchants($db),
        'overBudgetEmployees' => getOverBudgetEmployees($db),
    ];
}

function getSpendingByDepartment(PDO $db): array
{
    return $db->query("
        SELECT emp.department,
               COUNT(*) AS expenseCount,
               SUM(e.amount_cents) AS totalCents,
               ROUND(AVG(e.amount_cents)) AS avgCents
        FROM expenses e
        JOIN employees emp ON e.employee_id = emp.id
        WHERE e.status != 'REJECTED'
        GROUP BY emp.department
        ORDER BY totalCents DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function getStatusBreakdown(PDO $db): array
{
    return $db->query("
        SELECT status,
               COUNT(*) AS count,
               SUM(amount_cents) AS totalCents
        FROM expenses
        GROUP BY status
        ORDER BY totalCents DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function getTopMerchants(PDO $db): array
{
    return $db->query("
        SELECT merchant,
               COUNT(*) AS visitCount,
               SUM(amount_cents) AS totalCents
        FROM expenses
        WHERE status != 'REJECTED'
        GROUP BY merchant
        ORDER BY totalCents DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function getOverBudgetEmployees(PDO $db): array
{
    return $db->query("
        SELECT emp.name, emp.department, emp.monthly_budget_cents,
               SUM(e.amount_cents) AS spentCents,
               SUM(e.amount_cents) - emp.monthly_budget_cents AS overByCents
        FROM expenses e
        JOIN employees emp ON e.employee_id = emp.id
        WHERE e.status != 'REJECTED'
          AND strftime('%Y-%m', e.expense_date) = strftime('%Y-%m', 'now')
        GROUP BY emp.id
        HAVING spentCents > emp.monthly_budget_cents
        ORDER BY overByCents DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}
