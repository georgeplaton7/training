<?php

declare(strict_types=1);

$db = null;

function initDb(): PDO
{
    global $db;
    if($db !== null) {
        return $db;
    }

    $db = new PDO("mysql:host=localhost;dbname=php_analytics_dashboard;charset=utf8mb4", 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE DATABASE IF NOT EXISTS php_analytics_dashboard');

    error_log('MySQL connected. Server version: ' . $db->getAttribute(PDO::ATTR_SERVER_VERSION));

    createTables($db);
    return $db;
}

function createTables(PDO $db): void
{
    createAccounts($db);
    createCategories($db);
    createTransactions($db);
}

/**
 * accounts: id, name TEXT, type TEXT ('checking','savings','credit_card'), balance INT (cents), created_at TEXT
 * @param PDO $db
 * @return void
 */
function createAccounts(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS accounts(
                            id INT PRIMARY KEY AUTO_INCREMENT,
                            name VARCHAR(255) NOT NULL,
                            type VARCHAR(50) NOT NULL DEFAULT 'CHECKING',
                            balance_cents INT NOT NULL DEFAULT 0,
                            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
}

/**
 * categories: id, name, budget_monthly (cents), color
 * @param PDO $db
 * @return void
 */
function createCategories(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS categories(
                            id INT PRIMARY KEY AUTO_INCREMENT,
                            name VARCHAR(255) NOT NULL,
                            budget_monthly_cents INT NOT NULL DEFAULT 0,
                            color VARCHAR(20) NOT NULL DEFAULT 'red',
                            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
}

/**
 * transactions: id, account_id (FK), category_id (FK), description,
 * amount_cents (negative=expense, positive=income), submitted_at, created_at
 * @param PDO $db
 * @return void
 */
function createTransactions(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS transactions(
                            id INT PRIMARY KEY AUTO_INCREMENT,
                            account_id INT,
                            category_id INT,
                            description VARCHAR(500),
                            amount_cents INT NOT NULL DEFAULT 0,
                            submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                            FOREIGN KEY (account_id) REFERENCES accounts(id),
                            FOREIGN KEY (category_id) REFERENCES categories(id),
                            INDEX idx_tx_date (submitted_at),
                            INDEX idx_tx_account (account_id),
                            INDEX idx_tx_category (category_id),
                            INDEX idx_tx_amount (amount_cents)
    )");
}