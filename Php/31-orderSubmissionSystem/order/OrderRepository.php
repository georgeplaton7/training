<?php
declare(strict_types=1);

namespace order;

class OrderRepository
{
    public function __construct(private \PDO $pdo) {}

    public function insert(string $customerName, string $customerEmail, string $status, int $totalCents): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO orders (customer_name, customer_email, status, total_cents) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$customerName, $customerEmail, $status, $totalCents]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findAll(?string $status = null): array {
        if ($status !== null) {
            $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY id DESC');
            $stmt->execute([$status]);
        } else {
            $stmt = $this->pdo->query('SELECT * FROM orders ORDER BY id DESC');
        }
        return $stmt->fetchAll();
    }

    public function getPdo(): \PDO {
        return $this->pdo;
    }
}
