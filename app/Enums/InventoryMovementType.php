<?php

namespace App\Enums;

enum InventoryMovementType: string
{
    use HasOptions;

    case RECEIPT = 'RECEIPT';
    case ADJUSTMENT = 'ADJUSTMENT';
    case RESERVATION = 'RESERVATION';
    case RELEASE = 'RELEASE';
    case SALE = 'SALE';
    case RETURN = 'RETURN';
}
