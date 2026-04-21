<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/transactions-service.php';
require_once __DIR__ . '/categories-service.php';
require_once __DIR__ . '/accounts-service.php';
require_once __DIR__ . '/csv-service.php';

const ROUTE_IMPORT_TRANSACTIONS_CSV = "importTransactionsAsCsv";
const ROUTE_IMPORT_ACCOUNTS_CSV = "importAccountsAsCsv";
const ROUTE_IMPORT_CATEGORIES_CSV = "importCategoriesAsCsv";
const ROUTE_GET_TRANSACTIONS = "getTransactions";
const ROUTE_GET_ACCOUNTS = "getAccounts";
const ROUTE_GET_CATEGORIES = "getCategories";
const ROUTE_GET_RUNNING_BALANCE_PER_ACCOUNT = "getRunningBalancePerAccount";
const ROUTE_GET_MONTHLY_TRENDS = "getMonthlyTrends";
const ROUTE_GET_CATEGORY_RANKING = "getCategoryRanking";
const ROUTE_GET_DAILY_SPENDING = "getDailySpending";
const ROUTE_GET_BUDGET_VS_ACTUAL = "getBudgetVsActual";
const ROUTE_GET_TOP_SPENDING_STREAKS = "getTopSpendingStreaks";
const ROUTE_GET_ANALYTICS_SUMMARY = "getAnalyticsSummary";


$db = initDb();

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");


if($_SERVER['REQUEST_METHOD'] === "OPTIONS") {
    http_response_code(204);
    exit;
}

// In case we want to implement using direct paths, we can do the following:

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if($method === 'GET' && ($path === '/api/transactions' || $_GET["cmd"] === "getTransactions" )) {
    respond(getAllTransactionsByFilters($db, $_GET));
    return;
}

//if ($method === 'GET' && $path === '/api/expenses') {
//    respond(getAllExpenses($db));
//} elseif ($method === 'POST' && $path === '/api/expenses') {
//    respond(createExpense($db, getRequestBody()));
//} elseif ($method === 'GET' && preg_match('#^/api/expenses/(\d+)$#', $path, $m)) {
//    respond(getExpense($db, (int) $m[1])); // $m[1] = captured ID
//} elseif ($method === 'PUT' && preg_match('#^/api/expenses/(\d+)$#', $path, $m)) {
//    respond(updateExpense($db, (int) $m[1], getRequestBody()));
//} elseif ($method === 'DELETE' && preg_match('#^/api/expenses/(\d+)$#', $path, $m)) {
//    deleteExpense($db, (int) $m[1]);
//    http_response_code(204); // no body
//} else {
//    http_response_code(404);
//    echo json_encode(['error' => 'Route not found']);
//}


// Generic routing based on CMD paratmers
$cmd = $_GET["cmd"] ?? "";
switch ($cmd) {
    case ROUTE_IMPORT_ACCOUNTS_CSV: {
        $data = getRequestBody();
        $response = importAccountsFromCsv($db, $data);
        respond($response);
        break;
    }
    case ROUTE_IMPORT_CATEGORIES_CSV: {
        $data = getRequestBody();
        $response = importCategoriesFromCsv($db, $data);
        respond($response);
        break;
    }
    case ROUTE_IMPORT_TRANSACTIONS_CSV: {
        $data = getRequestBody();
        $response = importTransactionsFromCsv($db, $data);
        respond($response);
        break;
    }
    case ROUTE_GET_TRANSACTIONS: {
        $data = getAllTransactions($db);
        respond($data);
        break;
    }
    case ROUTE_GET_ACCOUNTS: {
        $data = getAllAccounts($db);
        respond($data);
        break;
    }
    case ROUTE_GET_RUNNING_BALANCE_PER_ACCOUNT: {
        $data = getRunningBalancePerAccount($db);
        respond($data);
        break;
    }
    case ROUTE_GET_MONTHLY_TRENDS: {
        $data = getMonthlyTrends($db);
        respond($data);
        break;
    }
    case ROUTE_GET_CATEGORY_RANKING: {
        $data = getCategoryRanking($db);
        respond($data);
        break;
    }
    case ROUTE_GET_DAILY_SPENDING: {
        $data = getDailySpending($db);
        respond($data);
        break;
    }
    case ROUTE_GET_BUDGET_VS_ACTUAL: {
        $data = getBudgetVsActual($db);
        respond($data);
        break;
    }
    case ROUTE_GET_TOP_SPENDING_STREAKS: {
        $data = getTopSpendingStreaks($db);
        respond($data);
        break;
    }
    case ROUTE_GET_ANALYTICS_SUMMARY: {
        $data = getAnalyticsSummary($db);
        respond($data);
        break;
    }
    case ROUTE_GET_CATEGORIES: {
        $data = getAllCategories($db);
        respond($data);
        break;
    }
    default: {
        error_log("Unknown command: " . $cmd);
        http_response_code(422);
        echo json_encode(["error" => "Unknown command: " . $cmd]);
    }
}

function getRequestBody(): array
{
    $contentType = $_SERVER["CONTENT_TYPE"] ?? "";
    if(str_contains($contentType, "application/json")) {
        return json_decode(file_get_contents("php://input"), true) ?? [];
    } else {
        return $_POST; // multipart/form-data (POST request)
    }
}

function respond($data): void
{
    if(isset($data["error"])) {
        error_log("Error response: " . $data["error"]);
        http_response_code(422);
        echo json_encode(["error" => $data["error"]]);
    } else {
        http_response_code(200);
        echo json_encode($data);
    }
}