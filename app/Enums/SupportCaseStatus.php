<?php

namespace App\Enums;

enum SupportCaseStatus: string
{
    use HasOptions;

    case OPEN = 'OPEN';
    case IN_PROGRESS = 'IN_PROGRESS';
    case AWAITING_CUSTOMER = 'AWAITING_CUSTOMER';
    case RESOLVED = 'RESOLVED';
    case REJECTED = 'REJECTED';
    case CLOSED = 'CLOSED';
}
