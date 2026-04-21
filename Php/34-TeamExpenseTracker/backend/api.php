<?php
declare(strict_types=1);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/employees-service.php";
require_once __DIR__ . "/expenses-service.php";
require_once __DIR__ . "/reimbursements-service.php";
require_once __DIR__ . "/dashboard-service.php";

CONST ROUTE_GET_EMPLOYEES = "getEmployees";
CONST ROUTE_CREATE_EMPLOYEE = "createEmployee";
CONST ROUTE_GET_EXPENSES = "getExpenses";
CONST ROUTE_CREATE_EXPENSE = "createExpense";
CONST ROUTE_APPROVE_EXPENSE = "approveExpense";
CONST ROUTE_REIMBURSE_EXPENSE = "reimburseExpense";
CONST ROUTE_GET_REIMBURSEMENTS = "getReimbursements";
CONST ROUTE_GET_DASHBOARD = "getDashboard";

$db = initDb();

header("Content-Type: application/json");
header("Access-Allow-Control-Origin: *");

$cmd = $_GET["cmd"] ?? '';

switch ($cmd) {
    case ROUTE_GET_EMPLOYEES: {
        $data = getAllEmployees($db);
        respond($data);
        break;
    }
    case ROUTE_GET_EXPENSES: {
        $data = getAllExpenses($db);
        respond($data);
        break;
    }
    case ROUTE_GET_REIMBURSEMENTS: {
        $data = getAllReimbursements($db);
        respond($data);
        break;
    }
    case ROUTE_CREATE_EXPENSE: {
        $jsonBody = getJsonBody();
        $result = createExpense($db, $jsonBody);
        respond($result);
        break;
    }
    case ROUTE_CREATE_EMPLOYEE: {
        $jsonBody = getJsonBody();
        $result = createEmployee($db, $jsonBody);
        respond($result);
        break;
    }
    case ROUTE_APPROVE_EXPENSE: {
        $jsonBody = getJsonBody();
        $result = approveExpense($db, $jsonBody);
        respond($result);
        break;
    }
    case ROUTE_GET_DASHBOARD: {
        $data = getDashboard($db);
        respond($data);
        break;
    }
    case ROUTE_REIMBURSE_EXPENSE: {
        $jsonBody = getJsonBody();
        $result = reimburseExpense($db, $jsonBody);
        respond($result);
        break;
    }
    default: {
     http_response_code(422);
     error_log("Wrong command: " . $cmd . "!");
     echo json_encode(["error" => "Wrong command given!"]);
    }
}

function getJsonBody() {
    $raw = file_get_contents("php://input");
    return json_decode($raw, true);
}

function respond($data): void
{
    if(isset($data["error"])) {
        http_response_code(422);
        echo json_encode($data);
    } else {
        http_response_code(200);
        echo json_encode($data);
    }
}