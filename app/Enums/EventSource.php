<?php

namespace App\Enums;

enum EventSource: string
{
    case Forms = 'forms';
    case Payments = 'payments';
    case Status = 'status';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $source): string => $source->value,
            self::cases(),
        );
    }
}
