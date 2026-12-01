<?php

namespace App\Enums;

/**
 * Order lifecycle (PRD §6.5). Payment and fulfillment states are tracked separately.
 */
enum OrderStatus: string
{
    use HasOptions;

    case PENDING_PAYMENT = 'PENDING_PAYMENT';
    case PAYMENT_CONFIRMED = 'PAYMENT_CONFIRMED';
    case PROCESSING = 'PROCESSING';
    case PROCUREMENT_PENDING = 'PROCUREMENT_PENDING';
    case READY_FOR_DISPATCH = 'READY_FOR_DISPATCH';
    case SHIPPED = 'SHIPPED';
    case DELIVERED = 'DELIVERED';
    case CANCELLED = 'CANCELLED';
    case REFUNDED = 'REFUNDED';

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING_PAYMENT => [self::PAYMENT_CONFIRMED, self::CANCELLED],
            self::PAYMENT_CONFIRMED => [self::PROCESSING, self::PROCUREMENT_PENDING, self::CANCELLED, self::REFUNDED],
            self::PROCESSING => [self::PROCUREMENT_PENDING, self::READY_FOR_DISPATCH, self::CANCELLED, self::REFUNDED],
            self::PROCUREMENT_PENDING => [self::PROCESSING, self::READY_FOR_DISPATCH, self::CANCELLED, self::REFUNDED],
            self::READY_FOR_DISPATCH => [self::SHIPPED, self::CANCELLED, self::REFUNDED],
            self::SHIPPED => [self::DELIVERED],
            self::DELIVERED => [self::REFUNDED],
            self::CANCELLED, self::REFUNDED => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
