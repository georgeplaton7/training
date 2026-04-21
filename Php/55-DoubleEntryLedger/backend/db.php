<?php
declare(strict_types=1);

$db = null;

function initDb(): PDO
{
    global $db;
    if($db !== null) {
        return $db;
    }

    $db = new PDO("mysql:host=localhost;dbname=ledger_55;charset=utf8mb4", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    createTables($db);

    return $db;
}

function createTables(PDO $db): void
{
    createAccountsTable($db);
    createLedgerEntries($db);
    createLedgerEntryLines($db);
}

function createAccountsTable(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS accounts (
        id             BIGINT PRIMARY KEY AUTO_INCREMENT,
        parent_id      BIGINT NULL,
        code           VARCHAR(255) NOT NULL UNIQUE,
        name           VARCHAR(255) NOT NULL,
        account_type   ENUM('ASSET','LIABILITY','EQUITY','REVENUE','EXPENSE') NOT NULL,
        normal_balance ENUM('DEBIT','CREDIT') NOT NULL,
        is_active      BOOLEAN NOT NULL DEFAULT TRUE,
        created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

        KEY idx_ledger_accounts_parent_id    (parent_id),
        KEY idx_ledger_accounts_account_type (account_type),

        CONSTRAINT fk_ledger_accounts_parent
            FOREIGN KEY (parent_id) REFERENCES accounts(id)
            ON DELETE RESTRICT
            ON UPDATE CASCADE
    ) ENGINE=InnoDB");
}

function createLedgerEntries(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS ledger_entries (
        id          BIGINT PRIMARY KEY AUTO_INCREMENT,
        description VARCHAR(500) NOT NULL,
        reference   VARCHAR(255) NULL,
        entry_date  DATE NOT NULL,
        status      ENUM('DRAFT','POSTED','VOIDED') NOT NULL DEFAULT 'POSTED',
        created_by  VARCHAR(255) NOT NULL DEFAULT 'system',
        created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

        KEY idx_ledger_entries_entry_date (entry_date),
        KEY idx_ledger_entries_status     (status),
        KEY idx_ledger_entries_reference  (reference)
    ) ENGINE=InnoDB");
}

function createLedgerEntryLines(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS ledger_entry_lines (
        id                  BIGINT PRIMARY KEY AUTO_INCREMENT,
        entry_id            BIGINT NOT NULL,
        account_id          BIGINT NOT NULL,
        description         VARCHAR(500) NULL,
        debit_amount_cents  BIGINT UNSIGNED NOT NULL DEFAULT 0,
        credit_amount_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
        line_order          INT UNSIGNED NOT NULL DEFAULT 1,
        created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

        KEY idx_ledger_entry_lines_entry_account (entry_id, account_id),
        KEY idx_ledger_entry_lines_account_id    (account_id),

        CONSTRAINT fk_ledger_entry_lines_entry
            FOREIGN KEY (entry_id) REFERENCES ledger_entries(id)
            ON DELETE CASCADE
            ON UPDATE CASCADE,

        CONSTRAINT fk_ledger_entry_lines_account
            FOREIGN KEY (account_id) REFERENCES accounts(id)
            ON DELETE RESTRICT
            ON UPDATE CASCADE,

        CONSTRAINT chk_ledger_entry_lines_one_side_only
            CHECK (
                (debit_amount_cents > 0 AND credit_amount_cents = 0)
                OR
                (credit_amount_cents > 0 AND debit_amount_cents = 0)
            )
    ) ENGINE=InnoDB");
}