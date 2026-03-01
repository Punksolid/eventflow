<?php

namespace App\Enums;

enum RoutingLane: string
{
    case Priority = 'priority';
    case Standard = 'standard';
    case Batch = 'batch';
}
