<?php

declare(strict_types=1);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/clients-service.php";
require_once __DIR__ . "/invoice-service.php";
require_once __DIR__ . "/payments-service.php";

const ROUTE_GET_CLIENTS = "getClients";
const ROUTE_GET_INVOICES = "getInvoices";
const ROUTE_GET_PAYMENTS = "getPayments";
const ROUTE_CREATE_CLIENT = "createClient";
const ROUTE_CREATE_INVOICE = "createInvoice";
const ROUTE_CREATE_PAYMENT = "createPayment";

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$db = initDb();
$cmd = $_GET['cmd'] ?? '';

switch($cmd) {
    case ROUTE_GET_CLIENTS: {
        echo json_encode(getAllClients($db));
        break;
    }
    case ROUTE_GET_INVOICES: {
        echo json_encode(getAllInvoices($db));
        break;
    }
    case ROUTE_GET_PAYMENTS: {
        echo json_encode(getAllPayments($db));
        break;
    }
    case ROUTE_CREATE_CLIENT: {
        $body = getJsonBody();
        $result = createClient($db, $body);
        respondWithCreated($result);
        break;
    }
    case ROUTE_CREATE_INVOICE: {
        $body = getJsonBody();
        $result = createInvoice($db, $body);
        respondWithCreated($result);
        break;
    }
    case ROUTE_CREATE_PAYMENT: {
        $body = getJsonBody();
        $result = createPayment($db, $body);
        respondWithCreated($result);
        break;
    }
    default: {
        error_log("No known command: " . $cmd);
        http_response_code(400);
        echo json_encode(["error" => "No known command: " . $cmd]);
    }
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON']);
        exit;
    }
    return $data;
}

function respondWithCreated(array $result): void
{
    if (isset($result['error'])) {
        http_response_code(422);
    } else {
        http_response_code(201);
    }
    echo json_encode($result);
}
