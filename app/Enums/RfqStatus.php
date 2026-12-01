<?php

namespace App\Enums;

enum RfqStatus: string
{
    use HasOptions;

    case SUBMITTED = 'SUBMITTED';
    case UNDER_REVIEW = 'UNDER_REVIEW';
    case QUOTED = 'QUOTED';
    case ACCEPTED = 'ACCEPTED';
    case DECLINED = 'DECLINED';
    case CLOSED = 'CLOSED';
}
