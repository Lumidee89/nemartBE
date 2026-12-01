<?php

namespace App\Enums;

enum FulfillmentMethod: string
{
    use HasOptions;

    case NEMTEK_WAREHOUSE = 'NEMTEK_WAREHOUSE';
    case SUPPLIER_DIRECT = 'SUPPLIER_DIRECT';
    case PROCURE_THEN_SHIP = 'PROCURE_THEN_SHIP';
}
