<?php

declare(strict_types=1);

$db = null;

function initDb(): PDO
{
    global $db;
    if($db !== null) {
        return $db;
    }

    $db = new PDO('sqlite:' . __DIR__ . '/data.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("PRAGMA foreign_keys = ON");

    $created = createTables($db);
    if(!$created) {
        error_log("Failed to create database tables");
        // todo throw exception ?
    } else {
        error_log("DB Created successfully");
    }
    return $db;
}

function createTables(PDO $db): bool
{
    $created = createClientsTable($db) &&
        createInvoicesTable($db) &&
        createInvoiceItemsTable($db) &&
        createPaymentsTable($db);

    return $created && seedData($db);
}

function createClientsTable(PDO $db): bool
{
    return $db->exec("CREATE TABLE IF NOT EXISTS clients (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            description TEXT,
            email TEXT NOT NULL UNIQUE,
            phone TEXT,
            company TEXT,
            category TEXT NOT NULL DEFAULT 'CORPORATION',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )") === 0; // ON create tables it always returns 0!!
}

function createInvoicesTable(PDO $db): bool
{
    return $db->exec("CREATE TABLE IF NOT EXISTS invoices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_id INTEGER references clients(id),
            number TEXT NOT NULL UNIQUE,
            status TEXT NOT NULL DEFAULT 'DRAFT',
            total_cents INT NOT NULL,
            total_wo_tax_cents INT NOT NULL,
            tax_rate REAL NOT NULL DEFAULT 0.19,
            tax_amount_cents INT NOT NULL,
            due_date TEXT NOT NULL,
            description TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )") === 0;
}

function createInvoiceItemsTable(PDO $db): bool
{
    return $db->exec("CREATE TABLE IF NOT EXISTS invoice_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice_id INTEGER REFERENCES invoices(id),
            description TEXT,
            quantity INT NOT NULL DEFAULT 1 CHECK(quantity >= 1),
            unit_price_cents INT NOT NULL,
            line_total_cents INT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )") === 0;
}

function createPaymentsTable(PDO $db): bool
{
    return $db->exec("CREATE TABLE IF NOT EXISTS payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice_id INTEGER REFERENCES invoices(id),
            total_cents INT NOT NULL,
            payment_method TEXT NOT NULL DEFAULT 'BANK',
            reference TEXT,
            paid_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )") === 0;
}

function seedData(PDO $db): bool
{
    return seedClients($db) && seedInvoices($db) && seedInvoiceItems($db) && seedPayments($db);
}

function seedClients(PDO $db): bool
{
    $count = $db->query("SELECT count(*) from clients")->fetchColumn();
    if($count > 0) {
        return false;
    }

    $stmt = $db->prepare("INSERT INTO clients(name, description, email, phone, company, category) VALUES
                          (?, ?, ?, ?, ?, ?)");
    return $stmt->execute(["Acme Social", "Social media platform", "info@acme-social.example.com", "+1-555-0100", "Acme Social Inc.", "Social media"]) &&
        $stmt->execute(["Contoso Cloud", "Cloud platform", "info@contoso-cloud.example.com", "+1-555-0101", "Contoso Cloud Inc.", "Internet company"]);
}

function seedInvoices(PDO $db): bool
{
    $count = (int) $db->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec("INSERT INTO invoices (client_id, number, status, total_cents, total_wo_tax_cents, tax_rate, tax_amount_cents, due_date, description) VALUES
        (1, 'INV-001', 'PAID',    1190000, 1000000, 0.19, 190000, '2026-02-01', 'Social media campaign Q1'),
        (1, 'INV-002', 'SENT',     595000,  500000, 0.19,  95000, '2026-03-15', 'Ad platform integration'),
        (1, 'INV-003', 'DRAFT',    238000,  200000, 0.19,  38000, '2026-04-01', 'Analytics dashboard setup'),
        (2, 'INV-004', 'PAID',    2380000, 2000000, 0.19, 380000, '2026-01-15', 'Cloud infrastructure setup'),
        (2, 'INV-005', 'OVERDUE',  714000,  600000, 0.19, 114000, '2026-02-28', 'API gateway development'),
        (2, 'INV-006', 'SENT',     357000,  300000, 0.19,  57000, '2026-03-30', 'Monitoring and alerting'),
        (1, 'INV-007', 'PAID',     476000,  400000, 0.19,  76000, '2026-01-20', 'Data migration project'),
        (2, 'INV-008', 'DRAFT',    178500,  150000, 0.19,  28500, '2026-04-15', 'Security audit')
    ");

    return true;
}

function seedInvoiceItems(PDO $db): bool
{
    $count = (int) $db->query("SELECT COUNT(*) FROM invoice_items")->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec("INSERT INTO invoice_items (invoice_id, description, quantity, unit_price_cents, line_total_cents) VALUES
        (1, 'Facebook Ads management', 2, 350000, 700000),
        (1, 'Content creation', 5, 60000, 300000),
        (2, 'API integration hours', 10, 50000, 500000),
        (3, 'Dashboard design', 4, 50000, 200000),
        (4, 'AWS setup and migration', 1, 1200000, 1200000),
        (4, 'Kubernetes cluster config', 8, 100000, 800000),
        (5, 'API gateway development', 12, 50000, 600000),
        (6, 'Grafana dashboards', 6, 50000, 300000),
        (7, 'Data migration - phase 1', 1, 250000, 250000),
        (7, 'Data migration - phase 2', 1, 150000, 150000),
        (8, 'Penetration testing', 3, 50000, 150000)
    ");

    return true;
}

function seedPayments(PDO $db): bool
{
    $count = (int) $db->query("SELECT COUNT(*) FROM payments")->fetchColumn();
    if ($count > 0) {
        return false;
    }

    $db->exec("INSERT INTO payments (invoice_id, total_cents, payment_method, reference, paid_at) VALUES
        (1, 1190000, 'BANK', 'TXN-FB-001', '2026-01-28'),
        (4, 1500000, 'BANK', 'TXN-GOOG-001', '2026-01-10'),
        (4,  880000, 'CARD', 'TXN-GOOG-002', '2026-01-14'),
        (7,  476000, 'BANK', 'TXN-FB-002', '2026-01-18'),
        (5,  200000, 'BANK', 'TXN-GOOG-003', '2026-03-15')
    ");

    return true;
}

