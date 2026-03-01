<?php

use App\Enums\EventSource;
use App\Enums\EventStatus;
use App\Jobs\NormalizeEventJob;
use App\Models\Event;

test('it stores invalid events with validation errors and marks them as failed', function () {
    $event = Event::factory()->create([
        'source' => EventSource::Forms,
        'status' => EventStatus::Received,
        'raw_payload' => [
            'form_id' => 'contact-us',
            'fields' => [],
        ],
    ]);

    NormalizeEventJob::dispatchSync($event->id);

    $event->refresh();

    expect($event->status)->toBe(EventStatus::Failed);
    expect(data_get($event->error_details, 'stage'))->toBe('validation');
    expect(data_get($event->error_details, 'errors.submission_id.0'))->toContain('required');

    $this->assertDatabaseHas('event_state_transitions', [
        'event_id' => $event->id,
        'to_status' => EventStatus::Processing->value,
    ]);
    $this->assertDatabaseHas('event_state_transitions', [
        'event_id' => $event->id,
        'to_status' => EventStatus::Failed->value,
        'reason' => 'validation_failed',
    ]);
});
