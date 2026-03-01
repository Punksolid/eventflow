<?php

namespace App\Jobs;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\Events\EventStateMachine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class FinalizeEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $eventId)
    {
    }

    public function handle(EventStateMachine $eventStateMachine): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null || in_array($event->status, [EventStatus::Failed, EventStatus::Completed], true)) {
            return;
        }

        $eventStateMachine->transition($event, EventStatus::Completed, 'finalized');
    }

    public function failed(Throwable $exception): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null || $event->status === EventStatus::Failed) {
            return;
        }

        $event->forceFill([
            'error_details' => [
                'stage' => 'finalize',
                'message' => $exception->getMessage(),
            ],
        ])->save();

        app(EventStateMachine::class)->transition(
            $event,
            EventStatus::Failed,
            'finalize_job_failed',
        );
    }
}
