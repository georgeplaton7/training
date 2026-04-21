<?php

namespace order;

class OrderService
{

    public function __construct(
        private OrderRepository $orderRepository,
        private \product\ProductRepository $productRepository,
        private \orderItem\OrderItemRepository $orderItemRepository
    ) {
    }

    public function createOrder($orderDto): Order {
        //

        return null;
    }


}