<?php

namespace App\Enums;

enum ProcurementStatus: string
{
    use HasOptions;

    case DRAFT = 'DRAFT';
    case ORDERED = 'ORDERED';
    case RECEIVED = 'RECEIVED';
    case CANCELLED = 'CANCELLED';
}
