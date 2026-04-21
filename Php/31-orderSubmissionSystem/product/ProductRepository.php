<?php
declare(strict_types=1);

namespace product;

class ProductRepository
{
    public function __construct(private \PDO $pdo) {}

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function decrementStock(int $id, int $quantity): void {
        $stmt = $this->pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
        $stmt->execute([$quantity, $id, $quantity]);
        if ($stmt->rowCount() === 0) {
            throw new \InvalidArgumentException("Insufficient stock for product $id");
        }
    }
}
