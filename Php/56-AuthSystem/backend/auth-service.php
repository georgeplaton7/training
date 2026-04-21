<?php
declare(strict_types=1);

require_once __DIR__ . "/users-service.php";
require_once __DIR__ . "/sessions-service.php";
require_once __DIR__ . "/audit-service.php";

const COOKIE_NAME = "SESSION_ID";

/**
 * Will login the current user
 *
 * @param PDO $db
 * @param $username
 * @param $password
 * @return array|string[]
 */
function loginUser(PDO $db, $username, $password): array
{
    $user = getUserByUsername($db, $username);
    if(!$user) {
        createNewAuditLog($db, 0, $username, AUDIT_ACTION::LOGIN_FAILURE, $_SERVER['REMOTE_ADDR']);
        return ["error" => "Could not find username/password matching"];
    }

    if($user && password_verify($password, $user["password_hash"])) {
        // User successfully authenticated
        // 1. Generate session and CSRF token
        $sessionId = getRandomToken();
        $csrfToken = getRandomToken();
        $expiresAt =  date('Y-m-d H:i:s', strtotime('+24 hours'));

        // 2. Save the session
        $createdSession = createNewSession($db, $sessionId, $user["id"], $csrfToken, $expiresAt);
        if(isset($createdSession["error"])) {
            return ["error" => "Failed to save the session"];
        }

        // 3. Set the HttpOnly cookie
        setLoginCookie($sessionId, strtotime("+24 hours"));
        unset($user["password_hash"]);

        createNewAuditLog($db, $user["id"], $user["email"], AUDIT_ACTION::LOGIN_SUCCESS, $_SERVER['REMOTE_ADDR']);
        // 3. Return CSRF token
        return ["csrfToken" => $csrfToken, "user" => $user];
        // 4. audit
    } else {
        createNewAuditLog($db, 0, $username, AUDIT_ACTION::LOGIN_FAILURE, $_SERVER['REMOTE_ADDR']);
    }

    return ["error" => "Invalid credentials"];
}

/**
 * Will logout current user identified by the current session (COOKIE sent by browser = SESSION_ID)
 * @param PDO $db
 * @return string[]
 */
function logoutUser(PDO $db): array {
    $sessionId = $_COOKIE[COOKIE_NAME] ?? "";
    deleteSession($db, $sessionId);
    setLoginCookie($sessionId, strtotime("-24 hours"));
    return ["status" => "success"];
}

function getCrtUser(PDO $db): array
{
    return validateAuthAndGetCrtUser($db);
}

function getAdminUser(PDO $db): array
{
    $user = validateAuthAndGetCrtUser($db);
    if(isset($user["error"])) {
        return $user;
    }
    if($user["role"] !== "ADMIN") {
        createNewAuditLog($db, (int) $user["id"], $user["email"], AUDIT_ACTION::INVALID_PERMISSIONS, $_SERVER['REMOTE_ADDR']);
        return ["error" => "Invalid permissions"];
    }

    return $user;
}

function validateAuthAndGetCrtUser(PDO $db): array
{
    $sessionId = $_COOKIE[COOKIE_NAME] ?? "";
    if(empty($sessionId)) {
        return ["error" => "Not authenticated"];
    }

    $session = getSessionByToken($db, $sessionId);
    if(!$session) {
        return ["error" => "Session expired!"];
    }

    $csrfHeader = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
    if(empty($csrfHeader)) {
        return ["error" => "Please send CSRF Header - HTTP_X_CSRF_TOKEN!"];
    }
    if(!hash_equals(strtolower($session["csrf_token"]), strtolower($csrfHeader))) {
        createNewAuditLog($db, $session["user_id"], $session["user_id"], AUDIT_ACTION::LOGIN_CSRF_REJECTED, $_SERVER['REMOTE_ADDR']);
        return ["error" => "Invalid CSRF token!"];
    }

    $user = getUserById($db, $session["user_id"]);
    if($user) {
        unset($user["password_hash"]);
        return $user;
    }

    createNewAuditLog($db, $session["user_id"], $session["user_id"], AUDIT_ACTION::LOGIN_USER_NOT_FOUND, $_SERVER['REMOTE_ADDR']);
    return ["error" => "User could not be found!"];
}


// UTILS

function getRandomToken(): string
{
    return bin2hex(random_bytes(32));
}

function setLoginCookie($sessionId, $expireTime): void
{
    setcookie(COOKIE_NAME, $sessionId, [
        "expires" => $expireTime ,
        "path" => "/",
        "httponly" => true,
        "samesite" => "Strict" // prevents CSRF from other sites
    ]);
}