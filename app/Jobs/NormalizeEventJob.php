<?php

namespace App\Jobs;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\Events\EventStateMachine;
use App\Services\Webhooks\EventNormalizer;
use App\Services\Webhooks\SourcePayloadValidator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Throwable;

class NormalizeEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(public int $eventId)
    {
        $this->onQueue((string) config('eventflow.queues.pipeline'));
    }

    public function handle(
        SourcePayloadValidator $sourcePayloadValidator,
        EventNormalizer $eventNormalizer,
        EventStateMachine $eventStateMachine
    ): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null || $event->status === EventStatus::Failed) {
            return;
        }

        if ($event->status !== EventStatus::Processing) {
            $eventStateMachine->transition($event, EventStatus::Processing, 'normalize_started');
        }

        $validation = $sourcePayloadValidator->validate(
            $event->source,
            $event->raw_payload ?? [],
        );

        if (! $validation['valid']) {
            $event->forceFill([
                'error_details' => [
                    'stage' => 'validation',
                    'errors' => $validation['errors'],
                ],
            ])->save();

            $eventStateMachine->transition(
                $event,
                EventStatus::Failed,
                'validation_failed',
                ['errors' => $validation['errors']],
            );

            return;
        }

        $normalized = $eventNormalizer->normalize($event->source, $event->raw_payload ?? []);
        $occurredAt = data_get($normalized, 'occurred_at');

        $event->forceFill([
            'normalized_payload' => $normalized,
            'occurred_at' => is_string($occurredAt) ? Carbon::parse($occurredAt) : $event->occurred_at,
            'error_details' => null,
        ])->save();

        EnrichEventJob::dispatch($event->id)->onQueue((string) config('eventflow.queues.pipeline'));
    }

    public function failed(Throwable $exception): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null || $event->status === EventStatus::Failed) {
            return;
        }

        $event->forceFill([
            'error_details' => [
                'stage' => 'normalize_job',
                'message' => $exception->getMessage(),
            ],
        ])->save();

        app(EventStateMachine::class)->transition(
            $event,
            EventStatus::Failed,
            'normalize_job_failed',
        );
    }
}
