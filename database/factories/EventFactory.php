<?php

namespace Database\Factories;

use App\Enums\EventSource;
use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_uuid' => (string) Str::uuid(),
            'source' => EventSource::Forms,
            'external_event_id' => Str::uuid()->toString(),
            'payload_hash' => hash('sha256', Str::uuid()->toString()),
            'status' => EventStatus::Received,
            'score' => null,
            'routing_lane' => null,
            'occurred_at' => fake()->dateTimeBetween('-1 day'),
            'received_at' => now(),
            'raw_payload' => ['example' => true],
            'normalized_payload' => null,
            'enrichment_payload' => null,
            'score_breakdown' => null,
            'error_details' => null,
        ];
    }
}
