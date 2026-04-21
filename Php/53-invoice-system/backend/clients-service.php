<?php

declare(strict_types=1);

function getAllClients(PDO $db): array
{
    return $db->query("SELECT * FROM clients ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
}

function createClient(PDO $db, array $data): array
{
    $name = trim($data['name'] ?? '');
    $email = trim($data['email'] ?? '');
    $company = trim($data['company'] ?? '');
    $phone = trim($data['phone'] ?? '');
    $category = trim($data['category'] ?? 'CORPORATION');

    if ($name === '' || $email === '') {
        return ['error' => 'Name and email are required'];
    }

    try {
        $stmt = $db->prepare('INSERT INTO clients (name, email, company, phone, category) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $company, $phone, $category]);
        return ['id' => (int) $db->lastInsertId(), 'status' => 'CREATED'];
    } catch (\Throwable $e) {
        error_log('Failed to create client: ' . $e->getMessage());
        return ['error' => 'Failed to create client. Name or email may already exist.'];
    }
}
