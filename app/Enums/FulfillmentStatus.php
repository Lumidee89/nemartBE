<?php

namespace App\Enums;

enum FulfillmentStatus: string
{
    use HasOptions;

    case PENDING = 'PENDING';
    case PROCUREMENT_PENDING = 'PROCUREMENT_PENDING';
    case READY_FOR_DISPATCH = 'READY_FOR_DISPATCH';
    case SHIPPED = 'SHIPPED';
    case DELIVERED = 'DELIVERED';
    case CANCELLED = 'CANCELLED';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING => [self::PROCUREMENT_PENDING, self::READY_FOR_DISPATCH, self::CANCELLED],
            self::PROCUREMENT_PENDING => [self::READY_FOR_DISPATCH, self::CANCELLED],
            self::READY_FOR_DISPATCH => [self::SHIPPED, self::CANCELLED],
            self::SHIPPED => [self::DELIVERED],
            self::DELIVERED, self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
