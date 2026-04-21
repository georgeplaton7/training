<?php

declare(strict_types=1);

function getProducts(PDO $db): array
{
    return $db->query("SELECT * FROM products o ORDER BY o.created_at DESC")
        ->fetchAll(PDO::FETCH_ASSOC);
}

function fetchProduct(PDO $db, int $id): array|false
{
    $stmt = $db->prepare("SELECT * FROM products p WHERE p.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createProduct(PDO $db, array $data): array
{
    error_log("Creating product: " . print_r($data, true));
    $name = trim($data['name'] ?? '');
    $category = trim($data['category'] ?? '');
    $price = (int) ($data['price'] ?? 0);
    $stock = (int) ($data['stock'] ?? 0);
    $currency = trim($data['currency'] ?? '');
    $description = trim($data['description'] ?? '');

    if(empty($name) || empty($category)) {
        return ["error" => "Name and category are required"];
    }
    if($price <= 0) {
        return ["error" => "Price must be greater than 0"];
    }
    if($stock < 0) {
        return ["error" => "Stock must be greater than 0"];
    }

    try {
        $db->beginTransaction();
        $stmt = $db->prepare('INSERT INTO products(name, description, category, price_cents, currency, stock)
        VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$name, $description, $category, $price, $currency, $stock]);
        $createdId = (int) $db->lastInsertId();
        $db->commit();
        return ["id" => $createdId, "status" => "CREATED"];
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Failed to create product" . $e->getMessage());
        return(['error' => "Order creation failed"]);
    }
}