<?php

namespace App\Services\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use Carbon\CarbonImmutable;

class EventStateMachine
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function transition(Event $event, EventStatus $toStatus, ?string $reason = null, array $metadata = []): Event
    {
        $fromStatus = $event->status instanceof EventStatus
            ? $event->status->value
            : null;

        $event->forceFill([
            'status' => $toStatus,
        ])->save();

        $event->stateTransitions()->create([
            'from_status' => $fromStatus,
            'to_status' => $toStatus->value,
            'reason' => $reason,
            'metadata' => $metadata === [] ? null : $metadata,
            'transitioned_at' => CarbonImmutable::now(),
        ]);

        return $event->refresh();
    }
}
