<?php
declare(strict_types=1);

namespace order;

enum OrderStatus: string {
    case PENDING = 'pending';
    case PROCESSED = 'processed';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';
}
