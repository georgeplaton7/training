<?php
declare(strict_types=1);

$db = null;

/**
 * Tables:
 *
 * employees (id, name, email, department, role, monthly_budget_cents, created_at)
 * expenses (id, employee_id, name, description, merchant, amount_cents,
 *          category, status (approved, draft, etc.), expense_date, created_at)
 * reimbursements (id, expense_id, amount_cents, method, notes, processed_at, created_at)
 *
 */

function initDb(): PDO
{
    global $db;
    if($db !== null) {
        return $db;
    }

    $db = new PDO("sqlite:" . __DIR__ . "/data.db");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("PRAGMA foreign_keys = ON");

    createTables($db);

    return $db;
}

function createTables(PDO $db): void
{
    createEmployeesTable($db);
    createExpensesTable($db);
    createReimbursementsTable($db);
    seedTables($db);
}

function createEmployeesTable(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS employees(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        department TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'USER',
        monthly_budget_cents INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP    
    )");
}

function createExpensesTable(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS expenses(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        employee_id INTEGER REFERENCES employees(id),
        name TEXT NOT NULL,
        description TEXT,
        merchant TEXT NOT NULL,
        amount_cents INTEGER NOT NULL DEFAULT 0,
        category TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'DRAFT',
        expense_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP    
    )");
}

function createReimbursementsTable(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS reimbursements(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        expense_id INTEGER REFERENCES expenses(id),
        amount_cents INTEGER NOT NULL DEFAULT 0,
        method TEXT NOT NULL DEFAULT 'BANK',
        notes TEXT,
        processed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP    
    )");
}

function seedTables(PDO $db): void
{
    seedEmployeesTable($db);
    seedExpensesTable($db);
    seedReimbursementsTable($db);
}

function seedEmployeesTable(PDO $db): void
{
    $count = $db->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    if($count > 0) {
        return;
    }

    $stmt = $db->prepare("INSERT INTO employees(name, email, department, role, monthly_budget_cents) 
                                VALUES (?, ?, ?, ?, ?)
            ");
    $stmt->execute(["Alice Morgan", "alice@example.com", "IT", "USER", 10000]);
    $stmt->execute(["Bob Carter", "bob@example.com", "IT", "USER", 20000]);
    $stmt->execute(["Carol Davis", "carol@example.com", "IT", "USER", 60000]);

    $count = $db->query("SELECT COUNT(*) FROM employees")->fetchColumn();
    if($count === 3) {
        error_log("Inserted " . $count . " employees successfully");
    } else {
        throw new RuntimeException('Failed to seed employees');
    }
}

function seedExpensesTable(PDO $db): void
{
    $count = $db->query("SELECT COUNT(*) FROM expenses")->fetchColumn();
    if($count > 0) {
        return;
    }

    //  expenses (id, employee_id, name, description, merchant, amount_cents,
    // *          category, status (approved, draft, etc.), expense_date, created_at)
    $stmt = $db->prepare("INSERT INTO expenses(employee_id, name, description, merchant, amount_cents,
                                category, status, expense_date) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
    $stmt->execute([1, "Ipad", "Ipad 10", "Apple", 10000, "Gadgets", "DRAFT", "2026-02-25"]);
    $stmt->execute([1, "Iphone", "Iphone 15", "Apple", 12000, "Gadgets", "DRAFT", "2026-02-25"]);
    $stmt->execute([2, "Ipad", "Ipad 10", "Apple", 10000, "Gadgets", "DRAFT", "2026-02-25"]);
    $stmt->execute([2, "Macbook", "Macbook 15", "Apple", 50000, "Gadgets", "DRAFT", "2026-02-25"]);
    $stmt->execute([3, "Ipad", "Ipad 10", "Apple", 10000, "Gadgets", "DRAFT", "2026-02-25"]); // todo mark them as reimbursed!
    $stmt->execute([3, "Iphone", "Iphone 15", "Apple", 12000, "Gadgets", "DRAFT", "2026-02-25"]);
    $stmt->execute([3, "Macbook", "Macbook 15", "Apple", 50000, "Gadgets", "DRAFT", "2026-02-25"]);


    $count = $db->query("SELECT COUNT(*) FROM expenses")->fetchColumn();
    if($count === 7) {
        error_log("Inserted " . $count . " expenses successfully");
    } else {
        throw new RuntimeException('Failed to seed expenses');
    }
}

function seedReimbursementsTable(PDO $db): void
{
    $count = $db->query("SELECT COUNT(*) FROM reimbursements")->fetchColumn();
    if($count > 0) {
        return;
    }

    //  * reimbursements (id, expense_id, amount_cents, method, notes, processed_at, created_at)
    $stmt = $db->prepare("INSERT INTO reimbursements(expense_id, amount_cents, method, notes, processed_at) 
                                VALUES (?, ?, ?, ?, ?)
            ");
    $stmt->execute([1, 10000, "BANK", "Well done", "2026-03-25"]);
    $stmt->execute([2, 12000, "BANK", "Well done", "2026-03-25"]);
    $stmt->execute([3, 10000, "BANK", "Well done", "2026-03-25"]);
    $stmt->execute([4, 50000, "BANK", "Well done", "2026-03-25"]);
    $stmt->execute([5, 10000, "BANK", "Well done", "2026-03-25"]);
    $stmt->execute([6, 10000, "BANK", "Well done", "2026-03-25"]);


    $count = $db->query("SELECT COUNT(*) FROM reimbursements")->fetchColumn();
    if($count === 6) {
        error_log("Inserted " . $count . " reimbursements successfully");
    } else {
        throw new RuntimeException('Failed to seed reimbursements');
    }
}

