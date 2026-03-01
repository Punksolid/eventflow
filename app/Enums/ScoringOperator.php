<?php

namespace App\Enums;

enum ScoringOperator: string
{
    case Contains = 'contains';
    case Equals = 'equals';
    case GreaterThan = 'greater_than';
    case LessThan = 'less_than';
    case In = 'in';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $operator): string => $operator->value,
            self::cases(),
        );
    }
}
