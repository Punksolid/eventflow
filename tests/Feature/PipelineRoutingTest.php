<?php

use App\Enums\EventSource;
use App\Enums\EventStatus;
use App\Enums\RoutingLane;
use App\Enums\ScoringOperator;
use App\Jobs\EnrichEventJob;
use App\Jobs\ScoreAndRouteEventJob;
use App\Models\Event;
use App\Models\ScoringRule;
use Illuminate\Support\Facades\Http;

test('it applies enrichment fallback and still completes processing', function () {
    Http::fake([
        '*' => Http::response(['message' => 'temporary outage'], 500),
    ]);

    $event = Event::factory()->create([
        'source' => EventSource::Forms,
        'status' => EventStatus::Processing,
        'normalized_payload' => [
            'event_type' => 'form_submission',
            'subject_id' => 'contact-us',
            'subject_email' => 'fallback@example.com',
            'amount_cents' => null,
        ],
    ]);

    EnrichEventJob::dispatchSync($event->id);

    $event->refresh();

    expect(data_get($event->enrichment_payload, 'fallback'))->toBeTrue();
    expect($event->status)->toBe(EventStatus::Completed);
    expect($event->routing_lane)->toBe(RoutingLane::Batch);

    $this->assertDatabaseHas('event_state_transitions', [
        'event_id' => $event->id,
        'to_status' => EventStatus::Enriched->value,
        'reason' => 'enrichment_fallback',
    ]);
    $this->assertDatabaseHas('event_state_transitions', [
        'event_id' => $event->id,
        'to_status' => EventStatus::Completed->value,
    ]);
});

test('it routes high scoring events to the priority lane', function () {
    ScoringRule::factory()->create([
        'field' => 'source',
        'operator' => ScoringOperator::Equals,
        'value' => EventSource::Payments->value,
        'points' => 80,
        'priority' => 1,
        'is_active' => true,
    ]);

    $event = Event::factory()->create([
        'source' => EventSource::Payments,
        'status' => EventStatus::Enriched,
        'normalized_payload' => [
            'event_type' => 'payment_notification',
            'subject_id' => 'customer-44',
            'subject_email' => 'payer@example.com',
            'amount_cents' => 25000,
        ],
        'enrichment_payload' => [
            'profile' => [
                'risk_band' => 'medium',
            ],
        ],
    ]);

    ScoreAndRouteEventJob::dispatchSync($event->id);

    $event->refresh();

    expect($event->score)->toBe(80);
    expect($event->routing_lane)->toBe(RoutingLane::Priority);
    expect($event->status)->toBe(EventStatus::Completed);

    $this->assertDatabaseHas('event_state_transitions', [
        'event_id' => $event->id,
        'to_status' => EventStatus::Routed->value,
        'reason' => 'routed_to_lane',
    ]);
});
