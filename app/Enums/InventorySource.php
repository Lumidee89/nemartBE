<?php

namespace App\Enums;

enum InventorySource: string
{
    use HasOptions;

    case NEMTEK_OWNED = 'NEMTEK_OWNED';
    case THIRD_PARTY_SOURCED = 'THIRD_PARTY_SOURCED';
}
