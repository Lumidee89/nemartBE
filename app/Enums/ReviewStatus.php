<?php

namespace App\Enums;

enum ReviewStatus: string
{
    use HasOptions;

    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
}
