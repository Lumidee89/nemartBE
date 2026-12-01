<?php

namespace App\Enums;

enum RefundStatus: string
{
    use HasOptions;

    case PENDING = 'PENDING';
    case PROCESSED = 'PROCESSED';
    case FAILED = 'FAILED';
}
