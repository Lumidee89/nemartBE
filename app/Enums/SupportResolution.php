<?php

namespace App\Enums;

enum SupportResolution: string
{
    use HasOptions;

    case REPAIR = 'REPAIR';
    case REPLACE = 'REPLACE';
    case REFUND = 'REFUND';
    case NONE = 'NONE';
}
