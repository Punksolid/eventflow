<?php

namespace App\Jobs;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\Enrichment\EnrichmentClient;
use App\Services\Events\EventStateMachine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Throwable;

class EnrichEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [20, 60, 120];

    public function __construct(public int $eventId)
    {
        $this->onQueue((string) config('eventflow.queues.pipeline'));
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            new RateLimited('enrichment-api'),
        ];
    }

    public function handle(EnrichmentClient $enrichmentClient, EventStateMachine $eventStateMachine): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null || in_array($event->status, [EventStatus::Failed, EventStatus::Completed], true)) {
            return;
        }

        try {
            $enrichment = $enrichmentClient->enrich($event);

            $event->forceFill([
                'enrichment_payload' => $enrichment,
                'error_details' => null,
            ])->save();

            $eventStateMachine->transition($event, EventStatus::Enriched, 'enrichment_completed');
        } catch (Throwable $exception) {
            $event->forceFill([
                'enrichment_payload' => [
                    'fallback' => true,
                    'error' => $exception->getMessage(),
                ],
                'error_details' => [
                    'stage' => 'enrichment',
                    'message' => $exception->getMessage(),
                    'fallback' => true,
                ],
            ])->save();

            $eventStateMachine->transition(
                $event,
                EventStatus::Enriched,
                'enrichment_fallback',
                ['fallback' => true],
            );
        }

        ScoreAndRouteEventJob::dispatch($event->id)->onQueue((string) config('eventflow.queues.pipeline'));
    }

    public function failed(Throwable $exception): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null || $event->status === EventStatus::Failed) {
            return;
        }

        $event->forceFill([
            'error_details' => [
                'stage' => 'enrichment_job',
                'message' => $exception->getMessage(),
            ],
        ])->save();

        app(EventStateMachine::class)->transition(
            $event,
            EventStatus::Failed,
            'enrichment_job_failed',
        );
    }
}
