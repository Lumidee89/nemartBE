<?php

namespace App\Enums;

enum ReservationStatus: string
{
    use HasOptions;

    case ACTIVE = 'ACTIVE';
    case CONSUMED = 'CONSUMED';
    case RELEASED = 'RELEASED';
}
