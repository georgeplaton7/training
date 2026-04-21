<?php
declare(strict_types=1);

// Autoloader: maps namespace\Class to namespace/Class.php
spl_autoload_register(function (string $class) {
    $file = __DIR__ . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// ---------------------------------------------------------------------------
// Database setup (SQLite)
// ---------------------------------------------------------------------------
$dbFile = __DIR__ . '/database.db';
$isNew  = !file_exists($dbFile);
$pdo    = new PDO("sqlite:$dbFile", null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA journal_mode = WAL');
$pdo->exec('PRAGMA foreign_keys = ON');

if ($isNew) {
    $pdo->exec('
        CREATE TABLE products (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            price_cents INTEGER NOT NULL,
            stock INTEGER NOT NULL DEFAULT 0,
            category TEXT NOT NULL DEFAULT ""
        )
    ');
    $pdo->exec('
        CREATE TABLE orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_name TEXT NOT NULL,
            customer_email TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT "pending",
            total_cents INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL DEFAULT (datetime("now"))
        )
    ');
    $pdo->exec('
        CREATE TABLE order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            product_id INTEGER NOT NULL,
            quantity INTEGER NOT NULL,
            unit_price_cents INTEGER NOT NULL,
            line_total_cents INTEGER NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (product_id) REFERENCES products(id)
        )
    ');

    // Seed a few products so orders can reference them
    $stmt = $pdo->prepare('INSERT INTO products (name, price_cents, stock, category) VALUES (?, ?, ?, ?)');
    $stmt->execute(['Widget A', 1999, 100, 'widgets']);
    $stmt->execute(['Widget B', 4999, 50, 'widgets']);
    $stmt->execute(['Gadget C', 9999, 25, 'gadgets']);
}

// ---------------------------------------------------------------------------
// Dependency wiring
// ---------------------------------------------------------------------------
$productRepository   = new \product\ProductRepository($pdo);
$orderRepository     = new \order\OrderRepository($pdo);
$orderItemRepository = new \orderItem\OrderItemRepository($pdo);

$orderService    = new \order\OrderService($orderRepository, $productRepository, $orderItemRepository);
$orderController = new \order\OrderController($orderService);

// ---------------------------------------------------------------------------
// Router
// ---------------------------------------------------------------------------
$method = $_SERVER['REQUEST_METHOD'];
$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Match /orders or /orders/{id}
if (preg_match('#^/orders(?:/(\d+))?$#', $uri, $matches)) {
    $id = isset($matches[1]) ? (int) $matches[1] : null;

    switch ($method) {
        case 'POST':
            $orderController->create();
            break;
        case 'GET':
            $id !== null
                ? $orderController->readOne($id)
                : $orderController->readAll();
            break;
        case 'PUT':
            if ($id !== null) {
                $orderController->update($id);
            } else {
                jsonError('PUT requires an order ID', 400);
            }
            break;
        case 'DELETE':
            if ($id !== null) {
                $orderController->delete($id);
            } else {
                jsonError('DELETE requires an order ID', 400);
            }
            break;
        default:
            jsonError('Method not allowed', 405);
    }
} else {
    jsonError('Not found', 404);
}

function jsonError(string $message, int $status): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode(['error' => $message]);
}
