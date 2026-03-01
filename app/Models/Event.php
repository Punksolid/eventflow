<?php

namespace App\Models;

use App\Enums\EventSource;
use App\Enums\EventStatus;
use App\Enums\RoutingLane;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_uuid',
        'source',
        'external_event_id',
        'payload_hash',
        'status',
        'score',
        'routing_lane',
        'occurred_at',
        'received_at',
        'raw_payload',
        'normalized_payload',
        'enrichment_payload',
        'score_breakdown',
        'error_details',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => EventSource::class,
            'status' => EventStatus::class,
            'routing_lane' => RoutingLane::class,
            'occurred_at' => 'datetime',
            'received_at' => 'datetime',
            'raw_payload' => 'array',
            'normalized_payload' => 'array',
            'enrichment_payload' => 'array',
            'score_breakdown' => 'array',
            'error_details' => 'array',
        ];
    }

    /**
     * @return HasMany<EventStateTransition, $this>
     */
    public function stateTransitions(): HasMany
    {
        return $this->hasMany(EventStateTransition::class)->orderBy('transitioned_at');
    }
}
