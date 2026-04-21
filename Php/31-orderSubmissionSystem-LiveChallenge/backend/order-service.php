<?php

declare(strict_types=1);
require_once __DIR__ . '/product-service.php';
require_once __DIR__ . '/person-service.php';

enum OrderStatus: string
{
    case CREATED = 'CREATED';
    case PENDING = 'PENDING';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';
}

function getOrders(PDO $db): array
{
   return $db->query("SELECT o.id, p.name, o.status, o.total_price_cents, o.currency, o.created_at,
                                pr.name as productName
                            FROM orders o
                            JOIN persons p ON o.person_id = p.id
                            JOIN order_items oi ON oi.order_id = o.id
                            JOIN products pr ON oi.product_id = pr.id
         ORDER BY o.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
}

function getOrderStats(PDO $db): array
{
    return $db->query("SELECT count(o.id) as orderCount, 
                              AVG(o.total_price_cents) as avgOrderValue,
                              SUM(o.total_price_cents) as totalRevenue,
                              o.currency as currency
                            FROM orders o
         ORDER BY o.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
}

function getTopProducts(PDO $db): array
{
    return $db->query("SELECT 
                                pr.name as productName,
                                SUM(oi.quantity) as totalSold,
                                SUM(oi.total_price_cents) as revenue,
                                oi.currency as currency
                            FROM orders o
                            JOIN order_items oi ON oi.order_id = o.id 
                            JOIN products pr ON oi.product_id = pr.id
                            group by pr.id
                            
         ORDER BY o.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoryRevenue(PDO $db): array
{
    return $db->query("SELECT 
                                pr.category as categoryName,
                                SUM(oi.quantity) as totalSold,
                                SUM(oi.total_price_cents) as revenue,
                                oi.currency as currency
                            FROM orders o
                            JOIN order_items oi ON oi.order_id = o.id 
                            JOIN products pr ON oi.product_id = pr.id
                            group by pr.category
                            
         ORDER BY o.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
}

function getOrder(PDO $db, int $id): array
{
    $stmt = $db->prepare("SELECT * from orders o where o.id = ? ");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createOrder(PDO $db, array $data): array
{
    error_log("Creating order" . print_r($data, true));
    $productId = (int) $data['productId'];
    $personId = (int) $data['personId'];
    $quantity = (int) $data['quantity'];

    if($productId === 0) {
        return ["error" => "Given product is not found"];
    }
    if($personId === 0) {
        return ["error" => "Given person is not found"];
    }
    if($quantity === 0) {
        return ["error" => "Given quantity cannot be zero"];
    }

    try {
        $db->beginTransaction();
        // 1. Fetch the product
        $product = fetchProduct($db, $productId);
        if(!$product) {
            $db->rollBack();
            return ["error" => "Product with id:" . $productId . " not found!"];
        }

        // Check stock
        if($product['stock'] < $quantity) {
            $db->rollBack();
            return ["error" => "Insufficient stock!"];
        }

        // 2. Fetch the person
        $person = fetchPerson($db, $personId);
        if(!$person) {
            $db->rollBack();
            return ["error" => "Person with id:" . $personId . " not found!"];
        }

        // 3. Create order
        $stmt = $db->prepare("INSERT INTO orders(person_id, status, total_price_cents, currency) VALUES 
                                    (?, ?, ?, ?)");
        $totalPriceCents = $quantity * ((int) $product['price_cents']);
        $stmt->execute([$personId, "CREATED", $totalPriceCents, $product['currency']]);
        $createdOrderId = $db->lastInsertId();

        // 4. Create order item
        $stmt = $db->prepare("INSERT INTO order_items(product_id, order_id, quantity, unit_price_cents, total_price_cents, currency) VALUES 
                                    (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$productId, $createdOrderId, $quantity, (int) $product['price_cents'], $totalPriceCents, $product['currency']]);
        $createdOrderItemId = $db->lastInsertId();

        // 5. Update stock
        $crtStock = $product['stock'];

        $stmt = $db->prepare("UPDATE products SET stock = ? WHERE id = ? and stock > ?");
        $stmt->execute([$crtStock - $quantity, $productId, $quantity]);
        if ($stmt->rowCount() !== 1) {
            $db->rollBack();
            return ["error" => "Insufficient stock (updated concurrently)"];
        }

        // 6. Commit
        $db->commit();
        return ["id" => $productId, "status" => "SUCCESS"];
    } catch (\Throwable $e) {
        error_log("Error creating an order: " . $e->getMessage());
        $db->rollBack();
        return ["error" => "Failed to create an order"];
    }
}
