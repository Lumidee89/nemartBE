<?php

namespace App\Enums;

enum RegulatoryClass: string
{
    use HasOptions;

    /** Ordinary merchandise — no compliance approval required. */
    case STANDARD = 'STANDARD';
    /** Requires document verification and Compliance Manager approval. */
    case RESTRICTED = 'RESTRICTED';
    /** Controlled item — approval plus End-User Certificate / licence checks. */
    case CONTROLLED = 'CONTROLLED';

    public function requiresApproval(): bool
    {
        return $this !== self::STANDARD;
    }
}
