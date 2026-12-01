<?php

namespace App\Enums;

enum AvailabilityStatus: string
{
    use HasOptions;

    case IN_STOCK = 'IN_STOCK';
    case LOW_STOCK = 'LOW_STOCK';
    case AVAILABLE_ON_ORDER = 'AVAILABLE_ON_ORDER';
    case OUT_OF_STOCK = 'OUT_OF_STOCK';
    case UNVERIFIED = 'UNVERIFIED';
    case DISCONTINUED = 'DISCONTINUED';

    /** Statuses that permit adding to cart / checkout (PRD §5.3, §6.2). */
    public function isSellable(): bool
    {
        return in_array($this, [self::IN_STOCK, self::LOW_STOCK, self::AVAILABLE_ON_ORDER], true);
    }

    /** Statuses whose stock is bounded by stock_quantity. */
    public function isStockBound(): bool
    {
        return in_array($this, [self::IN_STOCK, self::LOW_STOCK], true);
    }

    /** Statuses set manually by staff that stock movements must not override. */
    public function isManual(): bool
    {
        return in_array($this, [self::UNVERIFIED, self::DISCONTINUED], true);
    }
}
