<?php

use App\Enums\EventSource;
use App\Enums\EventStatus;
use App\Jobs\NormalizeEventJob;
use Illuminate\Support\Facades\Queue;

test('it accepts webhook payloads and queues normalization', function () {
    Queue::fake();

    $response = $this->postJson('/api/webhooks/forms', [
        'submission_id' => 'sub-1001',
        'submitted_at' => now()->toIso8601String(),
        'form_id' => 'contact-us',
        'fields' => [
            'email' => 'candidate@example.com',
            'name' => 'Jane Doe',
        ],
    ]);

    $response
        ->assertOk()
        ->assertJson([
            'accepted' => true,
            'duplicate' => false,
        ]);

    $this->assertDatabaseCount('events', 1);
    $this->assertDatabaseHas('events', [
        'source' => EventSource::Forms->value,
        'external_event_id' => 'sub-1001',
        'status' => EventStatus::Received->value,
    ]);

    Queue::assertPushed(NormalizeEventJob::class, 1);
});

test('it handles duplicate webhook events gracefully', function () {
    Queue::fake();

    $payload = [
        'submission_id' => 'sub-2002',
        'submitted_at' => now()->toIso8601String(),
        'form_id' => 'lead-capture',
        'fields' => [
            'email' => 'duplicate@example.com',
        ],
    ];

    $this->postJson('/api/webhooks/forms', $payload)->assertOk();

    $duplicateResponse = $this->postJson('/api/webhooks/forms', $payload);

    $duplicateResponse
        ->assertOk()
        ->assertJson([
            'accepted' => true,
            'duplicate' => true,
        ]);

    $this->assertDatabaseCount('events', 1);
    Queue::assertPushed(NormalizeEventJob::class, 1);
});
