<?php

namespace Database\Factories;

use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EventStateTransition>
 */
class EventStateTransitionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'from_status' => EventStatus::Received->value,
            'to_status' => EventStatus::Processing->value,
            'reason' => null,
            'metadata' => null,
            'transitioned_at' => now(),
        ];
    }
}
