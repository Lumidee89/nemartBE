<?php

namespace App\Enums;

enum QuotationStatus: string
{
    use HasOptions;

    case DRAFT = 'DRAFT';
    case SENT = 'SENT';
    case ACCEPTED = 'ACCEPTED';
    case DECLINED = 'DECLINED';
    case EXPIRED = 'EXPIRED';
}
