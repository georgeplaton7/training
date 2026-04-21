<?php
declare(strict_types=1);


function getAllReimbursements(PDO $db): array
{
    return $db->query("
        SELECT r.*, emp.name AS employeeName, e.merchant
        FROM reimbursements r
        JOIN expenses e ON r.expense_id = e.id
        JOIN employees emp ON e.employee_id = emp.id
        ORDER BY r.processed_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}