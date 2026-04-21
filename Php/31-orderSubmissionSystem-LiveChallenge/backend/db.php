<?php

declare(strict_types=1);

$db = null;

/**
 * Order submission system
 *
 * Tables:
 *
 * products (id, name, description, category, price_cents, stock, currency, created_at) // modified_at - etc.
 * orders (id, person_id, status, totalprice_cents, currency, created_at)
 * order_items (id, product_id, order_id, quantity,  unit_price_cents, totalprice_cents, currency, created_at)
 * person( id, name, description, age, gender, email, created_at)
 *
 */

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
    error_log("Database tables created: " . $created);

    return $db;
}

function createTables(PDO $db): bool
{
    return createProductsTable($db) &&
    createPersonTable($db) &&
    createOrdersTable($db) &&
    createOrderItemsTable($db) && seedData($db);
}

/**
 * @param PDO $db
 * @return bool
 */
function createProductsTable(PDO $db): bool
{
    return $db->exec('
        CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT, 
            category TEXT NOT NULL,
            price_cents INTEGER NOT NULL,
            currency TEXT NOT NULL,
            stock INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )
    ') === 0;
}

/**
 * @param PDO $db
 * @return bool
 */
function createOrdersTable(PDO $db): bool
{
    return $db->exec('
        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            person_id INTEGER REFERENCES persons(id),
            status TEXT NOT NULL DEFAULT \'CREATED\',
            total_price_cents INTEGER NOT NULL,
            currency TEXT NOT NULL DEFAULT \'USD\',
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )
    ') === 0;
}

/**
 * order_items (id, product_id, order_id, quantity,  unit_price, totalPrice, currency, created_at)
 *
 * @param PDO $db
 * @return bool
 */
function createOrderItemsTable(PDO $db): bool
{
    return $db->exec('
        CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER references products(id),
            order_id INTEGER references orders(id),
            quantity INTEGER NOT NULL DEFAULT 1,
            unit_price_cents INTEGER NOT NULL,
            total_price_cents INTEGER NOT NULL,
            currency TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )
    ') === 0;
}

/**
 * person( id, name, description, age, gender, email, created_at)
 *
 * @param PDO $db
 * @return bool
 */
function createPersonTable(PDO $db): bool
{
    return $db->exec('
        CREATE TABLE IF NOT EXISTS persons (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            age INTEGER,
            gender TEXT,
            email TEXT NOT NULL UNIQUE,
            created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
        )
    ') === 0;
}

function seedData(PDO $db): bool
{
    $count = (int) $db->query("Select count(*) from products")->fetchColumn();
    if($count !== 0) {
        error_log("Table already has data");
        return false;
    }

    $db->exec("INSERT INTO products(name, description, category, price_cents, currency, stock) VALUES
                        ('Ipad', 'Great ipad', 'Ipad', 10000, 'USD', 10),
                        ('Ipad2', 'Great ipad2', 'Ipad', 20000, 'USD', 11),
                        ('Iphone 15', 'Latest iphone', 'Iphone', 50000, 'USD', 12),
                        ('Iphone 17', 'Latest iphone', 'Iphone', 50000, 'USD', 13),
                        ('Iphone 18', 'Latest iphone', 'Iphone', 50000, 'USD', 14),
                        ('Macbook 15', 'Latest macbook', 'Macbook', 50000, 'USD', 15)
    ");

    $db->exec("INSERT INTO persons(id, name, description, age, gender, email) VALUES
                        (1, 'Alice Morgan', 'Coder', 35, 'FEMALE', 'alice@example.com'),
                        (2, 'Bob Carter', 'Engineer', 30, 'MALE', 'bob@example.com')
                        ");

    return true;
}