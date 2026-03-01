<?php

namespace App\Jobs;

use App\Enums\EventStatus;
use App\Enums\RoutingLane;
use App\Models\Event;
use App\Services\Events\EventStateMachine;
use App\Services\Scoring\ScoringEngine;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ScoreAndRouteEventJob implements ShouldQueue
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

    public function handle(ScoringEngine $scoringEngine, EventStateMachine $eventStateMachine): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null || in_array($event->status, [EventStatus::Failed, EventStatus::Completed], true)) {
            return;
        }

        $result = $scoringEngine->score($event);
        $score = $result['score'];
        $lane = $this->laneForScore($score);

        $event->forceFill([
            'score' => $score,
            'score_breakdown' => $result['breakdown'],
            'routing_lane' => $lane,
            'error_details' => null,
        ])->save();

        $eventStateMachine->transition($event, EventStatus::Scored, 'score_completed', ['score' => $score]);
        $eventStateMachine->transition($event, EventStatus::Routed, 'routed_to_lane', ['lane' => $lane->value]);

        FinalizeEventJob::dispatch($event->id)->onQueue($lane->value);
    }

    public function failed(Throwable $exception): void
    {
        $event = Event::query()->find($this->eventId);

        if ($event === null || $event->status === EventStatus::Failed) {
            return;
        }

        $event->forceFill([
            'error_details' => [
                'stage' => 'scoring',
                'message' => $exception->getMessage(),
            ],
        ])->save();

        app(EventStateMachine::class)->transition(
            $event,
            EventStatus::Failed,
            'score_route_job_failed',
        );
    }

    private function laneForScore(int $score): RoutingLane
    {
        $highThreshold = (int) config('eventflow.routing.high_score_threshold');
        $mediumThreshold = (int) config('eventflow.routing.medium_score_threshold');

        if ($score >= $highThreshold) {
            return RoutingLane::Priority;
        }

        if ($score >= $mediumThreshold) {
            return RoutingLane::Standard;
        }

        return RoutingLane::Batch;
    }
}
