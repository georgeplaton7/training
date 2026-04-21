<?php
declare(strict_types=1);

enum AUDIT_ACTION: string
{

    case LOGIN_SUCCESS = 'LOGIN_SUCCESS';

    case LOGIN_FAILURE = 'LOGIN_FAILURE';
    case LOGIN_CSRF_REJECTED = 'LOGIN_CSRF_REJECTED';
    case LOGIN_USER_NOT_FOUND = 'LOGIN_USER_NOT_FOUND';
    case INVALID_PERMISSIONS = 'INVALID_PERMISSIONS';

}

function getAllAuditsByUser(PDO $db, int $userId): array
{
    $stmt = $db->prepare("SELECT * FROM audit_log WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllAuditLogs(PDO $db): array
{
    return $db->query("SELECT a.*, u.name AS userName, u.email AS userEmail
        FROM audit_log a
        LEFT JOIN users u ON a.user_id = u.id
        ORDER BY a.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

function createNewAuditLog(PDO $db, int $userId, string $userEmail, \AUDIT_ACTION $action, string $ipAddress): array
{
    try{
        $stmt = $db->prepare("INSERT INTO audit_log(user_id, user_email, action, ip_address) VALUES(?, ?, ?, ?)");
        $stmt->execute([$userId, $userEmail, $action->value, $ipAddress]);
        $lastInserted = $db->lastInsertId();
        return ["id" => $lastInserted, "status" => "success"];
    } catch (Throwable $err) {
        error_log("Failed to insert a new audit log in db: " . $err->getMessage());
    }

    return ["error" => "Failed to insert a new audit log into db"];
}