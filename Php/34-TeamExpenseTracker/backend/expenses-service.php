<?php
declare(strict_types=1);

require_once __DIR__ . "/employees-service.php";

/**
 * Tables:
 *
 * employees (id, name, email, department, role, monthly_budget_cents, created_at)
 *
 *
 * expenses (id, employee_id, name, description, merchant, amount_cents,
 *          category, status (approved, draft, etc.), expense_date, created_at)
 * reimbursements (id, expense_id, amount_cents, method, notes, processed_at, created_at)
 *
 */

function getAllExpenses(PDO $db): array
{
    return $db->query("
        SELECT e.*, emp.name AS employeeName
        FROM expenses e
        JOIN employees emp ON e.employee_id = emp.id
        ORDER BY e.expense_date DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function getExpense(PDO $db, int $id): array
{
    $stmt = $db->prepare("SELECT * FROM expenses where id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createExpense(PDO $db, array $data): array
{
    $employeeId = (int) trim($data['employee'] ?? '');
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $merchant = trim($data['merchant'] ?? '');
    $amount_cents = (int) trim($data['amount_cents'] ?? '');
    $category = trim($data['category'] ?? '');
    $expense_date = trim($data['expense_date'] ?? '');

    if(!$employeeId || empty($name) || empty($description) || empty($merchant) || $amount_cents <= 0
        || empty($category)) {
        return ["error" => "Missing fields!"];
    }

    $employee = getEmployeeById($db, $employeeId);
    if($employee === null) {
        return ["error" => "Employee not found!"];
    }

    $stmt = $db->prepare("INSERT INTO expenses(employee_id, name, description, merchant, amount_cents, category, status, expense_date)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$employeeId, $name, $description, $merchant, $amount_cents, $category, "DRAFT", $expense_date]);
    $lastInserted = $db->lastInsertId();

    return ["id" => $lastInserted, "status" => "success"];
}

function approveExpense(PDO $db, array $body): array
{
    $id = (int) $body["id"];
    return updateExpenseStatus($db, $id, "APPROVED");
}

function updateExpenseStatus(PDO $db, int $id, string $status): array
{
    $stmt = $db->prepare("UPDATE expenses set status = ? where id = ?");
    $stmt->execute([$status, $id]);
    $updatedSuccessfully = $stmt->rowCount() === 1; // 1 = updated, 0 = no matching
    return $updatedSuccessfully ? ["status" => "success"] : ["error" => "Failed to approve the expense"];
}

function reimburseExpense(PDO $db, array $body): array
{
    $id = (int) $body["id"];

    try {
        $db->beginTransaction();
        updateExpenseStatus($db, $id, "REIMBURSED");

        $expense = getExpense($db, $id);

        // Create the new reimbursement
        //  * reimbursements (id, expense_id, amount_cents, method, notes, processed_at, created_at)

        $stmt = $db->prepare("INSERT INTO reimbursements(expense_id, amount_cents, method, notes, processed_at)
                        VALUES (?, ?, ?, ?, ?)");

        $stmt->execute([$id, $expense["amount_cents"], "BANK", "Very good expense", date("Y-m-d")]);
        $lastInserted = $db->lastInsertId();
        $db->commit();

        return ["id" => $lastInserted, "status" => "success"];
    } catch (Throwable $err) {
        $db->rollBack();
        error_log("Error reimbursing expense");
    }

    return ["error" => "Error reimbursing expense"];
}