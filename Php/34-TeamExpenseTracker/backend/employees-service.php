<?php
declare(strict_types=1);

//employees (id, name, email, department, role, monthly_budget_cents, created_at)

function getAllEmployees(PDO $db): array
{
    return $db->query("SELECT * FROM employees ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
}

function getEmployeeById(PDO $db, int $id): array|false
{
    $stmt = $db->prepare("SELECT * FROM employees where id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getEmployeeByEmail(PDO $db, string $email): array|false
{
    $stmt = $db->prepare("SELECT * FROM employees where lower(email) = lower(?)");
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createEmployee(PDO $db, array $data): array
{
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $department = trim($data['department'] ?? '');
    $role = trim($data['role'] ?? '');
    $monthly_budget_cents = trim($data['monthly_budget_cents'] ?? '');

    if(empty($name) || empty($email) || empty($department) || empty($role) || !$monthly_budget_cents  || $monthly_budget_cents == 0) {
        error_log("Missing data when creating employee");
        return ["error" => "Missing data when creating employee"];
    }

    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        error_log("Email is in the wrong format");
        return ["error" => "Email is in the wrong format"];
    }

    $employeeByEmail = getEmployeeByEmail($db, $email);
    if($employeeByEmail !== false && $employeeByEmail["id"] != null) {
        error_log("There is already an account with this email");
        return ["error" => "There is already an account with this email"];
    }

    if(!in_array($role, ["USER", "MANAGER"])) {
        error_log("Wrong role type supplied");
        return ["error" => "Wrong role type supplied"];
    }

    if($monthly_budget_cents <= 0) {
        error_log("Monthly budget should be > 0");
        return ["error" => "Monthly budget should be > 0"];
    }

    $stmt = $db->prepare("INSERT INTO employees(name, email, department, role, monthly_budget_cents) VALUES(?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $department, $role, $monthly_budget_cents]);
    $insertedId = $db->lastInsertId();

    return ["id" => $insertedId, "status" => "success"];
}