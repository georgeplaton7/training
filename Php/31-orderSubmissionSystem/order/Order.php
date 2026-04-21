<?php
declare(strict_types=1);

namespace order;

class Order
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $customerName,
        public readonly string $customerEmail,
        public readonly OrderStatus $status,
        public readonly int $totalCents,
        public readonly string $createdAt,
        public readonly array $items = [],
    )
    {}


    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'customerName' => $this->customerName,
            'customerEmail' => $this->customerEmail,
            'status' => $this->status->value,
            'totalCents' => $this->totalCents,
            'createdAt' => $this->createdAt,
            'items' => array_map(fn($item) => $item->toArray(), $this->items)
        ];
    }
}