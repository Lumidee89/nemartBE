<?php

namespace App\Enums;

enum PublicationStatus: string
{
    use HasOptions;

    case DRAFT = 'DRAFT';
    case PUBLISHED = 'PUBLISHED';
    case ARCHIVED = 'ARCHIVED';
}
