<?php
declare(strict_types=1);

$db = null;

function initDb(): PDO
{
    global $db;
    if($db !== null) {
        return $db;
    }
    $db = new PDO("mysql:host=localhost;dbname=auth_system_56;charset=utf8mb4", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    createTables($db);

    return $db;
}

function createTables(PDO $db): void
{
    createUsersTable($db);
    createSessionsTable($db);
    createAuditTable($db);

    seedUsers($db);
}

function createUsersTable(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS users(
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        email VARCHAR(255) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(50) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email(email)
    )");
}

function createSessionsTable(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS sessions(
        id INT PRIMARY KEY AUTO_INCREMENT,
        token VARCHAR(64) NOT NULL UNIQUE, 
        user_id INT NOT NULL,
        csrf_token VARCHAR(64) NOT NULL, 
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        INDEX idx_token(token),
        INDEX idx_expires(expires_at)
    )");
}

function createAuditTable(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS audit_log(
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        user_email VARCHAR(255) NOT NULL,
        action VARCHAR(50) NOT NULL, 
        ip_address VARCHAR(45) NOT NULL, 
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )");
}

function seedUsers(PDO $db): void
{
    $count = $db->query("SELECT count(*) FROM users ORDER BY created_at")->fetchColumn();
    if($count > 0) {
        return;
    }

    $stmt = $db->prepare("INSERT INTO users(name, email, password_hash, role) VALUES(?, ?, ?, ?)");
    $stmt->execute(["Alice Morgan", "alice@example.com", password_hash("Test123", PASSWORD_DEFAULT), "ADMIN"]);
    $stmt->execute(["Bob Carter", "bob@example.com", password_hash("Test123", PASSWORD_DEFAULT), "USER"]);
    $stmt->execute(["Carol Davis", "carol@example.com", password_hash("Test123", PASSWORD_DEFAULT), "USER"]);
}