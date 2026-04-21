<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/product-service.php';
require_once __DIR__ . '/order-service.php';

const GET_PRODUCTS = 'getProducts';
const GET_ORDERS = 'getOrders';
const GET_STATS = 'getStats';
const GET_TOP_PRODUCTS = 'getTopProducts';
const GET_CATEGORY_REVENUE = 'getCategoryRevenue';
const CREATE_ORDER = 'createOrder';
const CREATE_PRODUCT = 'createProduct';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Preflight request — browser sends OPTIONS before POST/PUT
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$db = initDb();

$method = $_SERVER['REQUEST_METHOD'];
$cmd = $_GET['cmd'] ?? '';

switch ($cmd) {
    case GET_ORDERS: {
        $data = getOrders($db);
        echo json_encode($data);
        break;
    }
    case GET_PRODUCTS: {
        $data = getProducts($db);
        echo json_encode($data);
        break;
    }
    case GET_STATS: {
        $data = getOrderStats($db);
        echo json_encode($data);
        break;
    }
    case GET_TOP_PRODUCTS: {
        $data = getTopProducts($db);
        echo json_encode($data);
        break;
    }
    case GET_CATEGORY_REVENUE: {
        $data = getCategoryRevenue($db);
        echo json_encode($data);
        break;
    }
    case CREATE_ORDER: {
        $body = getJsonBody();
        $created = createOrder($db, $body);
        respondWithCreated($created);
        break;
    }
    case CREATE_PRODUCT: {
        $body = getJsonBody();
        error_log("Create product" . print_r($body, true));
        $created = createProduct($db, $body);
        respondWithCreated($created);
        break;
    }
    default: {
        error_log("CMD not routed: " . $cmd);
        http_response_code(400);
        echo json_encode(["error" => "Unknown command"]);
    }
}

function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true);
}

function respondWithCreated(array $created): void
{
    if (isset($created['error'])) {
        http_response_code(422);
        echo json_encode($created);
    } else {
        http_response_code(201);
        echo json_encode($created);
    }
}
