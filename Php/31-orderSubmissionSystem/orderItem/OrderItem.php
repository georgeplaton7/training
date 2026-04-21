<?php

namespace orderItem;

class OrderItem
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $order_id,
        public readonly int $product_id,
        public readonly int $quantity,
        public readonly int $unitPriceCents,
        public readonly int $lineTotalCents,
    )
    {
    }

}