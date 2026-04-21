<?php
declare(strict_types=1);

namespace product;

class Product
{
    public function __construct(
        public readonly ?int $id,
        private string $name,
        private int $priceCents,
        private int $stock,
        private string $category,
    ) {
    }
}