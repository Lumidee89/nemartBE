<?php

namespace App\Enums;

enum SupportCaseType: string
{
    use HasOptions;

    case SUPPORT = 'SUPPORT';
    case WARRANTY = 'WARRANTY';
    case RETURN = 'RETURN';
}
