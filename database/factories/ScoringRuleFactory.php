<?php

namespace Database\Factories;

use App\Enums\ScoringOperator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ScoringRule>
 */
class ScoringRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'field' => 'event_type',
            'operator' => ScoringOperator::Equals,
            'value' => 'default',
            'points' => 10,
            'priority' => 100,
            'is_active' => true,
        ];
    }
}
