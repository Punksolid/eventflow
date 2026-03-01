<?php

use App\Enums\EventSource;
use App\Enums\EventStatus;
use App\Enums\ScoringOperator;
use App\Jobs\EnrichEventJob;
use App\Jobs\FinalizeEventJob;
use App\Jobs\NormalizeEventJob;
use App\Jobs\ScoreAndRouteEventJob;
use App\Models\Event;
use App\Models\ScoringRule;
use App\Services\Scoring\ScoringEngine;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/**
 * Lightweight performance assertions for critical pipeline paths.
 *
 * Thresholds are intentionally generous to avoid flakiness in CI,
 * while still catching catastrophic regressions (N+1 queries,
 * missing indexes, unbounded loops, etc.).
 */

test('webhook ingestion handles 50 requests within 3 seconds', function () {
    Queue::fake();

    $start = microtime(true);

    for ($i = 1; $i <= 50; $i++) {
        $this->postJson('/api/webhooks/forms', [
            'submission_id' => "perf-sub-{$i}",
            'submitted_at' => now()->toIso8601String(),
            'form_id' => 'perf-form',
            'fields' => ['email' => "user{$i}@example.com"],
        ])->assertOk();
    }

    $elapsed = microtime(true) - $start;

    expect($elapsed)->toBeLessThan(3.0);
    $this->assertDatabaseCount('events', 50);
})->group('performance');

test('full pipeline sync for a single event completes within 500ms', function () {
    Http::fake([
        '*' => Http::response([
            'profile' => ['risk_band' => 'low', 'region' => 'us-east'],
            'signals' => ['historical_success_rate' => 85, 'priority_candidate' => false],
            'fallback' => false,
        ], 200),
    ]);

    ScoringRule::factory()->create([
        'field' => 'source',
        'operator' => ScoringOperator::Equals,
        'value' => EventSource::Forms->value,
        'points' => 20,
        'priority' => 1,
        'is_active' => true,
    ]);

    $event = Event::factory()->create([
        'source' => EventSource::Forms,
        'status' => EventStatus::Received,
        'raw_payload' => [
            'submission_id' => 'perf-pipeline-1',
            'submitted_at' => now()->toIso8601String(),
            'form_id' => 'perf-form',
            'fields' => ['email' => 'pipeline@example.com'],
        ],
    ]);

    $start = microtime(true);

    NormalizeEventJob::dispatchSync($event->id);
    EnrichEventJob::dispatchSync($event->id);
    ScoreAndRouteEventJob::dispatchSync($event->id);
    FinalizeEventJob::dispatchSync($event->id);

    $elapsed = microtime(true) - $start;

    expect($elapsed)->toBeLessThan(0.5);

    $event->refresh();
    expect($event->status)->toBe(EventStatus::Completed);
})->group('performance');

test('scoring engine evaluates 100 rules within 150ms', function () {
    ScoringRule::factory()->count(100)->create([
        'field' => 'event_type',
        'operator' => ScoringOperator::Equals,
        'value' => 'no_match',
        'points' => 1,
        'is_active' => true,
    ]);

    $event = Event::factory()->create([
        'source' => EventSource::Forms,
        'normalized_payload' => [
            'event_type' => 'form_submission',
            'subject_id' => 'contact-us',
            'subject_email' => 'score@example.com',
            'amount_cents' => null,
        ],
        'enrichment_payload' => [
            'profile' => ['risk_band' => 'low'],
        ],
    ]);

    $engine = app(ScoringEngine::class);

    $start = microtime(true);
    $result = $engine->score($event);
    $elapsed = microtime(true) - $start;

    expect($elapsed)->toBeLessThan(0.15);
    expect($result['score'])->toBe(0);
    expect($result['breakdown'])->toBeEmpty();
})->group('performance');
