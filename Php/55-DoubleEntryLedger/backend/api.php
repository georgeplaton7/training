<?php
declare(strict_types=1);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/csv-import-file.php";
require_once __DIR__ . "/accounts-service.php";
require_once __DIR__ . "/ledger-entries-service.php";

$db = initDb();

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$method = $_SERVER["REQUEST_METHOD"];
$url = $_SERVER["PATH_INFO"] ?? "/";

// Preflight requests
if($method === 'OPTIONS') {
    http_response_code(204);
    return;
}

if($method === "POST" && str_contains($url, "/api/importAccounts")) {
    $data = importAccounts($db, getBody());
    respond($data);
    return;
} else if($method === "POST" && str_contains($url, "/api/importLedgerEntries")) {
    $data = importLedgerEntries($db, getBody());
    respond($data);
    return;
} else if($method === "POST" && str_contains($url, "/api/importLedgerEntryLines")) {
    $data = importLedgerEntryLines($db, getBody());
    respond($data);
    return;
} else if($method === "GET" && str_contains($url, "/api/accounts")) {
    $data = listAccounts($db);
    respond($data);
    return;
} else if($method === "POST" && str_contains($url, "/api/ledger-entries")) {
    $data = createLedgerEntry($db, getBody());
    respond($data);
    return;
} else {
    http_response_code(404);
    echo json_encode(["error" => "No such route!"]);
}


function respond($data): void
{
    if(isset($data["error"])) {
        http_response_code(422);
    } else {
        http_response_code(200);
    }
    echo json_encode($data);
}

function getBody(): array {
    $contentType = $_SERVER["CONTENT_TYPE"];
    if(str_contains($contentType, "application/json")) {
        $raw =  json_decode(file_get_contents("php://input"), true);
        return is_array($raw) ? $raw : [];
    }
    return $_POST;
}