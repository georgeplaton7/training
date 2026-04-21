<?php
declare(strict_types=1);

require_once __DIR__ . "/db.php";
require_once __DIR__ . "/audit-service.php";
require_once __DIR__ . "/sessions-service.php";
require_once __DIR__ . "/users-service.php";
require_once __DIR__ . "/auth-service.php";

header("Content-Type: application/json");
//header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-CSRF-Token");
header("Access-Control-Allow-Credentials: true");

$db = initDb();

deleteExpiredSessions($db);

$method = $_SERVER["REQUEST_METHOD"];
$path = $_SERVER['PATH_INFO'] ?? '/';  // /backend/api.php/api/login → "/api/login"

// Preflight requests
if($method === "OPTIONS") {
    http_response_code(204);
    exit;
}

error_log("path" . $path);

if($method === 'POST' && str_contains($path, "/api/login")) {
    $body = getPostBody();
    $response = loginUser($db, $body["username"], $body["password"]);
    respond($response); // it should contain the CSRF token
    return;
} else if($method === 'POST' && $path === "/api/logout") {
    $user = validateAuthAndGetCrtUser($db);
    if (isset($user['error'])) { respond($user); return; }
    $response = logoutUser($db);
    respond($response);
    return;
} else if($method === 'GET' && $path === "/api/getCrtUser") {
    $response = getCrtUser($db);
    respond($response); // it should contain the CSRF token
    return;
} else if($method === 'GET' && $path === "/api/getAdminUser") {
    $response = getAdminUser($db);
    respond($response);
    return;
} else if($method === 'GET' && $path === "/api/admin/users") {
    $user = validateAuthAndGetCrtUser($db);
    if (isset($user['error'])) { respond($user); return; }
    if ($user['role'] !== 'ADMIN') {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        return;
    }
    respond(getAllUsers($db));
    return;
} else if($method === 'GET' && $path === "/api/audit-log") {
    $user = validateAuthAndGetCrtUser($db);
    if (isset($user['error'])) { respond($user); return; }
    if ($user['role'] !== 'ADMIN') {
        http_response_code(403);
        echo json_encode(['error' => 'Forbidden']);
        return;
    }
    respond(getAllAuditLogs($db));
    return;
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Route not found']);
}

function getPostBody(): array {
    $contentType = $_SERVER["CONTENT_TYPE"];
    if(str_contains($contentType, "application/json")) {
        $raw = json_decode(file_get_contents("php://input"), true);
        return is_array($raw) ? $raw : [];
    }
    return $_POST; // this is application/form-raw-data
}

function respond($data) {
    if(isset($data["error"])) {
        http_response_code(401);
    } else {
        http_response_code(200);
    }
    echo json_encode($data);
}