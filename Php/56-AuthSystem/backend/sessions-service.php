<?php
declare(strict_types=1);

function getSessionByToken(PDO $db, string $sessionId): array|false
{
    $stmt = $db->prepare("SELECT * FROM sessions where token = ? and expires_at > NOW()");
    $stmt->execute([$sessionId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getExpiredSessions(PDO $db): array|false
{
    $stmt = $db->prepare("SELECT * FROM sessions where expires_at <= NOW()");
    $stmt->execute([]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createNewSession(PDO $db, string $token, int $userId, string $csrfToken, string $expiresAt): array
{
    try{
        $stmt = $db->prepare("INSERT INTO sessions(token, user_id, csrf_token, expires_at) VALUES(?, ?, ?, ?)");
        $stmt->execute([$token, $userId, $csrfToken, $expiresAt]);
        $lastInserted = $db->lastInsertId();
        return ["id" => $lastInserted, "status" => "success"];
    } catch (Throwable $err) {
        error_log("Failed to insert a new session in db: " . $err->getMessage());
    }

    return ["error" => "Failed to insert a new session into db"];
}

function deleteSession(PDO $db, $sessionToken): void
{
    $stmt = $db->prepare("DELETE FROM sessions where token = ?");
    $stmt->execute([$sessionToken]);
}

function deleteExpiredSessions(PDO $db): void
{
    $stmt = $db->prepare("DELETE FROM sessions where expires_at < NOW()");
    $stmt->execute([]);
}