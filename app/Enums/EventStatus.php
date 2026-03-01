<?php

namespace App\Enums;

enum EventStatus: string
{
    case Received = 'received';
    case Processing = 'processing';
    case Enriched = 'enriched';
    case Scored = 'scored';
    case Routed = 'routed';
    case Completed = 'completed';
    case Failed = 'failed';
}
