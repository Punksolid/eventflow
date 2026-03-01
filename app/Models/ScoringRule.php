<?php

namespace App\Models;

use App\Enums\ScoringOperator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScoringRule extends Model
{
    /** @use HasFactory<\Database\Factories\ScoringRuleFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'field',
        'operator',
        'value',
        'points',
        'priority',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'operator' => ScoringOperator::class,
            'is_active' => 'boolean',
            'points' => 'integer',
            'priority' => 'integer',
        ];
    }
}
