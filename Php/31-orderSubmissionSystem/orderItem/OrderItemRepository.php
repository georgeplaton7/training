<?php
declare(strict_types=1);

namespace orderItem;

class OrderItemRepository
{
    public function __construct(private \PDO $pdo) {}

    public function insert(int $orderId, int $productId, int $quantity, int $unitPriceCents, int $lineTotalCents): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, quantity, unit_price_cents, line_total_cents) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $productId, $quantity, $unitPriceCents, $lineTotalCents]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findByOrderId(int $orderId): array {
        $stmt = $this->pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
