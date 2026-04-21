<?php
declare(strict_types=1);


function getUserById(PDO $db, int $userId): array|false
{
    $stmt =  $db->prepare("SELECT * FROM users where id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getUserByUsername(PDO $db, string $username): array|false
{
    $stmt =  $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$username]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getAllUsers(PDO $db): array
{
    return $db->query("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC")
        ->fetchAll(PDO::FETCH_ASSOC);
    // Note: no password_hash in SELECT — never expose passwords
}