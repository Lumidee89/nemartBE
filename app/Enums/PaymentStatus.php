<?php

namespace App\Enums;

/** Payment state is tracked independently of order and fulfillment state (PRD §6.4). */
enum PaymentStatus: string
{
    use HasOptions;

    case PENDING = 'PENDING';
    case SUCCESS = 'SUCCESS';
    case FAILED = 'FAILED';
    case ABANDONED = 'ABANDONED';
    case REFUNDED = 'REFUNDED';
    case PARTIALLY_REFUNDED = 'PARTIALLY_REFUNDED';

    public function isFinal(): bool
    {
        return $this !== self::PENDING;
    }
}
