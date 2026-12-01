<?php

namespace App\Enums;

enum PromotionType: string
{
    use HasOptions;

    case PERCENT = 'PERCENT';
    case FIXED = 'FIXED';
}
