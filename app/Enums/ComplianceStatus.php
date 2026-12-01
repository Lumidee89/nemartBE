<?php

namespace App\Enums;

enum ComplianceStatus: string
{
    use HasOptions;

    case NOT_REQUIRED = 'NOT_REQUIRED';
    case DOCUMENTS_REQUIRED = 'DOCUMENTS_REQUIRED';
    case PENDING_REVIEW = 'PENDING_REVIEW';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';
    case EXPIRED = 'EXPIRED';
}
